<?php

namespace Tests\Feature;

use App\Models\Car;
use App\Models\CarDealer;
use App\Models\CarModel;
use App\Models\Customer;
use App\Models\Manufacturer;
use App\Models\User;
use App\Models\VerifiedUser;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CustomerFavoritesAndVehicleTest extends TestCase
{
    use DatabaseTransactions;

    public function test_customer_can_login_select_vehicle_and_toggle_favorite(): void
    {
        $customerUser = $this->makeUser('customer');
        Customer::query()->create(['user_id' => $customerUser->id]);

        $dealerUser = $this->makeUser('car_dealer');
        VerifiedUser::query()->create(['user_id' => $dealerUser->id]);
        CarDealer::query()->create(['user_id' => $dealerUser->id]);

        $manufacturer = Manufacturer::query()->first()
            ?? Manufacturer::query()->create(['manufacturer_name' => 'QA Manufacturer']);
        $model = CarModel::query()->first()
            ?? CarModel::query()->create([
                'model_name' => 'QA EV',
                'manufacturer_id' => $manufacturer->manufacturer_id,
                'manufacturing_year' => 2025,
                'battery_capacity' => 70,
                'charger_type' => 'CCS2',
            ]);

        $car = Car::query()->create([
            'model_id' => $model->model_id,
            'price' => 10000,
            'car_status' => 'available',
            'description' => 'Transactional API test vehicle',
            'dealer_id' => $dealerUser->id,
        ]);
        $car->review_status = 'approved';
        $car->save();

        $login = $this->postJson('/api/customer/v1/login', [
            'identifier' => $customerUser->email,
            'password' => 'QA-password-123',
        ])->assertOk()->assertJsonPath('data.user.id', $customerUser->id);

        $token = $login->json('data.token');
        $this->assertNotEmpty($token);
        $api = $this->withToken($token);

        $api->putJson('/api/customer/v1/vehicles/current', [
            'model_id' => $model->model_id,
        ])->assertOk()->assertJsonPath('data.model_id', $model->model_id);

        $api->getJson('/api/customer/v1/vehicles')
            ->assertOk()
            ->assertJsonPath('data.current_vehicle.model_id', $model->model_id)
            ->assertJsonPath('data.current_vehicle.battery_capacity', (string) $model->battery_capacity)
            ->assertJsonPath('data.current_vehicle.charger_type', $model->charger_type)
            ->assertJsonPath('data.saved.0.model_id', $model->model_id)
            ->assertJsonFragment(['car_id' => $car->car_id]);

        $favorite = $api->postJson('/api/customer/v1/favorites', [
            'target_type' => 'car',
            'target_id' => $car->car_id,
        ])->assertCreated()
            ->assertJsonPath('data.favoritable_type', 'car')
            ->assertJsonPath('data.favoritable_id', $car->car_id)
            ->assertJsonPath('data.item.car_id', $car->car_id);

        $favoriteId = $favorite->json('data.id');
        $api->getJson('/api/customer/v1/favorites')
            ->assertOk()
            ->assertJsonPath('data.0.id', $favoriteId);
        $api->deleteJson('/api/customer/v1/favorites/'.$favoriteId)->assertOk();

        $api->getJson('/api/customer/v1/bookings')->assertNotFound();
        $api->getJson('/api/customer/v1/station-bookings')->assertNotFound();
    }

    private function makeUser(string $type): User
    {
        static $sequence = 0;
        $sequence++;

        $user = new User();
        $user->name = 'Customer QA '.$sequence;
        $user->email = 'customer-qa-'.$sequence.'-'.uniqid().'@example.test';
        $user->phone = '70000000'.$sequence;
        $user->password = 'QA-password-123';
        $user->user_type = $type;
        $user->email_verified_at = now();
        $user->save();

        return $user;
    }
}
