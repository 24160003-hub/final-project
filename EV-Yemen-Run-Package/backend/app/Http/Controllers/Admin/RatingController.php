<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Rating;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class RatingController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));

        $platformRatings = static fn () => Rating::query()->platform();
        $ratingsQuery = $platformRatings()->with([
            'customer.user',
            'reviewerUser:id,name,user_type',
            'car.carModel',
            'serviceProvider.facilities',
            'station',
        ]);

        // البحث ضمن تقييمات منصة EV Yemen فقط
        if ($search !== '') {
            $ratingsQuery->where(function ($query) use ($search) {
                $query->where('comment', 'like', '%' . $search . '%')
                    ->orWhere('rating_type', 'like', '%' . $search . '%');

                if (ctype_digit($search)) {
                    $query->orWhere('rating_id', (int) $search)
                        ->orWhere('customer_id', (int) $search);
                }

                $query->orWhereHas('customer.user', function ($userQuery) use ($search) {
                    $userQuery->where('name', 'like', '%' . $search . '%')
                        ->orWhere('email', 'like', '%' . $search . '%');
                })->orWhereHas('reviewerUser', function ($userQuery) use ($search) {
                    $userQuery->where('name', 'like', '%' . $search . '%')
                        ->orWhere('email', 'like', '%' . $search . '%');
                });
            });
        }

        // التصفية حسب عدد النجوم
        if ($request->filled('stars')) {
            $ratingsQuery->where(
                'number_of_stars',
                $request->input('stars')
            );
        }

        $ratings = $ratingsQuery
            ->orderByDesc('rating_date')
            ->orderByDesc('rating_id')
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'total' => $platformRatings()->count(),
            'average' => $platformRatings()->avg('number_of_stars'),
            'five_stars' => $platformRatings()->where('number_of_stars', 5)->count(),
            'displayed' => $ratings->count(),
        ];

        if ($stats['average'] !== null) {
            $stats['average'] = round((float) $stats['average'], 1);
        }

        return view('admin.ratings.ratings', compact(
            'ratings',
            'stats'
        ));
    }

    public function destroy(Rating $rating): RedirectResponse
    {
        $rating->delete();

        return redirect()
            ->route('admin.ratings.index')
            ->with('success', 'تم حذف التقييم بنجاح.');
    }
}
