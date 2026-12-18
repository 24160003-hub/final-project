
@extends('admin.layouts.app')

@section('title', 'تفاصيل المستخدم | EV Yemen')
@section('page-key', 'users')

@section('content')
<div class="container-fluid ev-user-detail-page">

    {{-- هيدر الصفحة المنظم --}}
    <div class="ev-page-section-header mb-3">
        <div class="ev-page-section-header-inner">
            <div class="ev-page-section-header-titles">
                <div class="ev-breadcrumb-label">المستخدمون</div>
                <h2 class="ev-section-main-title">تفاصيل المستخدم</h2>
                <p class="ev-section-subtitle mb-0">
                    عرض معلومات الحساب وبيانات التوثيق المرتبطة به
                </p>
            </div>
            <div class="ev-page-section-header-actions">
                @if($user->user_type !== 'admin')
                    <form method="POST" action="{{ route('admin.users.status', $user->id) }}" class="d-inline"
                          onsubmit="return confirm('{{ ($user->status ?? 'active') === 'active' ? 'هل أنت متأكد من تجميد / تعطيل هذا الحساب؟ لن يتمكن صاحب الحساب من تسجيل الدخول أو الاستفادة من المنصة.' : 'هل أنت متأكد من تنشيط هذا الحساب ورفع التجميد عنه؟' }}');">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="{{ ($user->status ?? 'active') === 'active' ? 'suspended' : 'active' }}">
                        <button type="submit" class="btn {{ ($user->status ?? 'active') === 'active' ? 'btn-soft-danger' : 'btn-ev' }}">
                            <i class="bi {{ ($user->status ?? 'active') === 'active' ? 'bi-slash-circle' : 'bi-check-circle' }} ms-1"></i>
                            {{ ($user->status ?? 'active') === 'active' ? 'تجميد الحساب' : 'تنشيط الحساب' }}
                        </button>
                    </form>
                @endif
                <a href="{{ route('admin.users.index') }}" class="btn btn-outline-ev">
                    <i class="bi bi-arrow-right ms-1"></i>
                    العودة للمستخدمين
                </a>
            </div>
        </div>
    </div>

    {{-- رسائل النظام --}}
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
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

    @php
        $typeLabels = [
            'customer' => 'عميل',
            'station_owner' => 'مالك محطة',
            'car_dealer' => 'وكيل سيارات',
            'service_provider' => 'مقدم خدمة',
            'admin' => 'مدير النظام',
        ];

        $verificationStatus = $user->verifiedUser?->request_status;

        $statusLabels = [
            'approved' => 'موثق',
            'pending' => 'قيد المراجعة',
            'rejected' => 'مرفوض',
        ];
    @endphp

    <div class="row g-2">

        {{-- معلومات الحساب --}}
        <div class="col-12 col-xl-7">
            <div class="ev-card h-100">

                <div class="ev-card-head">
                    <div>
                        <h2 class="ev-section-title">المعلومات الأساسية</h2>
                        <p class="ev-section-subtitle">
                            بيانات حساب المستخدم المسجلة في المنصة
                        </p>
                    </div>
                </div>

                <div class="ev-card-body p-2 p-md-3">

                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="ev-mini-avatar"
                              style="width:38px;height:38px;font-size:16px;border-radius:9px;">
                            {{ mb_substr($user->name ?? '?', 0, 1) }}
                        </span>

                        <div>
                            <h5 class="fw-bold mb-0" style="font-size:.86rem;">{{ $user->name }}</h5>
                            <span class="text-secondary" style="font-size:.68rem;">
                                {{ $typeLabels[$user->user_type] ?? ($user->user_type ?: 'نوع غير محدد') }}
                            </span>
                        </div>
                    </div>

                    <div class="ev-detail-grid">

                        <div>
                            <small class="text-secondary d-block mb-1">رقم الحساب</small>
                            <strong>{{ $user->id }}</strong>
                        </div>

                        <div>
                            <small class="text-secondary d-block mb-1">نوع الحساب</small>
                            <strong>
                                {{ $typeLabels[$user->user_type] ?? ($user->user_type ?: 'غير محدد') }}
                            </strong>
                        </div>

                        <div>
                            <small class="text-secondary d-block mb-1">البريد الإلكتروني</small>
                            <strong>{{ $user->email }}</strong>
                        </div>

                        <div>
                            <small class="text-secondary d-block mb-1">رقم الهاتف</small>
                            <strong>{{ $user->phone ?: 'غير مسجل' }}</strong>
                        </div>

                        <div>
                            <small class="text-secondary d-block mb-1">تاريخ إنشاء الحساب</small>
                            <strong>{{ $user->created_at?->format('Y-m-d') ?? 'غير متوفر' }}</strong>
                        </div>

                        <div>
                            <small class="text-secondary d-block mb-1">حالة الحساب</small>
                            @if(($user->status ?? 'active') === 'active')
                                <span class="ev-status st-approved">نشط (يعمل)</span>
                            @else
                                <span class="ev-status st-rejected">معطل مؤقتاً (مجمد)</span>
                            @endif
                        </div>

                        <div>
                            <small class="text-secondary d-block mb-1">توثيق البريد الإلكتروني</small>
                            @if($user->email_verified_at)
                                <span class="ev-status st-approved">تم التوثيق</span>
                            @else
                                <span class="ev-status st-muted">غير موثق</span>
                            @endif
                        </div>

                    </div>

                </div>
            </div>
        </div>

        {{-- حالة التوثيق --}}
        <div class="col-12 col-xl-5">
            <div class="ev-card h-100">

                <div class="ev-card-head">
                    <div>
                        <h2 class="ev-section-title">حالة التوثيق</h2>
                        <p class="ev-section-subtitle">
                            حالة طلب توثيق الحساب
                        </p>
                    </div>
                </div>

                <div class="ev-card-body p-3">

                    @if($user->user_type === 'admin')

                        <div class="text-center py-4">
                            <i class="bi bi-shield-lock fs-1 text-secondary"></i>
                            <h5 class="fw-bold mt-3" style="font-size:.88rem;">لا ينطبق</h5>
                            <p class="text-secondary mb-0" style="font-size:.74rem;">
                                حساب مدير النظام لا يحتاج إلى طلب توثيق.
                            </p>
                        </div>

                    @elseif(!$user->verifiedUser)

                        <div class="text-center py-4">
                            <i class="bi bi-shield-exclamation fs-1 text-secondary"></i>
                            <h5 class="fw-bold mt-3" style="font-size:.88rem;">لم يقدم طلب توثيق</h5>
                            <p class="text-secondary mb-0" style="font-size:.74rem;">
                                لا يوجد طلب توثيق مرتبط بهذا الحساب.
                            </p>
                        </div>

                    @else

                        <div class="text-center py-4">
                            @if($verificationStatus === 'approved')
                                <i class="bi bi-patch-check-fill fs-1 text-success"></i>
                            @elseif($verificationStatus === 'pending')
                                <i class="bi bi-hourglass-split fs-1 text-warning"></i>
                            @elseif($verificationStatus === 'rejected')
                                <i class="bi bi-x-circle-fill fs-1 text-danger"></i>
                            @else
                                <i class="bi bi-shield fs-1 text-secondary"></i>
                            @endif

                            <h5 class="fw-bold mt-3" style="font-size:.88rem;">
                                {{ $statusLabels[$verificationStatus] ?? ($verificationStatus ?: 'حالة غير محددة') }}
                            </h5>

                            <p class="text-secondary mb-0" style="font-size:.74rem;">
                                حالة طلب التوثيق المسجلة في النظام
                            </p>
                        </div>

                    @endif

                </div>
            </div>
        </div>

        {{-- بيانات العميل --}}
        @if($user->customer)
            <div class="col-12">
                <div class="ev-card">

                    <div class="ev-card-head">
                        <div>
                            <h2 class="ev-section-title">بيانات العميل</h2>
                            <p class="ev-section-subtitle">
                                المعلومات الإضافية الخاصة بحساب العميل
                            </p>
                        </div>
                    </div>

                    <div class="ev-card-body p-3">
                        <div>
                            <small class="text-secondary d-block mb-1">الموقع الحالي</small>
                            <strong>
                                {{ $user->customer->current_location ?: 'غير محدد' }}
                            </strong>
                        </div>
                    </div>

                </div>
            </div>
        @endif

        {{-- بيانات وكيل السيارات والمعارض والسيارات المرتبطة --}}
        @if($user->carDealer)
            <div class="col-12">
                <div class="ev-card">
                    <div class="ev-card-head"><div><h2 class="ev-section-title">بيانات وكيل السيارات</h2></div></div>
                    <div class="ev-card-body p-3">
                        <div class="d-flex flex-wrap gap-4 mb-3">
                            <span>المعارض: <strong>{{ $user->carDealer->showrooms->count() }}</strong></span>
                            <span>السيارات: <strong>{{ $user->carDealer->cars->count() }}</strong></span>
                        </div>
                        @if($user->carDealer->showrooms->isNotEmpty())
                            <div class="table-responsive"><table class="table ev-table mb-0"><thead><tr><th>المعرض</th><th>الموقع</th><th>الهاتف</th></tr></thead><tbody>
                                @foreach($user->carDealer->showrooms as $showroom)
                                    <tr><td>{{ $showroom->showroom_name ?: 'غير محدد' }}</td><td>{{ $showroom->showroom_location ?: $showroom->showroom_address ?: 'غير محدد' }}</td><td>{{ $showroom->showroom_phone ?: '—' }}</td></tr>
                                @endforeach
                            </tbody></table></div>
                        @endif
                        @if($user->carDealer->cars->isNotEmpty())
                            <div class="table-responsive mt-3"><table class="table ev-table mb-0"><thead><tr><th>السيارة</th><th>الموديل</th><th>الحالة</th></tr></thead><tbody>
                                @foreach($user->carDealer->cars as $car)
                                    <tr><td>#{{ $car->car_id }}</td><td>{{ $car->carModel?->model_name ?: 'غير محدد' }}</td><td>{{ $car->car_status ?: 'غير محدد' }}</td></tr>
                                @endforeach
                            </tbody></table></div>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        {{-- بيانات مزود الخدمة ومرافقه --}}
        @if($user->serviceProvider)
            <div class="col-12">
                <div class="ev-card">
                    <div class="ev-card-head"><div><h2 class="ev-section-title">بيانات مزود الخدمة</h2></div></div>
                    <div class="ev-card-body p-3">
                        <p class="mb-3">نوع الخدمة: <strong>{{ $user->serviceProvider->service_type ?: 'غير محدد' }}</strong></p>
                        <div class="table-responsive"><table class="table ev-table mb-0"><thead><tr><th>المرفق</th><th>المدينة</th><th>العنوان</th><th>حالة المراجعة</th></tr></thead><tbody>
                            @forelse($user->serviceProvider->facilities as $facility)
                                <tr><td>{{ $facility->facility_name ?: 'غير محدد' }}</td><td>{{ $facility->facility_city ?: 'غير محدد' }}</td><td>{{ $facility->facility_address ?: 'غير محدد' }}</td><td>{{ $facility->review_status ?: 'غير محدد' }}</td></tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-secondary">لا توجد مرافق مرتبطة بهذا الحساب.</td></tr>
                            @endforelse
                        </tbody></table></div>
                    </div>
                </div>
            </div>
        @endif

        {{-- بيانات مالك المحطات --}}
        @if($user->stationOwner)
            <div class="col-12">
                <div class="ev-card">
                    <div class="ev-card-head"><div><h2 class="ev-section-title">بيانات مالك المحطات</h2></div></div>
                    <div class="ev-card-body p-3">
                        <div class="d-flex flex-wrap gap-4 mb-3">
                            <span>المنشأة: <strong>{{ $user->stationOwner->facility_name ?: 'غير محدد' }}</strong></span>
                            <span>المدينة: <strong>{{ $user->stationOwner->city ?: 'غير محدد' }}</strong></span>
                            <span>المحطات: <strong>{{ $user->stationOwner->stations->count() }}</strong></span>
                        </div>
                        @if($user->stationOwner->stations->isNotEmpty())
                            <div class="table-responsive"><table class="table ev-table mb-0"><thead><tr><th>المحطة</th><th>المدينة</th><th>العنوان</th><th>الحالة</th></tr></thead><tbody>
                                @foreach($user->stationOwner->stations as $station)
                                    <tr><td>{{ $station->station_name ?: 'غير محدد' }}</td><td>{{ $station->city ?: 'غير محدد' }}</td><td>{{ $station->address ?: 'غير محدد' }}</td><td>{{ $station->station_status ?: 'غير محدد' }}</td></tr>
                                @endforeach
                            </tbody></table></div>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        {{-- بيانات المدير --}}
        @if($user->admin)
            <div class="col-12">
                <div class="ev-card">

                    <div class="ev-card-head">
                        <div>
                            <h2 class="ev-section-title">بيانات الإدارة</h2>
                            <p class="ev-section-subtitle">
                                معلومات صلاحيات حساب المدير
                            </p>
                        </div>
                    </div>

                    <div class="ev-card-body p-3">
                        <small class="text-secondary d-block mb-1">مستوى الصلاحية</small>
                        <strong>
                            {{ $user->admin->permission_level ?: 'غير محدد' }}
                        </strong>
                    </div>

                </div>
            </div>
        @endif

        {{-- مستندات التوثيق --}}
        @if($user->verifiedUser)
            <div class="col-12">
                <div class="ev-card">

                    <div class="ev-card-head">
                        <div>
                            <h2 class="ev-section-title">مستندات التوثيق</h2>
                            <p class="ev-section-subtitle">
                                المستندات المرفقة بطلب التوثيق
                            </p>
                        </div>

                        <span class="ev-status st-muted">
                            {{ $user->verifiedUser->documents->count() }} مستند
                        </span>
                    </div>

                    <div class="table-responsive">
                        <table class="table ev-table table-hover mb-0">

                            <thead>
                                <tr>
                                    <th>رقم المستند</th>
                                    <th>نوع المستند</th>
                                    <th>تاريخ التقديم</th>
                                    <th>الملف</th>
                                </tr>
                            </thead>

                            <tbody>
                                @forelse($user->verifiedUser->documents as $document)
                                    <tr>
                                        <td>{{ $document->document_id }}</td>
                                        <td>{{ $document->document_type ?: 'غير محدد' }}</td>
                                        <td>{{ $document->submission_date?->format('Y-m-d') ?? 'غير محدد' }}</td>
                                        <td>
                                            @if($document->document_link)
                                                @php
                                                    $documentUrl = route('admin.verification.documents.show', $document->document_id, false);
                                                @endphp

                                                <a href="{{ $documentUrl }}"
                                                   target="_blank"
                                                   rel="noopener noreferrer"
                                                   class="btn btn-sm btn-outline-ev">
                                                    <i class="bi bi-file-earmark-text ms-1"></i>
                                                    عرض المستند
                                                </a>
                                            @else
                                                <span class="text-secondary">لا يوجد ملف</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-secondary">
                                            لا توجد مستندات مرفقة.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>

                        </table>
                    </div>

                </div>
            </div>
        @endif

    </div>

</div>
@endsection
