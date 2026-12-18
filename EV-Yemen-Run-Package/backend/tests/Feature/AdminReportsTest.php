<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_reports_are_restricted_to_admins(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/reports')->assertForbidden();
    }

    public function test_admin_can_open_reports_and_export_filtered_xlsx(): void
    {
        $user = User::factory()->create();
        DB::table('admins')->insert(['admin_id' => $user->id, 'permission_level' => 'admin']);
        $this->actingAs($user)->get('/admin/reports?period=custom&from=2026-12-01&to=2026-12-16')->assertOk()->assertSee('التقارير والتحليلات');
        $this->actingAs($user)->get('/admin/reports/export.xlsx?period=custom&from=2026-12-01&to=2026-12-16')->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_custom_period_rejects_reversed_dates(): void
    {
        $user = User::factory()->create();
        DB::table('admins')->insert(['admin_id' => $user->id, 'permission_level' => 'admin']);
        $this->actingAs($user)->get('/admin/reports?period=custom&from=2026-12-17&to=2026-12-16')->assertSessionHasErrors('to');
    }
}
