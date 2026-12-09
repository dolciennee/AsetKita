<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BorrowController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\UserController;

// 0. Landing Page (boleh diakses siapa saja, login/belum login)
Route::view('/', 'landing')->name('landing');

// 1. Rute Guest (Belum Login)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');

    // Register Mandiri (dibatasi 10 percobaan per menit per IP)
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.post');
});

// 2. Rute Autentikasi (Sudah Login)
Route::middleware('auth')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // --- RUTE PEMINJAM ---
    // /dashboard : Laptop Stand By -> formulir peminjaman langsung
    //              Akun warga sekolah -> halaman akun + riwayat + formulir pengembalian
    //              Akun petugas -> dialihkan ke /admin/dashboard (di BorrowController)
    Route::get('/dashboard', [BorrowController::class, 'index'])->name('user.dashboard');

    // Formulir peminjaman untuk akun warga sekolah (identitas otomatis dari akun)
    Route::get('/peminjaman', [BorrowController::class, 'create'])->name('user.borrow');

    // Halaman Pengembalian khusus Laptop Stand By
    Route::get('/pengembalian', [BorrowController::class, 'returnIndex'])->name('user.return.index');

    // Aksi peminjam: akun petugas tidak boleh memakai rute ini
    Route::middleware('borrower')->group(function () {
        Route::post('/borrow', [BorrowController::class, 'store'])->name('borrow.store');
        Route::post('/return-request/{id}', [BorrowController::class, 'returnRequest'])->middleware('throttle:20,1')->name('user.return');
    });

    // --- RUTE ADMIN / STAF TU --- (wajib role petugas)
    Route::middleware('staff')->prefix('admin')->group(function () {
        Route::get('/dashboard', [AdminController::class, 'index'])->name('admin.dashboard');
        Route::post('/approve/{id}', [AdminController::class, 'approve'])->name('admin.approve');
        Route::post('/reject/{id}', [AdminController::class, 'reject'])->name('admin.reject');
        Route::post('/handover/{id}', [AdminController::class, 'handover'])->name('admin.handover');
        Route::post('/cancel/{id}', [AdminController::class, 'cancel'])->name('admin.cancel');
        Route::post('/return/{id}/reject', [AdminController::class, 'rejectReturn'])->name('admin.return.reject');
        Route::post('/return/{id}', [AdminController::class, 'returnAsset'])->name('admin.return');

        // Kelola Inventaris (CRUD Aset)
        Route::get('/assets', [AssetController::class, 'index'])->name('admin.assets.index');
        Route::post('/assets', [AssetController::class, 'store'])->name('admin.assets.store');
        Route::put('/assets/{id}', [AssetController::class, 'update'])->name('admin.assets.update');
        Route::delete('/assets/{id}', [AssetController::class, 'destroy'])->name('admin.assets.destroy');

        Route::post('/categories/quick-store', [AssetController::class, 'storeCategory'])->name('categories.quick-store');
        Route::post('/categories/store', [AssetController::class, 'storeCategory'])->name('categories.store');
        Route::put('/categories/{id}', [AssetController::class, 'updateCategory'])->name('categories.update');
        Route::delete('/categories/{id}', [AssetController::class, 'destroyCategory'])->name('categories.destroy');

        // Kelola Laporan
        Route::get('/reports/print', [AdminController::class, 'printReport'])->name('admin.reports.print');
        Route::get('/reports/export', [AdminController::class, 'exportReport'])->name('admin.reports.export');

        // Kelola Pengguna (Buat Akun Manual oleh TU)
        Route::get('/users', [UserController::class, 'index'])->name('admin.users.index');
        Route::post('/users', [UserController::class, 'store'])->name('admin.users.store');
        Route::put('/users/{id}', [UserController::class, 'update'])->name('admin.users.update');
        Route::delete('/users/{id}', [UserController::class, 'destroy'])->name('admin.users.destroy');
    });
});

// Redirect Otomatis /home
Route::redirect('/home', '/dashboard');
