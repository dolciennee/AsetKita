<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Category;
use App\Models\BorrowRequest;
use App\Models\BorrowRequestDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BorrowController extends Controller
{
    // Data katalog barang (dipakai formulir peminjaman, baik Laptop Stand By maupun akun pribadi)
    private function catalogData(Request $request): array
    {
        $categories = Category::all();

        $query = Asset::with('category')->where('available_quantity', '>', 0);

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('asset_code', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filled('category')) {
            $query->where('category_id', $request->category);
        }

        return [
            'assets'     => $query->latest()->get(),
            'categories' => $categories,
        ];
    }

    // Riwayat pengajuan milik akun yang sedang login.
    // Laptop Stand By = riwayat SEMUA pengajuan yang dibuat lewat akun stand by itu (dipakai bergantian).
    // Akun pribadi   = hanya riwayat miliknya sendiri. Data keduanya terpisah karena beda user_id.
    private function historyFor($user)
    {
        return BorrowRequest::with('details.asset')
            ->where('user_id', $user->id)
            ->latest()
            ->take(100)
            ->get();
    }

    // 1. Halaman utama setelah login
    //    - Laptop Stand By : langsung formulir peminjaman
    //    - Akun pribadi    : halaman akun + riwayat peminjaman + formulir pengembalian
    public function index(Request $request)
    {
        $user = Auth::user();

        if ($user->isStaff()) {
            return redirect()->route('admin.dashboard');
        }

        if ($user->isStandby()) {
            return view('user.dashboard', $this->catalogData($request) + ['isStandby' => true]);
        }

        $borrowHistory = $this->historyFor($user);
        $stats = [
            'active'  => $borrowHistory->whereIn('status', ['approved', 'borrowed', 'returning'])->count(),
            'pending' => $borrowHistory->where('status', 'pending')->count(),
            'done'    => $borrowHistory->where('status', 'completed')->count(),
        ];

        return view('user.akun', compact('user', 'borrowHistory', 'stats'));
    }

    // 1b. Formulir peminjaman untuk akun pribadi (identitas otomatis dari akun)
    public function create(Request $request)
    {
        $user = Auth::user();

        if ($user->isStaff()) {
            return redirect()->route('admin.dashboard');
        }
        if ($user->isStandby()) {
            return redirect()->route('user.dashboard');
        }

        return view('user.dashboard', $this->catalogData($request) + ['isStandby' => false]);
    }

    // 2. Proses Pengajuan Multi-Item (Bisa Peminjaman & Barang Habis Pakai Sekaligus)
    public function store(Request $request)
    {
        $user = Auth::user();
        $isStandby = $user->isStandby();

        $rules = [
            'start_date'       => 'required|date|after_or_equal:today',
            'end_date'         => 'nullable|date|after_or_equal:start_date',
            'purpose'          => 'required|string|max:500',
            'items'            => 'required|array|min:1|max:50',
            'items.*.asset_id' => 'required|exists:assets,id',
            'items.*.quantity' => 'required|integer|min:1|max:1000',
            'items.*.type'     => 'required|in:peminjam,permintaan',
        ];

        // Laptop Stand By: identitas peminjam diinput manual. Akun pribadi: diambil otomatis dari akun.
        if ($isStandby) {
            $rules += [
                'borrower_name'     => 'required|string|max:255',
                'borrower_identity' => 'required|string|max:50',
                'borrower_status'   => 'required|in:siswa,guru,staf',
                'borrower_unit'   => 'required|string|max:255',
            ];
        }

        $request->validate($rules, [
            'items.required'            => 'Pilih minimal 1 barang dari katalog terlebih dahulu.',
            'start_date.after_or_equal' => 'Tanggal pinjam tidak boleh sebelum hari ini.',
        ]);

        $identity = $isStandby
            ? [
                'borrower_name'     => $request->borrower_name,
                'borrower_identity' => trim($request->borrower_identity),
                'borrower_status'   => $request->borrower_status,
                'borrower_unit'     => $request->borrower_unit,
            ]
            : [
                'borrower_name'     => $user->name,
                'borrower_identity' => $user->identity_number,
                'borrower_status'   => $user->user_type,
                'borrower_unit'     => $user->unit ?: '-',
            ];

        // Total jumlah yang diminta per barang (barang yang sama bisa muncul lebih dari sekali di keranjang)
        $requested = [];
        foreach ($request->items as $item) {
            $requested[$item['asset_id']] = ($requested[$item['asset_id']] ?? 0) + (int) $item['quantity'];
        }

        $assets = Asset::whereIn('id', array_keys($requested))->get()->keyBy('id');
        foreach ($requested as $assetId => $qty) {
            $asset = $assets->get($assetId);
            if (! $asset) {
                return back()->withInput()->with('error', 'Ada barang di keranjang yang sudah tidak tersedia.');
            }
            if ($asset->available_quantity < $qty) {
                return back()->withInput()->with('error', "Stok barang '{$asset->name}' tidak mencukupi (Tersedia: {$asset->available_quantity}).");
            }
        }

        try {
            $borrowRequest = DB::transaction(function () use ($request, $user, $identity) {
                do {
                    $ticketNumber = 'TRX-' . date('Ymd') . '-' . strtoupper(Str::random(5));
                } while (BorrowRequest::where('ticket_number', $ticketNumber)->exists());

                // Status 'pending' = menunggu verifikasi TU di panel "Perlu Verifikasi"
                $borrowRequest = BorrowRequest::create($identity + [
                    'user_id'       => $user->id,
                    'ticket_number' => $ticketNumber,
                    'purpose'       => $request->purpose,
                    'start_date'    => $request->start_date,
                    'end_date'      => $request->end_date,
                    'status'        => 'pending',
                ]);

                foreach ($request->items as $item) {
                    BorrowRequestDetail::create([
                        'borrow_request_id' => $borrowRequest->id,
                        'asset_id'          => $item['asset_id'],
                        'quantity'          => $item['quantity'],
                        'request_type'      => $item['type'],
                    ]);
                }

                return $borrowRequest;
            });
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->with('error', 'Terjadi kesalahan saat memproses pengajuan. Silakan coba lagi.');
        }

        $message = 'Pengajuan berhasil dikirim! Kode Tiket: ' . $borrowRequest->ticket_number . '. Menunggu verifikasi TU.';

        // Akun pribadi langsung diarahkan ke halaman akun supaya pengajuannya kelihatan di riwayat
        return $isStandby
            ? back()->with('success', $message)
            : redirect()->route('user.dashboard')->with('success', $message);
    }

    // 3. Form Pengembalian oleh Peminjam (kondisi diisi per barang)
    public function returnRequest(Request $request, $id)
    {
        $user = Auth::user();

        $rules = [
            'conditions'   => 'required|array|min:1',
            'conditions.*' => 'required|in:baik,rusak_ringan,rusak_berat,hilang',
            'notes'        => 'nullable|array',
            'notes.*'      => 'nullable|string|max:500',
        ];
        // Laptop Stand By dipakai bergantian: peminjam harus menyebut NIS/NIP yang dipakai saat mengajukan
        if ($user->isStandby()) {
            $rules['identity'] = 'required|string|max:50';
        }
        $request->validate($rules, [
            'conditions.required' => 'Pilih peminjaman yang akan dikembalikan terlebih dahulu.',
            'identity.required'   => 'NIS/NIP wajib diisi untuk memastikan ini peminjamanmu.',
        ]);

        // Hanya bisa mengembalikan pengajuan yang dibuat lewat akun ini
        $borrowRequest = BorrowRequest::with('details')->where('user_id', $user->id)->findOrFail($id);

        if ($borrowRequest->status !== 'borrowed') {
            return back()->with('error', 'Peminjaman ini tidak dalam status dapat dikembalikan. Pastikan barang sudah diserahkan oleh TU.');
        }

        if ($user->isStandby() && $borrowRequest->borrower_identity
            && mb_strtolower(trim($request->identity)) !== mb_strtolower(trim($borrowRequest->borrower_identity))) {
            return back()->with('error', 'NIS/NIP tidak cocok dengan data peminjam pada tiket ini.');
        }

        // Hanya barang pinjaman yang dikembalikan; barang habis pakai tidak
        $details = $borrowRequest->details->where('request_type', 'peminjam');
        foreach ($details as $detail) {
            if (empty($request->conditions[$detail->id])) {
                return back()->with('error', 'Kondisi barang "' . ($detail->asset->name ?? 'Barang') . '" belum diisi.');
            }
        }

        try {
            DB::transaction(function () use ($borrowRequest, $details, $request) {
                $borrowRequest->update(['status' => 'returning']);

                foreach ($details as $detail) {
                    $detail->update([
                        'return_condition' => $request->conditions[$detail->id],
                        'notes'            => $request->notes[$detail->id] ?? null,
                    ]);
                }
            });
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Terjadi kesalahan saat memproses pengembalian. Silakan coba lagi.');
        }

        return back()->with('success', 'Form pengembalian berhasil dikirim! Silakan serahkan fisik barang ke Staf TU.');
    }

    // 4. Halaman Pengembalian khusus Laptop Stand By (akun pribadi: pengembalian ada di halaman akun)
    public function returnIndex()
    {
        $user = Auth::user();

        if (!$user->isStandby()) {
            return redirect()->route('user.dashboard');
        }

        $borrowHistory = $this->historyFor($user);

        return view('user.pengembalian', compact('borrowHistory'));
    }
}
