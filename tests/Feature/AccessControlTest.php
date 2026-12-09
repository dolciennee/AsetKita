<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_from_protected_routes(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->get('/admin/assets')->assertRedirect('/login');
        $this->get('/admin/users')->assertRedirect('/login');
    }

    public function test_borrower_with_peminjam_or_legacy_user_role_cannot_access_admin_routes(): void
    {
        foreach (['peminjam', 'user'] as $role) {
            $borrower = User::factory()->create(['role' => $role]);

            $this->actingAs($borrower)->get('/admin/dashboard')->assertForbidden();
            $this->actingAs($borrower)->get('/admin/assets')->assertForbidden();
            $this->actingAs($borrower)->get('/admin/users')->assertForbidden();
            $this->actingAs($borrower)->get('/admin/reports/print')->assertForbidden();
            $this->actingAs($borrower)->get('/admin/reports/export')->assertForbidden();

            // Namun dapat mengakses dashboard & form peminjaman
            $this->actingAs($borrower)->get('/dashboard')->assertStatus(200);
            $this->actingAs($borrower)->get('/peminjaman')->assertStatus(200);
        }
    }

    public function test_standby_account_cannot_access_admin_routes_and_sees_borrow_form_on_dashboard(): void
    {
        $standby = User::factory()->standby()->create();

        $this->actingAs($standby)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($standby)->get('/dashboard')->assertStatus(200);
        $this->actingAs($standby)->get('/pengembalian')->assertStatus(200);
        $this->actingAs($standby)->get('/peminjaman')->assertRedirect(route('user.dashboard'));
    }

    public function test_staff_cannot_submit_borrow_or_return_as_borrower(): void
    {
        $staff = User::factory()->staff('tu')->create();

        $this->actingAs($staff)->get('/dashboard')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($staff)->post('/borrow', [])->assertForbidden();
        $this->actingAs($staff)->post('/return-request/1', [])->assertForbidden();
        $this->actingAs($staff)->get('/admin/dashboard')->assertStatus(200);
    }

    public function test_security_headers_are_attached_to_responses(): void
    {
        $response = $this->get('/');

        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }
}
