<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'password',
        'identity_number',
        'role',
        'user_type',
        'unit',
        'phone_number',
    ];

    /**
     * Label NIS/NIP/NIK berdasarkan user_type.
     */
    public function getIdentityLabel(): string
    {
        return match($this->user_type) {
            'siswa' => 'NIS',
            'guru'  => 'NIP',
            default => 'NIK',
        };
    }

    protected $hidden = [
        'password',
        'remember_token',
    ];

    // Akun "Laptop Stand By" = laptop bersama di ruang TU/perpus: langsung ke formulir, identitas peminjam diisi manual
    public function isStandby(): bool
    {
        return $this->role === 'standby';
    }

    // Petugas (TU / Sarpras / Staf / Admin) -> masuk ke dashboard admin
    public function isStaff(): bool
    {
        return in_array($this->role, ['tu', 'sarpras', 'staf', 'admin'], true);
    }

    // Akun warga sekolah (peminjam pribadi). Mendukung nilai lama 'user' agar aman untuk data lama.
    public function isBorrower(): bool
    {
        return in_array($this->role, ['peminjam', 'user'], true);
    }

    // Relasi: 1 User (Peminjam) bisa punya banyak Pengajuan Pinjaman
    public function borrowRequests()
    {
        return $this->hasMany(BorrowRequest::class, 'user_id');
    }

    // Relasi: 1 User (TU) bisa menyetujui banyak Pengajuan
    public function approvedRequests()
    {
        return $this->hasMany(BorrowRequest::class, 'approved_by');
    }
}