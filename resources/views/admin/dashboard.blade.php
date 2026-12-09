<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard Admin TU - AsetKita</title>
  @vite(['resources/css/app.css', 'resources/js/app.js'])
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-100 font-sans text-gray-800">

  <div class="flex h-screen overflow-hidden">
    
    <!-- SIDEBAR NAVIGATION -->
    <aside class="w-64 bg-white border-r border-gray-200 flex flex-col justify-between">
      <div>
        <!-- Logo -->
        <div class="h-16 flex items-center px-6 border-b border-gray-100">
          <span class="bg-gradient-to-br from-gold-400 to-gold-700 text-white font-bold px-3 py-1 rounded-lg text-lg mr-2">A</span>
          <span class="font-bold text-xl text-gray-800">AsetKita</span>
        </div>

        <!-- Menu Navigasi (Disesuaikan dengan Route Name) -->
        <nav class="p-4 space-y-1">
          <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-4 py-3 text-gold-600 bg-gold-50 rounded-xl font-medium">
            <i class="fa-solid fa-chart-pie w-5"></i> Dashboard
          </a>
          <a href="{{ route('admin.assets.index') }}" class="flex items-center gap-3 px-4 py-3 text-gray-600 hover:bg-gray-50 rounded-xl font-medium">
            <i class="fa-solid fa-boxes-stacked w-5"></i> Kelola Inventaris
          </a>
          <a href="{{ route('admin.users.index') }}" class="flex items-center gap-3 px-4 py-3 text-gray-600 hover:bg-gray-50 rounded-xl font-medium">
            <i class="fa-solid fa-users w-5"></i> Kelola Akun
          </a>
          <a href="{{ route('admin.reports.print') }}" class="flex items-center gap-3 px-4 py-3 text-gray-600 hover:bg-gray-50 rounded-xl font-medium">
            <i class="fa-solid fa-file-invoice w-5"></i> Cetak Laporan
          </a>
        </nav>
      </div>

      <!-- User Profile & Logout Form -->
      <div class="p-4 border-t border-gray-100">
        <div class="flex items-center justify-between">
          <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-full bg-gold-100 text-gold-600 flex items-center justify-center font-bold">TU</div>
            <div>
              <p class="text-sm font-semibold text-gray-800">{{ Auth::user()->name ?? 'Petugas TU' }}</p>
              <p class="text-xs text-gray-500 uppercase">{{ Auth::user()->role ?? 'Admin' }}</p>
            </div>
          </div>
          <!-- Form Logout yang memanggil route('logout') -->
          <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" title="Keluar" class="text-gray-400 hover:text-red-500 transition">
              <i class="fa-solid fa-right-from-bracket"></i>
            </button>
          </form>
        </div>
      </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="flex-1 overflow-y-auto p-8">
      
      <!-- Topbar Header -->
      <div class="relative overflow-hidden bg-gradient-to-r from-gold-600 via-gold-500 to-gold-700 rounded-2xl shadow-md px-6 py-6 mb-8">
        <i class="fa-solid fa-boxes-stacked absolute -right-4 -bottom-6 text-9xl text-white/10 rotate-[-12deg] pointer-events-none"></i>
        <i class="fa-solid fa-circle absolute right-24 top-2 text-5xl text-white/10 pointer-events-none"></i>
        <div class="relative flex justify-between items-center">
          <div>
            <h1 class="text-2xl font-bold text-white">Dashboard Petugas TU</h1>
            <p class="text-sm text-white/80">Kelola operasional, verifikasi peminjaman, dan kelola aset sekolah.</p>
          </div>
          <div class="flex gap-3">
            <a href="{{ route('admin.assets.index') }}" class="bg-white text-gold-700 hover:bg-gold-50 px-4 py-2 rounded-xl text-sm font-bold flex items-center gap-2 shadow-sm transition">
              <i class="fa-solid fa-plus"></i> Tambah Barang Baru
            </a>
            <a href="{{ route('admin.reports.print') }}" target="_blank" class="border border-white/40 hover:bg-white/10 text-white px-4 py-2 rounded-xl text-sm font-medium flex items-center gap-2 transition">
              <i class="fa-solid fa-print"></i> Cetak Laporan
            </a>
          </div>
        </div>
      </div>

      <!-- Alert Success / Error (jika ada notifikasi dari controller) -->
      @if(session('success'))
        <div class="mb-6 p-4 bg-green-50 border border-green-200 text-green-700 rounded-xl text-sm">
          {{ session('success') }}
        </div>
      @endif
      @if(session('error'))
        <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-700 rounded-xl text-sm">
          {{ session('error') }}
        </div>
      @endif

      <!-- Metric Cards -->
      <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm flex items-center justify-between">
          <div>
            <p class="text-sm text-gray-500">Total Stok Barang</p>
            <h3 class="text-2xl font-bold text-gray-800 mt-1">{{ $totalAssets ?? 0 }} Unit</h3>
          </div>
          <div class="w-12 h-12 bg-blue-50 text-blue-500 rounded-xl flex items-center justify-center text-xl">
            <i class="fa-solid fa-box"></i>
          </div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm flex items-center justify-between">
          <div>
            <p class="text-sm text-gray-500">Sedang Dipinjam</p>
            <h3 class="text-2xl font-bold text-gray-800 mt-1">{{ $activeBorrows ?? 0 }} Unit</h3>
            @if(($overdueCount ?? 0) > 0)
              <p class="text-xs font-semibold text-red-500 mt-0.5">{{ $overdueCount }} pengajuan terlambat</p>
            @endif
          </div>
          <div class="w-12 h-12 bg-amber-50 text-amber-500 rounded-xl flex items-center justify-center text-xl">
            <i class="fa-solid fa-hand-holding"></i>
          </div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm flex items-center justify-between">
          <div>
            <p class="text-sm text-gray-500">Perlu Verifikasi</p>
            <h3 class="text-2xl font-bold text-gold-600 mt-1">{{ count($pendingRequests ?? []) }} Pengajuan</h3>
          </div>
          <div class="w-12 h-12 bg-gold-50 text-gold-500 rounded-xl flex items-center justify-center text-xl">
            <i class="fa-solid fa-clock"></i>
          </div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm flex items-center justify-between">
          <div>
            <p class="text-sm text-gray-500">Total Pengguna</p>
            <h3 class="text-2xl font-bold text-gray-800 mt-1">{{ $totalUsers ?? 0 }} Akun</h3>
          </div>
          <div class="w-12 h-12 bg-purple-50 text-purple-500 rounded-xl flex items-center justify-center text-xl">
            <i class="fa-solid fa-user-group"></i>
          </div>
        </div>
      </div>

      <!-- Section Grafik + Verifikasi Peminjaman -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-8">
        
        <!-- Grafik Peminjaman Inventaris -->
        <div class="lg:col-span-2 bg-white p-6 rounded-2xl border border-gray-100 shadow-sm">
          <div class="flex justify-between items-center mb-4">
            <h2 class="text-lg font-bold text-gray-800">Pengajuan 7 Hari Terakhir</h2>
          </div>
          <div class="h-64">
            <canvas id="borrowChart"></canvas>
          </div>
        </div>

       <!-- Panel Verifikasi Pengajuan (Menghubungkan ke route approve & reject) -->
        <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm">
          <h2 class="text-lg font-bold text-gray-800 mb-4">Verifikasi Pengajuan</h2>
          <div class="space-y-4">
            @forelse($pendingRequests ?? [] as $req)
              <div class="p-3 bg-gray-50 rounded-xl">
                <div class="flex justify-between items-start gap-2">
                  <div>
                    <p class="text-sm font-semibold text-gray-800">{{ $req->borrower_name ?? $req->user->name ?? 'Peminjam' }}</p>
                    <p class="text-xs text-gray-500">{{ $req->ticket_number }}@if($req->borrower_identity || ($req->user->identity_number ?? null)) · NIS/NIP: {{ $req->borrower_identity ?: $req->user->identity_number }}@endif</p>
                    <ul class="text-xs text-gray-500 mt-1">
                      @foreach($req->details as $d)
                        <li>{{ $d->asset->name ?? 'Barang' }} × {{ $d->quantity }} unit @if($d->request_type === 'permintaan')<span class="text-[10px] text-amber-600 font-semibold">(habis pakai)</span>@endif</li>
                      @endforeach
                    </ul>
                    <p class="text-[11px] text-gray-400 mt-1">{{ $req->purpose }}</p>
                    <p class="text-[11px] text-gray-400">Pinjam {{ \Carbon\Carbon::parse($req->start_date)->format('d M Y') }}@if($req->end_date) – kembali {{ \Carbon\Carbon::parse($req->end_date)->format('d M Y') }}@endif</p>
                  </div>
                  <div class="flex gap-1 shrink-0">
                    <!-- Form Approve -->
                    <form action="{{ route('admin.approve', $req->id) }}" method="POST">
                      @csrf
                      <button type="submit" title="Setujui" class="bg-green-500 text-white w-7 h-7 rounded-lg text-xs hover:bg-green-600 transition flex items-center justify-center">
                        <i class="fa-solid fa-check"></i>
                      </button>
                    </form>
                    <!-- Form Reject -->
                    <form action="{{ route('admin.reject', $req->id) }}" method="POST">
                      @csrf
                      <button type="submit" title="Tolak" class="bg-red-500 text-white w-7 h-7 rounded-lg text-xs hover:bg-red-600 transition flex items-center justify-center">
                        <i class="fa-solid fa-xmark"></i>
                      </button>
                    </form>
                  </div>
                </div>
              </div>
            @empty
              <p class="text-sm text-gray-400 text-center py-8">Tidak ada pengajuan pending saat ini.</p>
            @endforelse
          </div>
        </div>

      </div>

        <!-- Panel Riwayat Persetujuan -->
      <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm mb-8">
        <h2 class="text-lg font-bold text-gray-800 mb-4">Riwayat Persetujuan Terbaru</h2>
        <div class="space-y-3">
          @forelse($recentProcessed ?? [] as $req)
            <div class="p-3 bg-gray-50 rounded-xl flex flex-col sm:flex-row sm:items-center justify-between gap-2">
              <div>
                <p class="text-sm font-semibold text-gray-800">{{ $req->borrower_name ?? $req->user->name ?? 'Peminjam' }} <span class="text-xs font-normal text-gray-400">({{ $req->ticket_number }})</span></p>
                <ul class="text-xs text-gray-500 mt-1">
                  @foreach($req->details as $d)
                    <li>{{ $d->asset->name ?? 'Barang' }} × {{ $d->quantity }} unit</li>
                  @endforeach
                </ul>
              </div>
              <div class="text-right shrink-0">
                @if($req->status !== 'rejected')
                  <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-green-100 text-green-700">Disetujui</span>
                @else
                  <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-red-100 text-red-700">Ditolak</span>
                @endif
                <p class="text-[11px] text-gray-400 mt-1">oleh {{ $req->approver->name ?? '-' }}</p>
              </div>
            </div>
          @empty
            <p class="text-sm text-gray-400 text-center py-6">Belum ada pengajuan yang diproses.</p>
          @endforelse
        </div>
      </div>


      <!-- Panel Siap Diserahkan (sudah disetujui, barang belum diambil) -->
      <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm mb-8">
        <h2 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
          <i class="fa-solid fa-hand-holding-hand text-gold-500"></i> Siap Diserahkan
          <span class="text-xs font-normal text-gray-400">({{ count($approvedRequests ?? []) }} menunggu diambil)</span>
        </h2>
        <div class="space-y-3">
          @forelse($approvedRequests ?? [] as $apr)
            <div class="p-4 bg-gray-50 rounded-xl border border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
              <div>
                <p class="text-sm font-semibold text-gray-800">{{ $apr->ticket_number }} — {{ $apr->borrower_name ?? $apr->user->name ?? 'Peminjam' }}</p>
                <p class="text-xs text-gray-500">{{ ucfirst($apr->borrower_status ?? '-') }} · {{ $apr->borrower_unit ?? '-' }}@if($apr->borrower_identity || ($apr->user->identity_number ?? null)) · NIS/NIP: {{ $apr->borrower_identity ?: $apr->user->identity_number }}@endif</p>
                <ul class="text-xs text-gray-500 mt-1">
                  @foreach($apr->details as $d)
                    <li>{{ $d->asset->name ?? 'Barang' }} × {{ $d->quantity }} unit @if($d->request_type === 'permintaan')<span class="text-[10px] text-amber-600 font-semibold">(habis pakai)</span>@endif</li>
                  @endforeach
                </ul>
              </div>
              <div class="flex gap-2 shrink-0">
                <form action="{{ route('admin.handover', $apr->id) }}" method="POST" onsubmit="return confirm('Barang sudah diserahkan ke peminjam?');">
                  @csrf
                  <button type="submit" class="bg-gold-600 hover:bg-gold-700 text-white text-xs font-bold px-4 py-2 rounded-xl transition flex items-center gap-1.5">
                    <i class="fa-solid fa-check"></i> Barang Diserahkan
                  </button>
                </form>
                <form action="{{ route('admin.cancel', $apr->id) }}" method="POST" onsubmit="return confirm('Batalkan pengajuan ini? Stok akan dikembalikan.');">
                  @csrf
                  <button type="submit" class="border border-red-200 text-red-500 hover:bg-red-50 text-xs font-bold px-4 py-2 rounded-xl transition">Batalkan</button>
                </form>
              </div>
            </div>
          @empty
            <p class="text-sm text-gray-400 text-center py-6">Tidak ada barang yang menunggu diserahkan.</p>
          @endforelse
        </div>
      </div>

      <!-- Panel Sedang Dipinjam (yang paling mendesak di atas) -->
      <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm mb-8">
        <h2 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
          <i class="fa-solid fa-hourglass-half text-gold-500"></i> Sedang Dipinjam
          <span class="text-xs font-normal text-gray-400">({{ count($activeLoans ?? []) }} peminjaman @if(($overdueCount ?? 0) > 0), <span class="text-red-500 font-semibold">{{ $overdueCount }} terlambat</span>@endif)</span>
        </h2>
        <div class="space-y-3">
          @forelse($activeLoans ?? [] as $loan)
            <div class="p-4 rounded-xl border {{ $loan->is_overdue ? 'bg-red-50 border-red-100' : 'bg-gray-50 border-gray-100' }}">
              <div class="flex justify-between items-start gap-3">
                <div>
                  <p class="text-sm font-semibold text-gray-800">{{ $loan->ticket_number }} — {{ $loan->borrower_name ?? $loan->user->name ?? 'Peminjam' }}</p>
                  <p class="text-xs text-gray-500">{{ ucfirst($loan->borrower_status ?? '-') }} · {{ $loan->borrower_unit ?? '-' }}</p>
                  <ul class="text-xs text-gray-500 mt-1">
                    @foreach($loan->details as $d)
                      <li>{{ $d->asset->name ?? 'Barang' }} × {{ $d->quantity }} unit @if($d->request_type === 'permintaan')<span class="text-[10px] text-amber-600 font-semibold">(habis pakai)</span>@endif</li>
                    @endforeach
                  </ul>
                </div>
                <div class="text-right shrink-0">
                  @if($loan->is_overdue)
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-red-100 text-red-700">Terlambat {{ $loan->overdue_days }} hari</span>
                  @else
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-blue-100 text-blue-700">Dipinjam</span>
                  @endif
                  <p class="text-[11px] text-gray-400 mt-1">
                    @if($loan->end_date) Kembali {{ \Carbon\Carbon::parse($loan->end_date)->format('d M Y') }} @else Tanpa tanggal kembali @endif
                  </p>
                </div>
              </div>
            </div>
          @empty
            <p class="text-sm text-gray-400 text-center py-6">Tidak ada barang yang sedang dipinjam.</p>
          @endforelse
        </div>
      </div>

      <!-- Panel Konfirmasi Pengembalian Barang -->
<div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm mb-8">
  <h2 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
    <i class="fa-solid fa-rotate-left text-gold-500"></i> Konfirmasi Pengembalian Barang
    <span class="text-xs font-normal text-gray-400">({{ count($returningRequests ?? []) }} menunggu)</span>
  </h2>
  <div class="space-y-3">
    @forelse($returningRequests ?? [] as $ret)
      <div class="p-4 bg-gray-50 rounded-xl border border-gray-100">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
          <div>
            <p class="text-sm font-semibold text-gray-800">{{ $ret->ticket_number }} — {{ $ret->borrower_name ?? $ret->user->name ?? 'Peminjam' }}</p>
            <ul class="text-xs text-gray-500 mt-1 space-y-0.5">
              @foreach($ret->details->where('request_type', 'peminjam') as $d)
                <li>
                  {{ $d->asset->name ?? 'Barang' }} × {{ $d->quantity }} unit
                  — kondisi:
                  <span class="font-semibold {{ in_array($d->return_condition, ['rusak_berat', 'hilang']) ? 'text-red-600' : '' }}">
                    {{ ['baik' => 'Baik', 'rusak_ringan' => 'Rusak Ringan', 'rusak_berat' => 'Rusak Berat', 'hilang' => 'Hilang'][$d->return_condition] ?? '-' }}
                  </span>
                  @if($d->notes)<span class="italic text-gray-400">· {{ $d->notes }}</span>@endif
                </li>
              @endforeach
            </ul>
            <p class="text-[11px] text-gray-400 mt-1">Barang yang hilang / rusak berat dikeluarkan dari stok saat dikonfirmasi.</p>
          </div>
          <div class="flex gap-2 shrink-0">
            <form action="{{ route('admin.return', $ret->id) }}" method="POST" onsubmit="return confirm('Konfirmasi barang sudah diterima kembali dengan kondisi di atas?');">
              @csrf
              <button type="submit" class="bg-gold-600 hover:bg-gold-700 text-white text-xs font-bold px-4 py-2 rounded-xl transition flex items-center gap-1.5">
                <i class="fa-solid fa-check"></i> Barang Sudah Diterima
              </button>
            </form>
            <form action="{{ route('admin.return.reject', $ret->id) }}" method="POST" onsubmit="return confirm('Barang belum diterima / form salah? Peminjaman akan kembali berstatus Sedang Dipinjam.');">
              @csrf
              <button type="submit" class="border border-red-200 text-red-500 hover:bg-red-50 text-xs font-bold px-4 py-2 rounded-xl transition">Belum Diterima</button>
            </form>
          </div>
        </div>
      </div>
    @empty
      <p class="text-sm text-gray-400 text-center py-6">Tidak ada pengembalian yang perlu dikonfirmasi saat ini.</p>
    @endforelse
  </div>
</div>

      <!-- Tabel Cek & Kelola Stok Barang -->
      <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm">
        <div class="flex justify-between items-center mb-4">
          <h2 class="text-lg font-bold text-gray-800">Ketersediaan Stok Barang</h2>
          <a href="{{ route('admin.assets.index') }}" class="text-xs text-gold-600 font-semibold hover:underline">Lihat Semua Aset →</a>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse">
            <thead>
              <tr class="border-b border-gray-100 text-xs font-semibold text-gray-400 uppercase">
                <th class="py-3 px-4">Kode Aset</th>
                <th class="py-3 px-4">Nama Barang</th>
                <th class="py-3 px-4">Stok Tersedia</th>
                <th class="py-3 px-4">Aksi</th>
              </tr>
            </thead>
            <tbody class="text-sm divide-y divide-gray-50">
              @forelse($assets ?? [] as $item)
                <tr>
                  <td class="py-3 px-4 font-mono text-xs text-gray-500">{{ $item->asset_code ?? '-' }}</td>
                  <td class="py-3 px-4 font-medium text-gray-800">{{ $item->name ?? '-' }}</td>
                  <td class="py-3 px-4">
                    <span class="bg-green-100 text-green-700 text-xs font-semibold px-2.5 py-1 rounded-md">
                      {{ $item->available_quantity ?? 0 }} unit
                    </span>
                  </td>
                  <td class="py-3 px-4">
                    <!-- Form Hapus Aset -->
                    <form action="{{ route('admin.assets.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus barang ini?');">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="text-red-500 hover:text-red-700 transition"><i class="fa-solid fa-trash"></i></button>
                    </form>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="4" class="text-center py-6 text-gray-400">Belum ada data barang di inventaris.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

    </main>
  </div>

  <!-- Chart.js Config -->
  <script>
    const ctx = document.getElementById('borrowChart').getContext('2d');
    new Chart(ctx, {
      type: 'line',
      data: {
        labels: @json($chartLabels ?? []),
        datasets: [{
          label: 'Jumlah Pengajuan',
          data: @json($chartData ?? []),
          borderColor: '#B88A2F',
          backgroundColor: 'rgba(184, 138, 47, 0.15)',
          fill: true,
          tension: 0.4
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
      }
    });
  </script>
</body>
</html>