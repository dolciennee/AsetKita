<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kelola Aset - AsetKita</title>
  @vite(['resources/css/app.css', 'resources/js/app.js'])
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100 font-sans text-gray-800">

  <div class="flex h-screen overflow-hidden">
    
    <!-- SIDEBAR -->
    <aside class="w-64 bg-white border-r border-gray-200 flex flex-col justify-between flex-shrink-0">
      <div>
        <div class="h-16 flex items-center px-6 border-b border-gray-100">
          <span class="bg-gradient-to-br from-gold-400 to-gold-700 text-white font-bold px-3 py-1 rounded-lg text-lg mr-2">A</span>
          <span class="font-bold text-xl text-gray-800">AsetKita</span>
        </div>

        <nav class="p-4 space-y-1">
          <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-4 py-3 text-gray-600 hover:bg-gray-50 rounded-xl font-medium">
            <i class="fa-solid fa-chart-pie w-5"></i> Dashboard
          </a>
          <a href="{{ route('admin.assets.index') }}" class="flex items-center gap-3 px-4 py-3 text-gold-600 bg-gold-50 rounded-xl font-medium">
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

      <div class="p-4 border-t border-gray-100">
        <div class="flex items-center justify-between">
          <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-full bg-gold-100 text-gold-600 flex items-center justify-center font-bold">TU</div>
            <div>
              <p class="text-sm font-semibold text-gray-800">{{ Auth::user()->name ?? 'Petugas TU' }}</p>
              <p class="text-xs text-gray-500 uppercase">{{ Auth::user()->role ?? 'Admin' }}</p>
            </div>
          </div>
          <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="text-gray-400 hover:text-red-500 transition"><i class="fa-solid fa-right-from-bracket"></i></button>
          </form>
        </div>
      </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="flex-1 overflow-y-auto p-8">
      
      <div class="relative overflow-hidden bg-gradient-to-r from-gold-600 via-gold-500 to-gold-700 rounded-2xl shadow-md px-6 py-6 mb-8">
        <i class="fa-solid fa-boxes-stacked absolute -right-4 -bottom-6 text-9xl text-white/10 rotate-[-12deg] pointer-events-none"></i>
        <i class="fa-solid fa-circle absolute right-24 top-2 text-5xl text-white/10 pointer-events-none"></i>
        <h1 class="relative text-2xl font-bold text-white">Kelola Inventaris Sekolah</h1>
        <p class="relative text-sm text-white/80">Tambah barang baru dan pantau seluruh aset ketersediaan barang.</p>
      </div>

      <!-- Alert Notifikasi -->
      @if(session('success'))
        <div class="mb-6 p-4 bg-green-50 border border-green-200 text-green-700 rounded-xl text-sm font-medium">
          {{ session('success') }}
        </div>
      @endif

      @if(session('error'))
        <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-700 rounded-xl text-sm font-medium">
          {{ session('error') }}
        </div>
      @endif

      @if($errors->any())
        <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-700 rounded-xl text-sm">
          <ul class="list-disc pl-5 space-y-0.5">
            @foreach($errors->all() as $err)
              <li>{{ $err }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Form Tambah Barang -->
        <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm h-fit">
          <h2 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
            <i class="fa-solid fa-plus text-gold-500"></i> Tambah Barang Baru
          </h2>
          
          <form action="{{ route('admin.assets.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
              <label class="block text-xs font-semibold text-gray-600 mb-1">Kode Barang / Aset</label>
              <input type="text" name="asset_code" placeholder="Contoh: AST-PRJ-005" required class="w-full px-4 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gold-400">
            </div>

            <div>
              <label class="block text-xs font-semibold text-gray-600 mb-1">Nama Barang</label>
              <input type="text" name="name" placeholder="Contoh: Proyektor Epson EB-X400" required class="w-full px-4 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gold-400">
            </div>

            <div class="grid grid-cols-2 gap-3">
              <div>
                <!-- LABEL + TOMBOL POPUP TAMBAH & KELOLA KATEGORI -->
                <div class="flex justify-between items-center mb-1">
                  <label class="block text-xs font-semibold text-gray-600">Kategori</label>
                  <div class="flex gap-1.5 items-center">
                    <button type="button" onclick="openCategoryModal()" class="text-[10px] font-bold text-gold-600 hover:text-gold-700 underline">
                      + Tambah
                    </button>
                    <span class="text-[10px] text-gray-300">|</span>
                    <button type="button" onclick="openManageCategoryModal()" class="text-[10px] font-bold text-gray-500 hover:text-gray-700 underline">
                      Kelola
                    </button>
                  </div>
                </div>
                <select name="category_id" id="category_select" required class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gold-400">
                  <option value="">-- Pilih --</option>
                  @foreach($categories ?? [] as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                  @endforeach
                </select>
              </div>

              <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Merek</label>
                <input type="text" name="brand" placeholder="Epson / Sony" class="w-full px-4 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gold-400">
              </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Total Unit</label>
                <input type="number" name="total_quantity" min="1" value="1" required class="w-full px-4 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gold-400">
              </div>
              <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Kondisi</label>
                <select name="condition" class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gold-400">
                  <option value="baik">Baik</option>
                  <option value="rusak_ringan">Rusak Ringan</option>
                  <option value="rusak_berat">Rusak Berat</option>
                </select>
              </div>
            </div>

            <div>
              <label class="block text-xs font-semibold text-gray-600 mb-1">Lokasi Penyimpanan</label>
              <input type="text" name="storage_location" placeholder="Contoh: Ruang TU - Lemari A" class="w-full px-4 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gold-400">
            </div>

            <button type="submit" class="w-full bg-gradient-to-r from-gold-500 to-gold-700 hover:from-gold-600 hover:to-gold-800 text-white font-medium py-2.5 rounded-xl transition shadow-sm text-sm">
              Simpan Barang
            </button>
          </form>
        </div>

        <!-- Tabel Daftar Barang -->
        <div class="lg:col-span-2 bg-white p-6 rounded-2xl border border-gray-100 shadow-sm">
          <h2 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
            <i class="fa-solid fa-boxes-stacked text-gold-500"></i> Daftar Seluruh Inventaris Sekolah
          </h2>

          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
              <thead>
                <tr class="border-b border-gray-100 text-xs font-semibold text-gray-400 uppercase">
                  <th class="py-3 px-4">Kode & Nama</th>
                  <th class="py-3 px-4">Stok (Ready/Total)</th>
                  <th class="py-3 px-4">Letak</th>
                  <th class="py-3 px-4 text-center">Aksi</th>
                </tr>
              </thead>
              <tbody class="text-sm divide-y divide-gray-50">
                @forelse($assets ?? [] as $item)
                  <tr>
                    <td class="py-3 px-4">
                      <p class="font-semibold text-gray-800">{{ $item->name }}</p>
                      <p class="font-mono text-xs text-gray-400">{{ $item->asset_code }} • {{ $item->brand ?? '-' }}</p>
                    </td>
                    <td class="py-3 px-4">
                      <span class="bg-gold-50 text-gold-600 text-xs font-bold px-2.5 py-1 rounded-md">
                        {{ $item->available_quantity }} / {{ $item->total_quantity }} unit
                      </span>
                    </td>
                    <td class="py-3 px-4 text-xs text-gray-500">{{ $item->storage_location ?? '-' }}</td>
                    <td class="py-3 px-4 text-center">
                      <div class="flex items-center justify-center gap-3">
                        <button type="button"
                          onclick="openEditModal({{ (int) $item->id }}, {{ \Illuminate\Support\Js::from($item->asset_code) }}, {{ \Illuminate\Support\Js::from($item->name) }}, {{ (int) $item->category_id }}, {{ \Illuminate\Support\Js::from($item->brand) }}, {{ (int) $item->total_quantity }}, {{ \Illuminate\Support\Js::from($item->condition) }}, {{ \Illuminate\Support\Js::from($item->storage_location) }})"
                          class="text-gold-600 hover:text-gold-800 font-medium text-xs">
                          Ubah
                        </button>
                        <form action="{{ route('admin.assets.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus barang ini?');">
                          @csrf
                          @method('DELETE')
                          <button type="submit" class="text-red-500 hover:text-red-700 font-medium text-xs">Hapus</button>
                        </form>
                      </div>
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="4" class="text-center py-6 text-gray-400">Belum ada barang di inventaris.</td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>

      </div>

    </main>
  </div>

  <!-- MODAL 0: EDIT BARANG -->
  <div id="editAssetModal" class="fixed inset-0 bg-black/40 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white w-full max-w-md rounded-2xl p-5 shadow-xl border border-gold-100 max-h-[90vh] overflow-y-auto">
      <div class="flex justify-between items-center mb-3 border-b pb-2">
        <h3 class="font-bold text-sm text-gray-800 flex items-center gap-1.5">
          <i class="fa-solid fa-pen-to-square text-gold-500"></i> Edit Barang Inventaris
        </h3>
        <button type="button" onclick="closeEditModal()" class="text-gray-400 hover:text-gray-600 text-lg">&times;</button>
      </div>

      <form id="editAssetForm" action="{{ route('admin.assets.update', ':id') }}" method="POST" class="space-y-4">
        @csrf
        @method('PUT')

        <div>
          <label class="block text-xs font-semibold text-gray-600 mb-1">Kode Barang / Aset</label>
          <input type="text" name="asset_code" id="editAssetCode" required class="w-full px-4 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gold-400">
        </div>

        <div>
          <label class="block text-xs font-semibold text-gray-600 mb-1">Nama Barang</label>
          <input type="text" name="name" id="editAssetName" required class="w-full px-4 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gold-400">
        </div>

        <div class="grid grid-cols-2 gap-3">
          <div>
            <div class="flex justify-between items-center mb-1">
              <label class="block text-xs font-semibold text-gray-600">Kategori</label>
              <div class="flex gap-1.5 items-center">
                <button type="button" onclick="openCategoryModal()" class="text-[10px] font-bold text-gold-600 hover:text-gold-700 underline">
                  + Tambah
                </button>
                <span class="text-[10px] text-gray-300">|</span>
                <button type="button" onclick="openManageCategoryModal()" class="text-[10px] font-bold text-gray-500 hover:text-gray-700 underline">
                  Kelola
                </button>
              </div>
            </div>
            <select name="category_id" id="editCategorySelect" required class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gold-400">
              <option value="">-- Pilih --</option>
              @foreach($categories ?? [] as $cat)
                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
              @endforeach
            </select>
          </div>

          <div>
            <label class="block text-xs font-semibold text-gray-600 mb-1">Merek</label>
            <input type="text" name="brand" id="editBrand" placeholder="Epson / Sony" class="w-full px-4 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gold-400">
          </div>
        </div>

        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-semibold text-gray-600 mb-1">Total Unit</label>
            <input type="number" name="total_quantity" id="editTotalQuantity" min="1" required class="w-full px-4 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gold-400">
          </div>
          <div>
            <label class="block text-xs font-semibold text-gray-600 mb-1">Kondisi</label>
            <select name="condition" id="editCondition" class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gold-400">
              <option value="baik">Baik</option>
              <option value="rusak_ringan">Rusak Ringan</option>
              <option value="rusak_berat">Rusak Berat</option>
            </select>
          </div>
        </div>

        <div>
          <label class="block text-xs font-semibold text-gray-600 mb-1">Lokasi Penyimpanan</label>
          <input type="text" name="storage_location" id="editStorageLocation" placeholder="Contoh: Ruang TU - Lemari A" class="w-full px-4 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gold-400">
        </div>

        <div class="flex justify-end gap-2 pt-2">
          <button type="button" onclick="closeEditModal()" class="px-4 py-2 bg-gray-100 text-gray-600 rounded-xl text-xs font-semibold">Batal</button>
          <button type="submit" class="px-4 py-2 bg-gradient-to-r from-gold-500 to-gold-700 text-white rounded-xl text-xs font-bold hover:from-gold-600 hover:to-gold-800 transition">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL 1: TAMBAH KATEGORI BARU -->
  <div id="categoryModal" class="fixed inset-0 bg-black/40 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white w-full max-w-sm rounded-2xl p-5 shadow-xl border border-gold-100">
      <div class="flex justify-between items-center mb-3">
        <h3 class="font-bold text-sm text-gray-800 flex items-center gap-1.5">
          <i class="fa-solid fa-folder-plus text-gold-500"></i> Kategori Baru
        </h3>
        <button type="button" onclick="closeCategoryModal()" class="text-gray-400 hover:text-gray-600 text-lg">&times;</button>
      </div>

      <form action="{{ route('categories.store') }}" method="POST">
        @csrf
        <div class="mb-4">
          <label class="block text-xs font-semibold text-gray-700 mb-1">Nama Kategori</label>
          <input type="text" name="name" required placeholder="Contoh: Teater, Olahraga..." class="w-full px-3 py-2 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-gold-300 outline-none">
        </div>

        <div class="flex justify-end gap-2">
          <button type="button" onclick="closeCategoryModal()" class="px-3 py-1.5 bg-gray-100 text-gray-600 rounded-xl text-xs font-semibold">Batal</button>
          <button type="submit" class="px-3 py-1.5 bg-gradient-to-r from-gold-500 to-gold-700 text-white rounded-xl text-xs font-bold hover:from-gold-600 hover:to-gold-800 transition">Simpan</button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL 2: KELOLA / EDIT / HAPUS KATEGORI -->
  <div id="manageCategoryModal" class="fixed inset-0 bg-black/40 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white w-full max-w-md rounded-2xl p-5 shadow-xl border border-gold-100 max-h-[80vh] flex flex-col">
      <div class="flex justify-between items-center mb-3 border-b pb-2">
        <h3 class="font-bold text-sm text-gray-800 flex items-center gap-1.5">
          <i class="fa-solid fa-list-check text-gold-500"></i> Kelola Daftar Kategori
        </h3>
        <button type="button" onclick="closeManageCategoryModal()" class="text-gray-400 hover:text-gray-600 text-lg">&times;</button>
      </div>

      <div class="overflow-y-auto space-y-2 pr-1 flex-1">
        @forelse($categories ?? [] as $cat)
          <div class="flex items-center justify-between p-2.5 bg-gray-50 rounded-xl border border-gray-100 text-xs">
            
            <!-- Form Edit Nama Kategori -->
            <form action="{{ route('categories.update', $cat->id) }}" method="POST" class="flex-1 flex gap-2 items-center mr-2">
              @csrf
              @method('PUT')
              <input type="text" name="name" value="{{ $cat->name }}" required class="w-full px-2 py-1 bg-white border border-gray-200 rounded-lg text-xs focus:ring-1 focus:ring-gold-400 outline-none">
              <button type="submit" title="Simpan Perubahan" class="px-2 py-1 bg-gold-50 text-gold-600 font-bold rounded-lg hover:bg-gold-100 transition text-[11px]">
                <i class="fa-solid fa-check"></i>
              </button>
            </form>

            <!-- Form Hapus Kategori -->
            <form action="{{ route('categories.destroy', $cat->id) }}" method="POST" onsubmit="return confirm('Hapus kategori ini?');">
              @csrf
              @method('DELETE')
              <button type="submit" title="Hapus Kategori" class="px-2 py-1 bg-red-50 text-red-500 font-bold rounded-lg hover:bg-red-100 transition text-[11px]">
                <i class="fa-solid fa-trash"></i>
              </button>
            </form>

          </div>
        @empty
          <p class="text-center text-xs text-gray-400 py-4">Belum ada kategori.</p>
        @endforelse
      </div>
    </div>
  </div>

  <script>
    // JS Modal Edit Barang
    const editAssetActionTemplate = "{{ route('admin.assets.update', ':id') }}";

    function openEditModal(id, code, name, categoryId, brand, totalQty, condition, location) {
      document.getElementById('editAssetForm').action = editAssetActionTemplate.replace(':id', id);
      document.getElementById('editAssetCode').value = code ?? '';
      document.getElementById('editAssetName').value = name ?? '';
      document.getElementById('editCategorySelect').value = categoryId ?? '';
      document.getElementById('editBrand').value = brand ?? '';
      document.getElementById('editTotalQuantity').value = totalQty ?? 1;
      document.getElementById('editCondition').value = condition ?? 'baik';
      document.getElementById('editStorageLocation').value = location ?? '';
      document.getElementById('editAssetModal').classList.remove('hidden');
    }
    function closeEditModal() {
      document.getElementById('editAssetModal').classList.add('hidden');
    }

    // JS Modal Tambah
    function openCategoryModal() {
      document.getElementById('categoryModal').classList.remove('hidden');
    }
    function closeCategoryModal() {
      document.getElementById('categoryModal').classList.add('hidden');
    }

    // JS Modal Kelola
    function openManageCategoryModal() {
      document.getElementById('manageCategoryModal').classList.remove('hidden');
    }
    function closeManageCategoryModal() {
      document.getElementById('manageCategoryModal').classList.add('hidden');
    }
  </script>

</body>
</html>