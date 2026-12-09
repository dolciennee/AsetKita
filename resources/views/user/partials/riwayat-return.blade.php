{{-- Riwayat peminjaman (kiri) + Formulir Pengembalian (kanan). Butuh $borrowHistory. --}}
@php $showBorrower = auth()->user()->isStandby(); @endphp
<div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start"
  x-data="{
    selectedId: null,
    selectedTicket: '',
    selectedItems: [],
    baseUrl: '{{ url('/return-request') }}',
    select(id, ticket, items) {
        this.selectedId = id;
        this.selectedTicket = ticket;
        this.selectedItems = items;
        if (window.innerWidth < 1024) {
            document.getElementById('form-pengembalian').scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }
  }">

  <!-- KIRI: RIWAYAT PEMINJAMAN -->
  <div class="lg:col-span-5">
    <div class="bg-white p-5 rounded-3xl border border-gray-100 shadow-sm">
      <div class="mb-4">
        <h2 class="text-base font-bold text-gray-800 flex items-center gap-2">
          <i class="fa-solid fa-clock-rotate-left text-gold-500"></i> Riwayat Peminjaman{{ $showBorrower ? '' : ' Saya' }}
        </h2>
        <p class="text-xs text-gray-400">Klik "Pilih untuk Dikembalikan" pada peminjaman yang barangnya sudah kamu terima dari TU.</p>
      </div>

      <div class="space-y-3 max-h-[600px] overflow-y-auto pr-1">
        @forelse($borrowHistory ?? [] as $req)
          @php
            $statusLabel = [
              'pending'   => ['Menunggu Verifikasi TU', 'bg-yellow-100 text-yellow-700'],
              'approved'  => ['Disetujui — ambil barang di TU', 'bg-blue-100 text-blue-700'],
              'borrowed'  => $req->is_overdue
                                ? ['Terlambat ' . $req->overdue_days . ' hari', 'bg-red-100 text-red-700']
                                : ['Sedang Dipinjam', 'bg-blue-100 text-blue-700'],
              'returning' => ['Menunggu Konfirmasi Pengembalian', 'bg-purple-100 text-purple-700'],
              'completed' => ['Selesai Dikembalikan', 'bg-green-100 text-green-700'],
              'rejected'  => ['Ditolak', 'bg-red-100 text-red-700'],
              'overdue'   => ['Terlambat Dikembalikan', 'bg-red-100 text-red-700'],
            ][$req->status] ?? [$req->status, 'bg-gray-100 text-gray-600'];

            // Hanya barang pinjaman yang perlu dikembalikan (barang habis pakai tidak)
            $returnItems = $req->details->where('request_type', 'peminjam')
                ->map(fn ($d) => ['id' => $d->id, 'name' => $d->asset->name ?? 'Barang', 'qty' => (int) $d->quantity])
                ->values()->all();
          @endphp
          <div class="bg-slate-50 border border-gray-200/80 p-3.5 rounded-2xl hover:border-gold-300 transition">
            <div class="flex items-center gap-2 flex-wrap mb-1">
              <p class="text-xs font-mono font-bold text-gray-700">{{ $req->ticket_number }}</p>
              <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ $statusLabel[1] }}">{{ $statusLabel[0] }}</span>
            </div>

            @if($showBorrower)
              <p class="text-xs font-semibold text-gray-700">
                <i class="fa-solid fa-user text-[10px] text-gold-500"></i>
                {{ $req->borrower_name ?? '-' }}
                <span class="font-normal text-gray-400">· {{ ucfirst($req->borrower_status ?? '-') }} · {{ $req->borrower_unit ?? '-' }}</span>
              </p>
            @endif

            <p class="text-xs text-gray-500">{{ $req->purpose }}</p>
            <ul class="text-[10px] text-gray-400 mt-1">
              @foreach($req->details as $d)
                <li>{{ $d->asset->name ?? 'Barang' }} × {{ $d->quantity }} unit ({{ $d->request_type === 'permintaan' ? 'Habis Pakai' : 'Dipinjam' }})</li>
              @endforeach
            </ul>
            <p class="text-[10px] text-gray-400 mt-1">
              Diajukan {{ $req->created_at->format('d M Y, H:i') }}
              @if($req->end_date && in_array($req->status, ['approved', 'borrowed']))
                · Kembali paling lambat <span class="font-semibold {{ $req->is_overdue ? 'text-red-500' : '' }}">{{ \Carbon\Carbon::parse($req->end_date)->format('d M Y') }}</span>
              @endif
            </p>

            @if($req->status === 'borrowed' && count($returnItems) > 0)
              <button
                type="button"
                @click="select({{ (int) $req->id }}, {{ \Illuminate\Support\Js::from($req->ticket_number) }}, {{ \Illuminate\Support\Js::from($returnItems) }})"
                :class="selectedId === {{ $req->id }} ? 'from-gold-600 to-gold-800' : 'from-gold-500 to-gold-700 hover:from-gold-600 hover:to-gold-800'"
                class="mt-2.5 px-3 py-2 bg-gradient-to-r text-white font-bold rounded-xl text-xs transition shadow-sm flex items-center gap-1.5">
                <i class="fa-solid fa-rotate-left text-[10px]"></i>
                <span x-text="selectedId === {{ $req->id }} ? 'Terpilih ✓' : 'Pilih untuk Dikembalikan'"></span>
              </button>
            @endif
          </div>
        @empty
          <div class="text-center py-8 text-gray-400 text-xs">Belum ada riwayat pengajuan.</div>
        @endforelse
      </div>
    </div>
  </div>

  <!-- KANAN: FORMULIR PENGEMBALIAN (selalu tampil) -->
  <div class="lg:col-span-7" id="form-pengembalian">
    <form :action="baseUrl + '/' + (selectedId ?? 0)" method="POST"
      class="bg-white p-6 rounded-3xl border border-gold-100 shadow-md space-y-5"
      @submit="if(!selectedId){ $event.preventDefault(); }">
      @csrf

      <div class="border-b border-gray-100 pb-3">
        <h2 class="text-lg font-bold text-gray-800 flex items-center gap-2">
          <i class="fa-solid fa-rotate-left text-gold-500"></i> Formulir Pengembalian Barang
        </h2>
        <p class="text-xs text-gray-400">
          Pilih peminjaman di riwayat, lalu isi kondisi barang saat dikembalikan.
          @unless($showBorrower) Data peminjam otomatis terisi dari akunmu. @endunless
        </p>
      </div>

      <div x-show="!selectedId" class="bg-slate-50 border border-dashed border-gray-300 rounded-2xl p-8 text-center">
        <i class="fa-solid fa-hand-pointer text-2xl text-gold-300 mb-2 block"></i>
        <p class="text-xs text-gray-400">Belum ada peminjaman yang dipilih.<br>Klik "Pilih untuk Dikembalikan" pada riwayat dulu.</p>
      </div>

      <div x-show="selectedId" x-cloak class="space-y-5">
        <div class="bg-gold-50/60 border border-gold-100 rounded-2xl p-4">
          <p class="text-[11px] font-bold text-gold-700 uppercase tracking-wider mb-1">Sedang Dikembalikan</p>
          <p class="text-sm font-mono font-bold text-gray-800" x-text="selectedTicket"></p>
          <p class="text-xs text-gray-500 mt-0.5" x-text="selectedItems.map(i => i.name + ' × ' + i.qty).join(', ')"></p>
        </div>

        @if($showBorrower)
          <div>
            <label class="block text-xs font-semibold text-gray-700 mb-1">NIS / NIP Peminjam</label>
            <input type="text" name="identity" required maxlength="50" autocomplete="off" placeholder="Isi sama seperti saat mengajukan"
              class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-gold-300 outline-none">
            <p class="text-[10px] text-gray-400 mt-1">Dipakai untuk memastikan ini memang peminjamanmu.</p>
          </div>
        @endif

        <div class="space-y-3">
          <p class="text-xs font-semibold text-gray-700">Kondisi tiap barang saat dikembalikan</p>
          <template x-for="item in selectedItems" :key="item.id">
            <div class="border border-gray-100 rounded-2xl p-3.5 bg-slate-50 space-y-2">
              <p class="text-xs font-bold text-gray-800" x-text="item.name + ' × ' + item.qty + ' unit'"></p>
              <select :name="'conditions[' + item.id + ']'" required class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-gold-300 outline-none">
                <option value="baik">Baik / Utuh</option>
                <option value="rusak_ringan">Rusak Ringan</option>
                <option value="rusak_berat">Rusak Berat</option>
                <option value="hilang">Hilang</option>
              </select>
              <input type="text" :name="'notes[' + item.id + ']'" maxlength="500" placeholder="Catatan (opsional): baterai lemah, kabel lecet, dsb."
                class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-gold-300 outline-none">
            </div>
          </template>
        </div>

        <button type="submit"
          class="w-full py-3 bg-gradient-to-r from-gold-500 to-gold-700 hover:from-gold-600 hover:to-gold-800 shadow-sm text-white font-bold rounded-xl transition text-xs flex items-center justify-center gap-2">
          <i class="fa-solid fa-paper-plane"></i> Kirim Form Pengembalian
        </button>
      </div>
    </form>
  </div>

</div>
