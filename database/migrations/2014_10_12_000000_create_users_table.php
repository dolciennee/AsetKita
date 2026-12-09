<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $isSqlite = DB::getDriverName() === 'sqlite';

        Schema::create('users', function (Blueprint $table) use ($isSqlite) {
            $table->id();
            $table->string('name');
            if ($isSqlite) {
                $table->string('email')->unique()->nullable();
            } else {
                $table->string('email')->unique();
            }
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('identity_number', 50)->unique()->nullable();
            if ($isSqlite) {
                $table->string('role')->default('peminjam');
                $table->string('user_type')->default('siswa');
            } else {
                $table->enum('role', ['peminjam', 'tu', 'sarpras'])->default('peminjam');
                $table->enum('user_type', ['siswa', 'guru', 'staf'])->default('siswa');
            }
            $table->string('phone_number', 20)->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};