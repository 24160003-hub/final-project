@extends('admin.layouts.app')

@section('title', 'لوحة التحكم | EV Yemen')
@section('page-key', 'index')

@section('content')
<div class="container-fluid">

    @php
        $cards = [
            [
                'title' => 'إجمالي الحسابات',
                'value' => $stats['users'],
                'icon' => 'bi-people',
                'bg' => '#eaf5f0',
                'color' => '#14785b',
            ],
            [
                'title' => 'طلبات التوثيق المعلقة',
                'value' => $stats['pending_verifications'],
                'icon' => 'bi-hourglass-split',
                'bg' => '#fff5df',
                'color' => '#a8781f',
            ],
            [
                'title' => 'متوسط التقييم هذا الشهر',
                'value' => $stats['monthly_rating_average'] !== null
                    ? number_format($stats['monthly_rating_average'], 1) . ' / 5'
                    : '—',
                'icon' => 'bi-star-half',
                'bg' => '#fff5df',
                'color' => '#a8781f',
                'trend' => $stats['monthly_rating_trend'],
            ],
            [
                'title' => 'الطلبات هذا الشهر',
                'value' => 0,
                'icon' => 'bi-calendar-check',
                'bg' => '#eaf5f0',
                'color' => '#14785b',
                'layout' => 'booking-pair',
            ],
        ];
    @endphp

    {{-- بطاقات الإحصائيات الموحدة --}}
    <div class="row g-2 mb-3">
        @foreach($cards as $card)
            <div class="col-6 col-sm-4 col-md-3 col-xl-2">
                <div class="ev-stat">
                    <div class="ev-stat-top">
                        <span class="ev-stat-label">{{ $card['title'] }}</span>
                        <span class="ev-stat-icon" style="--stat-bg:{{ $card['bg'] }};--stat-color:{{ $card['color'] }}">
                            <i class="bi {{ $card['icon'] }}"></i>
                        </span>
                    </div>
                    @if(($card['layout'] ?? null) === 'booking-pair')
                        <div class="ev-stat-pair" aria-label="عدد الطلبات المكتملة والملغاة خلال الشهر">
                            <div class="ev-stat-pair-item">
                                <strong>{{ number_format($stats['monthly_completed_bookings']) }}</strong>
                                <span>مكتملة</span>
                            </div>
                            <div class="ev-stat-pair-item is-cancelled">
                                <strong>{{ number_format($stats['monthly_cancelled_bookings']) }}</strong>
                                <span>ملغاة</span>
                            </div>
                        </div>
                    @else
                        <div class="ev-stat-value-row">
                            <div class="ev-stat-value">{{ is_numeric($card['value']) ? number_format($card['value']) : $card['value'] }}</div>
                            @if(array_key_exists('trend', $card) && $card['trend'] !== null)
                                <span class="ev-stat-trend {{ $card['trend'] > 0 ? 'is-up' : ($card['trend'] < 0 ? 'is-down' : 'is-steady') }}"
                                      title="مقارنة بالشهر الماضي"
                                      aria-label="{{ $card['trend'] > 0 ? 'تحسن' : ($card['trend'] < 0 ? 'انخفاض' : 'ثبات') }} بمقدار {{ number_format(abs($card['trend']), 1) }} مقارنة بالشهر الماضي">
                                    <i class="bi {{ $card['trend'] > 0 ? 'bi-arrow-up' : ($card['trend'] < 0 ? 'bi-arrow-down' : 'bi-arrow-left-right') }}"></i>
                                    {{ number_format(abs($card['trend']), 1) }}
                                </span>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    {{-- أحدث الحسابات --}}
    <div class="row g-2">
        <div class="col-12">
            <div class="ev-card">
                <div class="ev-card-head">
                    <div>
                        <h2 class="ev-section-title">أحدث الحسابات</h2>
                        <p class="ev-section-subtitle">
                            آخر الحسابات المسجلة في المنصة
                        </p>
                    </div>
                </div>
                <div class="ev-card-body p-2 p-md-3">
                    @forelse($recentUsers as $user)
                        <div class="d-flex align-items-center justify-content-between py-1 px-1 border-bottom">
                            <div class="d-flex align-items-center gap-2">
                                <div class="ev-mini-avatar">
                                    {{ mb_substr($user->name ?? '?', 0, 1) }}
                                </div>
                                <div>
                                    <div class="ev-primary-text">{{ $user->name }}</div>
                                    <small class="text-secondary" style="font-size:.62rem;">{{ $user->email }}</small>
                                </div>
                            </div>
                            <small class="text-secondary" style="font-size:.62rem;">
                                {{ $user->created_at?->format('Y-m-d') ?? '—' }}
                            </small>
                        </div>
                    @empty
                        <div class="text-center text-secondary py-3" style="font-size:.74rem;">
                            لا توجد حسابات مسجلة بعد
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
