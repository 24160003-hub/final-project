<?php

namespace Tests\Feature;

use Tests\TestCase;

class CustomerApiAuthenticationContractTest extends TestCase
{
    public function test_customer_state_mutations_and_reads_require_authentication(): void
    {
        $this->getJson('/api/customer/v1/favorites')->assertUnauthorized();
        $this->postJson('/api/customer/v1/favorites', [
            'target_type' => 'station',
            'target_id' => 1,
        ])->assertUnauthorized();

        $this->getJson('/api/customer/v1/bookings')->assertNotFound();
        $this->postJson('/api/customer/v1/station-bookings', [])->assertNotFound();

        $this->getJson('/api/customer/v1/vehicles')->assertUnauthorized();
        $this->getJson('/api/customer/v1/vehicles/current')->assertUnauthorized();
        $this->putJson('/api/customer/v1/vehicles/current', [
            'model_id' => 1,
        ])->assertUnauthorized();
    }
}
