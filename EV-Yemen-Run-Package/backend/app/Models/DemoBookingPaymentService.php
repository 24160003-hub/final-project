<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/** Transactional simulated wallet, reservation, OTP and refund workflow. */
class DemoBookingPaymentService
{
    public function wallet(int $customerId): array
    {
        $this->ensureWallet($customerId);
        $this->expire($customerId);
        $w = DB::table('customer_wallets')->where('customer_id', $customerId)->first();
        $topupEnabled=app()->environment('local')&&config('booking.demo_topup_enabled');
        return ['balance'=>(float)$w->balance,'reserved_balance'=>(float)$w->reserved_balance,'available_balance'=>round((float)$w->balance-(float)$w->reserved_balance,2),'currency'=>$w->currency,'is_simulated'=>true,'demo_topup_enabled'=>$topupEnabled,'demo_topup_max'=>$topupEnabled?(float)config('booking.demo_topup_max'):null];
    }

    public function topUp(int $customerId, float $amount): array
    {
        if (!app()->environment(['local','testing']) || !config('booking.demo_topup_enabled')) throw new RuntimeException('الشحن التجريبي غير متاح في هذه البيئة.');
        if ($amount <= 0 || $amount > config('booking.demo_topup_max')) throw new RuntimeException('قيمة الشحن خارج الحد المسموح.');
        return DB::transaction(function () use ($customerId,$amount) {
            $this->ensureWallet($customerId); $w=DB::table('customer_wallets')->where('customer_id',$customerId)->lockForUpdate()->first();
            $lifetime=(float)DB::table('wallet_transactions')->where('wallet_id',$w->wallet_id)->where('transaction_type','demo_topup')->sum('amount');
            if ($lifetime+$amount>config('booking.demo_topup_lifetime_max')) throw new RuntimeException('تم بلوغ الحد الإجمالي للشحن التجريبي.');
            $after=round((float)$w->balance+$amount,2);
            DB::table('customer_wallets')->where('wallet_id',$w->wallet_id)->update(['balance'=>$after,'updated_at'=>now()]);
            $this->ledger($w,'customer',$customerId,'demo_topup',$amount,(float)$w->balance,$after,(float)$w->reserved_balance,(float)$w->reserved_balance,'topup:'.Str::uuid(),null,null,'شحن محفظة تجريبية');
            return ['balance'=>$after,'currency'=>$w->currency,'is_simulated'=>true];
        });
    }

    public function create(int $customerId,int $carId,?string $requestKey): array
    {
        $this->expire($customerId);
        $customer=Customer::with('user')->findOrFail($customerId);
        if (!$customer->user || !filter_var($customer->user->email,FILTER_VALIDATE_EMAIL)) throw new RuntimeException('أضف بريداً إلكترونياً صالحاً لحسابك قبل الحجز.');
        if (!app()->environment('testing') && in_array(config('mail.default'),['log','array'],true)) throw new RuntimeException('إرسال رمز الدفع غير مهيأ. اطلب من الإدارة إعداد SMTP.');
        $r=DB::transaction(function () use ($customerId,$carId,$requestKey) {
            $this->ensureWallet($customerId); $w=DB::table('customer_wallets')->where('customer_id',$customerId)->lockForUpdate()->first();
            if ($requestKey && ($old=Booking::where('customer_id',$customerId)->where('booking_request_key',$requestKey)->first())) return ['old'=>$old];
            $car=Car::whereKey($carId)->lockForUpdate()->firstOrFail();
            if (strtolower(trim((string)$car->car_status))!=='available' || !$car->dealer_id) throw new RuntimeException('السيارة غير متاحة للحجز حالياً.');
            if (Booking::where('car_id',$carId)->whereIn('booking_status',['pending_deposit','confirmed'])->lockForUpdate()->exists()) throw new RuntimeException('هناك حجز نشط لهذه السيارة بالفعل.');
            $rate=app(CurrencyExchangeService::class)->current();
            $sourceCurrency=strtoupper($car->price_currency ?: 'YER');
            $originalAmount=round((float)$car->price*config('booking.deposit_percent')/100,2);
            $amount=round(app(CurrencyExchangeService::class)->convert($originalAmount,$sourceCurrency,'USD',$rate),2);
            if (strtoupper((string)$w->currency)!=='USD') throw new RuntimeException('عملة المحفظة ليست USD؛ أوقفنا الحجز لحماية الرصيد من مقارنة عملتين مختلفتين.');
            if ($amount<=0 || (float)$w->balance-(float)$w->reserved_balance<$amount) throw new RuntimeException('رصيد المحفظة التجريبية غير كافٍ لتغطية العربون.');
            $b=Booking::create(['booking_date'=>now()->toDateString(),'receipt_date'=>now()->toDateString(),'booking_status'=>'pending_deposit','customer_id'=>$customerId,'car_id'=>$carId,'dealer_id'=>$car->dealer_id,'deposit_amount'=>$amount,'deposit_original_amount'=>$originalAmount,'deposit_original_currency'=>$sourceCurrency,'exchange_rate_id'=>$rate->id,'booking_request_key'=>$requestKey,'created_at'=>now(),'updated_at'=>now()]);
            $ref='EVY-'.now()->format('ymd').'-'.Str::upper(Str::random(10));
            $p=Payment::create(['paid_amount'=>$amount,'original_amount'=>$originalAmount,'original_currency'=>$sourceCurrency,'exchange_rate_id'=>$rate->id,'payment_status'=>'pending_verification','payment_method'=>'demo_wallet','payment_date'=>now()->toDateString(),'booking_id'=>$b->booking_id,'customer_id'=>$customerId,'dealer_id'=>$car->dealer_id,'reference_number'=>$ref]);
            $reserved=round((float)$w->reserved_balance+$amount,2); DB::table('customer_wallets')->where('wallet_id',$w->wallet_id)->update(['reserved_balance'=>$reserved,'updated_at'=>now()]);
            $this->ledger($w,'customer',$customerId,'reservation',$amount,(float)$w->balance,(float)$w->balance,(float)$w->reserved_balance,$reserved,'reserve:'.$b->booking_id,$b->booking_id,$p->payment_id,'حجز مؤقت لعربون تجريبي');
            $code=(string)random_int(100000,999999); DB::table('booking_payment_otps')->insert(['payment_id'=>$p->payment_id,'otp_hash'=>Hash::make($code),'expires_at'=>now()->addMinutes(5),'attempts'=>0,'resend_count'=>0,'last_sent_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
            return compact('b','p','code');
        });
        if (isset($r['old'])) return ['booking'=>$this->bookingData($r['old']),'already_exists'=>true,'otp_sent'=>false];
        try { Mail::raw('رمز تأكيد العربون التجريبي هو: '.$r['code'].' . هذا دفع تجريبي لا يخصم أموالاً حقيقية. رقم المرجع: '.$r['p']->reference_number,function($m)use($customer){$m->to($customer->user->email,$customer->user->name)->subject('تأكيد العربون التجريبي - EV Yemen');}); }
        catch (Throwable $e) { Log::warning('Demo booking email failed',['customer_id'=>$customerId,'error_type'=>$e::class]); $this->release((int)$r['b']->booking_id,'failed'); throw new RuntimeException('تعذر إرسال الرمز؛ لم يخصم الرصيد وتم إلغاء الحجز المؤقت.'); }
        return ['booking'=>$this->bookingData($r['b']),'otp_sent'=>true,'already_exists'=>false];
    }

    public function verify(int $customerId,int $bookingId,string $code): array
    {
        $this->expire($customerId);
        $r=DB::transaction(function()use($customerId,$bookingId,$code){
            Booking::where('booking_id',$bookingId)->where('customer_id',$customerId)->firstOrFail(); $w=DB::table('customer_wallets')->where('customer_id',$customerId)->lockForUpdate()->first();
            $b=Booking::whereKey($bookingId)->lockForUpdate()->firstOrFail(); $p=Payment::where('booking_id',$bookingId)->lockForUpdate()->firstOrFail();
            if($p->payment_status==='paid_simulated')return ['b'=>$b,'p'=>$p];
            $o=DB::table('booking_payment_otps')->where('payment_id',$p->payment_id)->lockForUpdate()->first();
            if(!$o||$o->failed_at||$p->payment_status!=='pending_verification')return ['error'=>'انتهت عملية الدفع أو أُغلقت.'];
            if(now()->greaterThanOrEqualTo($o->expires_at)){ $this->releaseLocked($b,$p,$w,'expired');return ['error'=>'انتهت صلاحية الرمز، وتم تحرير العربون دون خصم.']; }
            if(!Hash::check($code,$o->otp_hash)){ $attempt=$o->attempts+1; DB::table('booking_payment_otps')->where('verification_id',$o->verification_id)->update(['attempts'=>$attempt,'failed_at'=>$attempt>=5?now():null,'updated_at'=>now()]); if($attempt>=5){$this->releaseLocked($b,$p,$w,'failed');return ['error'=>'تجاوزت عدد المحاولات، وتم تحرير العربون.'];} return ['error'=>'رمز التحقق غير صحيح. تبقت '.(5-$attempt).' محاولات.']; }
            $amount=(float)$p->paid_amount; if((float)$w->balance<$amount||(float)$w->reserved_balance<$amount)return ['error'=>'تعذر مطابقة رصيد المحفظة المحجوز.'];
            $after=round((float)$w->balance-$amount,2);$res=round((float)$w->reserved_balance-$amount,2);DB::table('customer_wallets')->where('wallet_id',$w->wallet_id)->update(['balance'=>$after,'reserved_balance'=>$res,'updated_at'=>now()]);
            $this->ledger($w,'customer',$customerId,'booking_capture',-$amount,(float)$w->balance,$after,(float)$w->reserved_balance,$res,'capture:'.$bookingId,$bookingId,$p->payment_id,'خصم عربون تجريبي بعد التحقق');
            $commission=round($amount*config('booking.platform_commission_percent')/100,2);$dealer=round($amount-$commission,2);$this->ledger(null,'platform',null,'commission_simulated',$commission,null,null,null,null,'commission:'.$p->payment_id,$bookingId,$p->payment_id,'عمولة تجريبية غير محصلة');$this->ledger(null,'dealer_receivable',(int)$p->dealer_id,'dealer_receivable_simulated',$dealer,null,null,null,null,'dealer:'.$p->payment_id,$bookingId,$p->payment_id,'مستحق تجريبي للوكيل غير محصل');
            $p->forceFill(['payment_status'=>'paid_simulated','verified_at'=>now(),'commission_amount'=>$commission,'dealer_amount'=>$dealer])->save();$b->forceFill(['booking_status'=>'confirmed','updated_at'=>now()])->save();DB::table('booking_payment_otps')->where('verification_id',$o->verification_id)->update(['verified_at'=>now(),'updated_at'=>now()]);return compact('b','p');
        });
        if(isset($r['error']))throw new RuntimeException($r['error']); return ['booking'=>$this->bookingData($r['b']),'payment'=>$this->paymentData($r['p'])];
    }

    public function resend(int $customerId,int $bookingId): array
    {
        $x=DB::transaction(function()use($customerId,$bookingId){Booking::where('booking_id',$bookingId)->where('customer_id',$customerId)->firstOrFail();$p=Payment::where('booking_id',$bookingId)->lockForUpdate()->firstOrFail();$o=DB::table('booking_payment_otps')->where('payment_id',$p->payment_id)->lockForUpdate()->first();if(!$o||$p->payment_status!=='pending_verification'||$o->failed_at||now()->greaterThanOrEqualTo($o->expires_at))throw new RuntimeException('عملية الدفع لم تعد صالحة لإعادة الإرسال.');if((now()->timestamp-strtotime($o->last_sent_at))<config('booking.otp_resend_seconds'))throw new RuntimeException('انتظر دقيقة قبل إعادة إرسال الرمز.');if($o->resend_count>=config('booking.otp_max_resends'))throw new RuntimeException('تم بلوغ حد إعادة الإرسال.');$code=(string)random_int(100000,999999);DB::table('booking_payment_otps')->where('verification_id',$o->verification_id)->update(['otp_hash'=>Hash::make($code),'expires_at'=>now()->addMinutes(config('booking.otp_minutes')),'attempts'=>0,'resend_count'=>$o->resend_count+1,'last_sent_at'=>now(),'updated_at'=>now()]);return[$p,$code];});
        $u=User::findOrFail($customerId);try{Mail::raw('رمز تأكيد العربون التجريبي هو: '.$x[1].' . لا تخصم أموال حقيقية. رقم المرجع: '.$x[0]->reference_number,function($m)use($u){$m->to($u->email,$u->name)->subject('تأكيد العربون التجريبي - EV Yemen');});}catch(Throwable $e){Log::warning('Demo booking email resend failed',['customer_id'=>$customerId,'error_type'=>$e::class]);$this->release($bookingId,'failed');throw new RuntimeException('تعذر إرسال البريد وتم تحرير العربون.');}return['otp_sent'=>true];
    }

    public function cancel(int $customerId,int $bookingId): array
    {
        return DB::transaction(function()use($customerId,$bookingId){Booking::where('booking_id',$bookingId)->where('customer_id',$customerId)->firstOrFail();$w=DB::table('customer_wallets')->where('customer_id',$customerId)->lockForUpdate()->first();$b=Booking::whereKey($bookingId)->lockForUpdate()->firstOrFail();$p=Payment::where('booking_id',$bookingId)->lockForUpdate()->first();if($b->booking_status==='cancelled')return['booking'=>$this->bookingData($b)];if($b->booking_status==='completed')throw new RuntimeException('لا يمكن إلغاء حجز مكتمل.');if($p&&$p->payment_status==='paid_simulated'){$amount=(float)$p->paid_amount;$after=(float)$w->balance+$amount;DB::table('customer_wallets')->where('wallet_id',$w->wallet_id)->update(['balance'=>$after,'updated_at'=>now()]);$this->ledger($w,'customer',$customerId,'refund_simulated',$amount,(float)$w->balance,$after,(float)$w->reserved_balance,(float)$w->reserved_balance,'refund:'.$p->payment_id,$bookingId,$p->payment_id,'رد عربون تجريبي');$this->ledger(null,'platform',null,'commission_reversal_simulated',-(float)$p->commission_amount,null,null,null,null,'commission-reversal:'.$p->payment_id,$bookingId,$p->payment_id,'عكس عمولة تجريبية');$this->ledger(null,'dealer_receivable',(int)$p->dealer_id,'dealer_reversal_simulated',-(float)$p->dealer_amount,null,null,null,null,'dealer-reversal:'.$p->payment_id,$bookingId,$p->payment_id,'عكس مستحق الوكيل التجريبي');$p->forceFill(['payment_status'=>'refunded_simulated','cancelled_at'=>now()])->save();}elseif($p&&$p->payment_status==='pending_verification')$this->releaseLocked($b,$p,$w,'cancelled');$b->forceFill(['booking_status'=>'cancelled','cancelled_at'=>now(),'updated_at'=>now()])->save();return['booking'=>$this->bookingData($b)];});
    }

    public function expire(?int $customerId=null): int
    {
        $q=Booking::where('booking_status','pending_deposit')->whereHas('payment',fn($p)=>$p->where('payment_status','pending_verification')->whereHas('verification',fn($o)=>$o->where('expires_at','<=',now())));if($customerId)$q->where('customer_id',$customerId);$ids=$q->pluck('booking_id');foreach($ids as $id)$this->release((int)$id,'expired');return $ids->count();
    }

    private function release(int $id,string $status):void{DB::transaction(function()use($id,$status){$b=Booking::find($id);if(!$b||$b->booking_status!=='pending_deposit')return;$w=DB::table('customer_wallets')->where('customer_id',$b->customer_id)->lockForUpdate()->first();$b=Booking::whereKey($id)->lockForUpdate()->first();$p=Payment::where('booking_id',$id)->lockForUpdate()->first();if($p&&$w&&$p->payment_status==='pending_verification')$this->releaseLocked($b,$p,$w,$status);});}
    private function releaseLocked(Booking $b,Payment $p,object $w,string $status):void{$after=max(0,(float)$w->reserved_balance-(float)$p->paid_amount);DB::table('customer_wallets')->where('wallet_id',$w->wallet_id)->update(['reserved_balance'=>$after,'updated_at'=>now()]);$this->ledger($w,'customer',(int)$b->customer_id,'reservation_'.$status,0,(float)$w->balance,(float)$w->balance,(float)$w->reserved_balance,$after,'release:'.$b->booking_id,$b->booking_id,$p->payment_id,'تحرير العربون التجريبي المحجوز');$p->forceFill(['payment_status'=>$status,'cancelled_at'=>now()])->save();$b->forceFill(['booking_status'=>'cancelled','cancelled_at'=>now(),'updated_at'=>now()])->save();DB::table('booking_payment_otps')->where('payment_id',$p->payment_id)->whereNull('verified_at')->update(['failed_at'=>now(),'updated_at'=>now()]);}
    private function ensureWallet(int $id):void{DB::table('customer_wallets')->insertOrIgnore(['customer_id'=>$id,'balance'=>0,'reserved_balance'=>0,'currency'=>config('booking.currency','USD'),'created_at'=>now(),'updated_at'=>now()]);}
    private function ledger(?object $w,string $account,?int $accountId,string $type,float $amount,?float $before,?float $after,?float $rb,?float $ra,string $key,?int $booking,?int $payment,string $description):void
    {
        $paymentRecord = $payment ? Payment::find($payment) : null;
        DB::table('wallet_transactions')->insertOrIgnore([
            'wallet_id'=>$w?->wallet_id,'account_type'=>$account,'account_id'=>$accountId,
            'booking_id'=>$booking,'payment_id'=>$payment,'transaction_type'=>$type,'amount'=>$amount,
            'original_amount'=>$paymentRecord?->original_amount ?? $amount,
            'original_currency'=>$paymentRecord?->original_currency ?? 'USD',
            'exchange_rate_id'=>$paymentRecord?->exchange_rate_id,
            'balance_before'=>$before,'balance_after'=>$after,'reserved_before'=>$rb,'reserved_after'=>$ra,
            'idempotency_key'=>$key,'reference_number'=>$paymentRecord?->reference_number,
            'description'=>$description,'created_at'=>now(),'updated_at'=>now(),
        ]);
    }
    public function bookingData(Booking $b):array{$b->loadMissing('payment');return['id'=>$b->booking_id,'car_id'=>$b->car_id,'status'=>$b->booking_status,'deposit_amount'=>(float)$b->deposit_amount,'currency'=>config('booking.currency','USD'),'created_at'=>$b->created_at?->toIso8601String(),'payment'=>$this->paymentData($b->payment)];}
    public function paymentData(?Payment $p):?array{return$p?['reference'=>$p->reference_number,'amount'=>(float)$p->paid_amount,'currency'=>config('booking.currency','USD'),'status'=>$p->payment_status,'method'=>'المحفظة الإلكترونية التجريبية','verified_at'=>$p->verified_at?->toIso8601String(),'commission'=>$p->commission_amount===null?null:(float)$p->commission_amount,'commission_label'=>'تجريبية/غير محصلة','dealer_receivable'=>$p->dealer_amount===null?null:(float)$p->dealer_amount]:null;}
}
