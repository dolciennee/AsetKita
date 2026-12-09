<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_and_auth_pages_are_accessible(): void
    {
        $this->get('/')->assertStatus(200)->assertSee('AsetKita');
        $this->get('/login')->assertStatus(200);
        $this->get('/register')->assertStatus(200);
    }

    public function test_self_registration_creates_peminjam_role_and_lowercases_email(): void
    {
        config(['asetkita.register_code' => 'SMK-2026']);

        $response = $this->post('/register', [
            'name' => 'Budi Santoso',
            'email' => '  BUDI@Sekolah.Sch.ID  ',
            'identity_number' => '222310999',
            'user_type' => 'siswa',
            'unit' => 'XI RPL 2',
            'register_code' => 'SMK-2026',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect(route('user.dashboard'));

        $user = User::where('email', 'budi@sekolah.sch.id')->first();
        $this->assertNotNull($user);
        $this->assertSame('peminjam', $user->role);
        $this->assertTrue($user->isBorrower());
        $this->assertFalse($user->isStaff());
        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_rejects_wrong_register_code(): void
    {
        config(['asetkita.register_code' => 'KODE-BENAR']);

        $response = $this->from('/register')->post('/register', [
            'name' => 'Orang Luar',
            'email' => 'luar@example.com',
            'identity_number' => '99999999',
            'user_type' => 'siswa',
            'unit' => 'X TKJ 1',
            'register_code' => 'KODE-SALAH',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors('register_code');
        $this->assertDatabaseMissing('users', ['email' => 'luar@example.com']);
    }

    public function test_login_redirects_according_to_role(): void
    {
        $staff = User::factory()->staff('tu')->create([
            'email' => 'tu@sekolah.sch.id',
            'password' => Hash::make('secret1234'),
        ]);

        $this->post('/login', [
            'email' => 'tu@sekolah.sch.id',
            'password' => 'secret1234',
        ])->assertRedirect(route('admin.dashboard'));

        $this->post('/logout')->assertRedirect('/login');

        $borrower = User::factory()->create([
            'email' => 'siswa@sekolah.sch.id',
            'password' => Hash::make('secret1234'),
            'role' => 'peminjam',
        ]);

        $this->post('/login', [
            'email' => 'SISWA@SEKOLAH.SCH.ID',
            'password' => 'secret1234',
        ])->assertRedirect(route('user.dashboard'));

        $this->assertAuthenticatedAs($borrower);
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        User::factory()->create([
            'email' => 'siswa@sekolah.sch.id',
            'password' => Hash::make('benar12345'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login', [
                'email' => 'siswa@sekolah.sch.id',
                'password' => 'salah-password',
            ])->assertSessionHasErrors('email');
        }

        // Percobaan ke-6 diblokir oleh rate limiter
        $response = $this->from('/login')->post('/login', [
            'email' => 'siswa@sekolah.sch.id',
            'password' => 'benar12345',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Terlalu banyak percobaan login', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_database_seeder_creates_new_accounts_without_hardcoded_password(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $users = User::all();
        $this->assertCount(5, $users);
        $this->assertDatabaseHas('users', ['email' => 'admin.tu@asetkita.sch.id', 'role' => 'tu']);
        $this->assertDatabaseHas('users', ['email' => 'sarpras.aset@asetkita.sch.id', 'role' => 'sarpras']);
        $this->assertDatabaseHas('users', ['email' => 'kiosk.standby@asetkita.sch.id', 'role' => 'standby']);
        $this->assertDatabaseHas('users', ['email' => 'siswa.peminjam@asetkita.sch.id', 'role' => 'peminjam']);
        $this->assertDatabaseHas('users', ['email' => 'guru.peminjam@asetkita.sch.id', 'role' => 'peminjam']);

        foreach ($users as $user) {
            $this->assertFalse(Hash::check('password123', $user->password));
        }
    }
}
