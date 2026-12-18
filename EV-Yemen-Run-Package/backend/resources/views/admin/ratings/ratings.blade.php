@extends('admin.layouts.app')

@section('title', 'التقييمات والتعليقات | EV Yemen')
@section('page-key', 'ratings')

@section('content')
<div class="container-fluid">

    {{-- الإحصائيات --}}
    <div class="row g-2 mb-3">

        <div class="col-6 col-sm-4 col-md-3 col-xl-2">
            <div class="ev-stat">
                <div class="ev-stat-top">
                    <span class="ev-stat-label">تقييمات المنصة</span>
                    <span class="ev-stat-icon" style="--stat-bg:#eaf5f0;--stat-color:#14785b">
                        <i class="bi bi-star"></i>
                    </span>
                </div>
                <div class="ev-stat-value">{{ number_format($stats['total']) }}</div>
            </div>
        </div>

        <div class="col-6 col-sm-4 col-md-3 col-xl-2">
            <div class="ev-stat">
                <div class="ev-stat-top">
                    <span class="ev-stat-label">متوسط تقييم المنصة</span>
                    <span class="ev-stat-icon" style="--stat-bg:#fff5df;--stat-color:#a8781f">
                        <i class="bi bi-star-half"></i>
                    </span>
                </div>
                <div class="ev-stat-value">{{ $stats['average'] !== null ? number_format($stats['average'], 1) . ' / 5' : '—' }}</div>
            </div>
        </div>

        <div class="col-6 col-sm-4 col-md-3 col-xl-2">
            <div class="ev-stat">
                <div class="ev-stat-top">
                    <span class="ev-stat-label">تقييمات المنصة خمس نجوم</span>
                    <span class="ev-stat-icon" style="--stat-bg:#fff5df;--stat-color:#a8781f">
                        <i class="bi bi-stars"></i>
                    </span>
                </div>
                <div class="ev-stat-value">{{ number_format($stats['five_stars']) }}</div>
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

    {{-- قائمة التقييمات --}}
    <div class="ev-card">

        <div class="ev-card-head">
            <div>
                <h2 class="ev-section-title">التقييمات والتعليقات</h2>
                <p class="ev-section-subtitle">
                    تقييمات العملاء للمنصة والجهات المسجلة
                </p>
            </div>
        </div>

        {{-- البحث والتصفية --}}
        <form method="GET"
              action="{{ route('admin.ratings.index') }}"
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
                        value="{{ request('search') }}"
                        placeholder="ابحثي باسم العميل أو التعليق"
                    >
                </div>

                <select name="stars" class="form-select form-select-sm ev-filter">
                    <option value="">كل التقييمات</option>

                    @for($i = 1; $i <= 5; $i++)
                        <option value="{{ $i }}"
                            @selected((string) request('stars') === (string) $i)>
                            {{ $i }} نجوم
                        </option>
                    @endfor
                </select>

            </div>
        </form>

        {{-- الجدول --}}
        <div class="table-responsive">
            <table class="table ev-table table-hover">

                <thead>
                    <tr>
                        <th>رقم التقييم</th>
                        <th>صاحب التقييم</th>
                        <th>الجهة ونوع التقييم</th>
                        <th>عدد النجوم</th>
                        <th>التعليق</th>
                        <th>تاريخ التقييم</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($ratings as $rating)

                        <tr>

                            <td>{{ $rating->rating_id }}</td>

                            <td>
                                <span class="ev-table-person">
                                    <span class="ev-mini-avatar">
                                        {{ mb_substr(($rating->reviewerUser ?? $rating->customer?->user)?->name ?? '?', 0, 1) }}
                                    </span>
                                    <span class="ev-primary-text">
                                        {{ ($rating->reviewerUser ?? $rating->customer?->user)?->name ?? 'غير متوفر' }}
                                    </span>
                                </span>
                            </td>

                            <td>
                                @php
                                    $ratingTarget = 'منصة EV Yemen';
                                    $author = $rating->reviewerUser ?? $rating->customer?->user;
                                    $authorTypeLabel = $author?->user_type === 'service_provider' ? 'مزود خدمة' : 'عميل';
                                @endphp
                                <div class="fw-semibold">{{ $ratingTarget }}</div>
                                <small class="text-muted">صاحب التقييم: {{ $authorTypeLabel }}</small>
                            </td>

                            <td>
                                <span class="text-warning">
                                    @for($i = 1; $i <= 5; $i++)
                                        <i class="bi {{ $i <= $rating->number_of_stars ? 'bi-star-fill' : 'bi-star' }}"></i>
                                    @endfor
                                </span>
                                <small class="text-secondary">
                                    ({{ $rating->number_of_stars }}/5)
                                </small>
                            </td>

                            <td>
                                {{ $rating->comment ?: 'لا يوجد تعليق' }}
                            </td>

                            <td>
                                {{ $rating->rating_date?->format('Y-m-d') ?? '—' }}
                            </td>

                            <td>
                                <form
                                    method="POST"
                                    action="{{ route('admin.ratings.destroy', $rating->rating_id) }}"
                                    onsubmit="return confirm('هل أنت متأكدة من حذف هذا التقييم؟');"
                                >
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit"
                                            class="ev-action danger"
                                            title="حذف التقييم">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="7">
                                <div class="ev-empty">
                                    <i class="bi bi-star"></i>
                                    <strong>لا توجد تقييمات للمنصة حاليًا</strong>
                                    <p>
                                        ستظهر هنا تقييمات العملاء للمنصة والسيارات ومزودي الخدمة ومحطات الشحن.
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
                عرض {{ $ratings->count() }} من إجمالي {{ $ratings->total() }} تقييم
            </span>
        </div>

        <div class="px-3 pb-3">
            {{ $ratings->links() }}
        </div>

    </div>

</div>
@endsection
