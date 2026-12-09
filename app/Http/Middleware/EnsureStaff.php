<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

// Hanya petugas (TU / Sarpras / Staf / Admin) yang boleh masuk rute /admin/*
class EnsureStaff
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user() && $request->user()->isStaff(), 403, 'Anda tidak punya akses ke halaman ini.');

        return $next($request);
    }
}
