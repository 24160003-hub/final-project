<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CarDealerChatApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => false,
        ]]);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');
        Schema::create('users', function (Blueprint $table): void {
            $table->id(); $table->string('name'); $table->string('email'); $table->timestamp('email_verified_at')->nullable();
            $table->string('password'); $table->string('user_type'); $table->string('status')->default('active');
            $table->timestamps();
        });
        Schema::create('verified_users', function (Blueprint $table): void { $table->unsignedBigInteger('user_id')->primary(); $table->string('request_status'); });
        Schema::create('car_dealers', function (Blueprint $table): void { $table->unsignedBigInteger('user_id')->primary(); });
        Schema::create('customers', function (Blueprint $table): void { $table->unsignedBigInteger('user_id')->primary(); $table->string('current_location')->nullable(); });
        Schema::create('chat_rooms', function (Blueprint $table): void {
            $table->increments('room_id'); $table->string('sender_type'); $table->date('creation_date');
            $table->unsignedBigInteger('customer_id'); $table->unsignedBigInteger('dealer_id');
        });
        Schema::create('conversations', function (Blueprint $table): void {
            $table->increments('conversation_id'); $table->dateTime('date_time'); $table->string('status');
            $table->string('sender_type')->nullable(); $table->text('content'); $table->unsignedInteger('room_id');
        });
    }

    public function test_dealer_lists_and_reads_only_their_customer_chats(): void
    {
        $dealer = $this->dealer();
        $otherDealer = $this->dealer('other-dealer@example.test');
        $customerId = $this->customer();
        $ownRoom = $this->room($customerId, $dealer->id);
        $otherRoom = $this->room($customerId, $otherDealer->id);
        DB::table('conversations')->insert([
            ['date_time' => '2026-12-02 10:00:00', 'status' => 'sent', 'sender_type' => 'customer', 'content' => 'أريد الاستفسار عن السيارة', 'room_id' => $ownRoom],
            ['date_time' => '2026-12-02 10:01:00', 'status' => 'sent', 'sender_type' => 'car_dealer', 'content' => 'أهلًا بك', 'room_id' => $ownRoom],
            ['date_time' => '2026-12-02 10:02:00', 'status' => 'sent', 'sender_type' => 'customer', 'content' => 'رسالة خاصة بوكيل آخر', 'room_id' => $otherRoom],
        ]);

        $this->actingAs($dealer)->getJson('/api/auth/car-dealer/chats')
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ownRoom)
            ->assertJsonPath('data.0.customer.name', 'Customer One')
            ->assertJsonPath('data.0.last_message', 'أهلًا بك');
        $this->getJson('/api/auth/car-dealer/chats/'.$ownRoom)
            ->assertOk()->assertJsonCount(2, 'data.messages')
            ->assertJsonPath('data.messages.0.sender_type', 'customer')
            ->assertJsonPath('data.messages.0.sender_id', $customerId)
            ->assertJsonPath('data.messages.1.sender_type', 'car_dealer')
            ->assertJsonPath('data.messages.1.sender_id', $dealer->id);
        $this->getJson('/api/auth/car-dealer/chats/'.$otherRoom)->assertNotFound();
    }

    public function test_dealer_reply_is_stored_with_sender_and_other_accounts_are_blocked(): void
    {
        $dealer = $this->dealer();
        $roomId = $this->room($this->customer(), $dealer->id);

        $this->actingAs($dealer)->postJson('/api/auth/car-dealer/chats/'.$roomId.'/messages', ['content' => '  رد الوكيل  '])
            ->assertCreated()->assertJsonPath('data.content', 'رد الوكيل')
            ->assertJsonPath('data.sender_type', 'car_dealer')
            ->assertJsonPath('data.sender_id', $dealer->id);
        $this->assertDatabaseHas('conversations', [
            'room_id' => $roomId, 'content' => 'رد الوكيل', 'sender_type' => 'car_dealer', 'status' => 'sent',
        ]);
        $this->postJson('/api/auth/car-dealer/chats/'.$roomId.'/messages', ['content' => ' '])->assertUnprocessable();

        $pending = $this->dealer('pending@example.test', 'pending');
        $this->actingAs($pending)->getJson('/api/auth/car-dealer/chats')->assertForbidden()
            ->assertJsonPath('code', 'dealer_not_approved');
    }

    public function test_customer_chat_payloads_include_participant_sender_ids(): void
    {
        $dealer = $this->dealer();
        $customerId = $this->customer();
        $roomId = $this->room($customerId, $dealer->id);
        DB::table('conversations')->insert([
            'date_time' => now(), 'status' => 'sent_by_customer', 'content' => 'استفسار', 'room_id' => $roomId,
        ]);

        $customer = User::query()->findOrFail($customerId);
        $this->actingAs($customer)->getJson('/api/customer/v1/chat-rooms/'.$roomId.'/messages')
            ->assertOk()->assertJsonPath('data.data.0.sender_id', $customerId);
        $this->actingAs($customer)->postJson('/api/customer/v1/chat-rooms/'.$roomId.'/messages', [
            'content' => 'رسالة أخرى',
        ])->assertCreated()->assertJsonPath('data.sender_id', $customerId);
    }

    private function dealer(string $email = 'dealer@example.test', string $approval = 'approved'): User
    {
        $id = DB::table('users')->insertGetId([
            'name' => 'Dealer', 'email' => $email, 'email_verified_at' => now(), 'password' => bcrypt('secret'),
            'user_type' => 'car_dealer', 'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('car_dealers')->insert(['user_id' => $id]);
        DB::table('verified_users')->insert(['user_id' => $id, 'request_status' => $approval]);
        return User::query()->findOrFail($id);
    }

    private function customer(): int
    {
        $id = DB::table('users')->insertGetId([
            'name' => 'Customer One', 'email' => 'customer@example.test', 'email_verified_at' => now(),
            'password' => bcrypt('secret'), 'user_type' => 'customer', 'status' => 'active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('customers')->insert(['user_id' => $id, 'current_location' => null]);
        return $id;
    }

    private function room(int $customerId, int $dealerId): int
    {
        return DB::table('chat_rooms')->insertGetId([
            'sender_type' => 'customer', 'creation_date' => '2026-12-02',
            'customer_id' => $customerId, 'dealer_id' => $dealerId,
        ]);
    }
}
