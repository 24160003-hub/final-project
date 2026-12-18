<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\DemoBookingPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class CustomerBookingController extends Controller
{
    private function customer(Request $request): Customer
    {
        abort_unless($request->user()?->user_type === 'customer', 403, 'هذا المسار مخصص للعملاء.');
        $customer=Customer::find($request->user()->id);
        abort_unless($customer,404,'ملف العميل غير موجود.');
        abort_if($request->user()->isSuspended(),403,'الحساب غير نشط.');
        return $customer;
    }

    private function run(callable $action, int $success=200)
    {
        try { return response()->json(['data'=>$action()],$success); }
        catch (RuntimeException $e) { return response()->json(['message'=>$e->getMessage()],422); }
    }

    public function wallet(Request $request, DemoBookingPaymentService $service)
    {
        $customer=$this->customer($request);
        $data=$service->wallet($customer->user_id);
        $data['transactions']=DB::table('wallet_transactions')->where('wallet_id',DB::table('customer_wallets')->where('customer_id',$customer->user_id)->value('wallet_id'))->latest('transaction_id')->limit(30)->get(['transaction_type','amount','description','reference_number','created_at']);
        return response()->json(['data'=>$data]);
    }

    public function topUp(Request $request, DemoBookingPaymentService $service)
    {
        $customer=$this->customer($request);$data=$request->validate(['amount'=>['required','numeric','min:1','max:100000']]);
        return $this->run(fn()=>$service->topUp($customer->user_id,(float)$data['amount']));
    }

    public function index(Request $request, DemoBookingPaymentService $service)
    {
        $customer=$this->customer($request);$service->expire($customer->user_id);
        $rows=Booking::with(['car.carModel.manufacturer','car.showroom','payment'])->where('customer_id',$customer->user_id)->orderByDesc('booking_id')->get();
        return response()->json(['data'=>$rows->map(function(Booking $b)use($service){$v=$service->bookingData($b);$v['car']=['id'=>$b->car?->car_id,'model'=>$b->car?->carModel?->model_name,'manufacturer'=>$b->car?->carModel?->manufacturer?->manufacturer_name,'price'=>(float)($b->car?->price??0),'showroom'=>$b->car?->showroom?->showroom_name];return$v;})]);
    }

    public function store(Request $request, DemoBookingPaymentService $service)
    {
        $customer=$this->customer($request);$data=$request->validate(['car_id'=>['required','integer','exists:cars,car_id'],'request_key'=>['nullable','string','max:64']]);
        $key=$data['request_key']??(string)Str::uuid();
        return $this->run(fn()=>$service->create($customer->user_id,(int)$data['car_id'],$key),201);
    }

    public function verify(Request $request,int $booking,DemoBookingPaymentService $service)
    {
        $customer=$this->customer($request);$data=$request->validate(['code'=>['required','digits:6']]);
        return $this->run(fn()=>$service->verify($customer->user_id,$booking,$data['code']));
    }

    public function resend(Request $request,int $booking,DemoBookingPaymentService $service)
    {
        $customer=$this->customer($request);return $this->run(fn()=>$service->resend($customer->user_id,$booking));
    }

    public function cancel(Request $request,int $booking,DemoBookingPaymentService $service)
    {
        $customer=$this->customer($request);return $this->run(fn()=>$service->cancel($customer->user_id,$booking));
    }
}
