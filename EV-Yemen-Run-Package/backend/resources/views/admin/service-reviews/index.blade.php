
@extends('admin.layouts.app')

@section('title', 'مراجعة بيانات الخدمات | EV Yemen')
@section('page-key', 'service-reviews')

@section('content')
<div class="container-fluid">

    @php
        $totalRecords = ($counts['pending'] ?? 0)
            + ($counts['approved'] ?? 0)
            + ($counts['rejected'] ?? 0);
    @endphp

    {{-- الإحصائيات --}}
    <div class="row g-2 mb-3">

        <div class="col-6 col-sm-4 col-md-3 col-xl-2">
            <div class="ev-stat">
                <div class="ev-stat-top">
                    <span class="ev-stat-label">إجمالي البيانات</span>
                    <span class="ev-stat-icon" style="--stat-bg:#eaf3f8;--stat-color:#397e9d">
                        <i class="bi bi-collection"></i>
                    </span>
                </div>
                <div class="ev-stat-value">{{ number_format($totalRecords) }}</div>
            </div>
        </div>

        <div class="col-6 col-sm-4 col-md-3 col-xl-2">
            <div class="ev-stat">
                <div class="ev-stat-top">
                    <span class="ev-stat-label">قيد المراجعة</span>
                    <span class="ev-stat-icon" style="--stat-bg:#fff5df;--stat-color:#a8781f">
                        <i class="bi bi-clock-history"></i>
                    </span>
                </div>
                <div class="ev-stat-value">{{ number_format($counts['pending'] ?? 0) }}</div>
            </div>
        </div>

        <div class="col-6 col-sm-4 col-md-3 col-xl-2">
            <div class="ev-stat">
                <div class="ev-stat-top">
                    <span class="ev-stat-label">تمت الموافقة</span>
                    <span class="ev-stat-icon" style="--stat-bg:#eaf5f0;--stat-color:#14785b">
                        <i class="bi bi-check-circle"></i>
                    </span>
                </div>
                <div class="ev-stat-value">{{ number_format($counts['approved'] ?? 0) }}</div>
            </div>
        </div>

        <div class="col-6 col-sm-4 col-md-3 col-xl-2">
            <div class="ev-stat">
                <div class="ev-stat-top">
                    <span class="ev-stat-label">مرفوضة</span>
                    <span class="ev-stat-icon" style="--stat-bg:#fceeee;--stat-color:#bd4545">
                        <i class="bi bi-x-circle"></i>
                    </span>
                </div>
                <div class="ev-stat-value">{{ number_format($counts['rejected'] ?? 0) }}</div>
            </div>
        </div>

    </div>

    {{-- الرسائل --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    {{-- سجل البيانات --}}
    <div class="ev-card">

        <div class="ev-card-head">
            <div>
                <h2 class="ev-section-title">مراجعة بيانات الخدمات</h2>
                <p class="ev-section-subtitle">
                    مراجعة البيانات الجديدة المقدمة من الشركاء قبل اعتمادها ونشرها
                </p>
            </div>
        </div>

        {{-- البحث والتصفية --}}
        <form method="GET"
              action="{{ route('admin.service-reviews.index') }}"
              class="ev-toolbar">

            <div class="ev-toolbar-start">

                <div class="input-group input-group-sm ev-search">
                    <button type="submit" class="input-group-text ev-search-submit" aria-label="بحث" title="بحث">
                        <i class="bi bi-search"></i>
                    </button>

                    <input
                        type="search"
                        name="search"
                        class="form-control"
                        value="{{ $search }}"
                        placeholder="اسم الخدمة أو صاحبها أو البريد الإلكتروني"
                    >
                </div>

                <select name="type" class="form-select form-select-sm ev-filter">
                    <option value="all" @selected($type === 'all')>جميع الأنواع</option>
                    <option value="station" @selected($type === 'station')>محطات الشحن</option>
                    <option value="facility" @selected($type === 'facility')>مرافق الخدمات</option>
                    <option value="showroom" @selected($type === 'showroom')>معارض السيارات</option>
                    <option value="car" @selected($type === 'car')>السيارات</option>
                </select>

                <select name="status" class="form-select form-select-sm ev-filter">
                    <option value="all" @selected($status === 'all')>جميع الحالات</option>
                    <option value="pending" @selected($status === 'pending')>قيد المراجعة</option>
                    <option value="approved" @selected($status === 'approved')>تمت الموافقة</option>
                    <option value="rejected" @selected($status === 'rejected')>مرفوضة</option>
                </select>

            </div>
        </form>

        {{-- الجدول --}}
        <div class="table-responsive">
            <table class="table ev-table table-hover">

                <thead>
                    <tr>
                        <th>البيانات</th>
                        <th>النوع</th>
                        <th>صاحب البيانات</th>
                        <th>العنوان</th>
                        <th>حالة المراجعة</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($records as $item)

                        <tr>
                            <td>
                                <span class="ev-primary-text">
                                    {{ $item->title }}
                                </span>
                            </td>

                            <td>{{ $item->type_label }}</td>

                            <td>
                                <span class="ev-table-person">
                                    <span class="ev-mini-avatar">
                                        {{ mb_substr($item->owner_name ?? '?', 0, 1) }}
                                    </span>

                                    <span>
                                        <span class="ev-primary-text">
                                            {{ $item->owner_name }}
                                        </span>
                                        <small class="d-block text-muted">
                                            {{ $item->owner_email }}
                                        </small>
                                    </span>
                                </span>
                            </td>

                            <td>{{ $item->address ?: '—' }}</td>

                            <td>
                                @if($item->status === 'pending')
                                    <span class="badge bg-warning text-dark">قيد المراجعة</span>
                                @elseif($item->status === 'approved')
                                    <span class="badge bg-success">تمت الموافقة</span>
                                @else
                                    <span class="badge bg-danger">مرفوضة</span>
                                @endif
                            </td>

                            <td>
                                <a
                                    href="{{ route('admin.service-reviews.show', ['type' => $item->type, 'id' => $item->id]) }}"
                                    class="btn btn-sm btn-outline-ev"
                                >
                                    <i class="bi bi-eye ms-1"></i>
                                    عرض التفاصيل
                                </a>
                            </td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="6">
                                <div class="ev-empty">
                                    <i class="bi bi-inbox"></i>
                                    <strong>لا توجد بيانات مطابقة</strong>
                                    <p>ستظهر هنا البيانات التي يقدمها الشركاء للمراجعة.</p>
                                </div>
                            </td>
                        </tr>

                    @endforelse

                </tbody>
            </table>
        </div>

        {{-- الصفحات --}}
        <div class="ev-pagination">
            <span>
                عرض {{ $records->count() }} من إجمالي {{ $records->total() }} سجل
            </span>
        </div>

        <div class="px-3 pb-3">
            {{ $records->links() }}
        </div>

    </div>

</div>
@endsection
