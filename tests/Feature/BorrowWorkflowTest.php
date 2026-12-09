<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\BorrowRequest;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BorrowWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function makeAsset(array $overrides = []): Asset
    {
        $category = Category::firstOrCreate(
            ['slug' => 'elektronik'],
            ['name' => 'Elektronik']
        );

        return Asset::create(array_merge([
            'category_id' => $category->id,
            'asset_code' => 'AST-' . uniqid(),
            'name' => 'Proyektor Epson',
            'brand' => 'Epson',
            'total_quantity' => 5,
            'available_quantity' => 5,
            'storage_location' => 'Ruang TU',
            'condition' => 'baik',
        ], $overrides));
    }

    public function test_full_borrow_approve_handover_and_return_workflow(): void
    {
        $borrower = User::factory()->create([
            'name' => 'Ani Siswa',
            'identity_number' => '222310001',
            'role' => 'peminjam',
            'user_type' => 'siswa',
            'unit' => 'XI RPL 1',
        ]);
        $tu = User::factory()->staff('tu')->create();

        $projector = $this->makeAsset(['name' => 'Proyektor', 'total_quantity' => 5, 'available_quantity' => 5]);
        $marker = $this->makeAsset(['name' => 'Spidol', 'total_quantity' => 10, 'available_quantity' => 10]);

        // 1. Peminjam mengajukan 2 barang: 2 proyektor (dipinjam) + 3 spidol (habis pakai)
        $this->actingAs($borrower)->post('/borrow', [
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(2)->toDateString(),
            'purpose' => 'Presentasi kelompok',
            'items' => [
                ['asset_id' => $projector->id, 'quantity' => 2, 'type' => 'peminjam'],
                ['asset_id' => $marker->id, 'quantity' => 3, 'type' => 'permintaan'],
            ],
        ])->assertRedirect(route('user.dashboard'))->assertSessionHas('success');

        $req = BorrowRequest::with('details')->firstOrFail();
        $this->assertSame('pending', $req->status);
        $this->assertSame('Ani Siswa', $req->borrower_name);
        $this->assertSame('222310001', $req->borrower_identity);
        $this->assertCount(2, $req->details);

        // 2. TU menyetujui pengajuan -> stok berkurang (spidol juga mengurangi total_quantity)
        $this->actingAs($tu)->post(route('admin.approve', $req->id))
            ->assertSessionHas('success');

        $req->refresh();
        $projector->refresh();
        $marker->refresh();

        $this->assertSame('approved', $req->status);
        $this->assertSame($tu->id, $req->approved_by);
        $this->assertSame(3, $projector->available_quantity);
        $this->assertSame(5, $projector->total_quantity);
        $this->assertSame(7, $marker->available_quantity);
        $this->assertSame(7, $marker->total_quantity);

        // 2b. Klik ACC dua kali tidak memotong stok lagi
        $this->actingAs($tu)->post(route('admin.approve', $req->id))
            ->assertSessionHas('error');
        $this->assertSame(3, $projector->fresh()->available_quantity);

        // 3. TU menyerahkan barang -> status jadi borrowed
        $this->actingAs($tu)->post(route('admin.handover', $req->id))
            ->assertSessionHas('success');
        $this->assertSame('borrowed', $req->fresh()->status);
        $this->assertNotNull($req->fresh()->handed_over_at);

        // 4. Peminjam mengajukan pengembalian (hanya barang bertipe 'peminjam')
        $projectorDetail = $req->details->firstWhere('asset_id', $projector->id);

        $this->actingAs($borrower)->post(route('user.return', $req->id), [
            'conditions' => [$projectorDetail->id => 'baik'],
            'notes' => [$projectorDetail->id => 'Lengkap dengan kabel HDMI'],
        ])->assertSessionHas('success');

        $this->assertSame('returning', $req->fresh()->status);
        $this->assertSame('baik', $projectorDetail->fresh()->return_condition);

        // 5. TU konfirmasi pengembalian -> stok proyektor kembali, spidol tetap
        $this->actingAs($tu)->post(route('admin.return', $req->id))
            ->assertSessionHas('success');

        $this->assertSame('completed', $req->fresh()->status);
        $this->assertNotNull($req->fresh()->actual_return_date);
        $this->assertSame(5, $projector->fresh()->available_quantity);
        $this->assertSame(5, $projector->fresh()->total_quantity);
        $this->assertSame(7, $marker->fresh()->available_quantity);
        $this->assertSame(7, $marker->fresh()->total_quantity);
    }

    public function test_consumable_only_handover_completes_immediately(): void
    {
        $borrower = User::factory()->create();
        $tu = User::factory()->staff('tu')->create();
        $paper = $this->makeAsset(['name' => 'Kertas A4', 'total_quantity' => 10, 'available_quantity' => 10]);

        $this->actingAs($borrower)->post('/borrow', [
            'start_date' => now()->toDateString(),
            'purpose' => 'Cetak tugas',
            'items' => [
                ['asset_id' => $paper->id, 'quantity' => 2, 'type' => 'permintaan'],
            ],
        ])->assertSessionHas('success');

        $req = BorrowRequest::firstOrFail();
        $this->actingAs($tu)->post(route('admin.approve', $req->id))->assertSessionHas('success');
        $this->actingAs($tu)->post(route('admin.handover', $req->id))->assertSessionHas('success');

        $req->refresh();
        $this->assertSame('completed', $req->status);
        $this->assertNotNull($req->actual_return_date);
        $this->assertSame(8, $paper->fresh()->total_quantity);
        $this->assertSame(8, $paper->fresh()->available_quantity);
    }

    public function test_cancel_approved_request_restores_stock(): void
    {
        $borrower = User::factory()->create();
        $tu = User::factory()->staff('tu')->create();
        $camera = $this->makeAsset(['name' => 'Kamera DSLR', 'total_quantity' => 3, 'available_quantity' => 3]);

        $this->actingAs($borrower)->post('/borrow', [
            'start_date' => now()->toDateString(),
            'purpose' => 'Dokumentasi',
            'items' => [
                ['asset_id' => $camera->id, 'quantity' => 2, 'type' => 'peminjam'],
            ],
        ]);

        $req = BorrowRequest::firstOrFail();
        $this->actingAs($tu)->post(route('admin.approve', $req->id));
        $this->assertSame(1, $camera->fresh()->available_quantity);

        $this->actingAs($tu)->post(route('admin.cancel', $req->id))
            ->assertSessionHas('success');

        $this->assertSame('rejected', $req->fresh()->status);
        $this->assertSame(3, $camera->fresh()->available_quantity);
    }

    public function test_lost_or_severely_damaged_return_decrements_total_quantity(): void
    {
        $borrower = User::factory()->create();
        $tu = User::factory()->staff('tu')->create();
        $cable = $this->makeAsset(['name' => 'Kabel Roll', 'total_quantity' => 4, 'available_quantity' => 4]);

        $this->actingAs($borrower)->post('/borrow', [
            'start_date' => now()->toDateString(),
            'purpose' => 'Upacara',
            'items' => [
                ['asset_id' => $cable->id, 'quantity' => 1, 'type' => 'peminjam'],
            ],
        ]);

        $req = BorrowRequest::with('details')->firstOrFail();
        $detail = $req->details->first();

        $this->actingAs($tu)->post(route('admin.approve', $req->id));
        $this->actingAs($tu)->post(route('admin.handover', $req->id));

        $this->actingAs($borrower)->post(route('user.return', $req->id), [
            'conditions' => [$detail->id => 'hilang'],
        ])->assertSessionHas('success');

        // Reject return mengembalikan status ke borrowed
        $this->actingAs($tu)->post(route('admin.return.reject', $req->id))
            ->assertSessionHas('success');
        $this->assertSame('borrowed', $req->fresh()->status);
        $this->assertNull($detail->fresh()->return_condition);

        // Ajukan ulang lalu konfirmasi hilang -> total_quantity berkurang, available_quantity tidak bertambah
        $this->actingAs($borrower)->post(route('user.return', $req->id), [
            'conditions' => [$detail->id => 'hilang'],
        ]);
        $this->actingAs($tu)->post(route('admin.return', $req->id))
            ->assertSessionHas('success');

        $cable->refresh();
        $this->assertSame(3, $cable->total_quantity);
        $this->assertSame(3, $cable->available_quantity);
    }

    public function test_standby_return_verifies_borrower_identity_and_blocks_insufficient_stock(): void
    {
        $standby = User::factory()->standby()->create();
        $tu = User::factory()->staff('tu')->create();
        $speaker = $this->makeAsset(['name' => 'Speaker', 'total_quantity' => 2, 'available_quantity' => 2]);

        // Gagal jika melebihi stok
        $this->actingAs($standby)->post('/borrow', [
            'borrower_name' => 'Citra',
            'borrower_identity' => '222310777',
            'borrower_status' => 'siswa',
            'borrower_unit' => 'XII IPA 1',
            'start_date' => now()->toDateString(),
            'purpose' => 'Lomba',
            'items' => [
                ['asset_id' => $speaker->id, 'quantity' => 5, 'type' => 'peminjam'],
            ],
        ])->assertSessionHas('error');

        // Berhasil dengan jumlah valid
        $this->actingAs($standby)->post('/borrow', [
            'borrower_name' => 'Citra',
            'borrower_identity' => '222310777',
            'borrower_status' => 'siswa',
            'borrower_unit' => 'XII IPA 1',
            'start_date' => now()->toDateString(),
            'purpose' => 'Lomba',
            'items' => [
                ['asset_id' => $speaker->id, 'quantity' => 1, 'type' => 'peminjam'],
            ],
        ])->assertSessionHas('success');

        $req = BorrowRequest::with('details')->firstOrFail();
        $detail = $req->details->first();

        $this->actingAs($tu)->post(route('admin.approve', $req->id));
        $this->actingAs($tu)->post(route('admin.handover', $req->id));

        // NIS/NIP salah ditolak
        $this->actingAs($standby)->post(route('user.return', $req->id), [
            'identity' => '000000000',
            'conditions' => [$detail->id => 'baik'],
        ])->assertSessionHas('error');
        $this->assertSame('borrowed', $req->fresh()->status);

        // NIS/NIP cocok diterima
        $this->actingAs($standby)->post(route('user.return', $req->id), [
            'identity' => '222310777',
            'conditions' => [$detail->id => 'baik'],
        ])->assertSessionHas('success');
        $this->assertSame('returning', $req->fresh()->status);
    }

    public function test_overdue_attributes_are_computed_from_end_date(): void
    {
        $borrower = User::factory()->create();

        $overdue = BorrowRequest::create([
            'ticket_number' => 'TRX-OVERDUE-1',
            'user_id' => $borrower->id,
            'borrower_name' => $borrower->name,
            'purpose' => 'Tes terlambat',
            'start_date' => now()->subDays(5)->toDateString(),
            'end_date' => now()->subDays(2)->toDateString(),
            'status' => 'borrowed',
        ]);

        $this->assertTrue($overdue->is_overdue);
        $this->assertSame(2, $overdue->overdue_days);

        $onTime = BorrowRequest::create([
            'ticket_number' => 'TRX-ONTIME-1',
            'user_id' => $borrower->id,
            'borrower_name' => $borrower->name,
            'purpose' => 'Tes tepat waktu',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(2)->toDateString(),
            'status' => 'borrowed',
        ]);

        $this->assertFalse($onTime->is_overdue);
        $this->assertSame(0, $onTime->overdue_days);
    }
}
