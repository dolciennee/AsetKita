<!DOCTYPE html>
<html lang="id">
<head>
  @include('user.partials.head', ['title' => 'Akun Saya'])
</head>
<body class="bg-slate-50 font-sans text-gray-800">

  @include('user.partials.header', ['active' => 'akun'])

  <main class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-8">
    @include('user.partials.alerts')

    @php $typeLabel = ['siswa' => 'Siswa', 'guru' => 'Guru', 'staf' => 'Staf'][$user->user_type] ?? ucfirst($user->user_type); @endphp

    <!-- KARTU AKUN -->
    <section class="bg-white rounded-3xl border border-gold-100 shadow-sm overflow-hidden">
      <div class="h-2 bg-gradient-to-r from-gold-300 via-gold-500 to-gold-800"></div>
      <div class="p-6 flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div class="flex items-center gap-4">
          <span class="w-16 h-16 rounded-2xl bg-gradient-to-br from-gold-400 to-gold-700 text-white font-black text-2xl flex items-center justify-center shadow-sm">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
          <div>
            <p class="text-xs text-gray-400">Selamat datang,</p>
            <h2 class="text-xl font-bold text-gray-800 leading-tight">{{ $user->name }}</h2>
            <div class="flex items-center gap-2 flex-wrap mt-1.5">
              <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-gold-100 text-gold-700">{{ $typeLabel }}</span>
              @if($user->unit)
                <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-slate-100 text-gray-600">{{ $user->unit }}</span>
              @endif
              <span class="text-[11px] text-gray-400">{{ $user->email }}</span>
            </div>
          </div>
        </div>

        <a href="{{ route('user.borrow') }}" class="bg-gradient-to-r from-gold-500 to-gold-700 hover:from-gold-600 hover:to-gold-800 text-white text-sm font-bold px-5 py-3 rounded-xl transition shadow-sm flex items-center justify-center gap-2 shrink-0">
          <i class="fa-solid fa-plus"></i> Ajukan Peminjaman Baru
        </a>
      </div>

      <div class="grid grid-cols-3 divide-x divide-gray-100 border-t border-gray-100">
        <div class="p-4 text-center">
          <p class="text-2xl font-black text-blue-600">{{ $stats['active'] }}</p>
          <p class="text-[11px] text-gray-400">Sedang Dipinjam</p>
        </div>
        <div class="p-4 text-center">
          <p class="text-2xl font-black text-yellow-600">{{ $stats['pending'] }}</p>
          <p class="text-[11px] text-gray-400">Menunggu Verifikasi TU</p>
        </div>
        <div class="p-4 text-center">
          <p class="text-2xl font-black text-green-600">{{ $stats['done'] }}</p>
          <p class="text-[11px] text-gray-400">Selesai</p>
        </div>
      </div>
    </section>

    <!-- RIWAYAT + FORMULIR PENGEMBALIAN -->
    @include('user.partials.riwayat-return')
  </main>

</body>
</html>
