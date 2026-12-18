<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CurrencyExchangeService;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CurrencySettingsController extends Controller
{
    public function index()
    {
        $current = app(CurrencyExchangeService::class)->current();
        $history = DB::table('currency_exchange_rates')->orderByDesc('effective_at')->orderByDesc('id')->get();
        return view('admin.currencies', compact('current', 'history'));
    }

    public function update(Request $request)
    {
        $data = $request->validate(['usd_to_yer' => ['required', 'numeric', 'gt:0', 'max:100000000'], 'sar_to_yer' => ['required', 'numeric', 'gt:0', 'max:100000000'], 'effective_at' => ['required', 'date']]);
        $effective = \Illuminate\Support\Carbon::parse($data['effective_at']);
        DB::transaction(function () use ($data, $effective, $request): void {
            DB::table('currency_exchange_rates')->insert([
                'usd_to_yer' => $data['usd_to_yer'],
                'sar_to_yer' => $data['sar_to_yer'],
                'effective_at' => $effective->toDateTimeString(),
                'updated_by' => $request->user()->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $recipients = User::query()->whereNotNull('user_type')->pluck('id');
            if ($recipients->isNotEmpty()) {
                $notification = Notification::create([
                    'notification_title' => 'تحديث أسعار الصرف',
                    'content' => 'تم حفظ أسعار صرف جديدة، يبدأ تطبيقها في '.$effective->format('Y-m-d H:i').'.',
                    'notification_type' => 'currency_rates',
                    'notification_time' => now(),
                ]);
                $notification->users()->sync($recipients->all());
            }
        });
        return redirect()->route('admin.currencies.index')->with('status', 'تم حفظ سعر صرف جديد مع الاحتفاظ بالأسعار السابقة.');
    }
}
