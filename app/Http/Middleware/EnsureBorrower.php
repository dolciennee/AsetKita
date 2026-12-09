<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

// Akun petugas tidak boleh mengajukan / mengembalikan peminjaman lewat rute peminjam
class EnsureBorrower
{
    public function handle(Request $request, Closure $next)
    {
        abort_if($request->user() && $request->user()->isStaff(), 403, 'Akun petugas tidak dapat mengajukan peminjaman.');

        return $next($request);
    }
}
