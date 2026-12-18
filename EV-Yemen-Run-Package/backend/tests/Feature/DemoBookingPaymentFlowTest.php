<?php

namespace Tests\Feature;

use App\Models\DemoBookingPaymentService;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class DemoBookingPaymentFlowTest extends TestCase
{
    protected int $customerId;
    protected int $dealerId;
    protected int $carId;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default'=>'sqlite','database.connections.sqlite'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'','foreign_key_constraints'=>false]]);
        DB::purge('sqlite'); DB::setDefaultConnection('sqlite');
        Schema::create('users',function(Blueprint $t){$t->id();$t->string('name');$t->string('email')->unique();$t->string('password');$t->string('user_type');$t->string('status')->default('active');$t->timestamps();});
        Schema::create('personal_access_tokens',function(Blueprint $t){$t->id();$t->morphs('tokenable');$t->text('name');$t->string('token',64)->unique();$t->text('abilities')->nullable();$t->timestamp('last_used_at')->nullable();$t->timestamp('expires_at')->nullable()->index();$t->timestamps();});
        Schema::create('customers',function(Blueprint $t){$t->unsignedBigInteger('user_id')->primary();});
        Schema::create('currency_exchange_rates',function(Blueprint $t){$t->id();$t->decimal('usd_to_yer',14,6);$t->decimal('sar_to_yer',14,6);$t->dateTime('effective_at');$t->unsignedBigInteger('updated_by')->nullable();$t->timestamps();});
        DB::table('currency_exchange_rates')->insert(['usd_to_yer'=>535,'sar_to_yer'=>141,'effective_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
        Schema::create('cars',function(Blueprint $t){$t->id('car_id');$t->unsignedBigInteger('dealer_id');$t->decimal('price',12,2);$t->char('price_currency',3)->default('USD');$t->string('car_status');});
        Schema::create('bookings',function(Blueprint $t){$t->id('booking_id');$t->date('booking_date');$t->string('booking_status');$t->date('receipt_date');$t->unsignedBigInteger('customer_id');$t->unsignedBigInteger('car_id');$t->unsignedBigInteger('dealer_id')->nullable();$t->decimal('deposit_amount',12,2)->nullable();$t->decimal('deposit_original_amount',14,2)->nullable();$t->char('deposit_original_currency',3)->nullable();$t->unsignedBigInteger('exchange_rate_id')->nullable();$t->string('booking_request_key',64)->nullable();$t->timestamp('created_at')->nullable();$t->timestamp('updated_at')->nullable();$t->timestamp('cancelled_at')->nullable();$t->unique(['customer_id','booking_request_key']);});
        Schema::create('payments',function(Blueprint $t){$t->id('payment_id');$t->decimal('paid_amount',12,2);$t->decimal('original_amount',14,2)->nullable();$t->char('original_currency',3)->nullable();$t->unsignedBigInteger('exchange_rate_id')->nullable();$t->string('payment_status');$t->string('payment_method');$t->date('payment_date');$t->unsignedBigInteger('booking_id')->unique();$t->unsignedBigInteger('customer_id')->nullable();$t->unsignedBigInteger('dealer_id')->nullable();$t->string('reference_number')->nullable()->unique();$t->timestamp('verified_at')->nullable();$t->decimal('commission_amount',12,2)->nullable();$t->decimal('dealer_amount',12,2)->nullable();$t->timestamp('cancelled_at')->nullable();});
        Schema::create('customer_wallets',function(Blueprint $t){$t->id('wallet_id');$t->unsignedBigInteger('customer_id')->unique();$t->decimal('balance',14,2)->default(0);$t->decimal('reserved_balance',14,2)->default(0);$t->string('currency',3)->default('USD');$t->timestamps();});
        Schema::create('wallet_transactions',function(Blueprint $t){$t->id('transaction_id');$t->unsignedBigInteger('wallet_id')->nullable();$t->string('account_type');$t->unsignedBigInteger('account_id')->nullable();$t->unsignedBigInteger('booking_id')->nullable();$t->unsignedBigInteger('payment_id')->nullable();$t->string('transaction_type');$t->decimal('amount',14,2);$t->decimal('original_amount',14,2)->nullable();$t->char('original_currency',3)->nullable();$t->unsignedBigInteger('exchange_rate_id')->nullable();$t->decimal('balance_before',14,2)->nullable();$t->decimal('balance_after',14,2)->nullable();$t->decimal('reserved_before',14,2)->nullable();$t->decimal('reserved_after',14,2)->nullable();$t->string('idempotency_key')->unique();$t->string('reference_number')->nullable();$t->string('description');$t->timestamps();});
        Schema::create('booking_payment_otps',function(Blueprint $t){$t->id('verification_id');$t->unsignedBigInteger('payment_id')->unique();$t->string('otp_hash');$t->timestamp('expires_at');$t->unsignedTinyInteger('attempts')->default(0);$t->unsignedTinyInteger('resend_count')->default(0);$t->timestamp('last_sent_at');$t->timestamp('verified_at')->nullable();$t->timestamp('failed_at')->nullable();$t->timestamps();});
        config(['booking.deposit_percent'=>10,'booking.currency'=>'USD','booking.platform_commission_percent'=>1.5,'booking.otp_minutes'=>5,'booking.otp_max_attempts'=>5,'booking.otp_resend_seconds'=>60,'booking.otp_max_resends'=>3]);
        config(['mail.default'=>'array']);
        $customer=$this->makeUser('customer','client@example.test');$dealer=$this->makeUser('car_dealer','dealer@example.test');
        $this->customerId=$customer->id;$this->dealerId=$dealer->id;
        DB::table('customers')->insert(['user_id'=>$this->customerId]);
        DB::table('cars')->insert(['dealer_id'=>$this->dealerId,'price'=>100,'car_status'=>'available']);$this->carId=(int)DB::getPdo()->lastInsertId();
        DB::table('customer_wallets')->insert(['customer_id'=>$this->customerId,'balance'=>100,'reserved_balance'=>0,'currency'=>'USD','created_at'=>now(),'updated_at'=>now()]);
    }

    private function makeUser(string $type,string $email): User
    {
        $user=new User();$user->name='Test';$user->email=$email;$user->password=Hash::make('password');$user->user_type=$type;$user->save();return $user;
    }

    private function begin(): array
    {
        $code=null;Mail::shouldReceive('raw')->once()->withArgs(function($body,$callback)use(&$code){preg_match('/(?<!\d)(\d{6})(?!\d)/',$body,$m);$code=$m[1]??null;return true;});
        $result=app(DemoBookingPaymentService::class)->create($this->customerId,$this->carId,(string)Str::uuid());
        return [$result,$code];
    }

    public function test_correct_otp_confirms_once_and_splits_simulated_commission(): void
    {
        [$r,$code]=$this->begin();$id=$r['booking']['id'];
        app(DemoBookingPaymentService::class)->verify($this->customerId,$id,$code);
        app(DemoBookingPaymentService::class)->verify($this->customerId,$id,$code);
        $this->assertDatabaseHas('bookings',['booking_id'=>$id,'booking_status'=>'confirmed']);
        $this->assertDatabaseHas('payments',['booking_id'=>$id,'payment_status'=>'paid_simulated','commission_amount'=>0.15,'dealer_amount'=>9.85]);
        $this->assertDatabaseHas('customer_wallets',['customer_id'=>$this->customerId,'balance'=>90,'reserved_balance'=>0]);
        $paymentId=DB::table('payments')->where('booking_id',$id)->value('payment_id');
        $this->assertSame(4,DB::table('wallet_transactions')->where('payment_id',$paymentId)->count());
    }

    public function test_wrong_and_expired_codes_do_not_debit_and_release_reserve(): void
    {
        [$r]=$this->begin();$id=$r['booking']['id'];
        try{app(DemoBookingPaymentService::class)->verify($this->customerId,$id,'000000');$this->fail('wrong OTP accepted');}catch(\RuntimeException $e){}
        $this->assertDatabaseHas('customer_wallets',['customer_id'=>$this->customerId,'balance'=>100,'reserved_balance'=>10]);
        $paymentId=DB::table('payments')->where('booking_id',$id)->value('payment_id');DB::table('booking_payment_otps')->where('payment_id',$paymentId)->update(['expires_at'=>now()->subSecond()]);
        try{app(DemoBookingPaymentService::class)->verify($this->customerId,$id,'000000');$this->fail('expired OTP accepted');}catch(\RuntimeException $e){}
        $this->assertDatabaseHas('customer_wallets',['customer_id'=>$this->customerId,'balance'=>100,'reserved_balance'=>0]);
    }

    public function test_insufficient_balance_duplicate_request_and_role_isolation(): void
    {
        DB::table('customer_wallets')->where('customer_id',$this->customerId)->update(['balance'=>5]);
        try{app(DemoBookingPaymentService::class)->create($this->customerId,$this->carId,'insufficient');$this->fail('insufficient balance accepted');}catch(\RuntimeException $e){}
        DB::table('customer_wallets')->where('customer_id',$this->customerId)->update(['balance'=>100]);
        $code=null;Mail::shouldReceive('raw')->once()->withArgs(function($body,$callback)use(&$code){preg_match('/(?<!\d)(\d{6})(?!\d)/',$body,$m);$code=$m[1]??null;return true;});
        $service=app(DemoBookingPaymentService::class);$service->create($this->customerId,$this->carId,'same-key');$again=$service->create($this->customerId,$this->carId,'same-key');
        $this->assertTrue($again['already_exists']);$this->assertSame(1,DB::table('bookings')->count());$this->assertSame(1,DB::table('payments')->count());
        $dealer=User::findOrFail($this->dealerId);$this->actingAs($dealer,'sanctum')->getJson('/api/customer/v1/bookings')->assertForbidden();
    }

    public function test_cancellation_after_payment_records_refund_and_reversals(): void
    {
        [$r,$code]=$this->begin();$id=$r['booking']['id'];$service=app(DemoBookingPaymentService::class);$service->verify($this->customerId,$id,$code);$service->cancel($this->customerId,$id);
        $this->assertDatabaseHas('bookings',['booking_id'=>$id,'booking_status'=>'cancelled']);
        $this->assertDatabaseHas('payments',['booking_id'=>$id,'payment_status'=>'refunded_simulated']);
        $this->assertDatabaseHas('customer_wallets',['customer_id'=>$this->customerId,'balance'=>100,'reserved_balance'=>0]);
        $this->assertDatabaseHas('wallet_transactions',['transaction_type'=>'refund_simulated','amount'=>10]);
        $this->assertDatabaseHas('wallet_transactions',['transaction_type'=>'commission_reversal_simulated','amount'=>-0.15]);
    }

    public function test_fifth_wrong_attempt_releases_funds_and_a_second_active_booking_is_rejected(): void
    {
        [$r]=$this->begin();$id=$r['booking']['id'];
        $other=$this->makeUser('customer','contending@example.test');
        DB::table('customers')->insert(['user_id'=>$other->id]);
        DB::table('customer_wallets')->insert(['customer_id'=>$other->id,'balance'=>100,'reserved_balance'=>0,'currency'=>'USD','created_at'=>now(),'updated_at'=>now()]);
        try{app(DemoBookingPaymentService::class)->create($other->id,$this->carId,'contending-request');$this->fail('second active car booking accepted');}catch(\RuntimeException $e){}
        $this->assertSame(1,DB::table('bookings')->count());
        for($i=0;$i<5;$i++){try{app(DemoBookingPaymentService::class)->verify($this->customerId,$id,'000000');}catch(\RuntimeException $e){}}
        $this->assertDatabaseHas('booking_payment_otps',['payment_id'=>DB::table('payments')->where('booking_id',$id)->value('payment_id'),'attempts'=>5]);
        $this->assertDatabaseHas('customer_wallets',['customer_id'=>$this->customerId,'balance'=>100,'reserved_balance'=>0]);
        $this->assertDatabaseHas('payments',['booking_id'=>$id,'payment_status'=>'failed']);
    }

    public function test_mail_failure_fails_closed_and_customer_cannot_read_another_customers_bookings(): void
    {
        Mail::shouldReceive('raw')->once()->andThrow(new \RuntimeException('transport unavailable'));
        try{app(DemoBookingPaymentService::class)->create($this->customerId,$this->carId,'mail-failure');$this->fail('email failure was accepted');}catch(\RuntimeException $e){$this->assertStringContainsString('تعذر إرسال الرمز',$e->getMessage());}
        $this->assertDatabaseHas('customer_wallets',['customer_id'=>$this->customerId,'balance'=>100,'reserved_balance'=>0]);
        $this->assertDatabaseHas('bookings',['customer_id'=>$this->customerId,'booking_status'=>'cancelled']);
        $other=$this->makeUser('customer','other@example.test');DB::table('customers')->insert(['user_id'=>$other->id]);
        $this->actingAs($other,'sanctum')->getJson('/api/customer/v1/bookings')->assertOk()->assertJsonCount(0,'data');
    }

    public function test_topup_is_dev_gated_capped_and_ledgered(): void
    {
        config(['booking.demo_topup_enabled'=>true,'booking.demo_topup_max'=>10,'booking.demo_topup_lifetime_max'=>15]);
        $service=app(DemoBookingPaymentService::class);$service->topUp($this->customerId,10);
        $this->assertDatabaseHas('wallet_transactions',['transaction_type'=>'demo_topup','amount'=>10]);
        try{$service->topUp($this->customerId,6);$this->fail('lifetime cap ignored');}catch(\RuntimeException $e){}
        $this->assertDatabaseHas('customer_wallets',['customer_id'=>$this->customerId,'balance'=>110]);
    }

    public function test_resend_cooldown_and_code_rotation(): void
    {
        [$r,$firstCode]=$this->begin();$id=$r['booking']['id'];$service=app(DemoBookingPaymentService::class);
        try{$service->resend($this->customerId,$id);$this->fail('resend cooldown bypassed');}catch(\RuntimeException $e){}
        Carbon::setTestNow(now()->addSeconds(61));
        $secondCode=null;Mail::shouldReceive('raw')->once()->withArgs(function($body,$callback)use(&$secondCode){preg_match('/(?<!\d)(\d{6})(?!\d)/',$body,$m);$secondCode=$m[1]??null;return true;});
        $this->assertTrue($service->resend($this->customerId,$id)['otp_sent']);
        $this->assertNotEmpty($secondCode);
        $service->verify($this->customerId,$id,$secondCode);
        Carbon::setTestNow();
        $this->assertDatabaseHas('payments',['booking_id'=>$id,'payment_status'=>'paid_simulated']);
    }

    public function test_customer_api_exposes_wallet_and_only_own_booking_records(): void
    {
        $user=User::findOrFail($this->customerId);
        $this->getJson('/api/customer/v1/wallet')->assertUnauthorized();
        $otp=null;
        Mail::shouldReceive('raw')->once()->withArgs(function($body,$callback)use(&$otp){preg_match('/(?<!\d)(\d{6})(?!\d)/',$body,$match);$otp=$match[1]??null;return str_contains($body,'دفع تجريبي')&&$otp!==null;});
        // Exercise the same Bearer token authentication used by Flutter, rather
        // than relying on Laravel's test-only actingAs session shortcut.
        $plainToken=$this->postJson('/api/customer/v1/login',[
            'identifier'=>$user->email,
            'password'=>'password',
        ])->assertOk()->json('data.token');
        $this->assertNotEmpty($plainToken);
        $api=$this->withToken($plainToken);
        $response=$api->postJson('/api/customer/v1/bookings',['car_id'=>$this->carId,'request_key'=>'api-test-key'])
            ->assertCreated()->assertJsonPath('data.booking.status','pending_deposit')->assertJsonPath('data.otp_sent',true)->assertJsonMissingPath('data.otp');
        $api->getJson('/api/customer/v1/wallet')->assertOk()->assertJsonPath('data.balance',100)->assertJsonPath('data.reserved_balance',10);
        $api->getJson('/api/customer/v1/bookings')->assertOk()->assertJsonPath('data.0.id',$response->json('data.booking.id'));
        $bookingId=$response->json('data.booking.id');
        $api->postJson('/api/customer/v1/bookings/'.$bookingId.'/verify-payment',['code'=>$otp])->assertOk();
        $this->assertDatabaseHas('bookings',['booking_id'=>$bookingId,'booking_status'=>'confirmed']);
        $this->assertDatabaseHas('payments',['booking_id'=>$bookingId,'payment_status'=>'paid_simulated']);
        $api->getJson('/api/customer/v1/wallet')->assertOk()->assertJsonPath('data.balance',90)->assertJsonPath('data.reserved_balance',0);
    }

    public function test_currency_conversion_uses_the_configured_yer_cross_rates(): void
    {
        $service = app(\App\Models\CurrencyExchangeService::class);
        $rate = (object) ['id' => 7, 'usd_to_yer' => 535, 'sar_to_yer' => 141];
        $this->assertSame(535.0, $service->convert(1, 'USD', 'YER', $rate));
        $this->assertSame(141.0, $service->convert(1, 'SAR', 'YER', $rate));
        $this->assertSame(3.79, $service->convert(1, 'USD', 'SAR', $rate));
        $this->assertSame(100.0, $service->convert(53500, 'YER', 'USD', $rate));
    }
}
