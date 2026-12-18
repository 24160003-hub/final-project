
@extends('admin.layouts.app')

@section('title', 'تفاصيل طلب التوثيق | EV Yemen')
@section('page-key', 'verification')

@section('content')
<div class="container-fluid ev-verification-detail-page">

    @php
        $user = $verification->user;

        $typeLabels = [
            'station_owner' => 'مالك محطة',
            'car_dealer' => 'وكيل سيارات',
            'service_provider' => 'مقدم خدمة',
            'customer' => 'عميل',
            'admin' => 'مدير النظام',
        ];

        $currentStatus = old('request_status', $verification->request_status);
    @endphp

    {{-- هيدر الصفحة المنظم --}}
    <div class="ev-page-section-header mb-3">
        <div class="ev-page-section-header-inner">
            <div class="ev-page-section-header-titles">
                <div class="ev-breadcrumb-label">طلبات التوثيق</div>
                <h2 class="ev-section-main-title">تفاصيل طلب التوثيق</h2>
                <p class="ev-section-subtitle mb-0">
                    مراجعة بيانات مقدم الطلب والمستندات واتخاذ القرار
                </p>
            </div>
            <div class="ev-page-section-header-actions">
                <a href="{{ route('admin.verification.index') }}" class="btn btn-outline-ev">
                    <i class="bi bi-arrow-right ms-1"></i>
                    العودة لطلبات التوثيق
                </a>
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

    @if(session('info'))
        <div class="alert alert-info alert-dismissible fade show">
            {{ session('info') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show">
            <strong>يرجى مراجعة الأخطاء التالية:</strong>
            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-2">

        {{-- بيانات مقدم الطلب --}}
        <div class="col-12 col-xl-7">
            <div class="ev-card h-100">
                <div class="ev-card-head">
                    <div>
                        <h2 class="ev-section-title">بيانات مقدم الطلب</h2>
                        <p class="ev-section-subtitle">
                            معلومات الحساب المرتبط بطلب التوثيق
                        </p>
                    </div>
                </div>

                <div class="ev-card-body p-2 p-md-3">
                    @if($user)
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
                                <small class="text-secondary d-block mb-1">الجهة المرتبطة</small>
                                @if($verification->stationOwner)
                                    <span class="ev-status st-muted">
                                        <i class="bi bi-ev-station me-1"></i>
                                        مالك محطة شحن
                                    </span>
                                @elseif($verification->serviceProvider)
                                    <span class="ev-status st-muted">
                                        <i class="bi bi-tools me-1"></i>
                                        مقدم خدمات
                                        @if($verification->serviceProvider->service_type)
                                            — {{ $verification->serviceProvider->service_type }}
                                        @endif
                                    </span>
                                @elseif($verification->carDealer)
                                    <span class="ev-status st-muted">
                                        <i class="bi bi-car-front me-1"></i>
                                        وكيل سيارات
                                    </span>
                                @else
                                    <span class="text-secondary">لا توجد جهة مرتبطة</span>
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="ev-empty">
                            <i class="bi bi-person-x"></i>
                            <strong>الحساب المرتبط غير موجود</strong>
                            <p>تعذر العثور على بيانات المستخدم لهذا الطلب.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- اتخاذ القرار --}}
        <div class="col-12 col-xl-5">
            <div class="ev-card ev-decision-card h-100">
                <div class="ev-card-head">
                    <div>
                        <h2 class="ev-section-title">اتخاذ القرار</h2>
                    </div>
                </div>

                <div class="ev-card-body p-2 p-md-3">
                    <div>
                        <form method="POST"
                              action="{{ route('admin.verification.status', $verification->user_id) }}"
                              id="verificationStatusForm">

                            @csrf
                            @method('PATCH')

                            {{-- أزرار القرار --}}
                            <div class="d-flex gap-2 mb-2">
                                <button type="button"
                                        id="btnApprove"
                                        class="btn flex-fill ev-decision-btn"
                                        data-action="approved"
                                        onclick="selectDecision('approved')">
                                    <i class="bi bi-check-circle ms-1"></i>
                                    قبول الطلب
                                </button>
                                <button type="button"
                                        id="btnReject"
                                        class="btn flex-fill ev-decision-btn"
                                        data-action="rejected"
                                        onclick="selectDecision('rejected')">
                                    <i class="bi bi-x-circle ms-1"></i>
                                    رفض الطلب
                                </button>
                            </div>

                            <input type="hidden" name="request_status" id="hiddenStatus"
                                   value="{{ $currentStatus }}">

                            {{-- سبب الرفض --}}
                            <div id="rejectionReasonWrapper"
                                 class="mb-2"
                                 style="{{ $currentStatus === 'rejected' ? '' : 'display:none;' }}">

                                <label for="rejection_reason" class="form-label fw-semibold text-danger" style="font-size:.68rem;">
                                    سبب رفض الطلب <span class="text-danger">*</span>
                                </label>

                                <textarea name="rejection_reason"
                                          id="rejection_reason"
                                          class="form-control"
                                          rows="2"
                                          maxlength="5000"
                                          placeholder="اكتب سبب الرفض بوضوح حتى يتمكن صاحب الحساب من معرفة المطلوب تصحيحه..."
                                          {{ $currentStatus === 'rejected' ? 'required' : '' }}>{{ old('rejection_reason', $verification->rejection_reason) }}</textarea>

                                <small class="text-secondary" style="font-size:.62rem;">
                                    سيتم حفظ السبب وإرساله إلى صاحب الحساب ضمن الإشعار.
                                </small>
                            </div>

                            @if($user)
                                <button type="submit" class="btn btn-ev w-100" id="submitDecisionBtn" style="display:none;">
                                    <i class="bi bi-check2-circle ms-1"></i>
                                    تأكيد القرار
                                </button>
                            @else
                                <button type="button" class="btn btn-secondary w-100" disabled>
                                    لا يمكن اتخاذ القرار دون وجود الحساب
                                </button>
                            @endif
                        </form>
                    </div>
                </div>
            </div>
        </div>

        {{-- المستندات --}}
        <div class="col-12">
            <div class="ev-card">
                <div class="ev-card-head">
                    <div>
                        <h2 class="ev-section-title">المستندات المرفقة</h2>
                        <p class="ev-section-subtitle">
                            مراجعة الوثائق المقدمة للتحقق من بيانات صاحب الحساب
                        </p>
                    </div>

                    <span class="ev-status st-muted">
                        {{ $verification->documents->count() }} مستند
                    </span>
                </div>

                <div class="table-responsive">
                    <table class="table ev-table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>رقم المستند</th>
                                <th>نوع المستند</th>
                                <th>تاريخ التقديم</th>
                                <th>الملف المرفق</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse($verification->documents as $document)
                                <tr>
                                    <td>{{ $document->document_id }}</td>

                                    <td>{{ $document->document_type ?: 'غير محدد' }}</td>

                                    <td>
                                        {{ $document->submission_date?->format('Y-m-d') ?? 'غير محدد' }}
                                    </td>

                                    <td>
                                        @if($document->document_link)
                                            @php
                                                // Keep the active admin host and port (the dev server may use 8021
                                                // while APP_URL is configured for a different environment).
                                                $documentUrl = route('admin.verification.documents.show', $document->document_id, false);
                                            @endphp

                                            @if(($user?->user_type ?? null) === 'car_dealer' && $document->is_image_document)
                                                <a href="{{ $documentUrl }}"
                                                   target="_blank"
                                                   rel="noopener noreferrer"
                                                   title="فتح الصورة بالحجم الأصلي"
                                                   style="display:inline-block;cursor:zoom-in;">
                                                    <img src="{{ $document->admin_image_data_uri ?: $documentUrl }}"
                                                         alt="صورة وثيقة {{ $document->original_name ?: $document->document_type }}"
                                                         loading="lazy"
                                                         style="display:block;width:96px;height:72px;object-fit:cover;border:1px solid #d9e2e7;border-radius:8px;">
                                                </a>
                                                <div class="mt-1">
                                                    <a href="{{ $documentUrl }}" target="_blank" rel="noopener noreferrer" class="small">فتح بالحجم الأصلي</a>
                                                </div>
                                            @else
                                                <a href="{{ $documentUrl }}"
                                                   target="_blank"
                                                   rel="noopener noreferrer"
                                                   class="btn btn-sm btn-outline-ev">
                                                    <i class="bi bi-file-earmark-text ms-1"></i>
                                                    عرض المستند
                                                </a>
                                            @endif

                                        @else
                                            <span class="text-secondary">
                                                لا يوجد ملف مرفق
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4">
                                        <div class="ev-empty">
                                            <i class="bi bi-file-earmark-x"></i>
                                            <strong>لا توجد مستندات</strong>
                                            <p>لم يتم إرفاق مستندات بهذا الطلب.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const hiddenStatus    = document.getElementById('hiddenStatus');
    const reasonWrapper   = document.getElementById('rejectionReasonWrapper');
    const reasonField     = document.getElementById('rejection_reason');
    const submitBtn       = document.getElementById('submitDecisionBtn');
    const btnApprove      = document.getElementById('btnApprove');
    const btnReject       = document.getElementById('btnReject');

    if (!hiddenStatus) return;

    // تطبيق الحالة الحالية عند التحميل
    const currentVal = hiddenStatus.value;
    if (currentVal === 'approved' || currentVal === 'rejected') {
        applyDecisionStyle(currentVal);
    }

    function selectDecision(action) {
        hiddenStatus.value = action;
        applyDecisionStyle(action);
    }

    function applyDecisionStyle(action) {
        const isRejected = (action === 'rejected');

        // إظهار حقل السبب وتبديل أنماط الأزرار
        if (reasonWrapper) {
            reasonWrapper.style.display = isRejected ? 'block' : 'none';
        }
        if (reasonField) {
            reasonField.required = isRejected;
            if (!isRejected) reasonField.setCustomValidity('');
        }
        if (submitBtn) {
            submitBtn.style.display = 'block';
        }

        // تلوين الأزرار
        if (btnApprove && btnReject) {
            btnApprove.className = 'btn flex-fill ev-decision-btn' + (action === 'approved' ? ' ev-decision-active-approve' : '');
            btnReject.className  = 'btn flex-fill ev-decision-btn' + (action === 'rejected' ? ' ev-decision-active-reject'  : '');
        }
    }

    // للاستخدام في onclick
    window.selectDecision = selectDecision;
});
</script>
@endsection
