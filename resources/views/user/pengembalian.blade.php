<!DOCTYPE html>
<html lang="id">
<head>
  @include('user.partials.head', ['title' => 'Pengembalian Barang'])
</head>
<body class="bg-slate-50 font-sans text-gray-800">

  @include('user.partials.header', ['active' => 'pengembalian'])

  <main class="max-w-7xl mx-auto px-4 sm:px-6 py-8">
    @include('user.partials.alerts')
    @include('user.partials.riwayat-return')
  </main>

</body>
</html>
