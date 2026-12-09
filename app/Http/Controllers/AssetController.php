<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\BorrowRequestDetail;
use App\Models\Category;
use Illuminate\Http\Request;

class AssetController extends Controller
{
    // Tampilkan Halaman Kelola Aset
    public function index()
    {
        $assets = Asset::with('category')->latest()->get();
        $categories = Category::all();
        return view('admin.assets.index', compact('assets', 'categories'));
    }

    // Simpan Barang Baru
    public function store(Request $request)
    {
        $request->validate([
            'category_id' => 'required|exists:categories,id',
            'asset_code' => 'required|string|unique:assets,asset_code',
            'name' => 'required|string|max:255',
            'brand' => 'nullable|string|max:100',
            'total_quantity' => 'required|integer|min:1',
            'storage_location' => 'required|string|max:100',
            'condition' => 'required|in:baik,rusak_ringan,rusak_berat',
        ]);

        Asset::create([
            'category_id' => $request->category_id,
            'asset_code' => $request->asset_code,
            'name' => $request->name,
            'brand' => $request->brand,
            'total_quantity' => $request->total_quantity,
            'available_quantity' => $request->total_quantity, // Stok awal sama dengan total
            'storage_location' => $request->storage_location,
            'condition' => $request->condition,
        ]);

        return back()->with('success', 'Barang inventaris baru berhasil ditambahkan!');
    }

// Update Barang
public function update(Request $request, $id)
{
    $asset = Asset::findOrFail($id);

    $request->validate([
        'category_id' => 'required|exists:categories,id',
        'asset_code' => 'required|string|unique:assets,asset_code,' . $asset->id,
        'name' => 'required|string|max:255',
        'brand' => 'nullable|string|max:100',
        'total_quantity' => 'required|integer|min:1',
        'storage_location' => 'required|string|max:100',
        'condition' => 'required|in:baik,rusak_ringan,rusak_berat',
    ]);

    // Jumlah unit yang sedang dipinjam = total lama - stok tersedia lama
    $borrowed = $asset->total_quantity - $asset->available_quantity;

    // Total baru tidak boleh lebih kecil dari jumlah yang sedang dipinjam
    if ($request->total_quantity < $borrowed) {
        return back()
            ->with('error', "Total unit tidak boleh kurang dari {$borrowed} (jumlah yang sedang dipinjam saat ini).")
            ->withInput();
    }

    $asset->update([
        'category_id' => $request->category_id,
        'asset_code' => $request->asset_code,
        'name' => $request->name,
        'brand' => $request->brand,
        'total_quantity' => $request->total_quantity,
        'available_quantity' => $request->total_quantity - $borrowed,
        'storage_location' => $request->storage_location,
        'condition' => $request->condition,
    ]);

    return back()->with('success', 'Barang inventaris berhasil diperbarui!');
}

public function storeCategory(Request $request)
{
    $request->validate([
        'name' => 'required|string|max:255|unique:categories,name',
    ], [
        'name.unique' => 'Kategori ini sudah ada!',
    ]);

    Category::create([
        'name' => $request->name,
        'slug' => \Illuminate\Support\Str::slug($request->name), // <-- TAMBAHKAN BARIS INI
    ]);

    return back()->with('success', 'Kategori baru berhasil ditambahkan!');
}


// Update Kategori
public function updateCategory(Request $request, $id)
{
    $request->validate([
        'name' => 'required|string|max:255|unique:categories,name,' . $id,
    ], [
        'name.unique' => 'Nama kategori ini sudah digunakan!',
    ]);

    $category = Category::findOrFail($id);
    $category->update([
        'name' => $request->name,
        'slug' => \Illuminate\Support\Str::slug($request->name),
    ]);

    return back()->with('success', 'Kategori berhasil diperbarui!');
}

// Hapus Kategori
public function destroyCategory($id)
{
    $category = Category::findOrFail($id);

    // Cek apakah kategori masih dipakai oleh aset/barang
    // withTrashed: aset yang di-soft-delete masih menyimpan riwayat, jadi kategorinya tidak boleh hilang
    if ($category->assets()->withTrashed()->count() > 0) {
        return back()->with('error', 'Kategori tidak bisa dihapus karena masih digunakan oleh barang inventaris!');
    }

    $category->delete();

    return back()->with('success', 'Kategori berhasil dihapus!');
}

    // Hapus Barang
    public function destroy($id)
    {
        $asset = Asset::findOrFail($id);

        // Jangan hapus barang yang masih ada dalam pengajuan berjalan
        $inUse = BorrowRequestDetail::where('asset_id', $asset->id)
            ->whereHas('borrowRequest', function ($q) {
                $q->whereIn('status', ['pending', 'approved', 'borrowed', 'returning', 'overdue']);
            })
            ->exists();

        if ($inUse) {
            return back()->with('error', 'Barang ini masih ada di pengajuan yang belum selesai, jadi tidak bisa dihapus.');
        }

        // Soft delete: riwayat peminjaman tetap tersimpan. Kode diubah supaya kode yang sama bisa dipakai lagi.
        $asset->asset_code = substr($asset->asset_code, 0, 35) . '~del' . $asset->id;
        $asset->save();
        $asset->delete();

        return back()->with('success', 'Barang inventaris berhasil dihapus.');
    }

}