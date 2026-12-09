<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    // Tampilkan Form Login
    public function showLogin()
    {
        return view('auth.login');
    }

    // Tampilkan Form Register
    public function showRegister()
    {
        return view('auth.register');
    }

    // Proses Register Mandiri (Pendaftaran Siswa/Guru/Staf)
    // Saat daftar WAJIB mengisi email + NIS/NIP/NIK. Untuk login cukup email + password.
    public function register(Request $request)
    {
        $registerCode = config('asetkita.register_code');

        // Email disimpan huruf kecil supaya login tidak sensitif huruf besar/kecil
        $request->merge([
            'email'           => Str::lower(trim((string) $request->email)),
            'identity_number' => trim((string) $request->identity_number),
        ]);

        $rules = [
            'name'            => 'required|string|max:255',
            'email'           => 'required|string|email|max:255|unique:users,email',
            'identity_number' => ['required', 'string', 'max:50', 'regex:/^[0-9A-Za-z.\-\/]{4,50}$/', 'unique:users,identity_number'],
            'user_type'       => 'required|in:siswa,guru,staf',
            'unit'            => 'required|string|max:255',
            'password'        => 'required|string|min:8|confirmed',
        ];
        if ($registerCode) {
            $rules['register_code'] = 'required|string';
        }

        $request->validate($rules, [
            'email.unique'             => 'Email ini sudah terdaftar. Silakan login.',
            'identity_number.required' => 'NIS / NIP / NIK wajib diisi.',
            'identity_number.regex'    => 'NIS / NIP / NIK tidak valid (minimal 4 karakter, tanpa spasi).',
            'identity_number.unique'   => 'NIS / NIP / NIK sudah terdaftar di sistem.',
            'register_code.required'   => 'Kode pendaftaran wajib diisi (minta ke Staf TU).',
        ]);

        // Kode pendaftaran dari TU supaya orang luar sekolah tidak bisa membuat akun
        if ($registerCode && ! hash_equals((string) $registerCode, (string) $request->register_code)) {
            return back()
                ->withErrors(['register_code' => 'Kode pendaftaran salah.'])
                ->onlyInput('name', 'email', 'identity_number', 'user_type', 'unit');
        }

        $user = User::create([
            'name'            => $request->name,
            'email'           => $request->email,
            'identity_number' => $request->identity_number,
            'user_type'       => $request->user_type,
            'unit'            => $request->unit,
            'role'            => 'peminjam', // Default pendaftar mandiri adalah Peminjam (konsisten dengan seeder & UserController)
            'password'        => Hash::make($request->password),
        ]);

        // Otomatis login setelah berhasil register
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('user.dashboard')->with('success', 'Akun berhasil dibuat! Selamat datang di AsetKita.');
    }

    // Proses Login — cukup email + password (dibatasi 5 percobaan gagal per menit per email + IP)
    public function login(Request $request)
    {
        $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email'    => 'Format email tidak valid.',
        ]);

        $email = Str::lower(trim((string) $request->input('email')));
        $throttleKey = $email . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors([
                'email' => "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik.",
            ])->onlyInput('email');
        }

        $credentials = [
            'email'    => $email,
            'password' => $request->input('password'),
        ];

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            // Petugas (TU, Sarpras, Staf, Admin) -> dashboard admin
            if (Auth::user()->isStaff()) {
                return redirect()->intended(route('admin.dashboard'));
            }

            // Selain itu: akun Laptop Stand By -> formulir langsung, akun warga sekolah -> halaman akun & riwayat
            // (dibedakan di BorrowController@index)
            return redirect()->intended(route('user.dashboard'));
        }

        RateLimiter::hit($throttleKey, 60);

        return back()->withErrors([
            'email' => 'Email atau password yang Anda masukkan salah.',
        ])->onlyInput('email');
    }

    // Proses Logout
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')->with('success', 'Anda telah berhasil keluar.');
    }
}
