<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DemoBookingSchemaMigrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default'=>'sqlite','database.connections.sqlite'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'','foreign_key_constraints'=>false]]);
        DB::purge('sqlite');DB::setDefaultConnection('sqlite');
        Schema::create('customers',function(Blueprint $t){$t->unsignedBigInteger('user_id')->primary();});
        Schema::create('car_dealers',function(Blueprint $t){$t->unsignedBigInteger('user_id')->primary();});
        Schema::create('bookings',function(Blueprint $t){$t->id('booking_id');$t->date('booking_date');$t->string('booking_status');$t->date('receipt_date');$t->unsignedBigInteger('customer_id');$t->unsignedBigInteger('car_id');});
        Schema::create('payments',function(Blueprint $t){$t->id('payment_id');$t->decimal('paid_amount',12,2);$t->string('payment_status');$t->string('payment_method');$t->date('payment_date');$t->unsignedBigInteger('booking_id')->unique();});
        DB::table('customers')->insert([['user_id'=>41],['user_id'=>42]]);
        DB::table('bookings')->insert(['booking_date'=>'2026-12-01','booking_status'=>'confirmed','receipt_date'=>'2026-12-02','customer_id'=>41,'car_id'=>75]);
    }

    public function test_migration_only_adds_wallet_flow_and_preserves_existing_booking(): void
    {
        $migration=require database_path('migrations/2026_12_16_000002_create_demo_wallet_booking_payment_flow.php');
        $migration->up();
        $this->assertDatabaseHas('bookings',['booking_id'=>1,'customer_id'=>41,'car_id'=>75,'booking_status'=>'confirmed']);
        $this->assertDatabaseHas('customer_wallets',['customer_id'=>41,'balance'=>0,'reserved_balance'=>0,'currency'=>'USD']);
        $this->assertDatabaseHas('customer_wallets',['customer_id'=>42,'balance'=>0,'reserved_balance'=>0,'currency'=>'USD']);
        $this->assertTrue(Schema::hasColumn('payments','reference_number'));
        $this->assertTrue(Schema::hasTable('wallet_transactions'));
        $this->assertTrue(Schema::hasTable('booking_payment_otps'));
    }
}
