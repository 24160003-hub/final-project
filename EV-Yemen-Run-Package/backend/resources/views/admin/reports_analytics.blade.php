@extends('admin.layouts.app')
@section('title', 'التقارير والتحليلات | EV Yemen')
@section('page-key', 'reports')

@section('content')
@php
    $preset = request('period', 'month');
    $query = [
        'period' => $preset,
        'from' => $from->toDateString(),
        'to' => $to->toDateString(),
        'role' => $filters['role'] ?? null,
        'dealer_id' => $filters['dealer_id'] ?? null,
    ];
@endphp

<div class="container-fluid reports-page" dir="rtl">
    @if(isset($errors) && $errors->any())
        <div class="alert alert-danger report-alert" role="alert">تحقق من تاريخ البداية والنهاية.</div>
    @endif

    <header class="report-heading">
        <div class="report-heading-copy"><span id="reportPeriodLabel">{{ $label }}</span></div>
        <div class="report-actions">
            <a class="report-export report-export-pdf" href="{{ route('admin.reports.pdf', $query) }}" target="_blank" rel="noopener">
                <i class="bi bi-file-earmark-pdf"></i><span>تحميل PDF</span>
            </a>
            <a class="report-export report-export-xls" href="{{ route('admin.reports.excel', $query) }}">
                <i class="bi bi-file-earmark-spreadsheet"></i><span>تحميل Excel</span>
            </a>
        </div>
    </header>

    <form method="GET" action="{{ route('admin.reports.index') }}" data-charts-url="{{ route('admin.reports.charts') }}" class="report-filter" id="reportFilters">
        <div class="report-presets" role="group" aria-label="فترات سريعة">
            <button type="button" class="report-preset" data-period="30days">آخر 30 يومًا</button>
            <button type="button" class="report-preset" data-period="month">هذا الشهر</button>
            <button type="button" class="report-preset" data-period="last_month">الشهر السابق</button>
            <button type="button" class="report-preset" data-period="year">هذه السنة</button>
            <button type="button" class="report-preset" data-period="custom">فترة مخصصة</button>
        </div>
        <input type="hidden" name="period" id="period" value="{{ $preset }}">
        <label class="report-date"><span>من</span><input type="date" name="from" id="from" value="{{ $from->toDateString() }}" @disabled($preset !== 'custom')></label>
        <label class="report-date"><span>إلى</span><input type="date" name="to" id="to" value="{{ $to->toDateString() }}" @disabled($preset !== 'custom')></label>
        <label class="report-select"><span class="visually-hidden">دور الحساب</span><select name="role" aria-label="دور الحساب">
            <option value="">كل الأدوار</option>
            @foreach($roleOptions as $role)<option value="{{ $role }}" @selected(($filters['role'] ?? '') === $role)>{{ $role }}</option>@endforeach
        </select></label>
        <label class="report-select"><span class="visually-hidden">وكيل السيارات</span><select name="dealer_id" aria-label="وكيل السيارات">
            <option value="">كل الوكلاء</option>
            @foreach($dealers as $dealer)<option value="{{ $dealer->id }}" @selected((string)($filters['dealer_id'] ?? '') === (string)$dealer->id)>{{ $dealer->name }}</option>@endforeach
        </select></label>
        <button class="report-apply" type="submit" id="applyFilters"><i class="bi bi-funnel"></i> تطبيق الفلاتر</button>
        <a class="report-reset" id="resetReportFilters" href="{{ route('admin.reports.index') }}"><i class="bi bi-arrow-counterclockwise"></i> إعادة تعيين</a>
    </form>

    <section class="report-kpis" aria-label="الملخص المالي">
        @foreach([
            ['إجمالي المدفوعات', $paymentTotal, 'bi-cash-stack', 'payments'],
            ['إجمالي الإيرادات', $paymentTotal, 'bi-graph-up-arrow', 'revenue'],
            ['إجمالي العربون', $depositTotal, 'bi-wallet2', 'deposit'],
        ] as [$title, $value, $icon, $key])
            <article class="report-kpi">
                <div class="report-kpi-top"><span>{{ $title }}</span><i class="bi {{ $icon }}"></i></div>
                <strong data-report-kpi="{{ $key === 'deposit' ? 'depositTotal' : 'paymentTotal' }}">${{ number_format((float)$value, 2) }}</strong>
                <div class="report-spark" data-spark="{{ $key }}" aria-hidden="true"></div>
                @if($key === 'revenue' && $revenueGrowth !== null)<span class="report-change"><i class="bi bi-arrow-up"></i> {{ number_format(abs($revenueGrowth), 1) }}%</span>@endif
            </article>
        @endforeach
    </section>

    <section class="report-grid report-grid-three" aria-label="المحطات والمناطق والسيارات">
        <article class="report-panel report-car-panel">
            <h2><i class="bi bi-car-front-fill"></i> السيارات الأكثر طلبًا</h2>
            <div class="report-car-layout">
                <div class="report-chart-box">
                    <div class="report-plot report-plot-columns"><canvas id="bookedCarsChart" role="img" aria-label="السيارات الأكثر حجزًا"></canvas><span class="report-chart-empty">لا توجد بيانات في الفترة المحددة</span></div>
                    <p class="report-caption">السيارات الأعلى حجزًا خلال الفترة المحددة.</p>
                </div>
                <aside class="report-favorite-list">
                    <h3>الأكثر إضافة للمفضلة</h3>
                    @forelse($topFavorites->take(3) as $index => $car)
                        <div class="report-favorite">
                            <span class="report-rank">{{ $index + 1 }}</span>
                            @if($car->image_url)<img src="{{ $car->image_url }}" alt="" loading="lazy">@else<div class="report-image-fallback"><i class="bi bi-car-front"></i></div>@endif
                            <span class="report-favorite-name">{{ $car->name }}<small>{{ number_format((int)$car->total) }} مفضلة</small></span>
                        </div>
                    @empty
                        <div class="report-inline-empty">لا توجد سيارات مفضلة في الفترة.</div>
                    @endforelse
                </aside>
            </div>
        </article>

        <article class="report-panel">
            <h2><i class="bi bi-geo-alt-fill"></i> المناطق الأكثر بحثًا</h2>
            <div class="report-plot report-plot-horizontal"><canvas id="regionsChart" role="img" aria-label="المناطق الأكثر بحثًا"></canvas><span class="report-chart-empty">لا توجد بيانات في الفترة المحددة</span></div>
            <p class="report-caption">حجم البحث المسجل في المحطات والخدمات.</p>
        </article>

        <article class="report-panel report-station-panel">
            <h2><i class="bi bi-ev-station-fill"></i> المحطات الأكثر نشاطًا</h2>
            <div class="report-station-layout">
                <div class="report-chart-box">
                    <div class="report-plot report-plot-horizontal"><canvas id="stationSearchChart" role="img" aria-label="المحطات الأكثر بحثًا"></canvas><span class="report-chart-empty">لا توجد بيانات في الفترة المحددة</span></div>
                    <p class="report-caption">عدد مرات ظهور المحطة في نتائج البحث.</p>
                </div>
                <aside class="report-station-feature">
                    <h3>أعلى محطة تقييمًا</h3>
                    @if($stationRatings->isNotEmpty())
                        @php($bestStation = $stationRatings->first())
                        <div class="report-station-photo">@if($bestStation->image_url)<img src="{{ $bestStation->image_url }}" alt="{{ $bestStation->name }}" loading="lazy">@else<i class="bi bi-ev-station-fill"></i>@endif</div>
                        <strong>{{ $bestStation->name }}</strong>
                        <b>{{ number_format((float)$bestStation->average, 1) }} <span>★</span></b>
                        <small>{{ number_format((int)$bestStation->count) }} تقييمات</small>
                    @else
                        <div class="report-inline-empty">لا توجد تقييمات</div>
                    @endif
                </aside>
            </div>
            <div class="report-station-views">
                <strong><i class="bi bi-eye"></i> الأكثر زيارة</strong>
                <div class="report-plot report-plot-horizontal report-plot-short"><canvas id="stationViewsChart" role="img" aria-label="المحطات الأكثر زيارة"></canvas><span class="report-chart-empty">لا توجد بيانات في الفترة المحددة</span></div>
            </div>
        </article>
    </section>

    <section class="report-grid report-grid-two" aria-label="الحجوزات ونمو المستخدمين">
        <article class="report-panel report-booking-panel">
            <h2><i class="bi bi-calendar2-check-fill"></i> الحجوزات</h2>
            <div class="report-booking-layout">
                <div class="report-chart-box">
                    <div class="report-plot report-plot-area"><canvas id="bookingTrendChart" role="img" aria-label="تطور الحجوزات"></canvas><span class="report-chart-empty">لا توجد بيانات في الفترة المحددة</span></div>
                    <div class="report-series-key"><span><i></i> الفترة الحالية</span><span><i></i> الفترة السابقة</span></div>
                    <p class="report-caption">الفترة الحالية مقارنة بالفترة السابقة.</p>
                </div>
                <aside class="report-booking-status">
                    <h3>حالات الحجز</h3>
                    <div class="report-donut-wrap"><div class="report-plot report-plot-donut"><canvas id="bookingStatusChart" role="img" aria-label="حالات الحجوزات"></canvas><span class="report-chart-empty">لا توجد بيانات</span></div><strong data-report-total="bookingCount">{{ number_format((int)$bookingCount) }}<small>حجز</small></strong></div>
                    <div class="report-legend" id="bookingStatusLegend"></div>
                </aside>
            </div>
            <div class="report-branch">
                <h3>الحجوزات حسب المعرض أو الوكيل</h3>
                <div class="report-plot report-plot-columns report-plot-branch"><canvas id="bookingBranchesChart" role="img" aria-label="الحجوزات حسب المعرض أو الوكيل"></canvas><span class="report-chart-empty">لا توجد بيانات في الفترة المحددة</span></div>
            </div>
        </article>

        <article class="report-panel report-user-panel">
            <h2><i class="bi bi-people-fill"></i> نمو المستخدمين</h2>
            <div class="report-user-layout">
                <div class="report-chart-box">
                    <div class="report-plot report-plot-area"><canvas id="userGrowthChart" role="img" aria-label="تطور تسجيل المستخدمين"></canvas><span class="report-chart-empty">لا توجد بيانات في الفترة المحددة</span></div>
                    <div class="report-series-key"><span><i></i> الفترة الحالية</span><span><i></i> الفترة السابقة</span></div>
                    <p class="report-caption">التسجيلات الجديدة ومقارنتها بالفترة السابقة.</p>
                </div>
                <aside class="report-user-roles">
                    <h3>توزيع الأدوار</h3>
                    <div class="report-donut-wrap"><div class="report-plot report-plot-donut"><canvas id="userRolesChart" role="img" aria-label="توزيع المستخدمين حسب الدور"></canvas><span class="report-chart-empty">لا توجد بيانات</span></div><strong data-report-total="newUsers">{{ number_format((int)$newUsers) }}<small>مستخدم</small></strong></div>
                    <div class="report-legend" id="userRolesLegend"></div>
                </aside>
            </div>
        </article>
    </section>

    <section class="report-grid report-grid-three report-bottom" aria-label="التقييمات والأرباح ونشاط المنصة">
        <article class="report-panel report-rating-panel">
            <h2><i class="bi bi-star-fill"></i> الأداء والتقييمات</h2>
            <div class="report-rating-groups">
                <div><h3><i class="bi bi-ev-station"></i> المحطات</h3>
                    @forelse($stationRatings->take(3) as $index => $row)
                        <div class="report-rating-row"><span class="report-rank">{{ $index + 1 }}</span><strong>{{ $row->name }}</strong><b>{{ number_format((float)$row->average, 1) }} <span>★</span><small>{{ number_format((int)$row->count) }} تقييمات</small></b></div>
                    @empty<div class="report-inline-empty">لا توجد تقييمات للمحطات.</div>@endforelse
                </div>
                <div><h3><i class="bi bi-tools"></i> مزودو الخدمات</h3>
                    @forelse($providerRatings->take(3) as $index => $row)
                        <div class="report-rating-row"><span class="report-rank">{{ $index + 1 }}</span><strong>{{ $row->name }}</strong><b>{{ number_format((float)$row->average, 1) }} <span>★</span><small>{{ number_format((int)$row->count) }} تقييمات</small></b></div>
                    @empty<div class="report-inline-empty">لا توجد تقييمات لمزودي الخدمات.</div>@endforelse
                </div>
            </div>
        </article>

        <article class="report-panel report-finance-panel">
            <h2><i class="bi bi-cash-coin"></i> الأرباح والعمولات</h2>
            <div class="report-finance-total">
                <div><span>إجمالي العربون</span><strong data-report-finance="depositTotal">${{ number_format((float)$depositTotal, 2) }}</strong></div>
                <div><span>عمولة المنصة 1.5%</span><strong data-report-finance="platformCommission">${{ number_format((float)$platformCommission, 2) }}</strong></div>
            </div>
            <div class="report-plot report-plot-finance"><canvas id="financeChart" role="img" aria-label="العربون وعمولة المنصة"></canvas><span class="report-chart-empty">لا توجد بيانات في الفترة المحددة</span></div>
            <p class="report-caption">العربون الناجح والعمولة التجريبية غير المحصلة.</p>
        </article>

        <article class="report-panel report-activity-panel">
            <h2><i class="bi bi-activity"></i> نشاط البحث</h2>
            <div class="report-plot report-plot-activity"><canvas id="searchActivityChart" role="img" aria-label="نشاط البحث في المنصة"></canvas><span class="report-chart-empty">لا توجد بيانات في الفترة المحددة</span></div>
            <div class="report-legend report-legend-inline" id="searchActivityLegend"></div>
            <p class="report-caption">عمليات البحث المسجلة للمحطات والخدمات.</p>
        </article>
    </section>
</div>

<script type="application/json" id="reportChartData">{!! json_encode($chartData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection

@push('styles')
<style>
body[data-page="reports"] .content-wrapper{background:#f2f8f6}
.reports-page{--report-green:#1b5f51;--report-green-dark:#174e45;--report-mint:#53a58e;--report-aqua:#a6d6c5;--report-ink:#263a35;--report-muted:#75837d;--report-line:#dbe5e0;max-width:1700px;margin:0 auto;padding:0 0 14px;color:var(--report-ink);font-family:Cairo,sans-serif}
.report-heading{display:flex;align-items:center;justify-content:space-between;gap:16px;margin:0 0 10px}
.report-heading-copy{position:relative;padding-right:14px}
.report-heading-copy:before{content:"";position:absolute;right:0;top:5px;bottom:5px;width:3px;border-radius:3px;background:var(--report-green)}
.report-kicker{display:none}
.report-heading h1{font-size:20px;line-height:1.25;font-weight:900;margin:0;color:var(--report-ink)}
.report-heading p{font-size:10px;margin:3px 0 0;color:var(--report-muted)}
.report-heading p span{color:#b2c7c0;margin:0 4px}
.report-actions{display:flex;gap:7px;direction:ltr}
.report-export{height:32px;padding:0 11px;display:inline-flex;align-items:center;gap:6px;border:1px solid var(--report-line);border-radius:9px;background:#fff;color:var(--report-green-dark);text-decoration:none;font-size:10px;font-weight:800;box-shadow:0 3px 10px rgba(16,78,61,.05)}
.report-export i{font-size:13px}
.report-export-pdf{background:var(--report-green-dark);border-color:var(--report-green-dark);color:#fff}
.report-filter{display:flex;align-items:center;gap:6px;flex-wrap:wrap;padding:0;margin:0 0 11px;background:transparent;border:0;box-shadow:none}
.report-presets{display:flex;align-items:center;gap:5px;flex-wrap:wrap;margin-left:auto}
.report-preset,.report-date,.report-select select,.report-reset,.report-apply{height:30px;border:1px solid var(--report-line);border-radius:8px;background:#fff;color:#536a64;font:700 9px Cairo,sans-serif}
.report-preset{padding:0 10px;cursor:pointer;white-space:nowrap}
.report-preset.is-active,.report-preset:hover{background:var(--report-green);border-color:var(--report-green);color:white}
.report-date{display:flex;align-items:center;gap:6px;padding:0 7px}
.report-date span{color:#82958f;white-space:nowrap}
.report-date input{width:100px;min-width:0;border:0;outline:0;background:transparent;color:var(--report-ink);font:700 9px Cairo,sans-serif;cursor:pointer}
.report-date input:disabled{color:#9bada6;opacity:.65;cursor:not-allowed}
.report-select select{max-width:150px;padding:0 8px;cursor:pointer}
.report-apply,.report-reset{display:inline-flex;align-items:center;justify-content:center;gap:5px;padding:0 10px;text-decoration:none;cursor:pointer;white-space:nowrap}
.report-apply{background:var(--report-green);border-color:var(--report-green);color:#fff}
.report-reset{color:var(--report-green-dark)}
.report-kpis{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:9px;margin-bottom:10px}
.report-kpi{height:65px;position:relative;overflow:hidden;border:1px solid var(--report-line);border-radius:12px;background:linear-gradient(110deg,#fff,#f8fcfa);box-shadow:0 3px 12px rgba(20,74,57,.055);padding:8px 12px}
.report-kpi-top{display:flex;align-items:center;justify-content:space-between;color:#546b65;font-size:9px;font-weight:800}
.report-kpi-top i{display:grid;place-items:center;width:24px;height:24px;border-radius:8px;background:#e2f5ef;color:var(--report-green);font-size:14px}
.report-kpi>strong{display:block;position:relative;z-index:2;margin-top:-2px;color:#173b35;font-size:16px;line-height:1.1;font-weight:900}
.report-kpi>strong small,.report-finance-total strong small{font-size:8px;color:#758d85}
.report-spark{position:absolute;left:9px;bottom:8px;width:43%;height:25px;opacity:.95}
.report-spark svg{width:100%;height:100%;overflow:visible}
.report-change{position:absolute;left:10px;bottom:8px;color:#09956f;font-size:8px;font-weight:800}
.report-grid{display:grid;gap:9px;margin-bottom:9px;align-items:stretch}
.report-grid-three{grid-template-columns:repeat(3,minmax(0,1fr))}
.report-grid-two{grid-template-columns:repeat(2,minmax(0,1fr))}
.report-panel{position:relative;min-width:0;overflow:hidden;padding:9px 10px 8px;border:1px solid var(--report-line);border-radius:12px;background:linear-gradient(155deg,#fff 0%,#fbfdfc 100%);box-shadow:0 4px 14px rgba(16,73,57,.055)}
.report-panel h2{display:flex;align-items:center;gap:6px;margin:0 0 7px;color:#203e38;font-size:11px;line-height:1.3;font-weight:900}
.report-panel h2>i{color:var(--report-green);font-size:13px}
.report-panel h3{margin:0 0 5px;font-size:8px;font-weight:800;color:#536b63}
.report-caption{margin:4px 0 0;color:#789089;font-size:7px;line-height:1.4}
.report-chart-box{min-width:0}
.report-plot{position:relative;width:100%;height:150px;min-height:0}
.report-plot canvas{position:absolute;inset:0;width:100%!important;height:100%!important}
.report-chart-empty{display:none;position:absolute;inset:0;z-index:2;align-items:center;justify-content:center;padding:8px;border-radius:8px;background:rgba(248,251,250,.88);color:#899c95;text-align:center;font-size:8px;pointer-events:none}
.report-plot.is-empty .report-chart-empty{display:flex}
.report-filter.is-loading{opacity:.68;pointer-events:none}
.report-plot-columns{height:118px}
.report-plot-horizontal{height:110px}
.report-plot-short{height:51px}
.report-plot-pyramid{height:139px}
.report-plot-area{height:151px}
.report-plot-donut{width:100px;height:100px}
.report-plot-branch{height:78px}
.report-plot-finance{height:100px}
.report-plot-activity{height:129px}
/* Match the reference dashboard's reading order in RTL. */
.report-booking-panel{grid-column:2;grid-row:1}
.report-user-panel{grid-column:1;grid-row:1}
.report-rating-panel{grid-column:3;grid-row:1}
.report-finance-panel{grid-column:2;grid-row:1}
.report-activity-panel{grid-column:1;grid-row:1}
/* Keep the charts compact while leaving enough height for Chart.js axes and tooltips. */
.report-plot-columns{height:92px}
.report-plot-horizontal{height:90px}
.report-station-panel .report-plot-horizontal{height:70px}
.report-station-views .report-plot-short{height:34px}
.report-plot-area{height:112px}
.report-plot-donut,.report-donut-wrap{width:82px;height:82px}
.report-plot-branch{height:48px}
.report-plot-finance{height:82px}
.report-plot-activity{height:96px}
.report-car-layout,.report-station-layout{display:grid;grid-template-columns:minmax(0,1fr) minmax(100px,.62fr);gap:8px;align-items:center}
.report-car-panel{grid-column:1;grid-row:1}
.report-grid-three>.report-panel:nth-child(2){grid-column:2;grid-row:1}
.report-station-panel{grid-column:3;grid-row:1}
.report-favorite-list{min-width:0;border-right:1px solid #eaf1ee;padding-right:8px}
.report-favorite-list h3,.report-station-feature h3{font-size:8px;margin-bottom:7px}
.report-favorite{display:grid;grid-template-columns:16px 38px minmax(0,1fr);align-items:center;gap:5px;min-width:0;padding:4px 0;border-top:1px solid #edf3f0}
.report-rank{display:grid;place-items:center;width:15px;height:15px;border-radius:50%;background:#e5f5f0;color:var(--report-green-dark);font-size:8px;font-weight:900}
.report-favorite img,.report-image-fallback{width:38px;height:32px;object-fit:cover;border-radius:6px;background:#eef5f2}
.report-image-fallback{display:grid;place-items:center;color:var(--report-green);font-size:15px}
.report-favorite-name{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:7px;font-weight:800}
.report-favorite-name small{display:block;color:#82948e;font-size:7px;font-weight:600}
.report-station-feature{border-right:1px solid #eaf1ee;padding-right:8px;text-align:center}
.report-station-photo{display:grid;place-items:center;width:54px;height:48px;margin:0 auto 5px;border-radius:8px;overflow:hidden;background:linear-gradient(140deg,#e1f5ef,#c4eae0);color:var(--report-green);font-size:22px}.report-station-photo img{width:100%;height:100%;object-fit:cover}
.report-station-feature>strong{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:8px}
.report-station-feature>b{display:block;color:#d99d18;font-size:11px}
.report-station-feature>b span{color:#e3ae33}
.report-station-feature>small{display:block;color:var(--report-muted);font-size:7px}
.report-station-views{margin-top:4px;padding-top:4px;border-top:1px solid #edf3f0}
.report-station-views>strong{font-size:7px}
.report-station-views>strong i{color:var(--report-green)}
.report-pyramid-label{fill:#38554d;font:700 9px Cairo,sans-serif}
.report-pyramid-value{fill:#fff;font:800 8px Cairo,sans-serif}
.report-booking-layout,.report-user-layout{display:grid;grid-template-columns:minmax(0,1fr) minmax(130px,.46fr);gap:10px;align-items:center}
.report-booking-status,.report-user-roles{min-width:0;border-right:1px solid #eaf1ee;padding-right:10px}
.report-donut-wrap{position:relative;width:100px;height:100px;margin:3px auto 4px}
.report-donut-wrap>strong{position:absolute;inset:0;display:grid;align-content:center;justify-items:center;color:#264b42;font-size:13px;font-weight:900;pointer-events:none}
.report-donut-wrap>strong small{font-size:7px;color:#82948e;font-weight:700}
.report-legend{display:grid;gap:4px;margin-top:5px}
.report-legend-item{display:grid;grid-template-columns:7px minmax(0,1fr) auto;align-items:center;gap:4px;color:#647a73;font-size:7px}
.report-legend-item span:nth-child(2){overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.report-legend-item b{font-size:7px;color:#38554d}
.report-legend-swatch{width:7px;height:7px;border-radius:50%}
.report-branch{display:grid;grid-template-columns:140px minmax(0,1fr);gap:8px;align-items:center;margin-top:4px;padding-top:5px;border-top:1px solid #edf3f0}
.report-branch h3{margin:0}
.report-rating-groups{display:grid;grid-template-columns:1fr 1fr;gap:9px}
.report-rating-groups>div+div{border-right:1px solid #eaf1ee;padding-right:9px}
.report-rating-groups h3{display:flex;align-items:center;gap:4px}
.report-rating-groups h3 i{color:var(--report-green)}
.report-rating-row{display:grid;grid-template-columns:18px minmax(0,1fr) auto;align-items:center;gap:5px;padding:5px 0;border-top:1px solid #edf3f0}
.report-rating-row>strong{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:7px}
.report-rating-row>b{text-align:left;white-space:nowrap;color:#d89e21;font-size:8px}
.report-rating-row>b span{color:#dda627}
.report-rating-row>b small{display:block;color:#82948e;font-size:6px;font-weight:600}
.report-finance-total{display:flex;justify-content:space-between;gap:5px;margin:0 0 5px;padding:5px 7px;border-radius:7px;background:#f1f8f5}
.report-finance-total>div{display:grid;gap:2px}
.report-finance-total>div+div{text-align:left}
.report-finance-total span{color:#728980;font-size:7px}
.report-finance-total strong{font-size:11px;color:#174b3d}
.report-finance-total>div+div strong{color:#07916e}
.report-legend-inline{display:flex;justify-content:center}
.report-inline-empty{display:grid;place-items:center;min-height:38px;padding:5px;color:#859790;text-align:center;font-size:8px}
.report-series-key{display:flex;gap:12px;margin-top:2px;color:#71877f;font-size:7px}.report-series-key span{display:inline-flex;align-items:center;gap:4px}.report-series-key i{width:13px;height:2px;border-radius:2px;background:#078b6c}.report-series-key span+span i{background:#43c7a6}
.report-alert{padding:7px 10px;margin:0 0 8px;font-size:10px}
@media(min-width:1600px){.report-panel{padding:11px 13px}.report-plot-columns{height:130px}.report-plot-area{height:165px}.report-plot-pyramid{height:150px}}
@media(max-width:1150px){.report-filter{gap:3px}.report-presets{order:0;width:auto;margin-left:auto;gap:3px}.report-preset{padding:0 6px;font-size:8px}.report-date{gap:4px;padding:0 5px}.report-date input{width:76px;font-size:8px}.report-select select{max-width:105px;padding:0 5px;font-size:8px}.report-apply,.report-reset{padding:0 7px;font-size:8px}.report-car-layout,.report-station-layout{grid-template-columns:minmax(0,1fr) minmax(90px,.58fr)}.report-booking-layout,.report-user-layout{grid-template-columns:minmax(0,1fr) minmax(115px,.48fr)}}
@media(max-width:850px){.report-filter{flex-wrap:wrap}.report-presets{order:1;width:100%;margin:0}.report-grid-three,.report-grid-two{grid-template-columns:repeat(2,minmax(0,1fr))}.report-car-panel,.report-grid-three>.report-panel:nth-child(2),.report-station-panel,.report-booking-panel,.report-user-panel,.report-rating-panel,.report-finance-panel,.report-activity-panel{grid-column:auto;grid-row:auto}.report-station-panel{grid-column:1/-1}.report-grid-three>.report-panel:nth-child(2){grid-column:auto}}
@media(max-width:620px){.report-heading{align-items:flex-start}.report-heading h1{font-size:17px}.report-heading p{font-size:9px}.report-export{height:29px;padding:0 8px}.report-export span{font-size:8px}.report-filter{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}.report-presets{grid-column:1/-1;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));order:0}.report-preset{padding:0 4px;font-size:8px}.report-date input{width:100%;font-size:8px}.report-select select{width:100%;max-width:none}.report-grid-three,.report-grid-two{grid-template-columns:1fr}.report-car-panel,.report-grid-three>.report-panel:nth-child(2),.report-station-panel{grid-column:auto}.report-station-panel{grid-column:auto}.report-plot-columns{height:130px}.report-plot-horizontal{height:135px}.report-plot-short{height:65px}.report-plot-area{height:160px}.report-plot-pyramid{height:160px}.report-booking-layout,.report-user-layout{grid-template-columns:minmax(0,1fr) 115px;gap:6px}.report-branch{grid-template-columns:1fr}.report-branch h3{margin-bottom:4px}.report-rating-groups{gap:6px}.report-rating-groups>div+div{padding-right:6px}}
@media print{@page{size:A4 landscape;margin:7mm}.app-header,.app-sidebar,.app-footer,.app-content-header,.report-filter,.report-actions{display:none!important}.report-grid-three{grid-template-columns:repeat(3,minmax(0,1fr))}.report-grid-two{grid-template-columns:repeat(2,minmax(0,1fr))}.report-panel,.report-kpi{break-inside:avoid;box-shadow:none}.report-plot{height:100px}}
</style>
@endpush

