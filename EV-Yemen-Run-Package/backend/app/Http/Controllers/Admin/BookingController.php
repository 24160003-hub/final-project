<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Contracts\View\View;

class BookingController extends Controller
{
    public function index(): View
    {
        $bookings=Booking::with(['customer.user','car.carModel.manufacturer','car.carDealer.verifiedUser.user','payment'])
            ->orderByDesc('booking_id')->paginate(30);
        return view('admin.bookings',compact('bookings'));
    }
}
