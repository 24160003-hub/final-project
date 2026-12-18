@extends('admin.layouts.app')
@section('title', 'التقارير والتحليلات | EV Yemen')
@section('page-key', 'reports')

@section('content')
@php
    $query = ['period'=>request('period','month'),'from'=>$from->toDateString(),'to'=>$to->toDateString(),'role'=>$filters['role'] ?? null,'dealer_id'=>$filters['dealer_id'] ?? null];
    $preset = request('period','month');
    $kpis = [
        ['المستخدمون الجدد',$newUsers,'bi-person-plus',$previousTrend],['إجمالي الحجوزات',$bookingCount,'bi-calendar2-check',$bookingGrowth],
        ['الحجوزات المكتملة',$completedBookings,'bi-check2-circle',null],['الحجوزات النشطة',$activeBookings,'bi-hourglass-split',null],
        ['المدفوعات الناجحة',$successfulPaymentCount,'bi-credit-card-2-front',null],['الإيرادات الناجحة',$paymentTotal,'bi-cash-stack',$revenueGrowth],
        ['إجمالي العربون المؤهل',$depositTotal,'bi-wallet2',null],['عمولة المنصة المستحقة 1.5%',$platformCommission,'bi-percent',null],
        ['محطات الشحن',$totalStations,'bi-ev-station',null],['مزودو الخدمات',$totalProviders,'bi-tools',null],['السيارات المسجلة',$totalCars,'bi-car-front',null],
    ];
    $chartData = [
        'trend'=>$trend,
        'bookingStatuses'=>['labels'=>$statusCounts->keys()->values(),'values'=>$statusCounts->values()->values()],
        'paymentStatuses'=>['labels'=>$paymentCounts->keys()->values(),'values'=>$paymentCounts->values()->values()],
        'revenue'=>['labels'=>collect($trend)->pluck('label'),'values'=>collect($trend)->pluck('revenue')],
        'topCars'=>['labels'=>$topCars->map(fn($row)=>$row->name.' · #'.$row->car_id)->values(),'values'=>$topCars->pluck('total')->values()],
        'topModels'=>['labels'=>$topModels->pluck('name')->values(),'values'=>$topModels->pluck('total')->values()],
        'topFavorites'=>['labels'=>$topFavorites->map(fn($row)=>$row->name.' · #'.$row->car_id)->values(),'values'=>$topFavorites->pluck('total')->values()],
        'roles'=>['labels'=>$roleCounts->keys()->values(),'values'=>$roleCounts->values()->values()],
        'commission'=>['labels'=>collect($trend)->pluck('label'),'values'=>collect($trend)->pluck('commission')],
        'stations'=>[],
        'regions'=>[
            'station'=>['labels'=>$stationRegions->pluck('region')->values(),'values'=>$stationRegions->pluck('total')->values()],
            'service'=>['labels'=>$serviceRegions->pluck('region')->values(),'values'=>$serviceRegions->pluck('total')->values()],
            'providers'=>['labels'=>$providerRegions->pluck('region')->values(),'values'=>$providerRegions->pluck('total')->values()],
            'charging'=>['labels'=>$chargingInterest->pluck('region')->values(),'values'=>$chargingInterest->pluck('total')->values()],
        ],
    ];
    foreach ($stationRankings as $event=>$ranking) $chartData['stations'][$event]=['labels'=>$ranking['rows']->pluck('name')->values(),'values'=>$ranking['rows']->pluck('total')->values()];
@endphp

<div class="container-fluid reports-page">
    @if($errors->any())<div class="alert alert-danger report-alert" role="alert"><i class="bi bi-exclamation-circle ms-1"></i>تحقق من تاريخ البداية والنهاية.</div>@endif
    <header class="report-toolbar">
        <div class="report-page-heading"><span class="report-overline"><i class="bi bi-bar-chart-line"></i> تحليلات المنصة</span><h2>التقارير والتحليلات</h2><p>الفترة: <strong>{{ $label }}</strong><span class="report-updated"><i class="bi bi-arrow-clockwise"></i> {{ $updatedAt->format('Y-m-d H:i') }}</span></p></div>
        <div class="report-actions"><a class="btn report-action report-action-secondary" href="{{ route('admin.reports.excel',$query) }}"><i class="bi bi-file-earmark-spreadsheet"></i> Excel</a><a class="btn btn-ev report-action" href="{{ route('admin.reports.pdf',$query) }}"><i class="bi bi-file-earmark-pdf"></i> PDF</a></div>
    </header>

    <form method="GET" action="{{ route('admin.reports.index') }}" class="ev-card report-filter" id="reportFilters">
        <div class="report-filter-fields">
            <label class="report-field"><span>الفترة</span><select name="period" id="period"><option value="today" @selected($preset==='today')>اليوم</option><option value="7days" @selected($preset==='7days')>آخر 7 أيام</option><option value="30days" @selected($preset==='30days')>آخر 30 يومًا</option><option value="month" @selected($preset==='month')>هذا الشهر</option><option value="last_month" @selected($preset==='last_month')>الشهر السابق</option><option value="year" @selected($preset==='year')>هذه السنة</option><option value="custom" @selected($preset==='custom')>فترة مخصصة</option></select></label>
            <label class="report-field"><span>من تاريخ</span><input type="date" name="from" id="from" value="{{ $from->toDateString() }}" @disabled($preset!=='custom')></label>
            <label class="report-field"><span>إلى تاريخ</span><input type="date" name="to" id="to" value="{{ $to->toDateString() }}" @disabled($preset!=='custom')></label>
            <label class="report-field"><span>دور المستخدم</span><select name="role"><option value="">كل الأدوار</option>@foreach($roleCounts as $role=>$count)<option value="{{ $role }}" @selected(($filters['role'] ?? '')===$role)>{{ $role ?: 'غير محدد' }}</option>@endforeach</select></label>
            <label class="report-field"><span>وكيل السيارات</span><select name="dealer_id"><option value="">كل الوكلاء</option>@foreach($dealers as $dealer)<option value="{{ $dealer->id }}" @selected((string)($filters['dealer_id'] ?? '')===(string)$dealer->id)>{{ $dealer->name }}</option>@endforeach</select></label>
        </div>
        <div class="report-filter-actions"><button class="btn btn-ev report-action" id="applyFilters" type="submit"><i class="bi bi-funnel"></i> تطبيق</button><a class="btn report-action report-action-secondary" href="{{ route('admin.reports.index') }}"><i class="bi bi-arrow-counterclockwise"></i> إعادة ضبط</a></div>
        <span class="report-date-range"><i class="bi bi-calendar3"></i> {{ $from->format('Y/m/d') }} — {{ $to->format('Y/m/d') }}</span>
    </form>

    <section class="report-stat-grid" aria-label="مؤشرات الأداء">
        @foreach($kpis as [$title,$value,$icon,$change])
            <article class="ev-stat report-stat"><div class="ev-stat-top"><span class="ev-stat-label">{{ $title }}</span><span class="ev-stat-icon"><i class="bi {{ $icon }}"></i></span></div>
                <div class="ev-stat-value-row"><strong class="ev-stat-value">{{ in_array($title,['الإيرادات الناجحة','إجمالي العربون المؤهل','عمولة المنصة المستحقة 1.5%'],true)?number_format((float)$value,2):number_format((float)$value) }}</strong>
                    @if($change!==null)<span class="ev-stat-trend {{ $change>0?'is-up':($change<0?'is-down':'is-steady') }}" title="مقارنة بالفترة السابقة"><i class="bi {{ $change>0?'bi-arrow-up':($change<0?'bi-arrow-down':'bi-arrow-left-right') }}"></i>{{ number_format(abs($change),1) }}%</span>@endif
                </div>
            </article>
        @endforeach
    </section>

    <section class="report-section"><div class="report-section-heading"><div><span class="report-section-kicker">النشاط</span><h3 class="ev-section-title">الحجوزات والمستخدمون</h3></div><span class="report-period-tag">{{ $label }}</span></div>
        <div class="report-grid report-grid-2">
            <article class="ev-card report-panel"><div class="ev-card-head"><h4>تطور الحجوزات والمستخدمين</h4><i class="bi bi-activity report-panel-icon"></i></div><div class="ev-card-body"><div class="report-chart report-chart-line"><canvas id="activityChart" aria-label="تطور الحجوزات والمستخدمين"></canvas></div><div class="report-empty" data-empty-for="activityChart">لا توجد بيانات لهذه الفترة.</div></div></article>
            <article class="ev-card report-panel"><div class="ev-card-head"><h4>حالات الحجوزات</h4><i class="bi bi-pie-chart report-panel-icon"></i></div><div class="ev-card-body report-donut-body"><div class="report-donut-layout"><div class="report-chart report-chart-donut"><canvas id="bookingStatusChart" aria-label="حالات الحجوزات"></canvas></div><div class="report-donut-legend" id="bookingStatusLegend"></div></div><div class="report-empty" data-empty-for="bookingStatusChart">لا توجد حجوزات في الفترة.</div></div></article>
        </div>
    </section>

    <section class="report-section"><div class="report-section-heading"><div><span class="report-section-kicker">المدفوعات</span><h3 class="ev-section-title">الإيرادات وحالات الدفع</h3></div></div>
        <div class="report-grid report-grid-2">
            <article class="ev-card report-panel"><div class="ev-card-head"><h4>الإيرادات المحصلة</h4><i class="bi bi-cash-coin report-panel-icon"></i></div><div class="ev-card-body"><div class="report-chart report-chart-revenue"><canvas id="revenueChart" aria-label="الإيرادات المحصلة"></canvas></div><div class="report-empty" data-empty-for="revenueChart">لا توجد إيرادات مسجلة.</div></div></article>
            <article class="ev-card report-panel"><div class="ev-card-head"><h4>حالات الدفع</h4><i class="bi bi-credit-card report-panel-icon"></i></div><div class="ev-card-body report-donut-body"><div class="report-donut-layout"><div class="report-chart report-chart-donut"><canvas id="paymentStatusChart" aria-label="حالات الدفع"></canvas></div><div class="report-donut-legend" id="paymentStatusLegend"></div></div><div class="report-empty" data-empty-for="paymentStatusChart">لا توجد عمليات دفع في الفترة.</div></div></article>
        </div>
    </section>

    <section class="report-section"><div class="report-section-heading"><div><span class="report-section-kicker">عمولة الوكلاء</span><h3 class="ev-section-title">العربون وعمولة المنصة</h3></div></div>
        <div class="report-grid report-grid-2">
            <article class="ev-card report-panel"><div class="ev-card-head"><h4>العمولة المستحقة على العربون المدفوع</h4><i class="bi bi-percent report-panel-icon"></i></div><div class="ev-card-body"><div class="report-chart report-chart-revenue"><canvas id="commissionChart" aria-label="عمولة المنصة حسب الفترة"></canvas></div><div class="report-empty" data-empty-for="commissionChart">لا توجد عربونات مؤهلة في الفترة.</div><p class="report-caption">تُحسب العمولة 1.5% من العربون المدفوع للحجوزات المؤهلة، وتُستبعد الحجوزات الملغاة والمبالغ المستردة.</p></div></article>
            <article class="ev-card report-panel report-table-panel"><div class="ev-card-head"><h4>العمولة حسب وكيل السيارات</h4><i class="bi bi-shop report-panel-icon"></i></div><div class="ev-card-body">@if($commissionByDealer->isNotEmpty())<div class="table-responsive"><table class="report-table"><thead><tr><th>الوكيل</th><th>العربون</th><th>العمولة 1.5%</th></tr></thead><tbody>@foreach($commissionByDealer as $row)<tr><td>{{ $row->name }}</td><td>{{ number_format($row->deposits,2) }}</td><td><strong>{{ number_format($row->commission,2) }}</strong></td></tr>@endforeach</tbody></table></div>@else<div class="report-empty report-empty-visible">لا توجد عمولات مستحقة في الفترة.</div>@endif<p class="report-caption">تظهر القيم من عمليات الدفع المؤكدة فقط، مع فصل العمولة المستحقة عن إجمالي العربون.</p></div></article>
        </div>
    </section>

    <section class="report-section"><div class="report-section-heading"><div><span class="report-section-kicker">الطلب على السيارات</span><h3 class="ev-section-title">السيارات والموديلات</h3></div></div>
        <div class="report-grid report-grid-3">
            @foreach([['السيارات الأعلى حجزًا','topCarsChart',$topCars,'bi-car-front'],['الموديلات الأكثر مشاهدة','topModelsChart',$topModels,'bi-eye'],['الأكثر إضافة للمفضلة','topFavoritesChart',$topFavorites,'bi-heart']] as [$title,$id,$rows,$icon])
                <article class="ev-card report-panel report-ranking-panel"><div class="ev-card-head"><h4>{{ $title }}</h4><i class="bi {{ $icon }} report-panel-icon"></i></div><div class="ev-card-body"><div class="report-chart report-chart-ranking"><canvas id="{{ $id }}" aria-label="{{ $title }}"></canvas></div><div class="report-empty" data-empty-for="{{ $id }}">لا توجد بيانات في الفترة.</div>@if($rows->isNotEmpty())<ol class="report-rank-list">@foreach($rows as $row)<li><span>{{ $row->name }} @if(isset($row->car_id))<small>#{{ $row->car_id }}</small>@endif</span><strong>{{ number_format($row->total) }}</strong></li>@endforeach</ol>@endif</div></article>
            @endforeach
        </div>
    </section>

    <section class="report-section"><div class="report-section-heading"><div><span class="report-section-kicker">اكتشاف الخدمات</span><h3 class="ev-section-title">المحطات ومزودو الخدمات</h3></div></div>
        <div class="report-grid report-grid-4">
            @foreach($stationRankings as $event=>$ranking)
                <article class="ev-card report-panel report-service-panel"><div class="ev-card-head"><h4>{{ $ranking['title'] }}</h4><i class="bi {{ $event==='station_search'?'bi-search':($event==='station_recommendation'?'bi-stars':'bi-ev-station') }} report-panel-icon"></i></div><div class="ev-card-body"><div class="report-chart report-chart-service"><canvas id="chart-{{ $event }}" aria-label="{{ $ranking['title'] }}"></canvas></div><div class="report-empty" data-empty-for="chart-{{ $event }}">لا توجد بيانات في الفترة.</div>@if($ranking['rows']->isNotEmpty())<ol class="report-rank-list">@foreach($ranking['rows'] as $row)<li><span>{{ $row->name }}</span><strong>{{ number_format($row->total) }}</strong></li>@endforeach</ol>@endif</div></article>
            @endforeach
            <article class="ev-card report-panel report-provider-panel"><div class="ev-card-head"><h4>مزودو الخدمات الأكثر ظهورًا</h4><i class="bi bi-tools report-panel-icon"></i></div><div class="ev-card-body">@if($topProvidersSearched->isNotEmpty())<ol class="report-provider-list">@foreach($topProvidersSearched as $row)<li><span class="report-rank-index">{{ $loop->iteration }}</span><span class="report-provider-name">{{ $row->name }}</span><strong>{{ number_format($row->total) }}</strong></li>@endforeach</ol>@else<div class="report-empty report-empty-visible">لا توجد نتائج بحث في الفترة.</div>@endif</div></article>
        </div>
    </section>

    <section class="report-section"><div class="report-section-heading"><div><span class="report-section-kicker">المناطق</span><h3 class="ev-section-title">النشاط حسب المنطقة</h3></div></div>
        <div class="report-grid report-grid-4">
            @foreach([['البحث عن المحطات','stationRegionsChart',$stationRegions],['البحث عن الخدمات','serviceRegionsChart',$serviceRegions],['البحث عن مزودي الخدمات','providerRegionsChart',$providerRegions],['اهتمام بحثي بالشحن','chargingRegionsChart',$chargingInterest]] as [$title,$id,$rows])
                <article class="ev-card report-panel report-region-panel"><div class="ev-card-head"><h4>{{ $title }}</h4><i class="bi bi-geo-alt report-panel-icon"></i></div><div class="ev-card-body"><div class="report-chart report-chart-region"><canvas id="{{ $id }}" aria-label="{{ $title }}"></canvas></div><div class="report-empty" data-empty-for="{{ $id }}">لا توجد بيانات مناطق.</div>@if($rows->isNotEmpty())<ol class="report-rank-list">@foreach($rows as $row)<li><span>{{ $row->region }}</span><strong>{{ number_format($row->total) }}</strong></li>@endforeach</ol>@endif</div></article>
            @endforeach
        </div>
    </section>

    <section class="report-section"><div class="report-section-heading"><div><span class="report-section-kicker">الجودة والثقة</span><h3 class="ev-section-title">التقييمات والتسجيلات</h3></div></div>
        <div class="report-grid report-grid-3">
            @foreach([['المحطات الأعلى تقييمًا',$stationRatings],['مزودو الخدمات الأعلى تقييمًا',$providerRatings]] as [$title,$rows])
                <article class="ev-card report-panel report-table-panel"><div class="ev-card-head"><h4>{{ $title }}</h4><i class="bi bi-star report-panel-icon"></i></div><div class="ev-card-body">@if($rows->isNotEmpty())<div class="table-responsive"><table class="report-table"><thead><tr><th>#</th><th>الجهة</th><th>المتوسط</th><th>التقييمات</th></tr></thead><tbody>@foreach($rows as $row)<tr><td>{{ $loop->iteration }}</td><td>{{ $row->name }}</td><td><strong><i class="bi bi-star-fill"></i> {{ number_format($row->average,1) }}</strong></td><td>{{ number_format($row->count) }}</td></tr>@endforeach</tbody></table></div>@else<div class="report-empty report-empty-visible">لا توجد تقييمات كافية.</div>@endif</div></article>
            @endforeach
            <article class="ev-card report-panel"><div class="ev-card-head"><h4>التسجيلات حسب الدور</h4><i class="bi bi-people report-panel-icon"></i></div><div class="ev-card-body"><div class="report-donut-layout"><div class="report-chart report-chart-donut"><canvas id="userRoleChart" aria-label="توزيع المستخدمين الجدد حسب الدور"></canvas></div><div class="report-donut-legend" id="userRoleLegend"></div></div><div class="report-empty" data-empty-for="userRoleChart">لا توجد تسجيلات في الفترة.</div><p class="report-caption">يوضح الرسم توزيع الحسابات الجديدة حسب الدور خلال الفترة المختارة.</p></div></article>
        </div>
    </section>
</div>
<script type="application/json" id="reportChartData">{!! json_encode($chartData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection

@push('styles')
<style>
body[data-page="reports"] .app-content-header .col-md-7{display:none}body[data-page="reports"] .app-content-header .col-md-5{width:100%;text-align:right}body[data-page="reports"] .app-content-header .breadcrumb{margin:0}
.reports-page{--report-line:#DFE8E3;max-width:1680px;margin-inline:auto;padding-top:.2rem;padding-bottom:1rem;color:var(--ev-text)}
.report-toolbar{display:flex;justify-content:space-between;align-items:center;gap:.75rem;margin:0 0 .65rem;padding:.05rem 0}.report-page-heading h2{margin:0;color:var(--ev-text);font-size:1.12rem;font-weight:800}.report-overline{display:flex;align-items:center;gap:.35rem;margin-bottom:.12rem;color:var(--ev-primary);font-size:.62rem;font-weight:800}.report-page-heading p{display:flex;align-items:center;gap:.65rem;margin:.12rem 0 0;color:var(--ev-muted);font-size:.65rem}.report-page-heading p strong{color:var(--ev-primary)}.report-updated{display:inline-flex;align-items:center;gap:.22rem;color:var(--ev-muted)}.report-actions{display:flex;gap:.4rem;flex:0 0 auto}.report-action{display:inline-flex;align-items:center;justify-content:center;gap:.35rem;min-height:32px;padding:.32rem .62rem;border-radius:var(--ev-control-radius);font:700 .66rem Cairo,sans-serif;white-space:nowrap}.report-action-secondary{border:1px solid var(--ev-border);background:#fff;color:var(--ev-primary)}.report-action-secondary:hover{background:var(--ev-brand-4);color:var(--ev-primary)}
.report-filter{display:flex;align-items:end;gap:.55rem;margin-bottom:.65rem;padding:.58rem .65rem}.report-filter-fields{display:flex;align-items:end;gap:.5rem;flex-wrap:wrap}.report-field{display:grid;gap:.16rem;min-width:132px;color:var(--ev-muted);font-size:.6rem;font-weight:700}.report-field select,.report-field input{height:31px;min-width:100%;padding:.25rem .48rem;border:1px solid var(--ev-border);border-radius:var(--ev-control-radius);background:#fff;color:var(--ev-text);font:600 .66rem Cairo,sans-serif}.report-field select:focus,.report-field input:focus{outline:0;border-color:var(--ev-primary);box-shadow:0 0 0 2px var(--ev-brand-8)}.report-field :disabled{background:var(--ev-bg);color:var(--ev-muted)}.report-filter-actions{display:flex;gap:.35rem}.report-date-range{margin-inline-start:auto;padding-bottom:.42rem;color:var(--ev-muted);font-size:.62rem;white-space:nowrap}.report-alert{padding:.45rem .65rem;margin-bottom:.55rem;font-size:.68rem}
.report-stat-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.48rem;margin-bottom:.85rem}.report-stat{min-height:76px;padding:.48rem .65rem;border-color:var(--report-line);border-radius:var(--ev-radius);box-shadow:var(--ev-shadow)}.report-stat .ev-stat-label{font-size:.64rem}.report-stat .ev-stat-icon{width:26px;height:26px;font-size:.78rem}.report-stat .ev-stat-value{font-size:1.02rem}.report-stat .ev-stat-value-row{margin-top:.1rem}.report-stat .ev-stat-trend{font-size:.56rem}
.report-section{margin-bottom:.8rem}.report-section-heading{display:flex;align-items:center;justify-content:space-between;gap:.5rem;margin:0 0 .38rem}.report-section-kicker{display:block;color:var(--ev-primary);font-size:.57rem;font-weight:800}.report-section-heading .ev-section-title{font-size:.82rem}.report-period-tag{padding:.18rem .42rem;border-radius:999px;background:var(--ev-brand-8);color:var(--ev-primary);font-size:.58rem;font-weight:700}.report-grid{display:grid;align-items:stretch;gap:.5rem}.report-grid-2{grid-template-columns:repeat(2,minmax(0,1fr))}.report-grid-3{grid-template-columns:repeat(3,minmax(0,1fr))}.report-grid-4{grid-template-columns:repeat(4,minmax(0,1fr))}.report-panel{height:100%;min-width:0;border-color:var(--report-line);border-radius:var(--ev-radius);box-shadow:var(--ev-shadow)}.report-panel .ev-card-head{min-height:36px;padding:.38rem .56rem}.report-panel .ev-card-head h4{margin:0;color:var(--ev-text);font-size:.68rem;font-weight:800}.report-panel-icon{color:var(--ev-primary);font-size:.78rem}.report-panel .ev-card-body{padding:.45rem .55rem}.report-chart{position:relative;width:100%;min-width:0}.report-chart-line{height:218px}.report-chart-donut{height:190px}.report-chart-revenue{height:205px}.report-chart-ranking{height:122px}.report-chart-service,.report-chart-region{height:142px}.report-donut-layout{display:grid;grid-template-columns:minmax(145px,.95fr) minmax(120px,1.05fr);align-items:center;gap:.3rem;min-height:190px}.report-donut-legend{display:grid;align-content:center;gap:.28rem;min-width:0}.report-legend-item{display:grid;grid-template-columns:8px minmax(0,1fr) auto;align-items:center;gap:.35rem;font-size:.59rem;color:var(--ev-text)}.report-legend-dot{width:8px;height:8px;border-radius:50%}.report-legend-name{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.report-legend-value{color:var(--ev-muted);font-variant-numeric:tabular-nums;white-space:nowrap}.report-empty{display:none;min-height:120px;align-items:center;justify-content:center;color:var(--ev-muted);font-size:.66rem;text-align:center}.report-empty.is-visible{display:flex}.report-empty-visible{display:flex;min-height:150px}
.report-rank-list,.report-provider-list,.report-role-list{list-style:none;padding:0;margin:.28rem 0 0}.report-rank-list li,.report-role-list li{display:flex;align-items:center;justify-content:space-between;gap:.45rem;padding:.24rem .05rem;border-top:1px solid var(--ev-border);color:var(--ev-text);font-size:.6rem}.report-rank-list li span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.report-rank-list small{color:var(--ev-muted);font-size:.54rem}.report-rank-list strong,.report-role-list strong,.report-provider-list strong{flex:0 0 auto;color:var(--ev-primary);font-size:.62rem;font-variant-numeric:tabular-nums}.report-provider-list{display:grid;gap:.08rem}.report-provider-list li{display:grid;grid-template-columns:20px minmax(0,1fr) auto;align-items:center;gap:.35rem;min-height:30px;border-bottom:1px solid var(--ev-border);font-size:.59rem}.report-rank-index{width:18px;height:18px;display:grid;place-items:center;border-radius:6px;background:var(--ev-brand-8);color:var(--ev-primary);font-size:.56rem;font-weight:800}.report-provider-name{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.report-table{width:100%;border-collapse:collapse;font-size:.59rem}.report-table th{padding:.28rem .3rem;background:var(--ev-bg);color:var(--ev-muted);font-size:.55rem;font-weight:700;text-align:right;white-space:nowrap}.report-table td{padding:.32rem .3rem;border-bottom:1px solid var(--ev-border);color:var(--ev-text);white-space:nowrap}.report-table tr:last-child td{border-bottom:0}.report-table td strong{color:var(--ev-primary);font-variant-numeric:tabular-nums}.report-table td strong i{font-size:.52rem}.report-role-list{margin:0}.report-role-list li{min-height:31px}
@media(max-width:1200px){.report-grid-4{grid-template-columns:repeat(2,minmax(0,1fr))}.report-chart-region,.report-chart-service{height:132px}}
@media(max-width:850px){.report-stat-grid{grid-template-columns:repeat(3,minmax(0,1fr))}.report-grid-3{grid-template-columns:repeat(2,minmax(0,1fr))}.report-filter{align-items:stretch;flex-wrap:wrap}.report-date-range{margin-inline-start:0;margin-inline-end:auto}}
@media(max-width:600px){.report-toolbar{align-items:flex-start;flex-direction:column}.report-actions{width:100%}.report-actions .report-action{flex:1}.report-page-heading h2{font-size:1rem}.report-stat-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:.4rem}.report-stat:last-child:nth-child(odd){grid-column:1/-1;justify-self:center;width:calc(50% - .2rem)}.report-grid-2,.report-grid-3,.report-grid-4{grid-template-columns:1fr}.report-filter-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));width:100%}.report-field:first-child{grid-column:1/-1}.report-field{min-width:0}.report-filter-actions{width:100%}.report-filter-actions .report-action{flex:1}.report-date-range{width:100%;padding:0}.report-donut-layout{grid-template-columns:minmax(150px,.9fr) minmax(130px,1.1fr)}.report-chart-line{height:205px}.report-chart-ranking,.report-chart-service,.report-chart-region{height:150px}}
@media(max-width:380px){.report-donut-layout{grid-template-columns:1fr}.report-chart-donut{height:170px}.report-donut-legend{grid-template-columns:repeat(2,minmax(0,1fr));gap:.3rem}.report-legend-item{grid-template-columns:7px minmax(0,1fr);font-size:.55rem}.report-legend-value{grid-column:2}}
@media print{@page{size:A4 landscape;margin:8mm}.app-header,.app-sidebar,.app-footer,.app-content-header,.report-filter,.report-actions{display:none!important}.reports-page{max-width:none;padding:0}.report-stat-grid{grid-template-columns:repeat(5,minmax(0,1fr))}.report-grid-4{grid-template-columns:repeat(4,minmax(0,1fr))}.report-grid-3{grid-template-columns:repeat(3,minmax(0,1fr))}.report-panel,.report-stat{break-inside:avoid;box-shadow:none}.report-chart-line,.report-chart-revenue{height:150px}.report-chart-donut{height:140px}.report-chart-ranking,.report-chart-service,.report-chart-region{height:90px}}
.report-chart.is-empty{display:none}
.report-caption{margin:.38rem 0 0;color:var(--ev-muted);font-size:.58rem;line-height:1.55}
.report-chart-line{height:190px}.report-chart-donut{height:170px}.report-chart-revenue{height:175px}.report-donut-layout{min-height:170px}
.report-field input[type="date"]{position:relative;z-index:1;pointer-events:auto;cursor:pointer}
@media(max-width:600px){.report-chart-line{height:180px}}
</style>
@endpush
@push('scripts')
<script src="{{ asset('admin/js/admin-reports.js') }}?v={{ filemtime(public_path('admin/js/admin-reports.js')) }}"></script>
@endpush
