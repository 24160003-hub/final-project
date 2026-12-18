<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Favorite;
use App\Models\Payment;
use App\Models\User;
use App\Models\Station;
use App\Models\ServiceProvider;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportsController extends Controller
{
    private function dealerFallbackNameSql(): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "('وكيل #' || bookings.dealer_id)"
            : "CONCAT('وكيل #', bookings.dealer_id)";
    }

    public function index(Request $request): View
    {
        [$from, $to, $label] = $this->period($request);
        $filters = $request->validate([
            'role' => ['nullable', 'string', 'max:60'],
            'dealer_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $days = max(1, $from->diffInDays($to) + 1);
        $previousFrom = $from->copy()->subDays($days);
        $previousTo = $from->copy()->subDay();
        $dateFrom = $from->toDateString();
        $dateTo = $to->toDateString();
        $users = User::query()->whereBetween('created_at', [$from, $to]);
        $bookings = Booking::query()->whereBetween('booking_date', [$dateFrom, $dateTo]);
        if (!empty($filters['role'])) $users->where('user_type', $filters['role']);
        if (!empty($filters['dealer_id']) && Schema::hasColumn('bookings', 'dealer_id')) $bookings->where('dealer_id', $filters['dealer_id']);
        $previousUsers = User::query()->whereBetween('created_at', [$previousFrom, $previousTo])->count();
        if (!empty($filters['role'])) $previousUsers = User::query()->whereBetween('created_at', [$previousFrom, $previousTo])->where('user_type', $filters['role'])->count();
        $newUsers = (clone $users)->count();
        $bookingCount = (clone $bookings)->count();
        $statusCounts = (clone $bookings)->select('booking_status', DB::raw('COUNT(*) as total'))->groupBy('booking_status')->pluck('total', 'booking_status');
        $roleCounts = (clone $users)->select('user_type', DB::raw('COUNT(*) as total'))->groupBy('user_type')->pluck('total', 'user_type');
        $completedStatuses = ['completed', 'complete', 'finished', 'done', 'مكتمل', 'مكتملة', 'منتهي', 'منتهية', 'تم الانتهاء'];
        $activeStatuses = ['pending', 'confirmed', 'active', 'in_progress', 'in progress', 'new', 'قيد التنفيذ', 'جديد', 'بانتظار دفع العربون'];
        $completedBookings = (clone $bookings)->whereIn(DB::raw('LOWER(TRIM(booking_status))'), $completedStatuses)->count();
        $activeBookings = (clone $bookings)->whereIn(DB::raw('LOWER(TRIM(booking_status))'), $activeStatuses)->count();
        $userTrendQuery = User::query()->whereBetween('created_at', [$from, $to]);
        if (!empty($filters['role'])) $userTrendQuery->where('user_type', $filters['role']);
        $userTrend = $userTrendQuery->selectRaw('DATE(created_at) as day, COUNT(*) as total')->groupByRaw('DATE(created_at)')->pluck('total', 'day');
        $bookingTrendQuery = Booking::query()->whereBetween('booking_date', [$dateFrom, $dateTo]);
        if (!empty($filters['dealer_id']) && Schema::hasColumn('bookings', 'dealer_id')) $bookingTrendQuery->where('dealer_id', $filters['dealer_id']);
        $bookingTrend = $bookingTrendQuery->selectRaw('booking_date as day, COUNT(*) as total')->groupBy('booking_date')->pluck('total', 'day');
        $successfulStatuses = ['successful', 'succeeded', 'completed', 'paid', 'paid_simulated', 'نجاح', 'ناجح'];
        $payments = Payment::query()->whereBetween('payment_date', [$dateFrom, $dateTo]);
        if (!empty($filters['dealer_id']) && Schema::hasColumn('payments', 'dealer_id')) $payments->where('dealer_id', $filters['dealer_id']);
        $successfulPayments = (clone $payments)->whereIn(DB::raw('LOWER(TRIM(payment_status))'), $successfulStatuses);
        $paymentTotal = (clone $successfulPayments)->sum('paid_amount');
        $successfulPaymentCount = (clone $successfulPayments)->count();
        $paymentCounts = (clone $payments)->select('payment_status', DB::raw('COUNT(*) as total'))->groupBy('payment_status')->pluck('total', 'payment_status');
        $paymentDaily = (clone $successfulPayments)->select('payment_date as day', DB::raw('SUM(paid_amount) as total'))->groupBy('payment_date')->pluck('total', 'day');
        $eligibleStatuses = ['paid_simulated', 'paid', 'successful', 'succeeded', 'completed', 'نجاح', 'ناجح'];
        $commissionPayments = Payment::query()->whereBetween('payment_date', [$dateFrom, $dateTo])->whereNull('payments.cancelled_at')
            ->whereIn(DB::raw('LOWER(TRIM(payment_status))'), $eligibleStatuses)
            ->whereHas('booking', fn ($query) => $query->whereNotNull('deposit_amount')->whereColumn('bookings.deposit_amount', 'payments.paid_amount')->whereNotIn(DB::raw('LOWER(TRIM(booking_status))'), ['cancelled', 'canceled', 'ملغى', 'ملغي']));
        if (!empty($filters['dealer_id']) && Schema::hasColumn('payments', 'dealer_id')) $commissionPayments->where('dealer_id', $filters['dealer_id']);
        $depositTotal = (float) (clone $commissionPayments)->sum('paid_amount');
        $platformCommission = round($depositTotal * 0.015, 2);
        $commissionDaily = (clone $commissionPayments)->select('payment_date as day', DB::raw('SUM(paid_amount) as total'))->groupBy('payment_date')->pluck('total', 'day');
        $commissionByDealer = DB::table('payments')->join('bookings', 'payments.booking_id', '=', 'bookings.booking_id')
            ->leftJoin('car_dealers', 'bookings.dealer_id', '=', 'car_dealers.user_id')
            ->leftJoin('users', 'car_dealers.user_id', '=', 'users.id')
            ->whereBetween('payments.payment_date', [$dateFrom, $dateTo])
            ->whereIn(DB::raw('LOWER(TRIM(payments.payment_status))'), $eligibleStatuses)
            ->whereNull('payments.cancelled_at')->whereNotNull('bookings.deposit_amount')->whereColumn('bookings.deposit_amount', 'payments.paid_amount')
            ->whereNotIn(DB::raw('LOWER(TRIM(bookings.booking_status))'), ['cancelled', 'canceled', 'ملغى', 'ملغي'])
            ->when(!empty($filters['dealer_id']), fn ($query) => $query->where('bookings.dealer_id', $filters['dealer_id']))
            ->selectRaw("COALESCE(users.name, {$this->dealerFallbackNameSql()}) as name, SUM(payments.paid_amount) as deposits, SUM(payments.paid_amount) * 0.015 as commission")
            ->groupBy('bookings.dealer_id', 'users.name')->orderByDesc('deposits')->limit(10)->get();
        $previousBookingsQuery = Booking::query()->whereBetween('booking_date', [$previousFrom->toDateString(), $previousTo->toDateString()]);
        if (!empty($filters['dealer_id'])) $previousBookingsQuery->where('dealer_id', $filters['dealer_id']);
        $previousBookings = $previousBookingsQuery->count();
        $previousRevenueQuery = Payment::query()->whereBetween('payment_date', [$previousFrom->toDateString(), $previousTo->toDateString()])->whereIn(DB::raw('LOWER(TRIM(payment_status))'), $successfulStatuses);
        if (!empty($filters['dealer_id']) && Schema::hasColumn('payments', 'dealer_id')) $previousRevenueQuery->where('dealer_id', $filters['dealer_id']);
        $previousRevenue = $previousRevenueQuery->sum('paid_amount');
        $trend = [];
        $cursor = $from->copy()->startOfDay();
        while ($cursor->lte($to) && count($trend) < 367) {
            $day = $cursor->toDateString();
            $eligibleDeposit = (float) ($commissionDaily[$day] ?? 0);
            $trend[] = ['label' => $cursor->format('d/m'), 'date' => $day, 'users' => (int) ($userTrend[$day] ?? 0), 'bookings' => (int) ($bookingTrend[$day] ?? 0), 'revenue' => (float) ($paymentDaily[$day] ?? 0), 'deposit' => $eligibleDeposit, 'commission' => round($eligibleDeposit * 0.015, 2)];
            $cursor->addDay();
        }
        $carThumbnail = DB::table('car_images as ci')->select('ci.image_path')->whereColumn('ci.car_id', 'cars.car_id')->orderBy('ci.sort_order')->orderBy('ci.car_image_id')->limit(1);
        $topCars = DB::table('bookings')->join('cars', 'bookings.car_id', '=', 'cars.car_id')->join('models', 'cars.model_id', '=', 'models.model_id')->whereBetween('bookings.booking_date', [$dateFrom, $dateTo])->when(!empty($filters['dealer_id']), fn ($q) => $q->where('bookings.dealer_id', $filters['dealer_id']))->select('cars.car_id', 'models.model_name as name', DB::raw('COUNT(*) as total'))->selectSub($carThumbnail, 'image_path')->groupBy('cars.car_id', 'models.model_name')->orderByDesc('total')->limit(8)->get();
        $topFavorites = DB::table('favorites')->join('cars', 'favorites.car_id', '=', 'cars.car_id')->join('models', 'cars.model_id', '=', 'models.model_id')->whereNotNull('favorites.car_id')->whereBetween('favorites.date_added', [$dateFrom, $dateTo])->when(!empty($filters['dealer_id']), fn ($q) => $q->where('cars.dealer_id', $filters['dealer_id']))->select('cars.car_id', 'models.model_name as name', DB::raw('COUNT(*) as total'))->selectSub($carThumbnail, 'image_path')->groupBy('cars.car_id', 'models.model_name')->orderByDesc('total')->limit(8)->get();
        $topFavoriteStations = DB::table('favorites')->join('stations', 'favorites.station_id', '=', 'stations.station_id')->whereNotNull('favorites.station_id')->whereBetween('favorites.date_added', [$dateFrom, $dateTo])->select('stations.station_id', 'stations.station_name as name', 'stations.station_image as image_path', DB::raw('COUNT(*) as total'))->groupBy('stations.station_id', 'stations.station_name', 'stations.station_image')->orderByDesc('total')->limit(5)->get();
        $topModels = DB::table('report_events')->join('models', 'report_events.element_id', '=', 'models.model_id')->where('event_type', 'model_detail')->where('element_type', 'model')->whereBetween('report_events.created_at', [$from, $to])->select('models.model_name as name', DB::raw('COUNT(*) as total'))->groupBy('models.model_id', 'models.model_name')->orderByDesc('total')->limit(5)->get();
        $stationRankings = collect(['station_search' => 'نتائج البحث', 'station_recommendation' => 'التوصيات', 'station_detail' => 'فتح التفاصيل'])->mapWithKeys(fn($title, $event) => [$title => ['title' => $title, 'rows' => DB::table('report_events')->join('stations', 'report_events.element_id', '=', 'stations.station_id')->where('event_type', $event)->where('element_type', 'station')->whereBetween('report_events.created_at', [$from, $to])->select('stations.station_id', 'stations.station_name as name', 'stations.station_image as image_path', DB::raw('COUNT(*) as total'))->groupBy('stations.station_id', 'stations.station_name', 'stations.station_image')->orderByDesc('total')->limit(5)->get()]]);
        $stationRegions = DB::table('report_events')->where('event_type', 'station_search')->where('element_type', 'search')->whereNotNull('region')->whereBetween('created_at', [$from, $to])->select('region', DB::raw('COUNT(*) as total'))->groupBy('region')->orderByDesc('total')->limit(8)->get();
        $serviceRegions = DB::table('report_events')->where('event_type', 'service_search')->where('element_type', 'search')->whereNotNull('region')->whereBetween('created_at', [$from, $to])->select('region', DB::raw('COUNT(*) as total'))->groupBy('region')->orderByDesc('total')->limit(8)->get();
        $providerRegions = DB::table('report_events')->where('event_type', 'service_provider_search')->where('element_type', 'search')->whereNotNull('region')->whereBetween('created_at', [$from, $to])->select('region', DB::raw('COUNT(*) as total'))->groupBy('region')->orderByDesc('total')->limit(8)->get();
        $reportEventDaily = DB::table('report_events')->whereIn('event_type', ['station_search', 'service_search', 'service_provider_search'])->where('element_type', 'search')->whereBetween('created_at', [$from, $to])->selectRaw('DATE(created_at) as day, event_type, COUNT(*) as total')->groupByRaw('DATE(created_at), event_type')->get();
        $eventTrend = [];
        foreach (['station_search' => 'stations', 'service_search' => 'services', 'service_provider_search' => 'providers'] as $eventType => $key) {
            $eventTrend[$key] = $reportEventDaily->where('event_type', $eventType)->pluck('total', 'day');
        }
        $topProvidersSearched = DB::table('report_events')->join('service_providers', 'report_events.element_id', '=', 'service_providers.user_id')->join('verified_users', 'service_providers.user_id', '=', 'verified_users.user_id')->join('users', 'verified_users.user_id', '=', 'users.id')->where('report_events.event_type', 'service_provider_search')->where('report_events.element_type', 'service_provider')->whereBetween('report_events.created_at', [$from, $to])->select('users.name as name', DB::raw('COUNT(*) as total'))->groupBy('users.id', 'users.name')->orderByDesc('total')->limit(5)->get();
        $chargingInterest = DB::table('report_events')->whereIn('event_type', ['station_search','station_recommendation'])->where('element_type', 'search')->whereNotNull('region')->whereBetween('created_at', [$from, $to])->select('region', DB::raw('COUNT(*) as total'))->groupBy('region')->orderByDesc('total')->limit(8)->get();
        $stationRatings = DB::table('ratings')->join('stations', 'ratings.station_id', '=', 'stations.station_id')->whereBetween('rating_date', [$from->toDateString(), $to->toDateString()])->select('stations.station_name as name', 'stations.station_image as image_path', DB::raw('AVG(number_of_stars) as average'), DB::raw('COUNT(*) as count'))->groupBy('stations.station_id', 'stations.station_name', 'stations.station_image')->havingRaw('COUNT(*) >= 2')->orderByDesc('average')->orderByDesc('count')->limit(8)->get();
        $providerRatings = DB::table('ratings')->join('service_providers', 'ratings.service_provider_id', '=', 'service_providers.user_id')->join('verified_users', 'service_providers.user_id', '=', 'verified_users.user_id')->join('users', 'verified_users.user_id', '=', 'users.id')->whereBetween('rating_date', [$from->toDateString(), $to->toDateString()])->select('users.name', 'service_providers.service_type', DB::raw('AVG(number_of_stars) as average'), DB::raw('COUNT(*) as count'))->groupBy('users.id', 'users.name', 'service_providers.service_type')->havingRaw('COUNT(*) >= 2')->orderByDesc('average')->orderByDesc('count')->limit(8)->get();
        $previousTrend = $previousUsers > 0 ? round(($newUsers - $previousUsers) * 100 / $previousUsers, 1) : null;
        $bookingGrowth = $previousBookings > 0 ? round(($bookingCount - $previousBookings) * 100 / $previousBookings, 1) : null;
        $revenueGrowth = $previousRevenue > 0 ? round(($paymentTotal - $previousRevenue) * 100 / $previousRevenue, 1) : null;
        $totalStations = Station::query()->count();
        $totalProviders = ServiceProvider::query()->count();
        $totalCars = Car::query()->count();
        $updatedAt = now();
        $dealers = DB::table('car_dealers')->join('users', 'car_dealers.user_id', '=', 'users.id')->orderBy('users.name')->get(['users.id','users.name']);
        $roleOptions = DB::table('users')->whereNotNull('user_type')->distinct()->orderBy('user_type')->pluck('user_type');
        $previousUserDaily = User::query()->whereBetween('created_at', [$previousFrom, $previousTo])->when(!empty($filters['role']), fn ($q) => $q->where('user_type', $filters['role']))->selectRaw('DATE(created_at) as day, COUNT(*) as total')->groupByRaw('DATE(created_at)')->pluck('total', 'day');
        $previousBookingDaily = Booking::query()->whereBetween('booking_date', [$previousFrom->toDateString(), $previousTo->toDateString()])->when(!empty($filters['dealer_id']), fn ($q) => $q->where('dealer_id', $filters['dealer_id']))->select('booking_date as day', DB::raw('COUNT(*) as total'))->groupBy('booking_date')->pluck('total', 'day');
        foreach ($trend as $index => $point) {
            $previousDay = $previousFrom->copy()->addDays($index)->toDateString();
            $trend[$index]['previous_users'] = (int) ($previousUserDaily[$previousDay] ?? 0);
            $trend[$index]['previous_bookings'] = (int) ($previousBookingDaily[$previousDay] ?? 0);
        }
        $bookingByBranch = DB::table('bookings')->join('cars', 'bookings.car_id', '=', 'cars.car_id')->leftJoin('showrooms', 'cars.showroom_id', '=', 'showrooms.showroom_id')->leftJoin('users', 'bookings.dealer_id', '=', 'users.id')
            ->whereBetween('bookings.booking_date', [$dateFrom, $dateTo])->when(!empty($filters['dealer_id']), fn ($q) => $q->where('bookings.dealer_id', $filters['dealer_id']))
            ->selectRaw("COALESCE(showrooms.showroom_name, users.name, {$this->dealerFallbackNameSql()}) as name, COUNT(*) as total")
            ->groupBy('cars.showroom_id', 'showrooms.showroom_name', 'bookings.dealer_id', 'users.name')->orderByDesc('total')->limit(10)->get();
        $data = compact('from','to','label','days','newUsers','previousUsers','previousTrend','bookingCount','bookingGrowth','completedBookings','activeBookings','statusCounts','roleCounts','roleOptions','trend','paymentTotal','paymentCounts','successfulPaymentCount','revenueGrowth','topCars','topFavorites','topModels','stationRankings','stationRegions','serviceRegions','providerRegions','eventTrend','topProvidersSearched','chargingInterest','stationRatings','providerRatings','totalStations','totalProviders','totalCars','updatedAt','dealers','filters','depositTotal','platformCommission','commissionByDealer','bookingByBranch');
        $data['topFavoriteStations'] = $topFavoriteStations;
        $addImageUrl = static function ($rows, string $defaultPath = ''): void {
            foreach ($rows as $row) {
                $path = (string) ($row->image_path ?? '');
                $isDefault = $defaultPath !== '' && $path === $defaultPath;
                $row->image_url = !$isDefault && $path !== '' && Storage::disk('public')->exists($path)
                    ? Storage::disk('public')->url($path)
                    : null;
            }
        };
        $addImageUrl($topFavorites);
        $addImageUrl($topCars);
        $addImageUrl($topFavoriteStations, 'stations/default.jpg');
        $addImageUrl($stationRatings, 'stations/default.jpg');
        foreach ($stationRankings as $ranking) $addImageUrl($ranking['rows'], 'stations/default.jpg');
        $data['totalPayments'] = (float) $paymentTotal;
        $data['totalRevenue'] = (float) $paymentTotal;
        $data['totalDeposits'] = (float) $depositTotal;
        $data['topStations'] = $stationRatings->map(fn ($row) => (object) ['name' => $row->name, 'average_rating' => (float) $row->average, 'rating_count' => (int) $row->count]);
        $data['topProviders'] = $providerRatings->map(fn ($row) => (object) ['name' => $row->name, 'average_rating' => (float) $row->average, 'rating_count' => (int) $row->count]);
        $data['reportCharts'] = [
            'stations' => ['labels' => $stationRankings['نتائج البحث']['rows']->pluck('name')->values(), 'values' => $stationRankings['نتائج البحث']['rows']->pluck('total')->map(fn ($v) => (int) $v)->values()],
            'regions' => ['labels' => $stationRegions->pluck('region')->values(), 'values' => $stationRegions->pluck('total')->map(fn ($v) => (int) $v)->values()],
            'cars' => ['labels' => $topCars->map(fn ($row) => $row->name.' #'.$row->car_id)->values(), 'values' => $topCars->pluck('total')->map(fn ($v) => (int) $v)->values()],
            'bookings' => ['labels' => collect($trend)->pluck('label'), 'values' => collect($trend)->pluck('bookings'), 'previous' => collect($trend)->pluck('previous_bookings')],
            'users' => ['labels' => collect($trend)->pluck('label'), 'values' => collect($trend)->pluck('users'), 'previous' => collect($trend)->pluck('previous_users')],
            'roles' => ['labels' => $roleCounts->keys()->values(), 'values' => $roleCounts->values()],
            'revenue' => ['labels' => collect($trend)->pluck('label'), 'values' => collect($trend)->pluck('deposit'), 'commission' => collect($trend)->pluck('commission')],
        ];
        $stationSearchRows = $stationRankings['نتائج البحث']['rows'] ?? collect();
        $stationViewRows = $stationRankings['فتح التفاصيل']['rows'] ?? collect();
        $favoriteRegions = collect($stationRegions)->merge($serviceRegions)->merge($providerRegions)
            ->groupBy('region')
            ->map(fn ($rows, $region) => ['label' => $region, 'total' => (int) $rows->sum('total')])
            ->sortByDesc('total')->take(5)->values();
        $trendRows = collect($trend);
        $data['chartData'] = [
            'stations' => ['labels' => $stationSearchRows->pluck('name')->values(), 'values' => $stationSearchRows->pluck('total')->map(fn ($v) => (int) $v)->values()],
            'stationViews' => ['labels' => $stationViewRows->pluck('name')->values(), 'values' => $stationViewRows->pluck('total')->map(fn ($v) => (int) $v)->values()],
            'regions' => ['labels' => $favoriteRegions->pluck('label')->values(), 'values' => $favoriteRegions->pluck('total')->values()],
            'cars' => ['labels' => $topCars->map(fn ($row) => $row->name.' · #'.$row->car_id)->values(), 'values' => $topCars->pluck('total')->map(fn ($v) => (int) $v)->values()],
            'bookings' => ['labels' => $trendRows->pluck('label')->values(), 'values' => $trendRows->pluck('bookings')->values(), 'previous' => $trendRows->pluck('previous_bookings')->values()],
            'branches' => ['labels' => $bookingByBranch->pluck('name')->values(), 'values' => $bookingByBranch->pluck('total')->map(fn ($v) => (int) $v)->values()],
            'bookingStatuses' => ['labels' => $statusCounts->keys()->values(), 'values' => $statusCounts->values()->map(fn ($v) => (int) $v)->values()],
            'users' => ['labels' => $trendRows->pluck('label')->values(), 'values' => $trendRows->pluck('users')->values(), 'previous' => $trendRows->pluck('previous_users')->values()],
            'roles' => ['labels' => $roleCounts->keys()->values()->map(fn ($role) => $role ?: 'غير محدد'), 'values' => $roleCounts->values()->map(fn ($v) => (int) $v)->values()],
            'finance' => ['labels' => $trendRows->pluck('label')->values(), 'deposits' => $trendRows->pluck('deposit')->values(), 'commission' => $trendRows->pluck('commission')->values()],
            'search' => [
                'labels' => $trendRows->pluck('label')->values(),
                'stations' => $trendRows->pluck('date')->map(fn ($date) => (int) ($eventTrend['stations'][$date] ?? 0))->values(),
                'services' => $trendRows->pluck('date')->map(fn ($date) => (int) ($eventTrend['services'][$date] ?? 0))->values(),
                'providers' => $trendRows->pluck('date')->map(fn ($date) => (int) ($eventTrend['providers'][$date] ?? 0))->values(),
            ],
        ];
        return view('admin.reports_analytics', $data);
    }

    public function charts(Request $request): JsonResponse
    {
        $data = $this->index($request)->getData();

        return response()->json([
            'charts' => $data['chartData'],
            'summary' => [
                'paymentTotal' => (float) $data['paymentTotal'],
                'depositTotal' => (float) $data['depositTotal'],
                'platformCommission' => (float) $data['platformCommission'],
                'bookingCount' => (int) $data['bookingCount'],
                'newUsers' => (int) $data['newUsers'],
                'label' => $data['label'],
                'from' => $data['from']->toDateString(),
                'to' => $data['to']->toDateString(),
            ],
        ]);
    }

    public function excel(Request $request): BinaryFileResponse
    {
        abort_unless(class_exists(\ZipArchive::class), 503, 'ميزة XLSX تتطلب امتداد PHP zip.');
        $data = $this->index($request)->getData();
        $rows = [['EV Yemen — التقارير والتحليلات (المبالغ بعملة USD)'], ['الفترة', $data['label']], ['من', $data['from']->toDateString()], ['إلى', $data['to']->toDateString()], [], ['المحطات — المقياس', 'المحطة', 'العدد', 'المتوسط', 'عدد التقييمات']];
        foreach (['فتح التفاصيل', 'نتائج البحث'] as $metric) foreach (($data['stationRankings'][$metric]['rows'] ?? collect()) as $row) $rows[] = [$metric, $row->name, (int) $row->total, '', ''];
        foreach ($data['stationRatings'] as $row) $rows[] = ['تقييم المحطات', $row->name, '', round((float) $row->average, 2), (int) $row->count];
        $rows[] = []; $rows[] = ['المناطق — نوع البحث', 'المنطقة', 'عدد عمليات البحث'];
        foreach ($data['stationRegions'] as $row) $rows[] = ['بحث المحطات', $row->region, (int) $row->total];
        foreach ($data['serviceRegions'] as $row) $rows[] = ['بحث الخدمات', $row->region, (int) $row->total];
        $rows[] = []; $rows[] = ['السيارات — المقياس', 'السيارة أو الموديل', 'العدد'];
        foreach ($data['topCars'] as $row) $rows[] = ['حجوزات السيارة #'.$row->car_id, $row->name, (int) $row->total];
        foreach ($data['topFavorites'] as $row) $rows[] = ['الموديلات المفضلة', $row->name, (int) $row->total];
        $rows[] = []; $rows[] = ['الحجوزات — التاريخ/المعرض', 'الحجوزات', 'الفترة السابقة'];
        foreach ($data['trend'] as $row) $rows[] = [$row['date'], (int) $row['bookings'], (int) ($row['previous_bookings'] ?? 0)];
        foreach ($data['bookingByBranch'] as $row) $rows[] = [$row->name, (int) $row->total, ''];
        $rows[] = []; $rows[] = ['نمو المستخدمين — التاريخ/الدور', 'التسجيلات', 'الفترة السابقة'];
        foreach ($data['trend'] as $row) $rows[] = [$row['date'], (int) $row['users'], (int) ($row['previous_users'] ?? 0)];
        foreach ($data['roleCounts'] as $role => $count) $rows[] = [$role ?: 'غير محدد', (int) $count, ''];
        $rows[] = []; $rows[] = ['التقييمات — المزود', 'نوع الخدمة', 'المتوسط', 'عدد التقييمات'];
        foreach ($data['providerRatings'] as $row) $rows[] = [$row->name, $row->service_type ?? '', round((float) $row->average, 2), (int) $row->count];
        $rows[] = []; $rows[] = ['الأرباح — الفترة/المعرض (USD)', 'العربون المؤهل USD', 'عمولة المنصة 1.5% USD'];
        foreach ($data['trend'] as $row) $rows[] = [$row['date'], '', round((float) ($row['commission'] ?? 0), 2)];
        foreach ($data['commissionByDealer'] as $row) $rows[] = [$row->name, (float) $row->deposits, (float) $row->commission];
        $rows[] = ['الإجمالي', (float) $data['depositTotal'], (float) $data['platformCommission']];
        $path = tempnam(sys_get_temp_dir(), 'ev-yemen-report-');
        $zip = new \ZipArchive();
        abort_unless($zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true, 500, 'تعذر إنشاء ملف Excel.');
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="xml" ContentType="application/xml"/><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="التقرير" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="1"><font><sz val="11"/><name val="Arial"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellXfs></styleSheet>');
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->sheetXml($rows));
        $zip->close();
        return response()->download($path, 'ev-yemen-analytics.xlsx')->deleteFileAfterSend();

        $report = $this->reportRows($request);
        $path = tempnam(sys_get_temp_dir(), 'ev-yemen-report-');
        $zip = new \ZipArchive();
        $zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $rows = [['EV Yemen — التقارير (المبالغ بعملة USD)'], ['الفترة', $report['label']], ['من', $report['from']->toDateString()], ['إلى', $report['to']->toDateString()], ['الحجوزات', $report['bookingCount']], ['النشطة', $report['activeBookings']], ['المكتملة', $report['completedBookings']], ['المستخدمون الجدد', $report['newUsers']], ['تغير التسجيلات مقارنة بالفترة السابقة', $report['userGrowth'] === null ? 'لا توجد بيانات للمقارنة' : $report['userGrowth'].'%'], ['المدفوعات الناجحة (عدد العمليات)', $report['successfulPaymentCount']], ['الإيرادات الناجحة (USD)', $report['paymentTotal']], ['محطات الشحن المسجلة حاليًا', $report['totalStations']], ['مزودو الخدمات المسجلون حاليًا', $report['totalProviders']], ['السيارات المسجلة حاليًا', $report['totalCars']]];
        $dataRows = [['المؤشر','القيمة','الفترة']];
        foreach ($rows as $row) $dataRows[] = [$row[0] ?? '', $row[1] ?? '', $report['label']];
        foreach ($report['statusCounts'] as $status => $count) $dataRows[] = ['حجوزات: '.$status, $count, $report['label']];
        foreach ($report['paymentCounts'] as $status => $count) $dataRows[] = ['مدفوعات: '.$status, $count, $report['label']];
        foreach ($report['regions'] as $region) $dataRows[] = [$region->metric.' · '.$region->region, $region->total, $report['label']];
        foreach ($report['trend'] as $point) $dataRows[] = ['حركة · '.$point['date'], $point['bookings'], 'حجوزات · مستخدمون: '.$point['users'].' · إيراد ناجح: '.$point['revenue']];
        foreach ($report['topCars'] as $car) $dataRows[] = ['سيارة محجوزة · '.$car->name.' #'.$car->car_id, $car->total, $report['label']];
        foreach ($report['topModels'] as $model) $dataRows[] = ['موديل مشاهد · '.$model->name, $model->total, $report['label']];
        foreach ($report['topFavorites'] as $car) $dataRows[] = ['سيارة مفضلة · '.$car->name.' #'.$car->car_id, $car->total, $report['label']];
        foreach ($report['rankings'] as $title => $ranked) foreach ($ranked as $row) $dataRows[] = [$title.' · '.$row->name, $row->total, $report['label']];
        $dataRows[] = ['إجمالي العربون المؤهل', $report['depositTotal'], $report['label']];
        $dataRows[] = ['عمولة المنصة المستحقة 1.5%', $report['platformCommission'], $report['label']];
        foreach ($report['commissionByDealer'] as $row) $dataRows[] = ['عمولة وكيل · '.$row->name, $row->commission, 'عربون: '.$row->deposits];
        $hasChart = $report['statusCounts']->isNotEmpty();
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'.($hasChart ? '<Override PartName="/xl/drawings/drawing1.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/><Override PartName="/xl/charts/chart1.xml" ContentType="application/vnd.openxmlformats-officedocument.drawingml.chart+xml"/>' : '').'</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="ملخص" sheetId="1" r:id="rId1"/><sheet name="بيانات مجمعة" sheetId="2" r:id="rId2"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/><Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0.00"/></numFmts><fonts count="2"><font><sz val="11"/><name val="Arial"/></font><font><b/><color rgb="FFFFFFFF"/><sz val="11"/><name val="Arial"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF0F6B50"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="3"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFill="1"/><xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/></cellXfs></styleSheet>');
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->sheetXml($rows, $hasChart));
        $zip->addFromString('xl/worksheets/sheet2.xml', $this->sheetXml($dataRows));
        if ($hasChart) {
            $first = count($rows) + 2;
            $last = $first + $report['statusCounts']->count() - 1;
            $zip->addFromString('xl/worksheets/_rels/sheet1.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="../drawings/drawing1.xml"/></Relationships>');
            $zip->addFromString('xl/drawings/drawing1.xml', '<?xml version="1.0" encoding="UTF-8"?><xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><xdr:twoCellAnchor><xdr:from><xdr:col>0</xdr:col><xdr:colOff>0</xdr:colOff><xdr:row>'.count($rows).'</xdr:row><xdr:rowOff>0</xdr:rowOff></xdr:from><xdr:to><xdr:col>7</xdr:col><xdr:colOff>0</xdr:colOff><xdr:row>'.(count($rows)+16).'</xdr:row><xdr:rowOff>0</xdr:rowOff></xdr:to><xdr:graphicFrame macro=""><xdr:nvGraphicFramePr><xdr:cNvPr id="2" name="حالات الحجوزات"/><xdr:cNvGraphicFramePr/></xdr:nvGraphicFramePr><xdr:xfrm><a:off x="0" y="0"/><a:ext cx="0" cy="0"/></xdr:xfrm><a:graphic><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/chart"><c:chart xmlns:c="http://schemas.openxmlformats.org/drawingml/2006/chart" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" r:id="rId1"/></a:graphicData></a:graphic></xdr:graphicFrame><xdr:clientData/></xdr:twoCellAnchor></xdr:wsDr>');
            $zip->addFromString('xl/drawings/_rels/drawing1.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/chart" Target="../charts/chart1.xml"/></Relationships>');
            $zip->addFromString('xl/charts/chart1.xml', '<?xml version="1.0" encoding="UTF-8"?><c:chartSpace xmlns:c="http://schemas.openxmlformats.org/drawingml/2006/chart" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"><c:chart><c:title><c:tx><c:rich><a:bodyPr/><a:lstStyle/><a:p><a:r><a:rPr lang="ar"/><a:t>توزيع حالات الحجوزات</a:t></a:r></a:p></c:rich></c:tx><c:overlay val="0"/></c:title><c:plotArea><c:layout/><c:barChart><c:barDir val="bar"/><c:grouping val="clustered"/><c:varyColors val="0"/><c:ser><c:idx val="0"/><c:order val="0"/><c:tx><c:v>الحجوزات</c:v></c:tx><c:cat><c:strRef><c:f>&apos;بيانات مجمعة&apos;!$A$'.$first.':$A$'.$last.'</c:f></c:strRef></c:cat><c:val><c:numRef><c:f>&apos;بيانات مجمعة&apos;!$B$'.$first.':$B$'.$last.'</c:f><c:numFmt formatCode="#,##0" sourceLinked="0"/></c:numRef></c:val></c:ser><c:dLbls><c:showVal val="1"/></c:dLbls><c:axId val="12345"/><c:axId val="12346"/></c:barChart><c:catAx><c:axId val="12345"/><c:scaling><c:orientation val="minMax"/></c:scaling><c:delete val="0"/><c:axPos val="l"/><c:crossAx val="12346"/><c:lblOffset val="100"/></c:catAx><c:valAx><c:axId val="12346"/><c:scaling><c:orientation val="minMax"/></c:scaling><c:delete val="0"/><c:axPos val="b"/><c:majorGridlines/><c:numFmt formatCode="#,##0" sourceLinked="0"/><c:crossAx val="12345"/><c:crosses val="autoZero"/><c:crossBetween val="between"/></c:valAx></c:plotArea><c:legend><c:legendPos val="b"/><c:layout/><c:overlay val="0"/></c:legend><c:plotVisOnly val="1"/></c:chart></c:chartSpace>');
        }
        $zip->close();
        return response()->download($path, 'ev-yemen-reports.xlsx')->deleteFileAfterSend();
    }

    public function pdf(Request $request)
    {
        $data = $this->index($request)->getData();
        return response()->view('admin.reports_analytics_pdf', $data)->header('Content-Type', 'text/html; charset=UTF-8');

        $report = $this->reportRows($request);
        return response()->view('admin.reports_pdf', $report)->header('Content-Type', 'text/html; charset=UTF-8');
    }

    private function reportRows(Request $request): array
    {
        [$from,$to,$label] = $this->period($request);
        $filters = $request->validate(['role' => ['nullable','string','max:60'], 'dealer_id' => ['nullable','integer','min:1']]);
        $days = max(1, $from->diffInDays($to)+1);
        $dateFrom=$from->toDateString(); $dateTo=$to->toDateString();
        $bookingQuery=Booking::whereBetween('booking_date',[$dateFrom,$dateTo]);
        if (!empty($filters['dealer_id']) && Schema::hasColumn('bookings','dealer_id')) $bookingQuery->where('dealer_id',$filters['dealer_id']);
        $statuses=(clone $bookingQuery)->select('booking_status',DB::raw('COUNT(*) as total'))->groupBy('booking_status')->pluck('total','booking_status');
        $completed=['completed','complete','finished','done','مكتمل','مكتملة','منتهي','منتهية','تم الانتهاء'];
        $active=['pending','confirmed','active','in_progress','in progress','new','قيد التنفيذ','جديد','بانتظار دفع العربون'];
        $successful=['successful','succeeded','completed','paid','نجاح','ناجح'];
        $previousFrom=$from->copy()->subDays($days); $previousTo=$from->copy()->subDay();
        $previousUsers=User::whereBetween('created_at',[$previousFrom,$previousTo])->count();
        $usersQuery=User::whereBetween('created_at',[$from,$to]); if(!empty($filters['role'])) $usersQuery->where('user_type',$filters['role']); $newUsers=(clone $usersQuery)->count();
        $payments=Payment::whereBetween('payment_date',[$dateFrom,$dateTo]); if(!empty($filters['dealer_id']) && Schema::hasColumn('payments','dealer_id')) $payments->where('dealer_id',$filters['dealer_id']);
        $successfulPayments=(clone $payments)->whereIn(DB::raw('LOWER(TRIM(payment_status))'),$successful);
        $eligible=['paid_simulated','paid','successful','succeeded','completed','نجاح','ناجح'];
        $eligiblePayments=Payment::whereBetween('payment_date',[$dateFrom,$dateTo])->whereIn(DB::raw('LOWER(TRIM(payment_status))'),$eligible)->whereHas('booking',fn($q)=>$q->whereNotNull('deposit_amount')->whereColumn('bookings.deposit_amount','payments.paid_amount')->whereNotIn(DB::raw('LOWER(TRIM(booking_status))'),['cancelled','canceled','ملغى','ملغي']));
        if(!empty($filters['dealer_id']) && Schema::hasColumn('payments','dealer_id')) $eligiblePayments->where('dealer_id',$filters['dealer_id']);
        $depositTotal=(float)(clone $eligiblePayments)->sum('paid_amount'); $platformCommission=round($depositTotal*0.015,2);
        $commissionByDealer=DB::table('payments')->join('bookings','payments.booking_id','=','bookings.booking_id')->join('cars','bookings.car_id','=','cars.car_id')->leftJoin('showrooms','cars.showroom_id','=','showrooms.showroom_id')->leftJoin('car_dealers','bookings.dealer_id','=','car_dealers.user_id')->leftJoin('users','car_dealers.user_id','=','users.id')->whereBetween('payments.payment_date',[$dateFrom,$dateTo])->whereIn(DB::raw('LOWER(TRIM(payments.payment_status))'),$eligible)->whereNotNull('bookings.deposit_amount')->whereColumn('bookings.deposit_amount','payments.paid_amount')->whereNotIn(DB::raw('LOWER(TRIM(bookings.booking_status))'),['cancelled','canceled','ملغى','ملغي'])->when(!empty($filters['dealer_id']),fn($q)=>$q->where('bookings.dealer_id',$filters['dealer_id']))->selectRaw("COALESCE(showrooms.showroom_name, users.name, {$this->dealerFallbackNameSql()}) as name, SUM(payments.paid_amount) as deposits, SUM(payments.paid_amount) * 0.015 as commission")->groupBy('bookings.dealer_id','users.name','showrooms.showroom_id','showrooms.showroom_name')->orderByDesc('deposits')->get();
        $usersByDayQuery=User::whereBetween('created_at',[$from,$to]); if(!empty($filters['role'])) $usersByDayQuery->where('user_type',$filters['role']);
        $usersByDay=$usersByDayQuery->selectRaw('DATE(created_at) as day, COUNT(*) as total')->groupByRaw('DATE(created_at)')->pluck('total','day');
        $bookingsByDay=Booking::whereBetween('booking_date',[$dateFrom,$dateTo])->when(!empty($filters['dealer_id']),fn($q)=>$q->where('dealer_id',$filters['dealer_id']))->select('booking_date as day',DB::raw('COUNT(*) as total'))->groupBy('booking_date')->pluck('total','day');
        $revenueByDay=(clone $successfulPayments)->select('payment_date as day',DB::raw('SUM(paid_amount) as total'))->groupBy('payment_date')->pluck('total','day');
        $trend=[]; $cursor=$from->copy()->startOfDay();
        while ($cursor->lte($to) && count($trend)<367) { $day=$cursor->toDateString(); $trend[]=['date'=>$day,'users'=>(int)($usersByDay[$day]??0),'bookings'=>(int)($bookingsByDay[$day]??0),'revenue'=>(float)($revenueByDay[$day]??0)]; $cursor->addDay(); }
        $regions=DB::table('report_events')->whereIn('event_type',['station_search','service_search','service_provider_search','station_recommendation'])->where('element_type','search')->whereNotNull('region')->whereBetween('created_at',[$from,$to])->select('event_type','region',DB::raw('COUNT(*) as total'))->groupBy('event_type','region')->orderByDesc('total')->get()->map(function($row){$row->metric=match($row->event_type){'station_search'=>'بحث محطات','service_search'=>'بحث خدمات','service_provider_search'=>'بحث مزودي الخدمات',default=>'اهتمام بحثي بالشحن'};return $row;});
        $rankings=[];
        foreach (['station_search'=>'محطات بحث','station_recommendation'=>'محطات توصية','station_detail'=>'محطات فتح تفاصيل'] as $event=>$title) $rankings[$title]=DB::table('report_events')->join('stations','report_events.element_id','=','stations.station_id')->where('report_events.event_type',$event)->where('report_events.element_type','station')->whereBetween('report_events.created_at',[$from,$to])->select('stations.station_name as name',DB::raw('COUNT(*) as total'))->groupBy('stations.station_id','stations.station_name')->orderByDesc('total')->limit(5)->get();
        $topCars=DB::table('bookings')->join('cars','bookings.car_id','=','cars.car_id')->join('models','cars.model_id','=','models.model_id')->whereBetween('bookings.booking_date',[$dateFrom,$dateTo])->when(!empty($filters['dealer_id']),fn($q)=>$q->where('bookings.dealer_id',$filters['dealer_id']))->select('cars.car_id','models.model_name as name',DB::raw('COUNT(*) as total'))->groupBy('cars.car_id','models.model_name')->orderByDesc('total')->limit(6)->get();
        $topFavorites=DB::table('favorites')->join('cars','favorites.car_id','=','cars.car_id')->join('models','cars.model_id','=','models.model_id')->whereNotNull('favorites.car_id')->whereBetween('favorites.date_added',[$dateFrom,$dateTo])->when(!empty($filters['dealer_id']),fn($q)=>$q->where('cars.dealer_id',$filters['dealer_id']))->select('cars.car_id','models.model_name as name',DB::raw('COUNT(*) as total'))->groupBy('cars.car_id','models.model_name')->orderByDesc('total')->limit(6)->get();
        $topModels=DB::table('report_events')->join('models','report_events.element_id','=','models.model_id')->where('event_type','model_detail')->where('element_type','model')->whereBetween('report_events.created_at',[$from,$to])->when(!empty($filters['dealer_id']),fn($q)=>$q->whereIn('models.model_id',DB::table('cars')->select('model_id')->where('dealer_id',$filters['dealer_id'])))->select('models.model_name as name',DB::raw('COUNT(*) as total'))->groupBy('models.model_id','models.model_name')->orderByDesc('total')->limit(5)->get();
        return compact('from','to','label')+['bookingCount'=>(clone $bookingQuery)->count(),'completedBookings'=>(clone $bookingQuery)->whereIn(DB::raw('LOWER(TRIM(booking_status))'),$completed)->count(),'activeBookings'=>(clone $bookingQuery)->whereIn(DB::raw('LOWER(TRIM(booking_status))'),$active)->count(),'newUsers'=>$newUsers,'previousUsers'=>$previousUsers,'userGrowth'=>$previousUsers>0?round(($newUsers-$previousUsers)*100/$previousUsers,1):null,'statusCounts'=>$statuses,'paymentCounts'=>(clone $payments)->select('payment_status',DB::raw('COUNT(*) as total'))->groupBy('payment_status')->pluck('total','payment_status'),'successfulPaymentCount'=>(clone $successfulPayments)->count(),'paymentTotal'=>(clone $successfulPayments)->sum('paid_amount'),'depositTotal'=>$depositTotal,'platformCommission'=>$platformCommission,'commissionByDealer'=>$commissionByDealer,'totalStations'=>Station::count(),'totalProviders'=>ServiceProvider::count(),'totalCars'=>Car::count(),'regions'=>$regions,'trend'=>$trend,'topCars'=>$topCars,'topFavorites'=>$topFavorites,'topModels'=>$topModels,'rankings'=>$rankings];
    }

    private function sheetXml(array $rows, bool $drawing = false): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'.($drawing ? ' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"' : '').'><sheetViews><sheetView rightToLeft="1" workbookViewId="0"/></sheetViews><sheetFormatPr defaultRowHeight="20"/><cols><col min="1" max="1" width="38" customWidth="1"/><col min="2" max="2" width="22" customWidth="1"/><col min="3" max="3" width="24" customWidth="1"/></cols><sheetData>';
        foreach ($rows as $i => $row) { $xml .= '<row r="'.($i+1).'">'; foreach (array_values($row) as $j => $value) { $cell = $this->columnName($j+1).($i+1); if (is_numeric($value) && !is_string($value)) { $xml .= '<c r="'.$cell.'" s="2"><v>'.(float)$value.'</v></c>'; } else { $value = htmlspecialchars((string)$value, ENT_XML1 | ENT_QUOTES, 'UTF-8'); $style = $i === 0 ? ' s="1"' : ''; $xml .= '<c r="'.$cell.'"'.$style.' t="inlineStr"><is><t>'.$value.'</t></is></c>'; } } $xml .= '</row>'; }
        return $xml.'</sheetData>'.($drawing ? '<drawing r:id="rId1"/>' : '').'</worksheet>';
    }

    private function columnName(int $number): string { $name=''; while ($number) { $number--; $name=chr(65+$number%26).$name; $number=intdiv($number,26); } return $name; }

    private function period(Request $request): array
    {
        $data = $request->validate([
            'period' => ['nullable', 'in:today,7days,30days,week,month,last_month,quarter,year,custom'],
            'from' => ['required_if:period,custom', 'nullable', 'date'],
            'to' => ['required_if:period,custom', 'nullable', 'date', 'after_or_equal:from'],
        ]);
        $today = now()->startOfDay();
        $period = $data['period'] ?? 'month';
        if ($period === 'custom') {
            return [Carbon::parse($data['from'])->startOfDay(), Carbon::parse($data['to'])->endOfDay(), 'فترة مخصصة'];
        }
        return match ($period) {
            'today' => [$today->copy(), now()->endOfDay(), 'اليوم'],
            '7days' => [$today->copy()->subDays(6), now()->endOfDay(), 'آخر 7 أيام'],
            '30days' => [$today->copy()->subDays(29), now()->endOfDay(), 'آخر 30 يومًا'],
            'week' => [$today->copy()->startOfWeek(), now()->endOfDay(), 'هذا الأسبوع'],
            'last_month' => [$today->copy()->startOfMonth()->subMonth(), $today->copy()->startOfMonth()->subDay()->endOfDay(), 'الشهر السابق'],
            'quarter' => [$today->copy()->subMonths(3)->startOfDay(), now()->endOfDay(), 'آخر 3 أشهر'],
            'year' => [$today->copy()->startOfYear(), now()->endOfDay(), 'هذا العام'],
            default => [$today->copy()->startOfMonth(), now()->endOfDay(), 'هذا الشهر'],
        };
    }

}
