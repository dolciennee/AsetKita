<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Asset extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'category_id',
        'asset_code',
        'name',
        'brand',
        'total_quantity',
        'available_quantity',
        'storage_location',
        'condition',
        'image',
    ];

    // Relasi: Aset milik 1 Kategori
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    // Relasi: Aset bisa ada di banyak Detail Peminjaman
    public function borrowDetails()
    {
        return $this->hasMany(BorrowRequestDetail::class);
    }
}