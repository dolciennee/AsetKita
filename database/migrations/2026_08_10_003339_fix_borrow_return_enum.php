<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;


return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        // Tambahkan status 'returning' (menunggu konfirmasi TU setelah peminjam ajukan pengembalian)
        DB::statement("ALTER TABLE borrow_requests MODIFY COLUMN status ENUM('pending','approved','rejected','borrowed','returning','completed','overdue') NOT NULL DEFAULT 'pending'");

        // Samakan pilihan kondisi barang saat dikembalikan dengan yang dipakai form
        DB::statement("ALTER TABLE borrow_request_details MODIFY COLUMN return_condition ENUM('baik','rusak_ringan','rusak_berat','hilang') NULL");
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        DB::statement("ALTER TABLE borrow_requests MODIFY COLUMN status ENUM('pending','approved','rejected','borrowed','completed','overdue') NOT NULL DEFAULT 'pending'");
        DB::statement("ALTER TABLE borrow_request_details MODIFY COLUMN return_condition ENUM('baik','rusak','hilang') NULL");
    }
};
