<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserController extends Controller
{
    public function index()
    {
        $users = User::latest()->get();
        return view('admin.users.index', compact('users'));
    }

    // Buat akun manual oleh TU.
    // "Hak Akses" sekaligus menentukan status: siswa / guru / staf = akun warga sekolah (peminjam).
    public function store(Request $request)
    {
        $request->merge([
            'email' => Str::lower(trim((string) $request->email)),
        ]);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'role' => 'required|in:siswa,guru,staf,standby,tu,sarpras',
            'unit' => 'nullable|string|max:255',
            'password' => 'required|string|min:8',
        ]);

        $isWarga = in_array($request->role, ['siswa', 'guru', 'staf'], true);

        User::create([
            'name' => $request->name,
            'email' => $request->email,
            'role' => $isWarga ? 'peminjam' : $request->role,
            'user_type' => $isWarga ? $request->role : 'staf',
            'unit' => $request->unit,
            'password' => Hash::make($request->password),
        ]);

        return redirect()->back()->with('success', 'Akun pengguna berhasil ditambahkan!');
    }

    // Ubah akun oleh TU.
    // Status akun warga sekolah (siswa/guru/staf) ditentukan saat daftar dan TIDAK bisa diubah di sini.
    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $isWarga = $user->isBorrower();

        $request->merge([
            'email' => Str::lower(trim((string) $request->email)),
        ]);

        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,'.$id,
            'unit' => 'nullable|string|max:255',
            'password' => 'nullable|string|min:8',
        ];
        if (!$isWarga) {
            $rules['role'] = 'required|in:standby,tu,sarpras';
        }
        $request->validate($rules);

        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'unit' => $request->unit,
        ];
        if (!$isWarga) {
            $data['role'] = $request->role;
        }

        // Hanya update password jika diisi oleh Admin
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        return redirect()->back()->with('success', 'Data akun berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);
        
        if ($user->id === auth()->id()) {
            return redirect()->back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri!');
        }

        // Jangan hapus akun yang masih punya pengajuan berjalan (stok & riwayat bisa kacau)
        $hasActive = $user->borrowRequests()
            ->whereIn('status', ['pending', 'approved', 'borrowed', 'returning', 'overdue'])
            ->exists();

        if ($hasActive) {
            return redirect()->back()->with('error', 'Akun ini masih punya pengajuan yang belum selesai. Selesaikan atau tolak dulu sebelum menghapus.');
        }

        // Soft delete: riwayat peminjaman tetap tersimpan. Email dan NIS/NIP/NIK dilepas supaya bisa dipakai mendaftar lagi.
        $user->email = $user->id . '.deleted.' . $user->email;
        if ($user->identity_number) {
            $user->identity_number = substr($user->id . '~' . $user->identity_number, 0, 50);
        }
        $user->save();
        $user->delete();

        return redirect()->back()->with('success', 'Akun pengguna berhasil dihapus!');
    }
}