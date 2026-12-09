<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $isSqlite = DB::getDriverName() === 'sqlite';

        Schema::create('borrow_request_details', function (Blueprint $table) use ($isSqlite) {
            $table->id();
            
            // Relasi ke tabel borrow_requests dan assets
            $table->foreignId('borrow_request_id')->constrained('borrow_requests')->onDelete('cascade');
            $table->foreignId('asset_id')->constrained('assets')->onDelete('cascade');
            
            $table->integer('quantity')->default(1);
            if ($isSqlite) {
                $table->string('return_condition', 30)->nullable();
            } else {
                $table->enum('return_condition', ['baik', 'rusak', 'hilang'])->nullable();
            }
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('borrow_request_details');
    }
};