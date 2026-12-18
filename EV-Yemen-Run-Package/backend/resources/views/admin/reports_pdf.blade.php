<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>تقرير EV Yemen</title>
    <style>
        @page{size:A4 landscape;margin:14mm}body{font-family:Arial,sans-serif;color:#183c32;direction:rtl}h1{color:#14785b;font-size:22px;margin:0 0 6px}.meta{color:#53665e;font-size:11px;margin-bottom:18px}.grid{display:grid;grid-template-columns:repeat(4,1fr);gap:8px}.card{border:1px solid #dce8e2;border-radius:8px;padding:10px;break-inside:avoid}.card h2{font-size:13px;color:#0d5b45;margin:0 0 8px}.value{font-size:18px;font-weight:bold}.note{font-size:10px;color:#65766f;margin-top:4px}table{width:100%;border-collapse:collapse;font-size:10px;margin-top:14px}th,td{padding:7px;border:1px solid #dce8e2;text-align:right}th{background:#edf5f1;color:#0d5b45}.section{margin-top:16px}.section h2{color:#14785b;font-size:15px}@media print{.no-print{display:none}}
    </style>
</head>
<body>
<h1>التقارير والتحليلات — EV Yemen</h1>
<div class="meta">تاريخ الإنشاء: {{ now()->format('Y-m-d H:i') }} | الفترة: {{ $label }} ({{ $from->toDateString() }} — {{ $to->toDateString() }})</div>
<div class="grid">
    <div class="card"><h2>المستخدمون الجدد</h2><div class="value">{{ number_format($newUsers) }}</div></div>
    <div class="card"><h2>الحجوزات</h2><div class="value">{{ number_format($bookingCount) }}</div></div>
    <div class="card"><h2>الحجوزات المكتملة</h2><div class="value">{{ number_format($completedBookings) }}</div></div>
    <div class="card"><h2>الحجوزات النشطة</h2><div class="value">{{ number_format($activeBookings) }}</div></div>
    <div class="card"><h2>المدفوعات الناجحة</h2><div class="value">{{ number_format($successfulPaymentCount) }}</div></div>
    <div class="card"><h2>إجمالي العربون المؤهل (USD)</h2><div class="value">${{ number_format($depositTotal,2) }}</div></div>
    <div class="card"><h2>عمولة المنصة 1.5% (USD)</h2><div class="value">${{ number_format($platformCommission,2) }}</div><div class="note">مستحقة تجريبيًا وفق العربون المؤهل</div></div>
    <div class="card"><h2>المدفوعات الناجحة (USD)</h2><div class="value">${{ number_format($paymentTotal,2) }}</div></div>
</div>
<section class="section"><h2>تطور المستخدمين والحجوزات والمدفوعات</h2><table><thead><tr><th>التاريخ</th><th>تسجيلات جديدة</th><th>الحجوزات</th><th>مدفوعات ناجحة</th></tr></thead><tbody>@foreach($trend as $point)<tr><td>{{ $point['date'] }}</td><td>{{ $point['users'] }}</td><td>{{ $point['bookings'] }}</td><td>{{ number_format($point['revenue'],2) }}</td></tr>@endforeach</tbody></table></section>
<section class="section"><h2>العمولة حسب وكيل السيارات</h2><table><thead><tr><th>الوكيل</th><th>العربون المؤهل</th><th>العمولة 1.5%</th></tr></thead><tbody>@forelse($commissionByDealer as $row)<tr><td>{{ $row->name }}</td><td>{{ number_format($row->deposits,2) }}</td><td>{{ number_format($row->commission,2) }}</td></tr>@empty<tr><td colspan="3">لا توجد بيانات في الفترة.</td></tr>@endforelse</tbody></table></section>
<section class="section"><h2>حالات الحجوزات</h2><table><thead><tr><th>الحالة</th><th>العدد</th></tr></thead><tbody>@forelse($statusCounts as $status=>$count)<tr><td>{{ $status }}</td><td>{{ $count }}</td></tr>@empty<tr><td colspan="2">لا توجد حجوزات.</td></tr>@endforelse</tbody></table></section>
<p class="no-print"><button onclick="window.print()">طباعة / حفظ كـ PDF</button></p>
</body>
</html>
