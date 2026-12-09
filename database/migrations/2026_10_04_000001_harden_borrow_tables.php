<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Jenis permintaan per barang (peminjam = dipinjam & dikembalikan, permintaan = habis pakai).
        //    Sebelumnya field ini dikirim form tetapi tidak pernah tersimpan.
        if (! Schema::hasColumn('borrow_request_details', 'request_type')) {
            Schema::table('borrow_request_details', function (Blueprint $table) {
                $table->string('request_type', 20)->default('peminjam')->after('quantity');
            });
        }

        // 2. Tanggal kembali bersifat opsional di form -> kolom harus boleh NULL
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE borrow_requests MODIFY end_date DATE NULL');
        }

        // 3. Index untuk query dashboard yang sering memfilter status
        Schema::table('borrow_requests', function (Blueprint $table) {
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::table('borrow_requests', function (Blueprint $table) {
            $table->dropIndex(['status']);
        });

        DB::statement('UPDATE borrow_requests SET end_date = start_date WHERE end_date IS NULL');
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE borrow_requests MODIFY end_date DATE NOT NULL');
        }

        if (Schema::hasColumn('borrow_request_details', 'request_type')) {
            Schema::table('borrow_request_details', function (Blueprint $table) {
                $table->dropColumn('request_type');
            });
        }
    }
};
