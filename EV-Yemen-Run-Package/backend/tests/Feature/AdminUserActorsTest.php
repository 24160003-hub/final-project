<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserActorsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_user_directory_lists_and_opens_each_actor_profile(): void
    {
        $admin = User::factory()->create();
        DB::table('admins')->insert(['admin_id' => $admin->id, 'permission_level' => 'admin']);

        $customer = $this->actor('customer');
        DB::table('customers')->insert(['user_id' => $customer->id, 'current_location' => 'عدن']);

        $dealer = $this->actor('car_dealer');
        $this->verifiedActor($dealer);
        DB::table('car_dealers')->insert(['user_id' => $dealer->id]);
        DB::table('showrooms')->insert([
            'showroom_name' => 'معرض الاختبار',
            'showroom_location' => 'عدن',
            'commercial_registration_number' => 'TEST-1',
            'showroom_address' => 'المنصورة',
            'user_id' => $dealer->id,
        ]);

        $provider = $this->actor('service_provider');
        $this->verifiedActor($provider);
        DB::table('service_providers')->insert([
            'user_id' => $provider->id,
            'service_provider_status' => 'active',
            'service_type' => 'maintenance',
        ]);

        $stationOwner = $this->actor('station_owner');
        $this->verifiedActor($stationOwner);
        DB::table('station_owners')->insert(['user_id' => $stationOwner->id]);

        $this->actingAs($admin, 'web')
            ->get('/admin/users')
            ->assertOk()
            ->assertSee($customer->email)
            ->assertSee($dealer->email)
            ->assertSee($provider->email)
            ->assertSee($stationOwner->email);

        $this->get('/admin/users?user_type=customer')
            ->assertOk()
            ->assertSee($customer->email)
            ->assertDontSee($dealer->email);
        $this->get('/admin/users?search='.$provider->email)
            ->assertOk()
            ->assertSee($provider->email)
            ->assertDontSee($stationOwner->email);

        $this->get('/admin/users/'.$dealer->id)->assertOk()->assertSee('بيانات وكيل السيارات')->assertSee('معرض الاختبار');
        $this->get('/admin/users/'.$provider->id)->assertOk()->assertSee('بيانات مزود الخدمة')->assertSee('maintenance');
        $this->get('/admin/users/'.$stationOwner->id)->assertOk()->assertSee('بيانات مالك المحطات');
    }

    private function actor(string $type): User
    {
        $user = User::factory()->create([
            'email' => $type.'@example.test',
            'password' => Hash::make('ActorPass123!'),
        ]);
        $user->forceFill(['user_type' => $type])->save();

        return $user;
    }

    private function verifiedActor(User $user): void
    {
        DB::table('verified_users')->insert([
            'user_id' => $user->id,
            'request_status' => 'pending',
        ]);
    }
}
