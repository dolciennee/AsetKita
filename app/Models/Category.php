<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug'];

    // Relasi: 1 Kategori punya banyak Aset
    public function assets()
    {
        return $this->hasMany(Asset::class);
    }
}