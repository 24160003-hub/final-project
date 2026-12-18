@extends('admin.layouts.app')
@section('title','حجوزات السيارات | EV Yemen')
@section('page-key','bookings')
@section('content')
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-3"><h1 class="h4 mb-0">حجوزات السيارات</h1><span class="badge text-bg-success">الدفع والمحفظة والعمولة تجريبية</span></div>
    <div class="card"><div class="table-responsive"><table class="table table-striped align-middle mb-0"><thead><tr><th>المرجع</th><th>العميل</th><th>السيارة</th><th>الوكيل</th><th>العربون</th><th>الحجز</th><th>الدفع</th><th>التحقق</th><th>العمولة</th></tr></thead><tbody>
    @forelse($bookings as $booking)<tr><td>{{ $booking->payment?->reference_number ?? '—' }}</td><td>{{ $booking->customer?->user?->name ?? '—' }}<br><small>{{ $booking->customer?->user?->email }}</small></td><td>{{ trim(($booking->car?->carModel?->manufacturer?->manufacturer_name ?? '').' '.($booking->car?->carModel?->model_name ?? '')) ?: '—' }}</td><td>{{ $booking->car?->carDealer?->verifiedUser?->user?->name ?? '—' }}</td><td>{{ number_format((float)($booking->deposit_amount ?? $booking->payment?->paid_amount ?? 0),2) }} {{ config('booking.currency','USD') }}</td><td>{{ ['pending_deposit'=>'بانتظار دفع العربون','confirmed'=>'مؤكد','completed'=>'مكتمل','cancelled'=>'ملغي'][$booking->booking_status] ?? $booking->booking_status }}</td><td>{{ ['pending_verification'=>'بانتظار التحقق','paid_simulated'=>'مدفوعة تجريبياً','refunded_simulated'=>'مردودة تجريبياً','expired'=>'منتهية','failed'=>'فاشلة','cancelled'=>'ملغاة'][$booking->payment?->payment_status] ?? ($booking->payment?->payment_status ?? '—') }}<br><small>تجريبي</small></td><td>{{ $booking->payment?->verified_at?->format('Y-m-d H:i') ?? '—' }}</td><td>{{ $booking->payment?->commission_amount === null ? '—' : number_format($booking->payment->commission_amount,2).' '.config('booking.currency','USD').' · تجريبية/غير محصلة' }}</td></tr>
    @empty<tr><td colspan="9" class="text-center text-muted py-4">لا توجد حجوزات حالياً.</td></tr>@endforelse
    </tbody></table></div><div class="card-footer">{{ $bookings->links() }}</div></div>
</div>
@endsection
