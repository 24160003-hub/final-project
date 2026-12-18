<?php

namespace App\Http\Controllers\Api;

use App\Models\Booking;
use App\Models\DemoBookingPaymentService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CarDealerBookingController
{
    public function index(Request $request)
    {
        $request->validate([
            'showroom_id' => ['sometimes', 'integer'],
            'status' => ['sometimes', 'string', Rule::in(['pending', 'pending_deposit', 'confirmed', 'completed', 'cancelled'])],
            'search' => ['sometimes', 'string', 'max:100'],
        ]);
        $query = $this->dealerBookings($request)
            ->orderByDesc('booking_date')
            ->orderByDesc('booking_id');

        if ($request->filled('status')) {
            $status = $this->normalizedStatus((string) $request->query('status'));
            $query->whereIn('booking_status', $this->statusAliases($status));
        }

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder->whereHas('customer.user', function ($customer) use ($search): void {
                    $customer->where('name', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%');
                })->orWhereHas('car.carModel', function ($model) use ($search): void {
                    $model->where('model_name', 'like', '%'.$search.'%')
                        ->orWhereHas('manufacturer', fn ($manufacturer) =>
                            $manufacturer->where('manufacturer_name', 'like', '%'.$search.'%'));
                });
            });
        }

        return response()->json([
            'data' => $query->get()->map(fn (Booking $booking) => $this->serialize($booking, $request))->values(),
        ]);
    }

    public function show(Request $request, int $bookingId)
    {
        $request->validate(['showroom_id' => ['sometimes', 'integer']]);
        $booking = $this->dealerBookings($request)->findOrFail($bookingId);

        return response()->json(['data' => $this->serialize($booking, $request)]);
    }

    public function updateStatus(Request $request, int $bookingId)
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['confirmed', 'completed', 'cancelled'])],
        ]);

        $booking = $this->dealerBookings($request)->findOrFail($bookingId);
        if ($validated['status'] === 'cancelled') {
            if ($booking->booking_status === 'pending_deposit') {
                app(DemoBookingPaymentService::class)->cancel((int)$booking->customer_id, $bookingId);
                $booking = $this->dealerBookings($request)->findOrFail($bookingId);
                return response()->json(['message'=>'تم إلغاء الحجز التجريبي وتحرير العربون.','data'=>$this->serialize($booking, $request)]);
            }
            if ($booking->payment?->payment_status === 'paid_simulated') {
                return response()->json(['message'=>'لا يمكن للوكيل إلغاء حجز مدفوع مباشرةً؛ يُرجى تطبيق سياسة الإلغاء عبر الإدارة.','code'=>'admin_cancellation_required'],403);
            }
        }
        $currentStatus = $this->normalizedStatus((string) $booking->booking_status);
        $nextStatus = $validated['status'];
        $allowedTransitions = [
            'pending' => ['confirmed', 'cancelled'],
            'pending_deposit' => [],
            'confirmed' => ['completed', 'cancelled'],
        ];

        if (! in_array($nextStatus, $allowedTransitions[$currentStatus] ?? [], true)) {
            return response()->json([
                'message' => 'لا يمكن تغيير الحجز من حالته الحالية إلى الحالة المطلوبة.',
                'code' => 'invalid_booking_transition',
            ], 409);
        }

        $booking->booking_status = $nextStatus;
        $booking->save();
        $booking->loadMissing(['customer.user', 'car.carModel.manufacturer', 'car.images', 'payment']);

        return response()->json([
            'message' => 'تم تحديث حالة الحجز.',
            'data' => $this->serialize($booking, $request),
        ]);
    }

    private function dealerBookings(Request $request)
    {
        $query = Booking::query()
            ->with(['customer.user', 'car.carModel.manufacturer', 'car.images', 'car.showroom', 'payment'])
            ->whereHas('car', fn ($car) => $car->where('dealer_id', $request->user()->id));
        if ($request->filled('showroom_id')) {
            $showroomId = (int) $request->query('showroom_id');
            abort_unless(\App\Models\Showroom::query()
                ->where('showroom_id', $showroomId)
                ->where('user_id', $request->user()->id)->exists(), 404);
            $query->whereHas('car', fn ($car) => $car->where('showroom_id', $showroomId));
        }
        return $query;
    }

    private function serialize(Booking $booking, Request $request): array
    {
        $car = $booking->car;
        $model = $car?->carModel;
        $customer = $booking->customer?->user;

        return [
            'id' => $booking->booking_id,
            'status' => $this->normalizedStatus((string) $booking->booking_status),
            'status_label' => $this->statusLabel($this->normalizedStatus((string) $booking->booking_status)),
            'booking_date' => $booking->booking_date?->toDateString(),
            'receipt_date' => $booking->receipt_date?->toDateString(),
            'customer' => [
                'id' => $customer?->id,
                'name' => $customer?->name ?? 'عميل',
                'phone' => $customer?->phone,
                'email' => $customer?->email,
            ],
            'car' => [
                'id' => $car?->car_id,
                'showroom_id' => $car?->showroom_id,
                'showroom_name' => $car?->showroom?->showroom_name,
                'manufacturer' => $model?->manufacturer?->manufacturer_name ?? '',
                'model' => $model?->model_name ?? '',
                'year' => $model?->manufacturing_year,
                'battery_kwh' => $model?->battery_capacity,
                'range_km' => $model?->range_km,
                'connector' => $model?->charger_type ?? '',
                'price' => (float) ($car?->price ?? 0),
                'images' => $car?->images->map(fn ($image) => [
                    'id' => $image->car_image_id,
                    'url' => $request->getSchemeAndHttpHost().'/api/auth/car-dealer/cars/'.$car->car_id.'/images/'.$image->car_image_id,
                ])->values() ?? [],
            ],
            'payment' => $booking->payment ? [
                'amount' => (float) $booking->payment->paid_amount,
                'currency' => config('booking.currency', 'USD'),
                'status' => $booking->payment->payment_status,
                'method' => $booking->payment->payment_method,
                'date' => $booking->payment->payment_date?->toDateString(),
                'reference' => $booking->payment->reference_number,
                'verified_at' => $booking->payment->verified_at?->toIso8601String(),
                'commission' => $booking->payment->commission_amount,
                'commission_label' => 'تجريبية/غير محصلة',
            ] : null,
        ];
    }

    private function normalizedStatus(string $status): string
    {
        return match (strtolower(trim($status))) {
            'pending', 'new', 'جديد' => 'pending',
            'pending_deposit' => 'pending_deposit',
            'confirmed', 'active', 'in_progress', 'in progress', 'قيد التنفيذ' => 'confirmed',
            'completed', 'complete', 'مكتمل' => 'completed',
            'cancelled', 'canceled', 'rejected', 'ملغي', 'ملغى' => 'cancelled',
            default => 'unknown',
        };
    }

    private function statusAliases(string $status): array
    {
        if ($status === 'pending_deposit') return ['pending_deposit'];
        return match ($status) {
            'confirmed' => ['confirmed', 'active', 'in_progress', 'in progress', 'قيد التنفيذ'],
            'completed' => ['completed', 'complete', 'مكتمل'],
            'cancelled' => ['cancelled', 'canceled', 'rejected', 'ملغي', 'ملغى'],
            default => ['pending', 'new', 'جديد'],
        };
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            'confirmed' => 'قيد التنفيذ',
            'completed' => 'مكتمل',
            'cancelled' => 'ملغي',
            'pending' => 'جديد',
            'pending_deposit' => 'بانتظار دفع العربون',
            default => 'حالة غير معروفة',
        };
    }
}
