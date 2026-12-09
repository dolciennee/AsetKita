<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $isProduction = app()->environment('production');
        $generatedAccounts = [];

        // Helper: buat password acak yang unik untuk setiap akun (tidak ada password hardcoded di repo)
        $createAccount = function (array $attributes) use (&$generatedAccounts): User {
            $plainPassword = Str::password(14, letters: true, numbers: true, symbols: false);

            $user = User::create($attributes + [
                'password' => Hash::make($plainPassword),
            ]);

            $generatedAccounts[] = [
                $user->role,
                $user->name,
                $user->email,
                $plainPassword,
            ];

            return $user;
        };

        // 1. BUAT AKUN AWAL UNTUK MASING-MASING ROLE

        // Akun Staf Tata Usaha (TU) - Admin Operasional
        $createAccount([
            'name' => 'Admin TU',
            'email' => 'admin.tu@asetkita.sch.id',
            'identity_number' => '198601012011011001',
            'role' => 'tu',
            'user_type' => 'staf',
            'unit' => 'Tata Usaha',
            'phone_number' => '081234567890',
        ]);

        // Akun Sarana & Prasarana (Sarpras) - Pengawas
        $createAccount([
            'name' => 'Koordinator Sarpras',
            'email' => 'sarpras.aset@asetkita.sch.id',
            'identity_number' => '197905122006012002',
            'role' => 'sarpras',
            'user_type' => 'guru',
            'unit' => 'Sarana & Prasarana',
            'phone_number' => '081298765432',
        ]);

        // Akun Laptop Stand By (laptop bersama: langsung ke formulir, nama peminjam diisi manual)
        $createAccount([
            'name' => 'Laptop Stand By TU',
            'email' => 'kiosk.standby@asetkita.sch.id',
            'role' => 'standby',
            'user_type' => 'staf',
            'unit' => 'Ruang TU',
        ]);

        if (! $isProduction) {
            // Akun Warga Sekolah (identitas otomatis dari akun saat pinjam/kembalikan)
            $createAccount([
                'name' => 'Siswa Peminjam',
                'email' => 'siswa.peminjam@asetkita.sch.id',
                'identity_number' => '232410001',
                'role' => 'peminjam',
                'user_type' => 'siswa',
                'unit' => 'XI RPL 1',
                'phone_number' => '085712345678',
            ]);

            $createAccount([
                'name' => 'Guru Peminjam',
                'email' => 'guru.peminjam@asetkita.sch.id',
                'identity_number' => '198008172007041002',
                'role' => 'peminjam',
                'user_type' => 'guru',
                'unit' => 'Guru Informatika',
            ]);
        }

        // 2. BUAT KATEGORI ASET SEKOLAH
        $catAudio = Category::create(['name' => 'Audio & Visual', 'slug' => Str::slug('Audio & Visual')]);
        $catElektronik = Category::create(['name' => 'Elektronik & Komputer', 'slug' => Str::slug('Elektronik & Komputer')]);
        $catOlahraga = Category::create(['name' => 'Peralatan Olahraga', 'slug' => Str::slug('Peralatan Olahraga')]);
        $catAcara = Category::create(['name' => 'Perlengkapan Acara', 'slug' => Str::slug('Perlengkapan Acara')]);

        // 3. BUAT CONTOH DUMMY ASET INVENTARIS SEKOLAH
        Asset::create([
            'category_id' => $catAudio->id,
            'asset_code' => 'AST-PRJ-001',
            'name' => 'Proyektor EPSON EB-X400',
            'brand' => 'Epson',
            'total_quantity' => 5,
            'available_quantity' => 5,
            'storage_location' => 'Ruang TU - Lemari A',
            'condition' => 'baik',
        ]);

        Asset::create([
            'category_id' => $catAudio->id,
            'asset_code' => 'AST-SPK-001',
            'name' => 'Speaker Portable Baretone 15 Inch',
            'brand' => 'Baretone',
            'total_quantity' => 2,
            'available_quantity' => 2,
            'storage_location' => 'Gudang Sarpras',
            'condition' => 'baik',
        ]);

        Asset::create([
            'category_id' => $catElektronik->id,
            'asset_code' => 'AST-CAM-001',
            'name' => 'Kamera DSLR Canon EOS 1500D',
            'brand' => 'Canon',
            'total_quantity' => 3,
            'available_quantity' => 3,
            'storage_location' => 'Ruang Multimedia',
            'condition' => 'baik',
        ]);

        Asset::create([
            'category_id' => $catAcara->id,
            'asset_code' => 'AST-KBL-001',
            'name' => 'Kabel Roll Listrik 20 Meter',
            'brand' => 'Krisbow',
            'total_quantity' => 10,
            'available_quantity' => 10,
            'storage_location' => 'Gudang Sarpras',
            'condition' => 'baik',
        ]);

        if ($this->command) {
            $this->command->warn('Akun awal berhasil dibuat dengan password acak (simpan sekarang, hanya tampil sekali):');
            $this->command->table(['Role', 'Nama', 'Email', 'Password'], $generatedAccounts);
            if ($isProduction) {
                $this->command->warn('Segera login & ganti password, lalu hapus/ubah data contoh jika tidak dipakai.');
            }
        }
    }
}
