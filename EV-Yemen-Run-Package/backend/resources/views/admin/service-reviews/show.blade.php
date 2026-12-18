
@extends('admin.layouts.app')

@section('title', 'تفاصيل طلب التوثيق | EV Yemen')
@section('page-key', 'verification')

@section('content')
<div class="container-fluid ev-service-review-detail">

    {{-- هيدر الصفحة المنظم --}}
    <div class="ev-page-section-header mb-3">
        <div class="ev-page-section-header-inner">
            <div class="ev-page-section-header-titles">
                <div class="ev-breadcrumb-label">طلبات التوثيق</div>
                <h2 class="ev-section-main-title">تفاصيل البيانات المقدمة</h2>
                <p class="ev-section-subtitle mb-0">
                    مراجعة {{ $typeLabel }} والتحقق من بياناتها قبل اعتمادها
                </p>
            </div>
            <div class="ev-page-section-header-actions">
                <a href="{{ route('admin.verification.index') }}" class="btn btn-outline-ev">
                    <i class="bi bi-arrow-right ms-1"></i>
                    العودة إلى قائمة المراجعة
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

    @if($errors->any())
        <div class="alert alert-danger">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="row g-3">

        {{-- تفاصيل البيانات --}}
        <div class="col-12 col-xl-7">

            <div class="ev-card mb-3">

                <div class="ev-card-head">
                    <div>
                        <h2 class="ev-section-title">معلومات البيانات</h2>
                        <p class="ev-section-subtitle">
                            التفاصيل المسجلة للبيانات المقدمة
                        </p>
                    </div>
                </div>

                <div class="p-3 p-md-4">

                    @if($type === 'station')

                        <div class="row g-2">

                            <div class="col-md-6">
                                <label class="ev-stat-label">اسم المحطة</label>
                                <div class="ev-primary-text mt-1">{{ $record->station_name }}</div>
                            </div>

                            <div class="col-md-6">
                                <label class="ev-stat-label">العنوان</label>
                                <div class="mt-1">{{ $record->address ?: '—' }}</div>
                            </div>

                            <div class="col-md-6">
                                <label class="ev-stat-label">عدد الشواحن</label>
                                <div class="mt-1">{{ $record->charger_count }}</div>
                            </div>

                            <div class="col-md-6">
                                <label class="ev-stat-label">رقم التواصل</label>
                                <div class="mt-1">{{ $record->contact_number ?: '—' }}</div>
                            </div>

                            <div class="col-md-6">
                                <label class="ev-stat-label">وقت الافتتاح</label>
                                <div class="mt-1">{{ $record->opening_time ?: '—' }}</div>
                            </div>

                            <div class="col-md-6">
                                <label class="ev-stat-label">وقت الإغلاق</label>
                                <div class="mt-1">{{ $record->closing_time ?: '—' }}</div>
                            </div>

                            <div class="col-md-6">
                                <label class="ev-stat-label">خط العرض</label>
                                <div class="mt-1">{{ $record->latitude ?: '—' }}</div>
                            </div>

                            <div class="col-md-6">
                                <label class="ev-stat-label">خط الطول</label>
                                <div class="mt-1">{{ $record->longitude ?: '—' }}</div>
                            </div>

                            <div class="col-12">
                                <label class="ev-stat-label">صورة المحطة</label>

                                @if($record->station_image)
                                    <div class="mt-2">
                                        <img
                                            src="{{ asset('storage/' . $record->station_image) }}"
                                            alt="صورة المحطة"
                                            class="img-fluid rounded border"
                                            style="max-height:250px; object-fit:contain"
                                        >
                                    </div>
                                @else
                                    <div class="text-muted mt-1">لا توجد صورة</div>
                                @endif
                            </div>

                        </div>

                        <div class="mt-4">
                            <label class="ev-stat-label">وثائق المحطة</label>
                            @forelse($stationDocuments as $document)
                                <div class="d-flex flex-wrap align-items-center gap-2 border rounded p-2 mt-2">
                                    <a href="{{ asset('storage/' . $document->document_link) }}" target="_blank" rel="noopener">
                                        {{ $document->document_name ?: $document->document_type }}
                                    </a>
                                    <span class="badge {{ $document->review_status === 'approved' ? 'bg-success' : ($document->review_status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') }}">
                                        {{ $document->review_status === 'approved' ? 'معتمدة' : ($document->review_status === 'rejected' ? 'مرفوضة' : 'قيد المراجعة') }}
                                    </span>
                                </div>
                            @empty
                                <div class="alert alert-warning mt-2 mb-0">لا توجد وثائق مرفقة؛ لا يمكن اعتماد هذه المحطة.</div>
                            @endforelse
                        </div>

                    @elseif($type === 'facility')

                        <div class="row g-2">

                            <div class="col-md-6">
                                <label class="ev-stat-label">اسم مرفق الخدمة</label>
                                <div class="ev-primary-text mt-1">{{ $record->facility_name }}</div>
                            </div>

                            <div class="col-md-6">
                                <label class="ev-stat-label">عنوان المرفق</label>
                                <div class="mt-1">{{ $record->facility_address ?: '—' }}</div>
                            </div>

                            <div class="col-md-6">
                                <label class="ev-stat-label">المدينة</label>
                                <div class="mt-1">{{ $record->facility_city ?: '—' }}</div>
                            </div>

                            <div class="col-md-6">
                                <label class="ev-stat-label">رقم التواصل</label>
                                <div class="mt-1">{{ $record->facility_phone ?: '—' }}</div>
                            </div>

                            <div class="col-md-6">
                                <label class="ev-stat-label">رقم السجل التجاري</label>
                                <div class="mt-1">{{ $record->commercial_registration_number ?: '—' }}</div>
                            </div>

                            <div class="col-md-6">
                                <label class="ev-stat-label">رقم الترخيص</label>
                                <div class="mt-1">{{ $record->license_number ?: '—' }}</div>
                            </div>

                            <div class="col-12">
                                <label class="ev-stat-label">الموقع</label>
                                <div class="mt-1">{{ $record->facility_location ?: '—' }}</div>
                            </div>

                            <div class="col-12">
                                <label class="ev-stat-label">صورة الفرع</label>
                                @if($record->facility_image_path)
                                    <div class="mt-2">
                                        <img src="{{ route('admin.service-reviews.facilities.image', ['facilityId' => $record->facility_id], false) }}"
                                            alt="صورة الفرع" class="img-fluid rounded border"
                                            style="max-height:250px; object-fit:contain"
                                            onerror="this.onerror=null; this.hidden=true; this.nextElementSibling.hidden=false">
                                        <div class="text-muted mt-1" hidden>تعذر تحميل صورة الفرع.</div>
                                    </div>
                                @else
                                    <div class="text-muted mt-1">لا توجد صورة</div>
                                @endif
                            </div>

                            <div class="col-12">
                                <label class="ev-stat-label">وثائق الفرع</label>
                                @if($facilityDocuments->isEmpty())
                                    <div class="text-muted mt-1">لا توجد وثائق مرفقة</div>
                                @else
                                    <ul class="list-group mt-2">
                                        @foreach($facilityDocuments as $document)
                                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                                @php
                                                    $documentUrl = route('admin.service-reviews.facilities.documents.show', ['facilityId' => $record->facility_id, 'documentId' => $document->facility_document_id], false);
                                                    $documentExtension = strtolower(pathinfo($document->original_name, PATHINFO_EXTENSION));
                                                    $documentTypeLabels = [
                                                        'identity' => 'الهوية الشخصية',
                                                        'commercial_register' => 'السجل التجاري',
                                                        'activity_license' => 'ترخيص النشاط',
                                                        'premises_proof' => 'إثبات مقر المنشأة',
                                                    ];
                                                    $documentTypeLabel = $documentTypeLabels[$document->document_type] ?? $document->document_type;
                                                @endphp
                                                @if(in_array($documentExtension, ['jpg', 'jpeg', 'png', 'webp'], true))
                                                    <div class="d-flex flex-column align-items-start">
                                                        <a href="{{ $documentUrl }}" target="_blank" rel="noopener"
                                                            aria-label="فتح صورة {{ $document->original_name }} بالحجم الأصلي"
                                                            title="اضغط لفتح الصورة بالحجم الأصلي"
                                                            style="display:inline-block; cursor:zoom-in"
                                                            onclick="return openFacilityDocumentImage(event, this)">
                                                            @if($document->admin_image_data_uri)
                                                                <img src="{{ $document->admin_image_data_uri }}" alt="{{ $document->original_name }}"
                                                                class="img-fluid rounded border mb-1" style="max-height:180px; object-fit:contain"
                                                                onerror="this.onerror=null; this.hidden=true; this.parentElement.nextElementSibling.hidden=false">
                                                            @else
                                                                <span class="text-danger">تعذر قراءة صورة الوثيقة من التخزين.</span>
                                                            @endif
                                                        </a>
                                                        <span hidden class="text-danger">تعذر عرض صورة الوثيقة.</span>
                                                        <span>{{ $document->original_name }}</span>
                                                    </div>
                                                @else
                                                    <a href="{{ $documentUrl }}" target="_blank" rel="noopener">
                                                        {{ $document->original_name }}
                                                    </a>
                                                @endif
                                                <span class="text-muted">{{ $documentTypeLabel }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>

                        </div>

                    @elseif($type === 'showroom')

                        <div class="row g-2">

                            <div class="col-md-6">
                                <label class="ev-stat-label">اسم المعرض</label>
                                <div class="ev-primary-text mt-1">{{ $record->showroom_name }}</div>
                            </div>

                            <div class="col-md-6">
                                <label class="ev-stat-label">العنوان</label>
                                <div class="mt-1">{{ $record->showroom_address ?: '—' }}</div>
                            </div>

                            <div class="col-md-6">
                                <label class="ev-stat-label">الموقع</label>
                                <div class="mt-1">{{ $record->showroom_location ?: '—' }}</div>
                            </div>

                            <div class="col-md-6">
                                <label class="ev-stat-label">رقم السجل التجاري</label>
                                <div class="mt-1">{{ $record->commercial_registration_number ?: '—' }}</div>
                            </div>

                        </div>

                    @elseif($type === 'car')

                        <div class="row g-2">

                            <div class="col-md-6">
                                <label class="ev-stat-label">الشركة المصنعة</label>
                                <div class="mt-1">{{ $record->manufacturer_name ?: 'غير محدد' }}</div>
                            </div>

                            <div class="col-md-6">
                                <label class="ev-stat-label">موديل السيارة</label>
                                <div class="ev-primary-text mt-1">
                                    {{ $record->model_name ?: 'غير محدد' }}
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="ev-stat-label">رقم الموديل</label>
                                <div class="mt-1">{{ $record->model_id }}</div>
                            </div>

                            <div class="col-md-6">
                                <label class="ev-stat-label">سنة الصنع</label>
                                <div class="mt-1">{{ $record->manufacturing_year ?: '—' }}</div>
                            </div>

                            <div class="col-md-6">
                                <label class="ev-stat-label">سعة البطارية</label>
                                <div class="mt-1">{{ $record->battery_capacity ? $record->battery_capacity . ' kWh' : '—' }}</div>
                            </div>

                            <div class="col-md-6">
                                <label class="ev-stat-label">المدى</label>
                                <div class="mt-1">{{ $record->range_km ? $record->range_km . ' كم' : '—' }}</div>
                            </div>

                            <div class="col-md-6">
                                <label class="ev-stat-label">منفذ الشحن</label>
                                <div class="mt-1">{{ $record->charger_type ?: '—' }}</div>
                            </div>

                            <div class="col-md-6">
                                <label class="ev-stat-label">السعر</label>
                                <div class="mt-1">{{ number_format($record->price, 2) }}</div>
                            </div>

                            <div class="col-md-6">
                                <label class="ev-stat-label">حالة السيارة</label>
                                <div class="mt-1">{{ $record->car_status }}</div>
                            </div>

                            <div class="col-12">
                                <label class="ev-stat-label">صور السيارة</label>
                                @if($record->images->isNotEmpty())
                                    <div class="ev-admin-car-gallery mt-1" role="list" aria-label="صور السيارة، اسحب أفقيًا للتنقل">
                                        @foreach($record->images as $image)
                                            <div class="ev-admin-car-gallery-item" role="listitem">
                                                <a href="{{ $image->admin_url }}" target="_blank" rel="noopener" title="فتح الصورة بالحجم الأصلي" onclick="return openFacilityDocumentImage(event, this)">
                                                    <img src="{{ $image->admin_image_data_uri }}" alt="صورة السيارة" class="img-fluid rounded border ev-review-car-image" style="width:100%;height:140px;object-fit:contain" onerror="this.onerror=null;this.hidden=true;this.parentElement.nextElementSibling.hidden=false">
                                                </a>
                                                <div class="text-danger small mt-1" hidden>تعذر تحميل صورة السيارة.</div>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="text-muted mt-1">لا توجد صور مرفقة</div>
                                @endif
                            </div>

                            <div class="col-md-6">
                                <label class="ev-stat-label">تاريخ تقديم الطلب</label>
                                <div class="mt-1">{{ $record->submitted_at ? \Carbon\Carbon::parse($record->submitted_at)->format('Y-m-d H:i') : 'غير محدد' }}</div>
                            </div>

                            <div class="col-12">
                                <label class="ev-stat-label">الوصف</label>
                                <div class="mt-1">
                                    {{ $record->description ?: 'لا يوجد وصف' }}
                                </div>
                            </div>

                        </div>

                    @endif

                </div>
            </div>

        </div>

        {{-- معلومات صاحب البيانات والقرار --}}
        <div class="col-12 col-xl-5">

            <div class="ev-card ev-review-owner-card mb-3">

                <div class="ev-card-head">
                    <div>
                        <h2 class="ev-section-title">صاحب البيانات</h2>
                        <p class="ev-section-subtitle">معلومات الحساب المسؤول عن تقديمها</p>
                    </div>
                </div>

                <div class="p-3 p-md-4">

                    @if($owner)

                        <div class="mb-3">
                            <label class="ev-stat-label">الاسم</label>
                            <div class="ev-primary-text mt-1">{{ $owner->name }}</div>
                        </div>

                        <div class="mb-3">
                            <label class="ev-stat-label">البريد الإلكتروني</label>
                            <div class="mt-1 text-break">{{ $owner->email }}</div>
                        </div>

                        <div class="mb-3">
                            <label class="ev-stat-label">رقم الهاتف</label>
                            <div class="mt-1">{{ $owner->phone ?: 'غير مسجل' }}</div>
                        </div>

                        <div>
                            <label class="ev-stat-label">نوع الحساب</label>
                            <div class="mt-1">{{ $owner->user_type }}</div>
                        </div>

                    @else
                        <div class="ev-empty">
                            <i class="bi bi-person"></i>
                            <strong>بيانات صاحب الخدمة غير متوفرة</strong>
                        </div>
                    @endif

                </div>
            </div>

            {{-- اتخاذ القرار --}}
            @if($record->review_status === 'pending')

                <div class="ev-card">

                    <div class="ev-card-head">
                        <div>
                            <h2 class="ev-section-title">اتخاذ القرار</h2>
                            <p class="ev-section-subtitle">
                                اعتماد البيانات أو رفضها مع توضيح السبب
                            </p>
                        </div>
                    </div>

                    <div class="p-3 p-md-4">

                        <form
                            method="POST"
                            action="{{ route($unified ? 'admin.verification.services.status' : 'admin.service-reviews.status', ['type' => $type, 'id' => $recordId]) }}"
                            onsubmit="return confirm('هل أنت متأكد من تنفيذ هذا القرار؟');"
                        >
                            @csrf
                            @method('PATCH')

                            <div class="mb-2">
                                <label class="form-label fw-semibold">
                                    سبب الرفض
                                </label>

                                <textarea
                                    name="rejection_reason"
                                    class="form-control @error('rejection_reason') is-invalid @enderror"
                                    rows="2"
                                    placeholder="اكتب سبب الرفض عند اختيار رفض البيانات"
                                >{{ old('rejection_reason') }}</textarea>

                                @error('rejection_reason')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            @error('status')
                                <div class="alert alert-danger">{{ $message }}</div>
                            @enderror

                            <div class="ev-review-decision-actions">
                                <button type="submit" name="status" value="approved" class="btn ev-decision-btn ev-decision-active-approve">
                                    <i class="bi bi-check-circle ms-1"></i> الموافقة
                                </button>
                                <button type="submit" name="status" value="rejected" class="btn ev-decision-btn ev-decision-active-reject">
                                    <i class="bi bi-x-circle ms-1"></i> رفض الطلب
                                </button>
                            </div>

                        </form>

                    </div>
                </div>

            @else

                <div class="ev-card">
                    <div class="p-3">
                        <div class="text-center py-3">
                            <i class="bi bi-info-circle fs-2 text-muted"></i>
                            <p class="fw-semibold mt-2 mb-1">تمت مراجعة هذه البيانات</p>
                            <p class="text-muted small mb-0">
                                لا يمكن اتخاذ قرار آخر من هذه الصفحة حاليًا.
                            </p>
                        </div>
                    </div>
                </div>

            @endif

        </div>

    </div>

</div>

<script>
function openFacilityDocumentImage(event, link) {
    const image = link.querySelector('img');
    if (!image || !image.src.startsWith('data:image/')) return true;

    try {
        const [metadata, encoded] = image.src.split(',', 2);
        const mime = metadata.match(/^data:(image\/[a-z0-9.+-]+);base64$/i)?.[1];
        if (!mime || !encoded) return true;

        const binary = atob(encoded);
        const bytes = new Uint8Array(binary.length);
        for (let index = 0; index < binary.length; index++) bytes[index] = binary.charCodeAt(index);
        const imageUrl = URL.createObjectURL(new Blob([bytes], { type: mime }));
        const tab = window.open(imageUrl, '_blank');
        if (!tab) {
            URL.revokeObjectURL(imageUrl);
            return true;
        }

        event.preventDefault();
        window.setTimeout(() => URL.revokeObjectURL(imageUrl), 60000);
        return false;
    } catch (error) {
        return true;
    }
}
</script>
@endsection
