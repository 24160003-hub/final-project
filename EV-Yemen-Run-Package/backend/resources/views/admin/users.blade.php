
@extends('admin.layouts.app')

@section('title', 'المستخدمون | EV Yemen')
@section('page-key', 'users')

@section('content')
<div class="container-fluid">

    {{-- إحصائيات المستخدمين --}}
    <div class="row g-2 mb-3">

        <div class="col-6 col-sm-4 col-md-3 col-xl-2">
            <div class="ev-stat">
                <div class="ev-stat-top">
                    <span class="ev-stat-label">اجمالي المستخدمون</span>
                    <span class="ev-stat-icon" style="--stat-bg:#eaf5f0;--stat-color:#14785b">
                        <i class="bi bi-people"></i>
                    </span>
                </div>
                <div class="ev-stat-value">{{ number_format($totalUsers) }}</div>
            </div>
        </div>

        <div class="col-6 col-sm-4 col-md-3 col-xl-2">
            <div class="ev-stat">
                <div class="ev-stat-top">
                    <span class="ev-stat-label">طلبات التوثيق</span>
                    <span class="ev-stat-icon" style="--stat-bg:#fff5df;--stat-color:#a8781f">
                        <i class="bi bi-shield-check"></i>
                    </span>
                </div>
                <div class="ev-stat-value">{{ number_format($verificationRequests) }}</div>
            </div>
        </div>

    </div>

    {{-- رسائل النظام --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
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

    {{-- جدول المستخدمين --}}
    <div class="ev-card">

        <div class="ev-card-head">
            <div>
                <h2 class="ev-section-title">الحسابات المسجلة</h2>
                <p class="ev-section-subtitle">
                    البحث عن الحسابات ومراجعة بياناتها وحالة توثيقها
                </p>
            </div>
        </div>

        {{-- البحث والتصفية --}}
        <form method="GET"
              action="{{ route('admin.users.index') }}"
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
                        placeholder="ابحثي بالاسم أو البريد أو الهاتف أو رقم الحساب"
                        value="{{ request('search') }}"
                    >
                </div>

                <select name="user_type"
                        class="form-select form-select-sm ev-filter">

                    <option value="">كل أنواع الحسابات</option>

                    @foreach($userTypes as $type)
                        <option value="{{ $type }}"
                            @selected(request('user_type') === $type)>
                            @switch($type)
                                @case('customer')
                                    عميل
                                    @break
                                @case('station_owner')
                                    مالك محطة
                                    @break
                                @case('car_dealer')
                                    وكيل سيارات
                                    @break
                                @case('service_provider')
                                    مقدم خدمة
                                    @break
                                @case('admin')
                                    مدير النظام
                                    @break
                                @default
                                    {{ $type }}
                            @endswitch
                        </option>
                    @endforeach

                </select>

            </div>
        </form>

        {{-- البيانات --}}
        <div class="table-responsive">
            <table class="table ev-table table-hover">

                <thead>
                    <tr>
                        <th>رقم الحساب</th>
                        <th>المستخدم</th>
                        <th>نوع الحساب</th>
                        <th>رقم الهاتف</th>
                        <th>البريد الإلكتروني</th>
                        <th>حالة الحساب</th>
                        <th>حالة التوثيق</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($users as $user)

                        @php
                            $verificationStatus = $user->verifiedUser?->request_status;

                            $typeLabels = [
                                'customer' => 'عميل',
                                'station_owner' => 'مالك محطة',
                                'car_dealer' => 'وكيل سيارات',
                                'service_provider' => 'مقدم خدمة',
                                'admin' => 'مدير النظام',
                            ];

                            $typeLabel = $typeLabels[$user->user_type]
                                ?? ($user->user_type ?: 'غير محدد');
                        @endphp

                        <tr>

                            <td>{{ $user->id }}</td>

                            <td>
                                <span class="ev-table-person">
                                    <span class="ev-mini-avatar">
                                        {{ mb_substr($user->name ?? '?', 0, 1) }}
                                    </span>
                                    <span class="ev-primary-text">
                                        {{ $user->name }}
                                    </span>
                                </span>
                            </td>

                            <td>{{ $typeLabel }}</td>

                            <td>{{ $user->phone ?: '—' }}</td>

                            <td>{{ $user->email }}</td>

                            <td>
                                @if(($user->status ?? 'active') === 'active')
                                    <span class="ev-status st-approved">نشط</span>
                                @else
                                    <span class="ev-status st-rejected">معطل</span>
                                @endif
                            </td>

                            <td>
                                @if($user->user_type === 'admin')
                                    <span class="ev-status st-muted">
                                        لا ينطبق
                                    </span>

                                @elseif($verificationStatus === 'approved')
                                    <span class="ev-status st-approved">
                                        موثق
                                    </span>

                                @elseif($verificationStatus === 'pending')
                                    <span class="ev-status st-pending">
                                        قيد المراجعة
                                    </span>

                                @elseif($verificationStatus === 'rejected')
                                    <span class="ev-status st-rejected">
                                        مرفوض
                                    </span>

                                @else
                                    <span class="ev-status st-muted">
                                        غير موثق
                                    </span>
                                @endif
                            </td>

                            <td>
                                <div class="ev-actions">
                                    <a
                                        class="ev-action"
                                        href="{{ route('admin.users.show', $user->id) }}"
                                        title="عرض التفاصيل"
                                        aria-label="عرض التفاصيل"
                                    >
                                        <i class="bi bi-eye"></i>
                                    </a>

                                    @if($user->user_type !== 'admin')
                                        <form method="POST" action="{{ route('admin.users.status', $user->id) }}" class="d-inline"
                                              onsubmit="return confirm('{{ ($user->status ?? 'active') === 'active' ? 'هل أنت متأكد من تجميد / تعطيل هذا الحساب؟' : 'هل أنت متأكد من تنشيط هذا الحساب؟' }}');">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="{{ ($user->status ?? 'active') === 'active' ? 'suspended' : 'active' }}">
                                            <button type="submit" class="ev-action {{ ($user->status ?? 'active') === 'active' ? 'danger' : '' }}"
                                                    title="{{ ($user->status ?? 'active') === 'active' ? 'تجميد الحساب' : 'تنشيط الحساب' }}">
                                                <i class="bi {{ ($user->status ?? 'active') === 'active' ? 'bi-slash-circle' : 'bi-check-circle' }}"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="8">
                                <div class="ev-empty">
                                    <i class="bi bi-people"></i>
                                    <strong>لا يوجد مستخدمون</strong>
                                    <p>لم يتم العثور على حسابات تطابق البحث الحالي.</p>
                                </div>
                            </td>
                        </tr>

                    @endforelse

                </tbody>
            </table>
        </div>

        {{-- الترقيم --}}
        <div class="ev-pagination">
            <span>
                عرض {{ $users->count() }} من إجمالي {{ $users->total() }} مستخدم
            </span>
        </div>

        <div class="px-3 pb-3">
            {{ $users->links() }}
        </div>

    </div>
</div>
@endsection
