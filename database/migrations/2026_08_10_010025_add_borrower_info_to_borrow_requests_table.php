<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('borrow_requests', function (Blueprint $table) {
            $table->string('borrower_name', 255)->nullable()->after('user_id');
            $table->string('borrower_status', 50)->nullable()->after('borrower_name');
            $table->string('borrower_unit', 255)->nullable()->after('borrower_status');
        });
    }

    public function down(): void
    {
        Schema::table('borrow_requests', function (Blueprint $table) {
            $table->dropColumn(['borrower_name', 'borrower_status', 'borrower_unit']);
        });
    }
};