<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\BorrowRequest;
use App\Models\BorrowRequestDetail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Support\SimpleXlsx;
use Carbon\Carbon;

class AdminController extends Controller
{
    public function index()
    {
        // 1. Ambil data statistik untuk card ringkasan
        $totalAssets = Asset::sum('total_quantity') ?? 0;

        // Unit yang sedang di tangan peminjam (sudah diserahkan, belum dikonfirmasi kembali). Barang habis pakai tidak dihitung.
        $activeBorrows = BorrowRequestDetail::where('request_type', 'peminjam')
            ->whereHas('borrowRequest', fn ($q) => $q->whereIn('status', ['borrowed', 'returning']))
            ->sum('quantity');

        $pendingVerifications = BorrowRequest::where('status', 'pending')->count() ?? 0;
        $totalUsers = User::count() ?? 0;

        // 2. Ambil data pengajuan yang butuh verifikasi (beserta nama pemohon & barang yang diajukan)
        $pendingRequests = BorrowRequest::with(['user', 'details.asset'])
                            ->where('status', 'pending')
                            ->latest()
                            ->take(10)
                            ->get();

        // 2a. Sudah disetujui, menunggu barang diserahkan ke peminjam
        $approvedRequests = BorrowRequest::with(['user', 'details.asset'])
                            ->where('status', 'approved')
                            ->oldest()
                            ->get();

        // 2a-2. Sedang dipinjam (sudah diserahkan). Yang paling mendesak (tanggal kembali terdekat / terlambat) di atas.
        $activeLoans = BorrowRequest::with(['user', 'details.asset'])
                            ->where('status', 'borrowed')
                            ->orderByRaw('end_date IS NULL, end_date ASC')
                            ->get();
        $overdueCount = $activeLoans->filter(fn ($r) => $r->is_overdue)->count();

        // 2b. Ambil data pengembalian yang perlu dikonfirmasi TU
        $returningRequests = BorrowRequest::with(['user', 'details.asset'])
                            ->where('status', 'returning')
                            ->latest()
                            ->get();

        // 2c. Riwayat pengajuan yang sudah diproses (buat lihat siapa operator yang memutuskan)
        $recentProcessed = BorrowRequest::with(['user', 'details.asset', 'approver'])
                            ->whereIn('status', ['approved', 'borrowed', 'returning', 'completed', 'rejected'])
                            ->whereNotNull('approved_by')
                            ->latest()
                            ->take(5)
                            ->get();

        // 3. Ambil seluruh stok barang
        $assets = Asset::all();

        // 4. Data grafik: jumlah pengajuan 7 hari terakhir (data asli, bukan angka contoh)
        $chartLabels = [];
        $chartData = [];
        $counts = BorrowRequest::where('created_at', '>=', now()->subDays(6)->startOfDay())
                    ->get(['created_at'])
                    ->groupBy(fn ($r) => $r->created_at->format('Y-m-d'))
                    ->map->count();
        for ($i = 6; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $chartLabels[] = $day->format('d/m');
            $chartData[] = $counts->get($day->format('Y-m-d'), 0);
        }

        // 5. Kirim data ke view admin/dashboard.blade.php
        return view('admin.dashboard', compact(
            'totalAssets',
            'activeBorrows',
            'pendingVerifications',
            'totalUsers',
            'pendingRequests',
            'approvedRequests',
            'activeLoans',
            'overdueCount',
            'returningRequests',
            'recentProcessed',
            'assets',
            'chartLabels',
            'chartData'
        ));
    }

    // Method untuk Menyetujui Pengajuan (ACC)
    // Semua pengecekan (status, stok) dilakukan di dalam transaksi dengan row lock
    // supaya klik ganda / dua petugas sekaligus tidak memotong stok dua kali.
    public function approve($id)
    {
        try {
            DB::transaction(function () use ($id) {
                $borrowRequest = BorrowRequest::with('details')->lockForUpdate()->findOrFail($id);

                if ($borrowRequest->status !== 'pending') {
                    throw new \DomainException('Pengajuan ini sudah diproses sebelumnya.');
                }

                foreach ($borrowRequest->details as $detail) {
                    $asset = Asset::lockForUpdate()->find($detail->asset_id);

                    if (! $asset) {
                        throw new \DomainException('Salah satu barang pada pengajuan ini sudah tidak ada di inventaris.');
                    }
                    if ($asset->available_quantity < $detail->quantity) {
                        throw new \DomainException("Stok '{$asset->name}' tidak mencukupi (tersedia {$asset->available_quantity}, diminta {$detail->quantity}).");
                    }

                    $asset->decrement('available_quantity', $detail->quantity);

                    // Barang habis pakai tidak kembali -> total unit ikut berkurang
                    if ($detail->request_type === 'permintaan') {
                        $asset->decrement('total_quantity', $detail->quantity);
                    }
                }

                // Update status pengajuan jadi approved + catat siapa operator yang menyetujui
                $borrowRequest->update([
                    'status' => 'approved',
                    'approved_by' => Auth::id(),
                ]);
            });
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Terjadi kesalahan saat menyetujui pengajuan.');
        }

        return back()->with('success', 'Pengajuan berhasil disetujui!');
    }

    // Method untuk Menolak Pengajuan (hanya pengajuan yang masih menunggu verifikasi)
    public function reject($id)
    {
        $borrowRequest = BorrowRequest::findOrFail($id);

        if ($borrowRequest->status !== 'pending') {
            return back()->with('error', 'Hanya pengajuan yang menunggu verifikasi yang bisa ditolak.');
        }

        $borrowRequest->update([
            'status' => 'rejected',
            'approved_by' => Auth::id(), // dipakai juga sebagai "diproses oleh" untuk penolakan
        ]);

        return back()->with('success', 'Pengajuan berhasil ditolak.');
    }

    // Barang fisik sudah diserahkan ke peminjam (approved -> borrowed)
    public function handover($id)
    {
        try {
            DB::transaction(function () use ($id) {
                $borrowRequest = BorrowRequest::with('details')->lockForUpdate()->findOrFail($id);

                if ($borrowRequest->status !== 'approved') {
                    throw new \DomainException('Hanya pengajuan yang sudah disetujui yang bisa diserahkan.');
                }

                // Tiket yang isinya hanya barang habis pakai tidak perlu dikembalikan -> langsung selesai
                $onlyConsumable = $borrowRequest->details->every(fn ($d) => $d->request_type === 'permintaan');

                $borrowRequest->update($onlyConsumable
                    ? ['status' => 'completed', 'handed_over_at' => now(), 'actual_return_date' => now()]
                    : ['status' => 'borrowed', 'handed_over_at' => now()]
                );
            });
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Terjadi kesalahan saat mencatat serah terima.');
        }

        return back()->with('success', 'Serah terima barang dicatat.');
    }

    // Batalkan pengajuan yang sudah disetujui tapi barangnya tidak diambil: stok dikembalikan
    public function cancel($id)
    {
        try {
            DB::transaction(function () use ($id) {
                $borrowRequest = BorrowRequest::with('details')->lockForUpdate()->findOrFail($id);

                if ($borrowRequest->status !== 'approved') {
                    throw new \DomainException('Hanya pengajuan yang sudah disetujui dan belum diambil yang bisa dibatalkan.');
                }

                foreach ($borrowRequest->details as $detail) {
                    $asset = Asset::withTrashed()->lockForUpdate()->find($detail->asset_id);
                    if (! $asset) continue;

                    $asset->increment('available_quantity', $detail->quantity);
                    if ($detail->request_type === 'permintaan') {
                        $asset->increment('total_quantity', $detail->quantity);
                    }
                }

                $borrowRequest->update([
                    'status' => 'rejected',
                    'rejection_reason' => 'Dibatalkan petugas (barang tidak diambil)',
                    'approved_by' => Auth::id(),
                ]);
            });
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Terjadi kesalahan saat membatalkan pengajuan.');
        }

        return back()->with('success', 'Pengajuan dibatalkan dan stok dikembalikan.');
    }

    // Pengembalian ditolak (mis. barang fisik belum ada / form diisi orang yang salah): kembali ke status dipinjam
    public function rejectReturn($id)
    {
        try {
            DB::transaction(function () use ($id) {
                $borrowRequest = BorrowRequest::with('details')->lockForUpdate()->findOrFail($id);

                if ($borrowRequest->status !== 'returning') {
                    throw new \DomainException('Pengajuan ini tidak sedang menunggu konfirmasi pengembalian.');
                }

                foreach ($borrowRequest->details as $detail) {
                    $detail->update(['return_condition' => null, 'notes' => null]);
                }
                $borrowRequest->update(['status' => 'borrowed']);
            });
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Terjadi kesalahan saat membatalkan form pengembalian.');
        }

        return back()->with('success', 'Form pengembalian dibatalkan. Peminjaman kembali berstatus "Sedang Dipinjam".');
    }

    // Method untuk Konfirmasi Barang Fisik Sudah Diterima Kembali oleh TU
    public function returnAsset($id)
    {
        try {
            DB::transaction(function () use ($id) {
                $borrowRequest = BorrowRequest::with('details')->lockForUpdate()->findOrFail($id);

                if ($borrowRequest->status !== 'returning') {
                    throw new \DomainException('Pengajuan ini belum diajukan pengembalian oleh peminjam.');
                }

                foreach ($borrowRequest->details as $detail) {
                    // Barang habis pakai sudah terpakai: tidak ada stok yang dikembalikan
                    if ($detail->request_type === 'permintaan') {
                        continue;
                    }

                    $asset = Asset::withTrashed()->lockForUpdate()->find($detail->asset_id);
                    if (! $asset) continue;

                    // Hilang / rusak berat: unit dikeluarkan dari stok (total berkurang).
                    // Kalau sudah diperbaiki, tambahkan lagi lewat Kelola Aset.
                    if (in_array($detail->return_condition, ['hilang', 'rusak_berat'], true)) {
                        $asset->decrement('total_quantity', $detail->quantity);
                    } else {
                        $asset->increment('available_quantity', $detail->quantity);
                    }
                }

                $borrowRequest->update([
                    'status' => 'completed',
                    'actual_return_date' => now(),
                ]);
            });
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Terjadi kesalahan saat memproses konfirmasi pengembalian.');
        }

        return back()->with('success', 'Pengembalian barang telah dikonfirmasi & stok berhasil diperbarui.');
    }

    // --- Tambahkan method ini di AdminController.php ---
    // Urutan aset di laporan: dikelompokkan per kategori (A-Z), lalu nama barang A-Z di dalam tiap kategori
    private function sortedAssets()
    {
        return Asset::with('category')->get()
            ->sort(function ($a, $b) {
                return strnatcasecmp($a->category->name ?? '~', $b->category->name ?? '~')
                    ?: strnatcasecmp($a->name, $b->name);
            })
            ->values();
    }

    public function printReport()
    {
        $assets = $this->sortedAssets();
        $borrowRequests = BorrowRequest::latest()->get();

        return view('admin.reports.print', compact('assets', 'borrowRequests'));
    }

    // Export laporan ke Excel (.xlsx): sheet 1 = inventaris (sama seperti laporan cetak), sheet 2 = rekap peminjaman
    public function exportReport()
    {
        abort_unless(Auth::user()->isStaff(), 403);

        $assets = $this->sortedAssets();
        $borrowRequests = BorrowRequest::with(['user', 'details.asset'])->latest()->get();

        $printedAt = Carbon::now()->format('d-m-Y H:i');
        $printedBy = Auth::user()->name ?? 'Petugas TU';

        // ---- Sheet 1: Inventaris
        $inventaris = [
            ['ASETKITA - Daftar Inventaris Aset Barang'],
            ["Tanggal export: {$printedAt} | Diexport oleh: {$printedBy}"],
            [],
            ['No', 'Kode Aset', 'Nama Barang', 'Kategori', 'Merek', 'Stok Tersedia', 'Total Unit', 'Lokasi', 'Kondisi'],
        ];
        foreach ($assets as $i => $a) {
            $inventaris[] = [
                $i + 1,
                $a->asset_code,
                $a->name,
                $a->category->name ?? '-',
                $a->brand ?? '-',
                (int) $a->available_quantity,
                (int) $a->total_quantity,
                $a->storage_location ?? '-',
                $a->condition ? ucfirst(str_replace('_', ' ', $a->condition)) : '-',
            ];
        }

        // ---- Sheet 2: Rekap Peminjaman
        $statusLabel = [
            'pending'   => 'Menunggu Verifikasi',
            'approved'  => 'Disetujui (belum diambil)',
            'borrowed'  => 'Sedang Dipinjam',
            'returning' => 'Menunggu Konfirmasi Pengembalian',
            'completed' => 'Selesai Dikembalikan',
            'rejected'  => 'Ditolak',
            'overdue'   => 'Terlambat',
        ];
        $fmt = fn ($d) => $d ? Carbon::parse($d)->format('d-m-Y') : '-';

        $rekap = [
            ['ASETKITA - Rekapitulasi Peminjaman Barang'],
            ["Tanggal export: {$printedAt} | Diexport oleh: {$printedBy}"],
            [],
            ['No', 'Kode Tiket', 'Peminjam', 'NIS/NIP', 'Status Peminjam', 'Kelas / Unit', 'Sumber', 'Barang', 'Keperluan', 'Tgl Pinjam', 'Estimasi Kembali', 'Tgl Dikembalikan', 'Status'],
        ];
        foreach ($borrowRequests as $i => $r) {
            $barang = $r->details->map(fn ($d) => ($d->asset->name ?? 'Barang') . ' x' . $d->quantity . ($d->request_type === 'permintaan' ? ' (habis pakai)' : ''))->implode('; ');
            $rekap[] = [
                $i + 1,
                $r->ticket_number,
                $r->borrower_name ?? $r->user->name ?? '-',
                $r->borrower_identity ?: ($r->user->identity_number ?? '-'),
                $r->borrower_status ? ucfirst($r->borrower_status) : '-',
                $r->borrower_unit ?? '-',
                ($r->user && $r->user->isStandby()) ? 'Laptop Stand By' : 'Akun Pribadi',
                $barang,
                $r->purpose,
                $fmt($r->start_date),
                $fmt($r->end_date),
                $fmt($r->actual_return_date),
                ($statusLabel[$r->status] ?? $r->status) . ($r->is_overdue ? ' - TERLAMBAT' : ''),
            ];
        }

        return (new SimpleXlsx())
            ->addSheet('Inventaris', $inventaris, headerRow: 3, widths: [5, 16, 32, 20, 16, 14, 12, 24, 12], titleRows: [0])
            ->addSheet('Rekap Peminjaman', $rekap, headerRow: 3, widths: [5, 18, 24, 16, 14, 18, 16, 42, 32, 13, 15, 16, 30], titleRows: [0])
            ->download('Laporan-AsetKita-' . date('Ymd-His') . '.xlsx');
    }
}