<?php

namespace App\Http\Middleware;

use App\Models\Car;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class TrackReportEvent
{
    public function handle(Request $request, Closure $next, string $event): Response
    {
        $response = $next($request);
        if ($response->getStatusCode() < 200 || $response->getStatusCode() >= 300) return $response;
        if (! Schema::hasTable('report_events')) return $response;

        $searchEvents = ['station_search', 'station_recommendation', 'service_search', 'service_provider_search', 'car_search'];
        $region = $request->query('city', $request->query('location'));
        $region = is_string($region) ? mb_substr(trim($region), 0, 120) : null;
        $region = $region !== '' ? $region : null;

        if (in_array($event, $searchEvents, true)) {
            // Store one real search request even when its result list is empty.
            DB::table('report_events')->insert([
                'event_type' => $event,
                'element_type' => 'search',
                'element_id' => 0,
                'region' => $region,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $payload = json_decode($response->getContent(), true);
            $items = $payload['data'] ?? [];
            $element = match ($event) {
                'station_search', 'station_recommendation' => 'station',
                'service_search' => 'facility',
                'service_provider_search' => 'service_provider',
                default => 'model',
            };
            $idKey = match ($element) {
                'station' => 'station_id',
                'facility' => 'facility_id',
                'service_provider' => 'user_id',
                default => 'model_id',
            };
            foreach (is_array($items) ? $items : [] as $item) {
                $elementId = (int) ($item[$idKey] ?? 0);
                if ($elementId < 1) continue;
            $key = 'report-event:'.hash('sha256', $event.'|'.$elementId.'|'.($region ?? '').'|'.$request->ip());
            if (! Cache::add($key, true, now()->addMinute())) continue;
                DB::table('report_events')->insert([
                    'event_type' => $event,
                    'element_type' => $element,
                    'element_id' => $elementId,
                    'region' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return $response;
        }

        $elementId = match ($event) {
            'station_detail' => (int) $request->route('station'),
            'model_detail' => (int) $request->route('car'),
            default => 0,
        };
        $element = $event === 'station_detail' ? 'station' : 'model';
        if ($event === 'model_detail' && $elementId > 0) $elementId = (int) Car::where('car_id', $elementId)->value('model_id');
        if ($elementId > 0) {
            $key = 'report-event:'.hash('sha256', $event.'|'.$elementId.'|'.$request->ip());
            if (Cache::add($key, true, now()->addMinute())) {
                DB::table('report_events')->insert([
                    'event_type' => $event,
                    'element_type' => $element,
                    'element_id' => $elementId,
                    'region' => $region,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        return $response;
    }
}
