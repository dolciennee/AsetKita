<!DOCTYPE html>
<html lang="id">
<head>
  @include('user.partials.head', ['title' => $isStandby ? 'Formulir Peminjaman (Laptop Stand By)' : 'Ajukan Peminjaman'])
</head>
<body class="bg-slate-50 font-sans text-gray-800" x-data="{
    // State Keranjang Barang
    cart: [],
    
    // Fungsi Tambah Barang ke Keranjang
    addItem(id, name, code, category, maxStock) {
        let existing = this.cart.find(item => item.id === id);
        if (existing) {
            if (existing.qty < maxStock) existing.qty++;
        } else {
            let isHabisPakai = category.toLowerCase().includes('habis') || category.toLowerCase().includes('atk');
            this.cart.push({
                id: id,
                name: name,
                code: code,
                category: category,
                qty: 1,
                maxStock: maxStock,
                type: isHabisPakai ? 'permintaan' : 'peminjam'
            });
        }
    },
    
    // Fungsi Hapus Barang dari Keranjang
    removeItem(index) {
        this.cart.splice(index, 1);
    }
}">

  @include('user.partials.header', ['active' => 'peminjaman'])

  <main class="max-w-7xl mx-auto px-4 sm:px-6 py-8">

    @include('user.partials.alerts')

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
      
      <!-- KIRI: KATALOG BARANG (5 COLUMNS) -->
      <div class="lg:col-span-5 space-y-4">
        <div class="bg-white p-5 rounded-3xl border border-gray-100 shadow-sm">
          <div class="mb-4">
            <h2 class="text-base font-bold text-gray-800 flex items-center gap-2">
              <i class="fa-solid fa-boxes-stacked text-gold-500"></i> Pilih Barang
            </h2>
            <p class="text-xs text-gray-400">Klik tombol (+ Tambah) untuk memasukkan barang ke daftar pengajuan.</p>
          </div>

          <!-- List Cards Barang -->
          <div class="space-y-3 max-h-[600px] overflow-y-auto pr-1">
            @forelse($assets ?? [] as $asset)
              <div class="bg-slate-50 border border-gray-200/80 p-3.5 rounded-2xl flex items-center justify-between gap-3 hover:border-gold-300 transition">
                <div>
                  <span class="text-[9px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-white border border-gray-200 text-gray-500">
                    {{ $asset->category->name ?? 'Aset' }}
                  </span>
                  <h3 class="font-bold text-xs text-gray-800 mt-1">{{ $asset->name }}</h3>
                  <p class="text-[10px] text-gray-400">Stok Tersedia: <strong class="text-gold-600">{{ $asset->available_quantity }}</strong> unit</p>
                </div>

                <button 
                  type="button"
                  @click="addItem({{ (int) $asset->id }}, {{ \Illuminate\Support\Js::from($asset->name) }}, {{ \Illuminate\Support\Js::from($asset->asset_code) }}, {{ \Illuminate\Support\Js::from($asset->category->name ?? 'Aset') }}, {{ (int) $asset->available_quantity }})"
                  class="px-3 py-2 bg-gradient-to-r from-gold-500 to-gold-700 hover:from-gold-600 hover:to-gold-800 text-white font-bold rounded-xl text-xs transition shadow-sm flex items-center gap-1 shrink-0">
                  <i class="fa-solid fa-plus text-[10px]"></i> Tambah
                </button>
              </div>
            @empty
              <div class="text-center py-8 text-gray-400 text-xs">Belum ada barang di katalog.</div>
            @endforelse
          </div>
        </div>
      </div>

      <!-- KANAN: FORM MULTI-ITEM PENGAJUAN (7 COLUMNS) -->
      <div class="lg:col-span-7">
        
       <form action="{{ route('borrow.store') }}" method="POST" class="bg-white p-6 rounded-3xl border border-gold-100 shadow-md space-y-5">
          @csrf

          <div class="border-b border-gray-100 pb-3">
            <h2 class="text-lg font-bold text-gray-800 flex items-center gap-2">
              <i class="fa-solid fa-file-invoice text-gold-500"></i> Formulir Pengajuan Barang
            </h2>
            <p class="text-xs text-gray-400">{{ $isStandby ? 'Isi identitas & tentukan jadwal peminjaman sekaligus.' : 'Tentukan jadwal peminjaman. Pengajuan akan diverifikasi TU dulu.' }}</p>
          </div>

          <!-- 1. IDENTITAS PEMOHON -->
          @if($isStandby)
            {{-- Laptop Stand By: peminjam berganti-ganti, jadi identitas diisi manual --}}
            <div class="bg-gold-50/50 p-4 rounded-2xl border border-gold-100/70 space-y-3">
              <p class="text-xs font-bold text-gold-700 uppercase tracking-wider flex items-center gap-1.5">
                <i class="fa-solid fa-user"></i> Identitas Pemohon
              </p>

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                  <label class="block text-[11px] font-semibold text-gray-700 mb-1">Nama Pemohon</label>
                  <input type="text" name="borrower_name" value="{{ old('borrower_name') }}" required placeholder="Nama lengkap..." class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-gold-300 outline-none">
                </div>

                <div>
                  <label class="block text-[11px] font-semibold text-gray-700 mb-1">NIS / NIP</label>
                  <input type="text" name="borrower_identity" value="{{ old('borrower_identity') }}" required maxlength="50" placeholder="Dipakai untuk verifikasi saat mengembalikan" class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-gold-300 outline-none">
                </div>

                <div>
                  <label class="block text-[11px] font-semibold text-gray-700 mb-1">Status</label>
                  <select name="borrower_status" required class="w-full px-2.5 py-2 bg-white border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-gold-300 outline-none">
                    <option value="siswa" @selected(old('borrower_status') === 'siswa')>Siswa / OSIS</option>
                    <option value="guru" @selected(old('borrower_status') === 'guru')>Guru / Pengajar</option>
                    <option value="staf" @selected(old('borrower_status') === 'staf')>Staf</option>
                  </select>
                </div>

                <div>
                  <label class="block text-[11px] font-semibold text-gray-700 mb-1">Kelas / Unit</label>
                  <input type="text" name="borrower_unit" value="{{ old('borrower_unit') }}" required placeholder="XI RPL 1 / Panitia" class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-gold-300 outline-none">
                </div>
              </div>
            </div>
          @else
            {{-- Akun pribadi: identitas otomatis dari akun, tidak perlu input nama lagi --}}
            @php $me = auth()->user(); $meType = ['siswa' => 'Siswa', 'guru' => 'Guru', 'staf' => 'Staf'][$me->user_type] ?? ucfirst($me->user_type); @endphp
            <div class="bg-gold-50/50 p-4 rounded-2xl border border-gold-100/70">
              <p class="text-xs font-bold text-gold-700 uppercase tracking-wider flex items-center gap-1.5 mb-3">
                <i class="fa-solid fa-id-card"></i> Peminjam
              </p>
              <div class="flex items-center gap-3">
                <span class="w-11 h-11 rounded-xl bg-gradient-to-br from-gold-400 to-gold-700 text-white font-black text-lg flex items-center justify-center shrink-0">{{ strtoupper(substr($me->name, 0, 1)) }}</span>
                <div>
                  <p class="text-sm font-bold text-gray-800 leading-tight">{{ $me->name }}</p>
                  <p class="text-[11px] text-gray-500">{{ $meType }}@if($me->unit) · {{ $me->unit }}@endif</p>
                </div>
              </div>
            </div>
          @endif

          <!-- 2. JADWAL / TANGGAL PENGAJUAN -->
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-semibold text-gray-700 mb-1">Tanggal Pinjam / Pakai</label>
              <input type="date" name="start_date" value="{{ date('Y-m-d') }}" required class="w-full px-3 py-2 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-gold-300 outline-none">
            </div>
            <div>
              <label class="block text-xs font-semibold text-gray-700 mb-1">Estimasi Dikembalikan</label>
              <input type="date" name="end_date" class="w-full px-3 py-2 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-gold-300 outline-none">
              <p class="text-[9px] text-gray-400 mt-0.5">*Kosongkan jika semua barang adalah Habis Pakai.</p>
            </div>
          </div>

          <!-- 3. DAFTAR KERANJANG BARANG (MULTI-ITEM LIST) -->
          <div>
            <div class="flex justify-between items-center mb-2">
              <label class="text-xs font-bold text-gray-700 uppercase tracking-wider">
                Daftar Barang Yang Mau Dipinjam (<span x-text="cart.length"></span>)
              </label>
              <span x-show="cart.length === 0" class="text-[11px] text-red-500">*Pilih minimal 1 barang dari katalog</span>
            </div>

            <div class="border border-gray-200 rounded-2xl overflow-hidden bg-slate-50/50">
              <template x-if="cart.length === 0">
                <div class="p-8 text-center text-gray-400 text-xs">
                  <i class="fa-solid fa-basket-shopping text-2xl mb-1 block text-gold-300"></i>
                  Keranjang masih kosong. Pilih barang di katalog sebelah kiri.
                </div>
              </template>

              <template x-if="cart.length > 0">
                <div class="divide-y divide-gray-200">
                  <template x-for="(item, index) in cart" :key="index">
                    <div class="p-3 bg-white flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                      
                      <!-- Info Barang -->
                      <div class="flex-1">
                        <h4 class="font-bold text-xs text-gray-800" x-text="item.name"></h4>
                        <input type="hidden" :name="'items['+index+'][asset_id]'" :value="item.id">
                        <span class="text-[10px] text-gray-400" x-text="item.code"></span>
                      </div>

                      <!-- Opsi Tipe: Peminjaman vs Habis Pakai -->
                      <div class="flex items-center gap-2">
                        <select 
                          :name="'items['+index+'][type]'" 
                          x-model="item.type" 
                          class="px-2 py-1 border border-gray-200 rounded-lg text-[11px] bg-slate-50 focus:outline-none">
                          <option value="peminjam">Dipinjam (Kembali)</option>
                          <option value="permintaan">Habis Pakai (Tidak Kembali)</option>
                        </select>

                        <!-- Input Qty -->
                        <div class="flex items-center border border-gray-200 rounded-lg overflow-hidden bg-white">
                          <input 
                            type="number" 
                            min="1" 
                            :max="item.maxStock" 
                            :name="'items['+index+'][quantity]'" 
                            x-model="item.qty" 
                            class="w-12 text-center text-xs py-1 focus:outline-none font-bold text-gold-600">
                          <span class="text-[10px] text-gray-400 pr-2">unit</span>
                        </div>

                        <!-- Tombol Hapus -->
                        <button type="button" @click="removeItem(index)" class="text-red-400 hover:text-red-600 p-1 transition">
                          <i class="fa-solid fa-trash-can text-xs"></i>
                        </button>
                      </div>

                    </div>
                  </template>
                </div>
              </template>
            </div>
          </div>

          <!-- 4. KEPERLUAN -->
          <div>
            <label class="block text-xs font-semibold text-gray-700 mb-1">Keperluan / Nama Acara</label>
            <textarea name="purpose" rows="2" required placeholder="Contoh: Keperluan Acara Graduation & Persiapan Classmeeting..." class="w-full px-3.5 py-2 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-gold-300 outline-none"></textarea>
          </div>

          <!-- TOMBOL SUBMIT -->
          <button 
            type="submit" 
            :disabled="cart.length === 0"
            :class="cart.length === 0 ? 'bg-gray-300 cursor-not-allowed' : 'bg-gradient-to-r from-gold-500 to-gold-700 hover:from-gold-600 hover:to-gold-800 shadow-sm'"
            class="w-full py-3 text-white font-bold rounded-xl transition text-xs flex items-center justify-center gap-2">
            <i class="fa-solid fa-paper-plane"></i> Kirim Pengajuan (<span x-text="cart.length"></span> Barang)
          </button>

        </form>

      </div>

    </div>

    <!-- Info: riwayat & pengembalian ada di halaman terpisah -->
    <div class="mt-8 bg-gold-50/60 border border-gold-100 rounded-3xl p-5 flex items-center justify-between gap-4 flex-wrap">
      <p class="text-xs text-gray-600">
        <i class="fa-solid fa-circle-info text-gold-500 mr-1"></i>
        {{ $isStandby ? 'Mau mengembalikan barang yang sedang dipinjam?' : 'Mau lihat riwayat pengajuan atau mengembalikan barang?' }}
      </p>
      <a href="{{ $isStandby ? route('user.return.index') : route('user.dashboard') }}" class="bg-white border border-gold-200 text-gold-700 hover:bg-gold-50 text-xs font-bold px-4 py-2 rounded-xl transition flex items-center gap-1.5 shrink-0">
        <i class="fa-solid fa-rotate-left"></i> {{ $isStandby ? 'Buka Halaman Pengembalian' : 'Buka Akun & Riwayat' }}
      </a>
    </div>

  </main>

</body>
</html>
