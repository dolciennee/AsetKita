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

        Schema::create('borrow_requests', function (Blueprint $table) use ($isSqlite) {
            $table->id();
            $table->string('ticket_number', 50)->unique();
            
            // Relasi ke tabel users (Peminjam & Petugas TU)
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            
            $table->text('purpose');
            $table->date('start_date');
            if ($isSqlite) {
                $table->date('end_date')->nullable();
                $table->date('actual_return_date')->nullable();
                $table->string('status', 30)->default('pending');
            } else {
                $table->date('end_date');
                $table->date('actual_return_date')->nullable();
                $table->enum('status', ['pending', 'approved', 'rejected', 'borrowed', 'completed', 'overdue'])->default('pending');
            }
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('borrow_requests');
    }
};