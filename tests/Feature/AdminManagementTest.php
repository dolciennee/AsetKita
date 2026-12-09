<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\BorrowRequest;
use App\Models\BorrowRequestDetail;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_crud_categories_and_assets_with_safety_checks(): void
    {
        $tu = User::factory()->staff('tu')->create();

        // Buat kategori
        $this->actingAs($tu)->post(route('categories.store'), [
            'name' => 'Audio Visual',
        ])->assertSessionHas('success');

        $category = Category::where('slug', 'audio-visual')->firstOrFail();

        // Buat aset
        $this->actingAs($tu)->post(route('admin.assets.store'), [
            'category_id' => $category->id,
            'asset_code' => 'AST-AV-001',
            'name' => 'Mikrofon Wireless',
            'brand' => 'Shure',
            'total_quantity' => 5,
            'storage_location' => 'Ruang TU',
            'condition' => 'baik',
        ])->assertSessionHas('success');

        $asset = Asset::where('asset_code', 'AST-AV-001')->firstOrFail();
        $this->assertSame(5, $asset->available_quantity);

        // Simulasikan 3 unit sedang dipinjam -> update total_quantity < 3 harus ditolak
        $asset->update(['available_quantity' => 2]);

        $this->actingAs($tu)->put(route('admin.assets.update', $asset->id), [
            'category_id' => $category->id,
            'asset_code' => 'AST-AV-001',
            'name' => 'Mikrofon Wireless',
            'brand' => 'Shure',
            'total_quantity' => 2,
            'storage_location' => 'Ruang TU',
            'condition' => 'baik',
        ])->assertSessionHas('error');

        // Update total_quantity = 6 -> available_quantity harus jadi 3
        $this->actingAs($tu)->put(route('admin.assets.update', $asset->id), [
            'category_id' => $category->id,
            'asset_code' => 'AST-AV-001',
            'name' => 'Mikrofon Wireless Pro',
            'brand' => 'Shure',
            'total_quantity' => 6,
            'storage_location' => 'Gudang Sarpras',
            'condition' => 'baik',
        ])->assertSessionHas('success');

        $this->assertSame(3, $asset->fresh()->available_quantity);

        // Kategori masih dipakai aset -> tidak bisa dihapus
        $this->actingAs($tu)->delete(route('categories.destroy', $category->id))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id' => $category->id]);

        // Soft delete aset yang tidak sedang ada di pengajuan aktif
        $this->actingAs($tu)->delete(route('admin.assets.destroy', $asset->id))
            ->assertSessionHas('success');
        $this->assertSoftDeleted('assets', ['id' => $asset->id]);
    }

    public function test_staff_cannot_delete_asset_with_active_borrow_request(): void
    {
        $tu = User::factory()->staff('tu')->create();
        $borrower = User::factory()->create();
        $category = Category::create(['name' => 'Elektronik', 'slug' => 'elektronik']);
        $asset = Asset::create([
            'category_id' => $category->id,
            'asset_code' => 'AST-001',
            'name' => 'Laptop',
            'total_quantity' => 2,
            'available_quantity' => 1,
            'storage_location' => 'Lab',
            'condition' => 'baik',
        ]);

        $req = BorrowRequest::create([
            'ticket_number' => 'TRX-ACTIVE-1',
            'user_id' => $borrower->id,
            'borrower_name' => $borrower->name,
            'purpose' => 'Ujian',
            'start_date' => now()->toDateString(),
            'status' => 'borrowed',
        ]);

        BorrowRequestDetail::create([
            'borrow_request_id' => $req->id,
            'asset_id' => $asset->id,
            'quantity' => 1,
            'request_type' => 'peminjam',
        ]);

        $this->actingAs($tu)->delete(route('admin.assets.destroy', $asset->id))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('assets', ['id' => $asset->id, 'deleted_at' => null]);
    }

    public function test_staff_user_management_creates_peminjam_and_blocks_self_delete(): void
    {
        $tu = User::factory()->staff('tu')->create();

        // Buat akun warga sekolah (siswa) -> role harus 'peminjam', user_type 'siswa'
        $this->actingAs($tu)->post(route('admin.users.store'), [
            'name' => 'Dina Siswa',
            'email' => 'DINA@Sekolah.Sch.ID',
            'role' => 'siswa',
            'unit' => 'X RPL 1',
            'password' => 'password123',
        ])->assertSessionHas('success');

        $dina = User::where('email', 'dina@sekolah.sch.id')->firstOrFail();
        $this->assertSame('peminjam', $dina->role);
        $this->assertSame('siswa', $dina->user_type);

        // Tidak boleh menghapus akun sendiri
        $this->actingAs($tu)->delete(route('admin.users.destroy', $tu->id))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $tu->id, 'deleted_at' => null]);

        // Boleh menghapus akun lain yang tidak punya pengajuan aktif
        $this->actingAs($tu)->delete(route('admin.users.destroy', $dina->id))
            ->assertSessionHas('success');
        $this->assertSoftDeleted('users', ['id' => $dina->id]);
    }

    public function test_print_and_excel_export_reports_work(): void
    {
        $tu = User::factory()->staff('tu')->create();
        $category = Category::create(['name' => 'Acara', 'slug' => 'acara']);
        Asset::create([
            'category_id' => $category->id,
            'asset_code' => 'AST-ACR-01',
            'name' => 'Tenda Lipat',
            'brand' => 'Krisbow',
            'total_quantity' => 2,
            'available_quantity' => 2,
            'storage_location' => 'Gudang',
            'condition' => 'baik',
        ]);

        $this->actingAs($tu)->get(route('admin.reports.print'))
            ->assertStatus(200)
            ->assertSee('Tenda Lipat');

        $response = $this->actingAs($tu)->get(route('admin.reports.export'));
        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $file = $response->baseResponse->getFile();
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($file->getPathname()) === true);
        $sheet1 = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        $this->assertIsString($sheet1);
        $this->assertStringContainsString('Tenda Lipat', $sheet1);
    }
}
