<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_log_in_with_normalized_email_keep_session_access_and_log_out(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@example.test',
            'password' => Hash::make('ValidPassword123!'),
        ]);
        DB::table('admins')->insert(['admin_id' => $user->id, 'permission_level' => 'admin']);

        $this->post('/admin/login', [
            'email' => '  ADMIN@EXAMPLE.TEST  ',
            'password' => 'ValidPassword123!',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user, 'web');
        $this->get('/admin/dashboard')->assertOk();
        $this->get('/admin/reports')->assertOk();
        $this->get('/admin/users')->assertOk();
        $this->get('/admin/dashboard')->assertOk();
        $this->assertAuthenticatedAs($user, 'web');

        $this->post('/logout')->assertRedirect(route('admin.login'));
        $this->assertGuest();
        $this->get('/admin/reports')->assertRedirect('/admin/login');
    }

    public function test_non_admin_user_cannot_log_in_to_admin_routes(): void
    {
        User::factory()->create([
            'email' => 'user@example.test',
            'password' => Hash::make('ValidPassword123!'),
        ]);

        $this->from('/admin/login')->post('/admin/login', [
            'email' => 'user@example.test',
            'password' => 'ValidPassword123!',
        ])->assertRedirect('/admin/login')->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->get('/admin/reports')->assertRedirect('/admin/login');
    }
}
