<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cetak Laporan - AsetKita</title>
  @vite(['resources/css/app.css', 'resources/js/app.js'])
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    @media print {
      .no-print {
        display: none !important;
      }
      body {
        background: white !important;
      }
      main {
        padding: 0 !important;
      }
    }
  </style>
</head>
<body class="bg-gray-100 font-sans text-gray-800">

  <div class="flex h-screen overflow-hidden">
    
    <!-- SIDEBAR (Otomatis Sembunyi Saat Print) -->
    <aside class="no-print w-64 bg-white border-r border-gray-200 flex flex-col justify-between flex-shrink-0">
      <div>
        <div class="h-16 flex items-center px-6 border-b border-gray-100">
          <span class="bg-gradient-to-br from-gold-400 to-gold-700 text-white font-bold px-3 py-1 rounded-lg text-lg mr-2">A</span>
          <span class="font-bold text-xl text-gray-800">AsetKita</span>
        </div>

        <nav class="p-4 space-y-1">
          <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-4 py-3 text-gray-600 hover:bg-gray-50 rounded-xl font-medium">
            <i class="fa-solid fa-chart-pie w-5"></i> Dashboard
          </a>
          <a href="{{ route('admin.assets.index') }}" class="flex items-center gap-3 px-4 py-3 text-gray-600 hover:bg-gray-50 rounded-xl font-medium">
            <i class="fa-solid fa-boxes-stacked w-5"></i> Kelola Inventaris
          </a>
          <a href="{{ route('admin.users.index') }}" class="flex items-center gap-3 px-4 py-3 text-gray-600 hover:bg-gray-50 rounded-xl font-medium">
            <i class="fa-solid fa-users w-5"></i> Kelola Akun
          </a>
          <a href="{{ route('admin.reports.print') }}" class="flex items-center gap-3 px-4 py-3 text-gold-600 bg-gold-50 rounded-xl font-medium">
            <i class="fa-solid fa-file-invoice w-5"></i> Cetak Laporan
          </a>
        </nav>
      </div>

      <div class="p-4 border-t border-gray-100">
        <div class="flex items-center justify-between">
          <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-full bg-gold-100 text-gold-600 flex items-center justify-center font-bold">TU</div>
            <div>
              <p class="text-sm font-semibold text-gray-800">{{ Auth::user()->name ?? 'Petugas TU' }}</p>
              <p class="text-xs text-gray-500 uppercase">{{ Auth::user()->role ?? 'Admin' }}</p>
            </div>
          </div>
        </div>
      </div>
    </aside>

    <!-- KONTEN CETAK -->
    <main class="flex-1 overflow-y-auto p-8">
      
      <!-- Action Header (Sembunyi Saat Print) -->
      <div class="no-print relative overflow-hidden max-w-4xl mx-auto mb-6 flex justify-between items-center bg-gradient-to-r from-gold-600 via-gold-500 to-gold-700 p-5 rounded-2xl shadow-md">
        <i class="fa-solid fa-file-invoice absolute -right-4 -bottom-6 text-8xl text-white/10 rotate-[-12deg] pointer-events-none"></i>
        <div class="relative">
          <h1 class="font-bold text-white">Pratinjau Cetak Laporan</h1>
          <p class="text-xs text-white/80">Cetak ke kertas / PDF, atau export ke Excel (inventaris + rekap peminjaman).</p>
        </div>
        <div class="relative flex items-center gap-2">
          <a href="{{ route('admin.reports.export') }}" class="px-5 py-2.5 text-sm bg-white/15 hover:bg-white/25 text-white border border-white/40 font-bold rounded-xl transition flex items-center gap-2">
            <i class="fa-solid fa-file-excel"></i> Export Excel
          </a>
          <button onclick="window.print()" class="px-5 py-2.5 text-sm bg-white text-gold-700 hover:bg-gold-50 font-bold rounded-xl transition shadow-sm flex items-center gap-2">
            <i class="fa-solid fa-print"></i> Cetak / Simpan PDF
          </button>
        </div>
      </div>

      <!-- KERTAS LAPORAN A4 -->
      <div class="max-w-4xl mx-auto bg-white p-10 rounded-2xl shadow-sm border border-gray-200">
        
        <!-- Header Kop Surat -->
        <div class="border-b-2 border-gray-800 pb-4 mb-6 flex justify-between items-end">
          <div>
            <h3 class="text-2xl font-black text-gray-900 tracking-wide uppercase">ASETKITA</h3>
            <p class="text-xs text-gray-600">Laporan Resmi Ketersediaan Aset & Rekapitulasi Peminjaman Barang</p>
          </div>
          <div class="text-right text-xs text-gray-500">
            <p>Tanggal Cetak: <span class="font-semibold text-gray-800">{{ date('d F Y') }}</span></p>
            <p>Dicetak Oleh: <span class="font-semibold text-gray-800">{{ Auth::user()->name ?? 'Petugas TU' }}</span></p>
          </div>
        </div>

        <!-- Tabel Inventaris Barang -->
        <div class="mb-8">
          <h2 class="text-base font-bold text-gray-800 mb-3 uppercase tracking-wider">I. Daftar Inventaris Aset Barang</h2>
          <table class="w-full text-left text-xs border-collapse border border-gray-300">
            <thead>
              <tr class="bg-gray-100 text-gray-700">
                <th class="border border-gray-300 px-3 py-2">No</th>
                <th class="border border-gray-300 px-3 py-2">Kode Aset</th>
                <th class="border border-gray-300 px-3 py-2">Nama Barang</th>
                <th class="border border-gray-300 px-3 py-2">Merek</th>
                <th class="border border-gray-300 px-3 py-2 text-center">Stok Tersedia</th>
                <th class="border border-gray-300 px-3 py-2 text-center">Total Unit</th>
                <th class="border border-gray-300 px-3 py-2">Lokasi</th>
              </tr>
            </thead>
            <tbody>
              @forelse($assets ?? [] as $index => $item)
                <tr class="hover:bg-gray-50">
                  <td class="border border-gray-300 px-3 py-2 text-center">{{ $index + 1 }}</td>
                  <td class="border border-gray-300 px-3 py-2 font-mono font-semibold">{{ $item->asset_code }}</td>
                  <td class="border border-gray-300 px-3 py-2 font-medium">{{ $item->name }}</td>
                  <td class="border border-gray-300 px-3 py-2">{{ $item->brand ?? '-' }}</td>
                  <td class="border border-gray-300 px-3 py-2 text-center font-bold text-green-700">{{ $item->available_quantity }}</td>
                  <td class="border border-gray-300 px-3 py-2 text-center font-bold">{{ $item->total_quantity }}</td>
                  <td class="border border-gray-300 px-3 py-2">{{ $item->storage_location ?? '-' }}</td>
                </tr>
              @empty
                <tr>
                  <td colspan="7" class="border border-gray-300 px-3 py-4 text-center text-gray-400">Tidak ada data inventaris.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>

        <!-- Tanda Tangan -->
        <div class="mt-12 flex justify-between text-xs text-center">
          <div>
            <p class="mb-12">Mengetahui,<br><strong>Kepala Sarana Prasarana</strong></p>
            <p class="underline font-bold">(...................................................)</p>
          </div>
          <div>
            <p class="mb-12">Petugas,<br><strong>Tata Usaha</strong></p>
            <p class="underline font-bold">( {{ Auth::user()->name ?? 'Petugas TU' }} )</p>
          </div>
        </div>

      </div>

    </main>
  </div>

</body>
</html>