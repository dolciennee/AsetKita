<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BorrowRequestDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'borrow_request_id',
        'asset_id',
        'quantity',
        'request_type',
        'return_condition',
        'notes',
    ];

    // Relasi ke Header Tiket Peminjaman
    public function borrowRequest()
    {
        return $this->belongsTo(BorrowRequest::class);
    }

    // Relasi ke Master Aset
    // withTrashed: nama barang tetap tampil di riwayat walaupun asetnya sudah dihapus
    public function asset()
    {
        return $this->belongsTo(Asset::class)->withTrashed();
    }
}