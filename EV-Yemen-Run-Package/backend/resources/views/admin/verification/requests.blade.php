
@extends('admin.layouts.app')

@section('title', 'طلبات التوثيق | EV Yemen')
@section('page-key', 'verification')

@section('content')
<div class="container-fluid">

    @php
        $typeLabels = [
            'station_owner' => 'مالك محطة',
            'car_dealer' => 'وكيل سيارات',
            'service_provider' => 'مزود خدمة',
            'customer' => 'عميل',
            'admin' => 'مدير النظام',
        ];

        $statusLabels = [
            'pending' => 'قيد المراجعة',
            'approved' => 'مقبول',
            'rejected' => 'مرفوض',
        ];

        $statusClasses = [
            'pending' => 'st-pending',
            'approved' => 'st-approved',
            'rejected' => 'st-rejected',
        ];
    @endphp

    {{-- الإحصائيات --}}
    <div class="row g-2 mb-3">
        @foreach([
            ['إجمالي الطلبات', 'total', 'bi-files', '#eaf3f8', '#397e9d'],
            ['قيد المراجعة', 'pending', 'bi-hourglass-split', '#fff5df', '#a8781f'],
            ['طلبات مقبولة', 'approved', 'bi-patch-check', '#eaf5f0', '#14785b'],
            ['طلبات مرفوضة', 'rejected', 'bi-x-circle', '#fbeaea', '#b54747'],
        ] as [$label, $key, $icon, $bg, $color])
            <div class="col-6 col-sm-4 col-md-3 col-xl-2">
                <div class="ev-stat">
                    <div class="ev-stat-top">
                        <span class="ev-stat-label">{{ $label }}</span>
                        <span class="ev-stat-icon" style="--stat-bg:{{ $bg }};--stat-color:{{ $color }}">
                            <i class="bi {{ $icon }}"></i>
                        </span>
                    </div>
                    <div class="ev-stat-value">{{ number_format($stats[$key]) }}</div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- رسائل النظام --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('info'))
        <div class="alert alert-info alert-dismissible fade show">
            {{ session('info') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="ev-card">

        <div class="ev-card-head">
            <div>
                <h2 class="ev-section-title">طلبات التوثيق</h2>
                <p class="ev-section-subtitle">
                    مراجعة الحسابات والخدمات والفروع والمركبات المقدمة من جميع الأدوار
                </p>
            </div>
        </div>

        {{-- البحث والتصفية --}}
        <form method="GET" action="{{ route('admin.verification.index') }}" class="ev-toolbar">
            <div class="ev-toolbar-start">

                <div class="input-group input-group-sm ev-search">
                    <button type="submit" class="input-group-text ev-search-submit" aria-label="بحث" title="بحث">
                        <i class="bi bi-search"></i>
                    </button>
                    <input
                        type="search"
                        name="search"
                        class="form-control"
                        placeholder="اسم صاحب الطلب أو بريده أو هاتفه أو اسم الخدمة"
                        value="{{ request('search') }}"
                    >
                </div>

                <select name="kind" class="form-select form-select-sm ev-filter">
                    <option value="all" @selected($kind === 'all')>جميع أنواع الطلبات</option>
                    <option value="account" @selected($kind === 'account')>توثيق الحسابات</option>
                    <option value="service" @selected($kind === 'service')>توثيق الخدمات والفروع</option>
                    <option value="car" @selected($kind === 'car')>سيارات وكلاء السيارات</option>
                </select>

                <select name="status" class="form-select form-select-sm ev-filter">
                    <option value="all" @selected($status === 'all')>كل الحالات</option>
                    <option value="pending" @selected($status === 'pending')>قيد المراجعة</option>
                    <option value="approved" @selected($status === 'approved')>مقبول</option>
                    <option value="rejected" @selected($status === 'rejected')>مرفوض</option>
                </select>

            </div>
        </form>

        {{-- جدول الطلبات --}}
        <div class="table-responsive">
            <table class="table ev-table table-hover">
                <thead>
                    <tr>
                        <th>رقم الطلب</th>
                        <th>مقدم الطلب</th>
                        <th>نوع الحساب</th>
                        <th>المرفقات</th>
                        <th>تاريخ التقديم</th>
                        <th>تاريخ المراجعة</th>
                        <th>الحالة</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($requests as $verification)
                        <tr>
                            <td>
                                {{ $verification->request_id }}
                                @if($verification->kind === 'service')
                                    <small class="d-block text-muted">{{ $verification->title }}</small>
                                @endif
                            </td>

                            <td>
                                <span class="ev-table-person">
                                    <span class="ev-mini-avatar">
                                        {{ mb_substr($verification->owner_name ?? '?', 0, 1) }}
                                    </span>

                                    <span>
                                        <span class="ev-primary-text">
                                            {{ $verification->owner_name ?? 'حساب غير موجود' }}
                                        </span>
                                        <span class="ev-secondary-text">
                                            {{ $verification->owner_email ?? '—' }}
                                        </span>
                                        <span class="ev-secondary-text">
                                            {{ $verification->owner_phone ?? '—' }}
                                        </span>
                                    </span>
                                </span>
                            </td>

                            <td>
                                {{ $verification->type_label }}
                            </td>

                            <td>
                                <span class="badge text-bg-light">
                                    {{ $verification->documents_count }} {{ $verification->type === 'car' ? 'صورة' : 'مستند' }}
                                </span>
                            </td>

                            <td>
                                {{ $verification->submitted_at?->format('Y-m-d H:i') ?? 'غير محدد' }}
                            </td>

                            <td>
                                {{ $verification->reviewed_at?->format('Y-m-d H:i') ?? '—' }}
                            </td>

                            <td>
                                <div>
                                    <span class="ev-status {{ $statusClasses[$verification->status] ?? 'st-muted' }}">
                                        {{ $statusLabels[$verification->status] ?? $verification->status }}
                                    </span>

                                    @if($verification->status === 'rejected' && $verification->rejection_reason)
                                        <div class="text-danger small mt-1" title="{{ $verification->rejection_reason }}">
                                            <i class="bi bi-info-circle"></i>
                                            يوجد سبب رفض
                                        </div>
                                    @endif
                                </div>
                            </td>

                            <td>
                                <div class="ev-actions">
                                    <a
                                        class="ev-action"
                                        href="{{ $verification->url }}"
                                        title="مراجعة الطلب"
                                        aria-label="مراجعة الطلب"
                                    >
                                        <i class="bi bi-eye"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <div class="ev-empty">
                                    <i class="bi bi-file-earmark-check"></i>
                                    <strong>لا توجد طلبات توثيق</strong>
                                    <p>
                                        لم يتم العثور على طلبات تطابق البحث أو التصفية الحالية.
                                    </p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="ev-pagination">
            <span>
                عرض {{ $requests->count() }} من إجمالي {{ $requests->total() }} طلب
            </span>
            @if ($requests->hasPages())
                <nav class="ev-page-buttons" aria-label="التنقل بين صفحات طلبات التوثيق">
                    @if ($requests->onFirstPage())
                        <span class="ev-page-btn d-inline-flex align-items-center justify-content-center opacity-50"
                              aria-disabled="true">السابق</span>
                    @else
                        <a class="ev-page-btn d-inline-flex align-items-center justify-content-center text-decoration-none"
                           href="{{ $requests->appends(request()->query())->previousPageUrl() }}"
                           rel="prev">السابق</a>
                    @endif

                    <span class="px-2" aria-current="page">
                        صفحة {{ $requests->currentPage() }} من {{ $requests->lastPage() }}
                    </span>

                    @if ($requests->hasMorePages())
                        <a class="ev-page-btn d-inline-flex align-items-center justify-content-center text-decoration-none"
                           href="{{ $requests->appends(request()->query())->nextPageUrl() }}"
                           rel="next">التالي</a>
                    @else
                        <span class="ev-page-btn d-inline-flex align-items-center justify-content-center opacity-50"
                              aria-disabled="true">التالي</span>
                    @endif
                </nav>
            @endif
        </div>

    </div>
</div>
@endsection
