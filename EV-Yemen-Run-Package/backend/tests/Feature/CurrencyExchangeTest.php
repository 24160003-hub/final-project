<?php

namespace Tests\Feature;

use App\Models\CurrencyExchangeService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CurrencyExchangeTest extends TestCase
{
    public function test_active_rates_and_historical_snapshot(): void
    {
        $connection = DB::connection();
        if ($connection->getDriverName() !== 'sqlite' || $connection->getDatabaseName() !== ':memory:') {
            $this->markTestSkipped('Requires an isolated in-memory SQLite database.');
        }

        $connection->getSchemaBuilder()->create('currency_exchange_rates', function (Blueprint $table) {
            $table->id();
            $table->decimal('usd_to_yer', 14, 6);
            $table->decimal('sar_to_yer', 14, 6);
            $table->dateTime('effective_at');
        });
        $connection->table('currency_exchange_rates')->insert([
            'usd_to_yer' => 535, 'sar_to_yer' => 141, 'effective_at' => now()->subDay(),
        ]);
        $service = app(CurrencyExchangeService::class);
        $snapshot = $service->snapshot(535, 'YER');
        $this->assertEquals(1, $snapshot['base_usd_amount']);
        $this->assertEquals(3.79, $service->convert(1, 'USD', 'SAR'));

        $connection->table('currency_exchange_rates')->insert([
            'usd_to_yer' => 600, 'sar_to_yer' => 150, 'effective_at' => now(),
        ]);
        $this->assertEquals(4, $service->convert(1, 'USD', 'SAR'));
        $this->assertEquals(1, $snapshot['base_usd_amount']);
        $this->assertNotEquals($service->current()->id, $snapshot['exchange_rate_id']);
    }
}
