@extends('admin.layouts.app')
@section('title', 'العملات وأسعار الصرف | EV Yemen')

@section('content')
<div class="ev-currency-page" dir="rtl">
    @if(session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif

    <section class="ev-currency-card">
        <h2>العملات المعتمدة</h2>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>العملة</th><th>الرمز</th><th>القيمة بالريال اليمني</th><th>الحالة</th></tr></thead>
                <tbody>
                    <tr><td>الدولار الأمريكي</td><td dir="ltr">USD · $</td><td>{{ number_format((float)$current->usd_to_yer, 4) }}</td><td><span class="ev-currency-badge">العملة الأساسية</span></td></tr>
                    <tr><td>الريال السعودي</td><td dir="ltr">SAR · ر.س</td><td>{{ number_format((float)$current->sar_to_yer, 4) }}</td><td><span class="ev-currency-badge">نشطة</span></td></tr>
                    <tr><td>الريال اليمني</td><td dir="ltr">YER · ر.ي</td><td>1</td><td><span class="ev-currency-badge">نشطة</span></td></tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="ev-currency-card">
        <h2>تحديث سعر الصرف</h2>
        <form method="POST" action="{{ route('admin.currencies.update') }}">
            @csrf @method('PUT')
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="usd-rate">ريال يمني لكل دولار</label>
                    <input id="usd-rate" class="form-control" type="number" name="usd_to_yer" step="0.000001" min="0.000001" max="100000000" value="{{ old('usd_to_yer', $current->usd_to_yer) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="sar-rate">ريال يمني لكل ريال سعودي</label>
                    <input id="sar-rate" class="form-control" type="number" name="sar_to_yer" step="0.000001" min="0.000001" max="100000000" value="{{ old('sar_to_yer', $current->sar_to_yer) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="rate-date">تاريخ بدء التطبيق</label>
                    <input id="rate-date" class="form-control" type="datetime-local" name="effective_at" value="{{ old('effective_at', now()->format('Y-m-d\TH:i')) }}" required>
                </div>
            </div>
            <button class="btn ev-currency-save mt-3" type="submit"><i class="bi bi-check2-circle" aria-hidden="true"></i> حفظ سعر الصرف</button>
        </form>
    </section>

    <section class="ev-currency-card">
        <h2>سجل أسعار الصرف</h2>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>تاريخ التطبيق</th><th>USD / YER</th><th>SAR / YER</th><th>USD / SAR</th><th>الحالة</th></tr></thead>
                <tbody>
                    @foreach($history as $rate)
                    <tr>
                        <td>{{ $rate->effective_at }}</td>
                        <td>{{ number_format((float)$rate->usd_to_yer, 6) }}</td>
                        <td>{{ number_format((float)$rate->sar_to_yer, 6) }}</td>
                        <td>{{ number_format((float)$rate->usd_to_yer / (float)$rate->sar_to_yer, 6) }}</td>
                        <td>{{ $rate->id == $current->id ? 'الحالي' : (\Illuminate\Support\Carbon::parse($rate->effective_at)->isFuture() ? 'مجدول' : 'سابق') }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</div>
<style>
.ev-currency-page{display:grid;gap:14px;color:var(--ev-text,#173a35)}
.ev-currency-card{background:#fff;border:1px solid #dbe8e2;border-radius:14px;padding:18px;box-shadow:0 2px 8px #173a3508}
.ev-currency-card h2{font-size:1.1rem;font-weight:700;color:#176858;margin:0 0 14px}
.ev-currency-card th{color:#176858;font-size:.85rem;white-space:nowrap}
.ev-currency-badge{display:inline-block;background:#e7f4ef;color:#176858;border-radius:20px;padding:4px 10px;font-size:.8rem}
.ev-currency-card .form-control:focus{border-color:#176858;box-shadow:0 0 0 .15rem #17685822}
.ev-currency-save{display:inline-flex;align-items:center;gap:.45rem;min-height:40px;padding:.45rem 1rem;border:1px solid var(--ev-primary);border-radius:var(--ev-radius,10px);background:var(--ev-primary);color:#fff;font-weight:700}
.ev-currency-save:hover,.ev-currency-save:active{background:#174e45;border-color:#174e45;color:#fff}
.ev-currency-save:focus-visible{outline:3px solid var(--ev-primary);outline-offset:3px;box-shadow:none;color:#fff}
.ev-currency-save:disabled{background:var(--ev-primary);color:#fff;opacity:.55}
</style>
@endsection
