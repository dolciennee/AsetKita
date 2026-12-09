{{-- Header peminjam. $active: 'peminjaman' | 'pengembalian' | 'akun' --}}
@php
  $authUser = auth()->user();
  $standbyMode = $authUser->isStandby();
  $tabs = $standbyMode
    ? [
        ['peminjaman',   'user.dashboard',     'fa-file-invoice', 'Peminjaman'],
        ['pengembalian', 'user.return.index',  'fa-rotate-left',  'Pengembalian'],
      ]
    : [
        ['akun',       'user.dashboard', 'fa-user',         'Akun & Riwayat'],
        ['peminjaman', 'user.borrow',    'fa-file-invoice', 'Ajukan Peminjaman'],
      ];
  $typeLabel = ['siswa' => 'Siswa', 'guru' => 'Guru', 'staf' => 'Staf'][$authUser->user_type] ?? ucfirst($authUser->user_type);
@endphp
<header class="bg-white border-b border-gold-100 sticky top-0 z-30 shadow-sm">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 min-h-16 py-2 flex items-center justify-between gap-3 flex-wrap">
    <div class="flex items-center gap-3">
      <span class="bg-gradient-to-br from-gold-400 to-gold-700 text-white font-black px-3 py-1.5 rounded-xl text-lg shadow-sm">A</span>
      <div>
        <h1 class="font-bold text-gray-800 text-lg leading-tight">AsetKita</h1>
        <p class="hidden md:block text-xs text-gray-400">Peminjaman & Permintaan Barang Inventaris.</p>
      </div>
    </div>

    <!-- TAB NAVIGASI -->
    <nav class="flex items-center gap-1 bg-slate-100 p-1 rounded-xl order-last sm:order-none w-full sm:w-auto justify-center">
      @foreach($tabs as [$key, $routeName, $icon, $label])
        <a href="{{ route($routeName) }}"
           class="px-3 sm:px-4 py-1.5 rounded-lg text-xs font-bold {{ $active === $key ? 'bg-white text-gold-600 shadow-sm' : 'text-gray-500 hover:text-gray-700' }}">
          <i class="fa-solid {{ $icon }} mr-1"></i> {{ $label }}
        </a>
      @endforeach
    </nav>

    <div class="flex items-center gap-3">
      @if($standbyMode)
        <span class="hidden sm:inline-flex items-center gap-1.5 text-[11px] font-bold px-2.5 py-1 rounded-lg bg-blue-50 text-blue-600 border border-blue-100">
          <i class="fa-solid fa-laptop"></i> Laptop Stand By
        </span>
      @else
        <div class="hidden sm:flex items-center gap-2">
          <span class="w-8 h-8 rounded-full bg-gold-100 text-gold-700 font-bold text-sm flex items-center justify-center">{{ strtoupper(substr($authUser->name, 0, 1)) }}</span>
          <div class="leading-tight">
            <p class="text-xs font-bold text-gray-800">{{ $authUser->name }}</p>
            <p class="text-[10px] text-gray-400">{{ $typeLabel }}@if($authUser->unit) · {{ $authUser->unit }}@endif</p>
          </div>
        </div>
      @endif

      <form method="POST" action="{{ route('logout') }}" class="inline">
        @csrf
        <button type="submit" class="text-xs bg-red-50 hover:bg-red-100 text-red-600 font-bold px-3 py-1.5 rounded-xl border border-red-200 transition flex items-center gap-1.5">
          <i class="fa-solid fa-right-from-bracket"></i> Keluar
        </button>
      </form>
    </div>
  </div>
  <div class="h-1 bg-gradient-to-r from-gold-300 via-gold-500 to-gold-800"></div>
</header>
