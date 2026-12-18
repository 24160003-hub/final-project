<?php

namespace Tests\Feature;

use App\Http\Middleware\TrackReportEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReportEventTrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_station_result_events_and_selected_region_are_recorded_once_per_minute(): void
    {
        Cache::flush();
        $request = Request::create('/api/customer/v1/stations?city=Aden', 'GET');
        $middleware = app(TrackReportEvent::class);
        $next = fn () => new JsonResponse(['data' => [['station_id' => 23]]]);

        $middleware->handle($request, $next, 'station_search');
        $middleware->handle($request, $next, 'station_search');

        $this->assertDatabaseHas('report_events', ['event_type' => 'station_search', 'element_type' => 'station', 'element_id' => 23, 'region' => 'Aden']);
        $this->assertDatabaseHas('report_events', ['event_type' => 'station_search', 'element_type' => 'region', 'element_id' => 0, 'region' => 'Aden']);
        $this->assertSame(2, DB::table('report_events')->where('event_type', 'station_search')->count());
        $this->assertNotNull(DB::table('report_events')->where('event_type', 'station_search')->value('updated_at'));
    }

    public function test_provider_searches_record_provider_results_and_selected_region(): void
    {
        Cache::flush();
        $request = Request::create('/api/customer/v1/service-providers?location=Taiz', 'GET');
        app(TrackReportEvent::class)->handle($request, fn () => new JsonResponse(['data' => [['user_id' => 51]]]), 'service_provider_search');

        $this->assertDatabaseHas('report_events', ['event_type' => 'service_provider_search', 'element_type' => 'service_provider', 'element_id' => 51, 'region' => 'Taiz']);
        $this->assertDatabaseHas('report_events', ['event_type' => 'service_provider_search', 'element_type' => 'region', 'element_id' => 0, 'region' => 'Taiz']);
    }
}
