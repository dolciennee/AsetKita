<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kelola Akun - AsetKita</title>
  @vite(['resources/css/app.css', 'resources/js/app.js'])
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-gray-100 font-sans text-gray-800" x-data="{ editModal: false, editData: {} }">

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
          <a href="{{ route('admin.assets.index') }}" class="flex items-center gap-3 px-4 py-3 text-gray-600 hover:bg-gray-50 rounded-xl font-medium">
            <i class="fa-solid fa-boxes-stacked w-5"></i> Kelola Inventaris
          </a>
          <a href="{{ route('admin.users.index') }}" class="flex items-center gap-3 px-4 py-3 text-gold-600 bg-gold-50 rounded-xl font-medium">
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

    <!-- KONTEN UTAMA -->
    <main class="flex-1 overflow-y-auto p-8">
      
      <div class="relative overflow-hidden bg-gradient-to-r from-gold-600 via-gold-500 to-gold-700 rounded-2xl shadow-md px-6 py-6 mb-8">
        <i class="fa-solid fa-users absolute -right-4 -bottom-6 text-9xl text-white/10 rotate-[-12deg] pointer-events-none"></i>
        <i class="fa-solid fa-circle absolute right-24 top-2 text-5xl text-white/10 pointer-events-none"></i>
        <h1 class="relative text-2xl font-bold text-white">Kelola Akun Sistem</h1>
        <p class="relative text-sm text-white/80">Kelola & ubah data akun.</p>
      </div>

      <!-- Banner Info -->
      <div class="mb-6 p-4 bg-blue-50 border border-blue-200 rounded-2xl flex items-start gap-3">
        <i class="fa-solid fa-circle-info text-blue-500 text-lg mt-0.5"></i>
        <div class="text-xs text-blue-800 leading-relaxed">
          <strong>Info Sistem:</strong> Gunakan opsi <strong>Ubah</strong> untuk mengganti email, nama, atau mereset password akun sistem tanpa perlu membuat akun baru.
        </div>
      </div>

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
        
        <!-- Form Buat Akun Baru -->
        <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm h-fit">
          <h2 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
            <i class="fa-solid fa-user-plus text-gold-500"></i> Buat Akun Baru
          </h2>
          
          <form action="{{ route('admin.users.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
              <label class="block text-xs font-semibold text-gray-600 mb-1">Nama Akun / Pengguna</label>
              <input type="text" name="name" placeholder="Contoh: Laptop Standby Peminjaman" required class="w-full px-4 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gold-400">
            </div>

            <div>
              <label class="block text-xs font-semibold text-gray-600 mb-1">Email</label>
              <input type="email" name="email" placeholder="contoh: peminjam@sekolah.sch.id" required class="w-full px-4 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gold-400">
            </div>

            <div>
              <label class="block text-xs font-semibold text-gray-600 mb-1">Hak Akses</label>
              <select name="role" class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gold-400">
                <option value="siswa">Siswa</option>
                <option value="guru">Guru</option>
                <option value="staf">Staf</option>
                <option value="standby">Laptop Stand By</option>
                <option value="tu">Admin</option>
                <option value="sarpras">Manajemen Sarpras</option>
              </select>
            </div>

            <div>
              <label class="block text-xs font-semibold text-gray-600 mb-1">Kelas / Unit</label>
              <input type="text" name="unit" placeholder="Contoh: XI RPL 1 / Guru Informatika" class="w-full px-4 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gold-400">
            </div>

            <div>
              <label class="block text-xs font-semibold text-gray-600 mb-1">Password</label>
              <input type="password" name="password" placeholder="Minimal 8 karakter" required class="w-full px-4 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gold-400">
            </div>

            <button type="submit" class="w-full bg-gradient-to-r from-gold-500 to-gold-700 hover:from-gold-600 hover:to-gold-800 text-white font-medium py-2.5 rounded-xl transition shadow-sm text-sm">
              Simpan Akun Baru
            </button>
          </form>
        </div>

        <!-- Tabel Daftar Akun Terdaftar -->
        <div class="lg:col-span-2 bg-white p-6 rounded-2xl border border-gray-100 shadow-sm">
          <h2 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
            <i class="fa-solid fa-users text-gold-500"></i> Daftar Akun Akses Sistem
          </h2>

          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
              <thead>
                <tr class="border-b border-gray-100 text-xs font-semibold text-gray-400 uppercase">
                  <th class="py-3 px-4">Nama Akun & Email</th>
                  <th class="py-3 px-4">Role Akses</th>
                  <th class="py-3 px-4 text-center">Aksi</th>
                </tr>
              </thead>
              <tbody class="text-sm divide-y divide-gray-50">
                @forelse($users ?? [] as $user)
                  <tr>
                    <td class="py-3 px-4">
                      <p class="font-semibold text-gray-800">{{ $user->name }}</p>
                      <p class="text-xs text-gray-400">{{ $user->email }}</p>
                    </td>
                    <td class="py-3 px-4">
                      @if($user->isStandby())
                        <span class="text-xs font-bold px-2.5 py-1 rounded-md bg-blue-50 text-blue-600">
                          <i class="fa-solid fa-laptop mr-1"></i> LAPTOP STAND BY
                        </span>
                      @elseif($user->isBorrower())
                        <span class="text-xs font-bold px-2.5 py-1 rounded-md bg-emerald-50 text-emerald-600">
                          <i class="fa-solid fa-user mr-1"></i> AKUN {{ strtoupper($user->user_type ?? 'WARGA') }}
                        </span>
                        @if($user->unit)<p class="text-[10px] text-gray-400 mt-1">{{ $user->unit }}</p>@endif
                      @elseif(in_array(strtolower($user->role), ['tu', 'admin']))
                        <span class="text-xs font-bold px-2.5 py-1 rounded-md bg-gold-50 text-gold-600">
                          <i class="fa-solid fa-user-gear mr-1"></i> PETUGAS TU
                        </span>
                      @else
                        <span class="text-xs font-bold px-2.5 py-1 rounded-md bg-purple-50 text-purple-600">
                          <i class="fa-solid fa-user-shield mr-1"></i> MANAJEMEN SARPRAS
                        </span>
                      @endif
                    </td>
                    <td class="py-3 px-4 text-center">
                      <div class="flex items-center justify-center gap-2">
                        <!-- Tombol Edit -->
                        <button 
                          @click="editModal = true; editData = {{ \Illuminate\Support\Js::from(['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'role' => $user->role, 'is_warga' => $user->isBorrower(), 'status' => ucfirst($user->user_type), 'unit' => $user->unit ?? '']) }}" 
                          class="bg-amber-50 hover:bg-amber-100 text-amber-600 px-3 py-1 rounded-lg text-xs font-medium transition flex items-center gap-1">
                          <i class="fa-solid fa-pen-to-square"></i> Ubah
                        </button>

                        <!-- Tombol Hapus -->
                        @if($user->id !== auth()->id())
                          <form action="{{ route('admin.users.destroy', $user->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus akun ini?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="bg-red-50 hover:bg-red-100 text-red-600 px-3 py-1 rounded-lg text-xs font-medium transition flex items-center gap-1">
                              <i class="fa-solid fa-trash"></i> Hapus
                            </button>
                          </form>
                        @endif
                      </div>
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="3" class="text-center py-6 text-gray-400">Belum ada akun.</td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>

      </div>

    </main>
  </div>

  <!-- MODAL POPUP EDIT AKUN -->
  <div x-show="editModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-sm" x-cloak>
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6 transform transition-all" @click.away="editModal = false">
      <div class="flex justify-between items-center mb-4 border-b pb-3">
        <h3 class="text-lg font-bold text-gray-800 flex items-center gap-2">
          <i class="fa-solid fa-user-pen text-gold-500"></i>Ubah Data Akun
        </h3>
        <button @click="editModal = false" class="text-gray-400 hover:text-gray-600"><i class="fa-solid fa-xmark text-lg"></i></button>
      </div>

      <form :action="'/admin/users/' + editData.id" method="POST" class="space-y-4">
        @csrf
        @method('PUT')

        <div>
          <label class="block text-xs font-semibold text-gray-600 mb-1">Nama Akun</label>
          <input type="text" name="name" x-model="editData.name" required class="w-full px-4 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gold-400">
        </div>

        <div>
          <label class="block text-xs font-semibold text-gray-600 mb-1">Email</label>
          <input type="email" name="email" x-model="editData.email" required class="w-full px-4 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gold-400">
        </div>

        <div>
          <label class="block text-xs font-semibold text-gray-600 mb-1">Hak Akses</label>

          <!-- Akun warga sekolah: status dari pendaftaran, tidak bisa diubah -->
          <template x-if="editData.is_warga">
            <div>
              <div class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm text-gray-600 flex items-center justify-between">
                <span x-text="editData.status"></span>
                <i class="fa-solid fa-lock text-xs text-gray-400"></i>
              </div>
              <p class="text-[10px] text-gray-400 mt-1">Status ditentukan saat pendaftaran dan tidak bisa diubah.</p>
            </div>
          </template>

          <template x-if="!editData.is_warga">
            <select name="role" x-model="editData.role" class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gold-400">
              <option value="standby">Laptop Stand By</option>
              <option value="tu">Admin</option>
              <option value="sarpras">Manajemen Sarpras</option>
            </select>
          </template>
        </div>

        <div>
          <label class="block text-xs font-semibold text-gray-600 mb-1">Kelas / Unit</label>
          <input type="text" name="unit" x-model="editData.unit" class="w-full px-4 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gold-400">
        </div>

        <div>
          <label class="block text-xs font-semibold text-gray-600 mb-1">Ganti Password (Opsional)</label>
          <input type="password" name="password" placeholder="Kosongkan jika tidak mau ubah password" class="w-full px-4 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gold-400">
        </div>

        <div class="flex justify-end gap-2 pt-2 border-t">
          <button type="button" @click="editModal = false" class="px-4 py-2 text-sm text-gray-500 hover:bg-gray-100 rounded-xl transition">Batal</button>
          <button type="submit" class="px-5 py-2 text-sm bg-gradient-to-r from-gold-500 to-gold-700 hover:from-gold-600 hover:to-gold-800 text-white font-medium rounded-xl transition shadow-sm">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>

</body>
</html>