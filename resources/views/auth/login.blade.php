<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - AsetKita (Sistem Inventaris Sekolah)</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; }
    </style>
</head>

 <script>
    function togglePassword() {
        const passwordInput = document.getElementById('password');
        const eyeOpen = document.getElementById('eye-open');
        const eyeClosed = document.getElementById('eye-closed');

        if (passwordInput.type === 'password') {
            // Ubah tipe jadi text (password kelihatan)
            passwordInput.type = 'text';
            
            // Tampilkan ikon mata kebuka, sembunyikan mata tertutup
            eyeOpen.classList.remove('hidden');
            eyeClosed.classList.add('hidden');
        } else {
            // Kembalikan tipe jadi password (tersembunyi)
            passwordInput.type = 'password';
            
            // Tampilkan ikon mata tertutup, sembunyikan mata kebuka
            eyeOpen.classList.add('hidden');
            eyeClosed.classList.remove('hidden');
        }
    }
</script>

<body class="bg-slate-50 min-h-screen flex items-center justify-center p-4">

    <div class="w-full max-w-md bg-white rounded-2xl shadow-xl border border-slate-100 overflow-hidden">
        
        <!-- Header Brand -->
        <div class="bg-gradient-to-r from-gold-400 to-gold-700 p-8 text-white text-center">
            <div class="inline-flex items-center justify-center w-12 h-12 bg-white/20 rounded-xl mb-3 backdrop-blur-sm">
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                </svg>
            </div>
            <h1 class="text-2xl font-bold tracking-tight">AsetKita</h1>
            <p class="text-gold-100 text-xs mt-1">Sistem Peminjaman Inventaris Sekolah</p>
        </div>

        <div class="p-8">
            
            <!-- Alert Pesan Sukses Logout -->
            @if(session('success'))
                <div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs rounded-xl flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            <!-- Alert Pesan Error Login -->
            @if($errors->any())
                <div class="mb-4 p-3 bg-rose-50 border border-rose-200 text-rose-700 text-xs rounded-xl">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('login.post') }}" method="POST" class="space-y-5"
                onsubmit="const btn = this.querySelector('button[type=submit]'); if (btn.disabled) return false; btn.disabled = true; btn.textContent = 'Memproses...';">
                @csrf

                <!-- Input Email -->
                <div>
                    <label for="email" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-2">Email Sekolah</label>
                    <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus
                        placeholder="contoh: siswa.peminjam@asetkita.sch.id"
                        class="w-full px-4 py-3 text-sm rounded-xl border border-slate-200 focus:outline-none focus:border-gold-400 focus:ring-2 focus:ring-gold-100 transition duration-200">
                </div>

               <!-- Input Password dengan Toggle Mata -->
<div>
    <label for="password" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-2">Password</label>
    
    <!-- Pembungkus relatif HARUS membungkus input & button bersamaan -->
    <div class="relative w-full">
        <input type="password" name="password" id="password" required
            placeholder="••••••••"
            class="w-full px-4 py-3 pr-11 text-sm rounded-xl border border-slate-200 focus:outline-none focus:border-gold-400 focus:ring-2 focus:ring-gold-100 transition duration-200">
        
        <button type="button" onclick="togglePassword()" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-gold-500 focus:outline-none">
            <!-- Ikon Mata Terbuka -->
            <svg id="eye-open" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5 hidden">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>

            <!-- Ikon Mata Tertutup (Default) -->
            <svg id="eye-closed" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
            </svg>
        </button>
    </div>
</div>

                <!-- Remember Me & Submit -->
                <div class="flex items-center justify-between text-xs text-slate-600">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-gold-500 focus:ring-gold-400">
                        <span>Ingat saya</span>
                    </label>
                </div>

                <button type="submit"
                    class="w-full py-3.5 px-4 bg-gradient-to-r from-gold-400 to-gold-700 hover:from-gold-500 hover:to-gold-800 text-white text-sm font-semibold rounded-xl shadow-lg shadow-gold-300/40 hover:shadow-gold-400/50 transition duration-200 active:scale-[0.99]">
                    Masuk ke Akun
                </button>
            </form>

            <!-- Link Pendaftaran Mandiri -->
<div class="mt-4 text-center text-xs text-slate-500">
    Belum punya akun? 
    <a href="{{ route('register') }}" class="font-bold text-gold-500 hover:underline">Daftar Akun Baru</a>
</div>

        </div>
    </div>

</body>
</html>