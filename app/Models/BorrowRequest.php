<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class BorrowRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'ticket_number',
        'user_id',
        'approved_by',
        'borrower_name',
        'borrower_identity',
        'borrower_status',
        'borrower_unit',
        'purpose',
        'start_date',
        'end_date',
        'actual_return_date',
        'handed_over_at',
        'status',
        'rejection_reason',
    ];

    // Relasi: Pengajuan milik 1 User (Peminjam)
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    // Terlambat = sedang dipinjam (sudah diserahkan), punya tanggal kembali, dan tanggal itu sudah lewat.
    // Dihitung langsung dari tanggal, jadi tidak perlu cron / scheduler di hosting.
    public function getIsOverdueAttribute(): bool
    {
        return $this->status === 'borrowed'
            && ! empty($this->end_date)
            && Carbon::parse($this->end_date)->endOfDay()->isPast();
    }

    public function getOverdueDaysAttribute(): int
    {
        return $this->is_overdue ? (int) Carbon::parse($this->end_date)->startOfDay()->diffInDays(today()) : 0;
    }

    public function asset()
    {
        return $this->belongsTo(Asset::class, 'asset_id');
    }

    // Relasi: Pengajuan disetujui oleh 1 User (Petugas TU)
    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by')->withTrashed();
    }

    // Relasi: 1 Tiket Pengajuan punya banyak Item Barang
    public function details()
    {
        return $this->hasMany(BorrowRequestDetail::class);
    }
}