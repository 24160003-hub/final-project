<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class CurrencyExchangeService
{
    public const SUPPORTED = ['USD', 'SAR', 'YER'];

    public function current(): object
    {
        $rate = DB::table('currency_exchange_rates')->where('effective_at', '<=', now())->orderByDesc('effective_at')->orderByDesc('id')->first();
        if (! $rate) throw new RuntimeException('لم يتم إعداد أسعار الصرف.');
        return $rate;
    }

    public function convert(float $amount, string $from, string $to, ?object $rate = null): float
    {
        $from = strtoupper($from); $to = strtoupper($to);
        if (! in_array($from, self::SUPPORTED, true) || ! in_array($to, self::SUPPORTED, true)) throw new RuntimeException('العملة غير مدعومة.');
        $rate ??= $this->current();
        $yer = match ($from) {'USD' => $amount * (float) $rate->usd_to_yer, 'SAR' => $amount * (float) $rate->sar_to_yer, default => $amount};
        return round(match ($to) {'USD' => $yer / (float) $rate->usd_to_yer, 'SAR' => $yer / (float) $rate->sar_to_yer, default => $yer}, 2);
    }

    public function snapshot(float $amount, string $from, ?object $rate = null): array
    {
        $rate ??= $this->current();
        return ['base_usd_amount' => $this->convert($amount, $from, 'USD', $rate), 'original_amount' => round($amount, 2), 'original_currency' => strtoupper($from), 'exchange_rate_id' => $rate->id];
    }
}
