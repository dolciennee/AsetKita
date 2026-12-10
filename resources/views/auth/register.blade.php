<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - AsetKita</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style> body { font-family: 'Poppins', sans-serif; } </style>
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center p-4">

    <div class="w-full max-w-md bg-white rounded-2xl shadow-xl border border-slate-100 overflow-hidden">
        
        <!-- Header -->
        <div class="bg-gradient-to-r from-gold-400 to-gold-700 p-6 text-white text-center">
            <h1 class="text-xl font-bold tracking-tight">Buat Akun Baru</h1>
            <p class="text-gold-100 text-xs mt-1">Daftar untuk meminjam barang & sarpras sekolah</p>
        </div>

        <div class="p-6">

            <!-- Alert Errors -->
            @if($errors->any())
                <div class="mb-4 p-3 bg-rose-50 border border-rose-200 text-rose-700 text-xs rounded-xl">
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('register.post') }}" method="POST" class="space-y-4"
                onsubmit="const btn = this.querySelector('button[type=submit]'); if (btn.disabled) return false; btn.disabled = true; btn.textContent = 'Memproses...';">
                @csrf

                <!-- Nama Lengkap -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Nama Lengkap</label>
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Ahmad Rizki"
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-gold-400 focus:ring-2 focus:ring-gold-100 transition">
                </div>

                <!-- Email -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Email Sekolah</label>
                    <input type="email" name="email" value="{{ old('email') }}" required placeholder="contoh: rizki@sekolah.sch.id"
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-gold-400 focus:ring-2 focus:ring-gold-100 transition">
                </div>

                <!-- Tipe Pengguna -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Status Pengguna</label>
                    <select name="user_type" id="user-type" required class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-gold-400 bg-white">
                        <option value="siswa" {{ old('user_type') === 'siswa' ? 'selected' : '' }}>Siswa</option>
                        <option value="guru" {{ old('user_type') === 'guru' ? 'selected' : '' }}>Guru / Pengajar</option>
                        <option value="staf" {{ old('user_type') === 'staf' ? 'selected' : '' }}>Staf / Karyawan</option>
                    </select>
                </div>

                <!-- NIS / NIP / NIK (wajib saat daftar, tidak dipakai untuk login) -->
                <div>
                    <label id="identity-label" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">NIS</label>
                    <input type="text" name="identity_number" id="identity-input" value="{{ old('identity_number') }}" required maxlength="50" autocomplete="off" placeholder="Nomor Induk Siswa"
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-gold-400 focus:ring-2 focus:ring-gold-100 transition">
                    <p class="text-[10px] text-slate-400 mt-1">Hanya untuk data peminjam. Untuk masuk nanti cukup pakai email dan password.</p>
                </div>

                <!-- Kelas / Unit -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Kelas / Unit</label>
                    <input type="text" name="unit" value="{{ old('unit') }}" required placeholder="Contoh: XI RPL 1 / Guru Informatika / Tata Usaha"
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-gold-400 focus:ring-2 focus:ring-gold-100 transition">
                    <p class="text-[10px] text-slate-400 mt-1">Dipakai otomatis saat kamu meminjam barang, jadi tidak perlu isi lagi.</p>
                </div>

                @if(config('asetkita.register_code'))
                <!-- Kode Pendaftaran -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Kode Pendaftaran</label>
                    <input type="text" name="register_code" required autocomplete="off" placeholder="Minta kode ke Staf TU"
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-gold-400 focus:ring-2 focus:ring-gold-100 transition">
                </div>
                @endif

                <!-- Password -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Password</label>
                    <input type="password" name="password" required placeholder="Minimal 8 karakter"
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-gold-400 focus:ring-2 focus:ring-gold-100 transition">
                </div>

                <!-- Konfirmasi Password -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Konfirmasi Password</label>
                    <input type="password" name="password_confirmation" required placeholder="Ulangi password"
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-gold-400 focus:ring-2 focus:ring-gold-100 transition">
                </div>

                <!-- Button Submit -->
                <button type="submit" class="w-full py-3 bg-gradient-to-r from-gold-400 to-gold-700 hover:from-gold-500 hover:to-gold-800 text-white font-semibold rounded-xl text-xs shadow-md transition mt-2">
                    Daftar Sekarang
                </button>
            </form>

            <div class="mt-6 text-center text-xs text-slate-500">
                Sudah punya akun? 
                <a href="{{ route('login') }}" class="font-bold text-gold-500 hover:underline">Masuk di sini</a>
            </div>

        </div>
    </div>

    <script>
        // Label & placeholder mengikuti status: siswa = NIS, guru = NIP, staf = NIK
        (function () {
            var type = document.getElementById('user-type');
            var label = document.getElementById('identity-label');
            var input = document.getElementById('identity-input');
            var map = {
                siswa: ['NIS', 'Nomor Induk Siswa'],
                guru:  ['NIP', 'Nomor Induk Pegawai'],
                staf:  ['NIK', 'Nomor Induk Kependudukan']
            };
            function update() {
                var m = map[type.value] || map.siswa;
                label.textContent = m[0];
                input.placeholder = m[1];
            }
            type.addEventListener('change', update);
            update();
        })();
    </script>

</body>
</html>