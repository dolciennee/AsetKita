<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Serah terima barang + identitas (NIS/NIP) peminjam Laptop Stand By
        Schema::table('borrow_requests', function (Blueprint $table) {
            $table->timestamp('handed_over_at')->nullable()->after('actual_return_date');
            $table->string('borrower_identity', 50)->nullable()->after('borrower_name');
        });

        // Soft delete: riwayat peminjaman tetap utuh walaupun aset / akun dihapus
        Schema::table('assets', function (Blueprint $table) {
            $table->softDeletes();
        });
        Schema::table('users', function (Blueprint $table) {
            $table->softDeletes();
        });

        // Data lama: alur lama tidak punya langkah "serahkan barang", jadi yang sudah disetujui dianggap sudah diambil
        DB::statement("UPDATE borrow_requests SET status = 'borrowed', handed_over_at = updated_at WHERE status = 'approved'");
    }

    public function down(): void
    {
        DB::statement("UPDATE borrow_requests SET status = 'approved' WHERE status = 'borrowed'");

        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
        Schema::table('assets', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
        Schema::table('borrow_requests', function (Blueprint $table) {
            $table->dropColumn(['handed_over_at', 'borrower_identity']);
        });
    }
};
