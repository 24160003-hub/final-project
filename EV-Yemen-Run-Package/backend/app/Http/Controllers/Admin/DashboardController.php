<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{User, Station, Booking, Payment, Car, ServiceProvider, Rating, VerifiedUser};
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $monthStart = now()->startOfMonth();
        $nextMonthStart = $monthStart->copy()->addMonth();
        $previousMonthStart = $monthStart->copy()->subMonth();

        $completedStatuses = [
            'completed', 'complete', 'finished', 'done', 'مكتمل', 'مكتملة', 'منتهي', 'منتهية', 'تم الانتهاء',
        ];
        $cancelledStatuses = [
            'cancelled', 'canceled', 'cancel', 'ملغي', 'ملغى', 'ملغية', 'ملغاة', 'تم الإلغاء',
        ];

        $monthlyBookings = static fn () => Booking::query()
            ->where('booking_date', '>=', $monthStart->toDateString())
            ->where('booking_date', '<', $nextMonthStart->toDateString());

        $platformRatings = static fn () => Rating::query()->platform();

        $currentMonthRatingAverage = $platformRatings()
            ->where('rating_date', '>=', $monthStart->toDateString())
            ->where('rating_date', '<', $nextMonthStart->toDateString())
            ->avg('number_of_stars');
        $previousMonthRatingAverage = $platformRatings()
            ->where('rating_date', '>=', $previousMonthStart->toDateString())
            ->where('rating_date', '<', $monthStart->toDateString())
            ->avg('number_of_stars');

        $ratingTrend = $currentMonthRatingAverage !== null && $previousMonthRatingAverage !== null
            ? round((float) $currentMonthRatingAverage - (float) $previousMonthRatingAverage, 1)
            : null;

        $stats = [
            'users' => User::count(),
            'stations' => Station::count(),
            'bookings' => Booking::count(),
            'payments' => Payment::count(),
            'cars' => Car::count(),
            'service_providers' => ServiceProvider::count(),
            'pending_verifications' => VerifiedUser::where('request_status', 'pending')->count(),
            'ratings' => $platformRatings()->count(),
            'monthly_completed_bookings' => $monthlyBookings()
                ->whereRaw('LOWER(TRIM(booking_status)) IN (?, ?, ?, ?, ?, ?, ?, ?, ?)', $completedStatuses)
                ->count(),
            'monthly_cancelled_bookings' => $monthlyBookings()
                ->whereRaw('LOWER(TRIM(booking_status)) IN (?, ?, ?, ?, ?, ?, ?, ?)', $cancelledStatuses)
                ->count(),
            'monthly_rating_average' => $currentMonthRatingAverage !== null
                ? round((float) $currentMonthRatingAverage, 1)
                : null,
            'monthly_rating_trend' => $ratingTrend,
        ];

        $recentBookings = Booking::with(['customer.user', 'car'])
            ->orderByDesc('booking_date')->limit(8)->get();

        $recentUsers = User::latest('created_at')->limit(8)->get();

        return view('admin.dashboard', compact('stats', 'recentBookings', 'recentUsers'));
    }
}
