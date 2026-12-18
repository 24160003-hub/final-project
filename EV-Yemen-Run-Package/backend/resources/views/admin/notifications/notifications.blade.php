
@extends('admin.layouts.app')

@section('title', 'إدارة الإشعارات | EV Yemen')
@section('page-key', 'notifications')

@section('content')
<div class="container-fluid">

    @php
        $audienceLabels = [
            'admin' => 'مديرو النظام',
            'customer' => 'العملاء',
            'station_owner' => 'ملاك المحطات',
            'car_dealer' => 'وكلاء السيارات',
            'service_provider' => 'مقدمو الخدمات',
        ];

        $selectedUsers = array_map(
            'intval',
            (array) old('user_ids', [])
        );
    @endphp

    {{-- الإحصائيات --}}
    <div class="row g-2 mb-3">

        <div class="col-6 col-sm-4 col-md-3 col-xl-2">
            <div class="ev-stat">
                <div class="ev-stat-top">
                    <span class="ev-stat-label">إجمالي الإشعارات</span>
                    <span class="ev-stat-icon" style="--stat-bg:#eaf5f0;--stat-color:#14785b">
                        <i class="bi bi-bell"></i>
                    </span>
                </div>
                <div class="ev-stat-value">{{ number_format($stats['total']) }}</div>
            </div>
        </div>

        <div class="col-6 col-sm-4 col-md-3 col-xl-2">
            <div class="ev-stat">
                <div class="ev-stat-top">
                    <span class="ev-stat-label">إجمالي الإسنادات</span>
                    <span class="ev-stat-icon" style="--stat-bg:#eaf3f8;--stat-color:#397e9d">
                        <i class="bi bi-people"></i>
                    </span>
                </div>
                <div class="ev-stat-value">{{ number_format($stats['assignments']) }}</div>
            </div>
        </div>

    </div>

    {{-- رسائل النظام --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle ms-1"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show">
            <strong>تعذر تنفيذ العملية:</strong>
            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- إنشاء إشعار --}}
    <div class="ev-card mb-3">

        <div class="ev-card-head">
            <div>
                <h2 class="ev-section-title">إنشاء إشعار جديد</h2>
                <p class="ev-section-subtitle">
                    كتابة الإشعار وتحديد الفئة المستهدفة والمستلمين
                </p>
            </div>
        </div>

        <div class="ev-card-body p-2 p-md-3">

            @if($users->isEmpty())

                <div class="alert alert-warning mb-0">
                    <i class="bi bi-exclamation-triangle ms-1"></i>
                    لا يوجد مستخدمون مسجلون يمكن إرسال الإشعارات إليهم.
                </div>

            @else

                <form method="POST"
                      action="{{ route('admin.notifications.store') }}">

                    @csrf

                    <div class="row g-2">

                        {{-- عنوان الإشعار --}}
                        <div class="col-md-6">
                            <label class="form-label">عنوان الإشعار</label>

                            <input
                                type="text"
                                name="notification_title"
                                class="form-control"
                                value="{{ old('notification_title') }}"
                                placeholder="اكتبي عنوان الإشعار"
                                maxlength="255"
                                required
                            >
                        </div>

                        {{-- نوع الإشعار --}}
                        <div class="col-md-6">
                            <label class="form-label">نوع الإشعار</label>

                            <select
                                name="notification_type"
                                class="form-select"
                                required
                            >
                                <option value="">اختاري نوع الإشعار</option>

                                <option value="توثيق"
                                    @selected(old('notification_type') === 'توثيق')>
                                    توثيق
                                </option>

                                <option value="خدمات"
                                    @selected(old('notification_type') === 'خدمات')>
                                    خدمات
                                </option>
                                
                                <option value="service_review"
                                    @selected(old('notification_type') === 'service_review')>
                                     مراجعة بيانات الخدمات
                                </option>
                                <option value="حجوزات"
                                    @selected(old('notification_type') === 'حجوزات')>
                                    حجوزات
                                </option>

                                <option value="عام"
                                    @selected(old('notification_type') === 'عام')>
                                    عام
                                </option>
                            </select>
                        </div>

                        {{-- محتوى الإشعار --}}
                        <div class="col-12">
                            <label class="form-label">محتوى الإشعار</label>

                            <textarea
                                name="content"
                                class="form-control"
                                rows="2"
                                placeholder="اكتبي نص الإشعار هنا..."
                                required
                            >{{ old('content') }}</textarea>
                        </div>

                        {{-- وقت الإشعار --}}
                        <div class="col-md-6">
                            <label class="form-label">تاريخ ووقت الإشعار</label>

                            <input
                                type="datetime-local"
                                name="notification_time"
                                class="form-control"
                                value="{{ old('notification_time', now()->format('Y-m-d\TH:i')) }}"
                                required
                            >
                        </div>

                        {{-- الفئة المستهدفة --}}
                        <div class="col-md-6">
                            <label class="form-label">الفئة المستهدفة</label>

                            <select
                                name="audience"
                                id="notificationAudience"
                                class="form-select"
                                required
                            >
                                <option value="all"
                                    @selected(old('audience', 'all') === 'all')>
                                    جميع المستخدمين
                                </option>

                                @foreach($audiences as $audience)
                                    <option
                                        value="{{ $audience }}"
                                        @selected(old('audience') === $audience)
                                    >
                                        {{ $audienceLabels[$audience] ?? $audience }}
                                    </option>
                                @endforeach

                            </select>
                        </div>

                        {{-- اختيار مستخدمين محددين --}}
                        <div class="col-12">

                            <label class="form-label">
                                تحديد مستخدمين معينين
                                <span class="text-secondary fw-normal">(اختياري)</span>
                            </label>

                            <select
                                name="user_ids[]"
                                id="notificationUsers"
                                class="form-select"
                                multiple
                                size="3"
                                style="max-height: 80px;"
                            >
                                @foreach($users as $user)

                                    <option
                                        value="{{ $user->id }}"
                                        data-user-type="{{ $user->user_type }}"
                                        @selected(in_array((int) $user->id, $selectedUsers, true))
                                    >
                                        {{ $user->name }}
                                        — {{ $user->email }}
                                        — {{ $audienceLabels[$user->user_type] ?? ($user->user_type ?: 'غير محدد') }}
                                    </option>

                                @endforeach
                            </select>

                        </div>

                    </div>

                    <div class="d-flex justify-content-end mt-2">
                        <button type="submit" class="btn btn-ev">
                            <i class="bi bi-send ms-1"></i>
                            إنشاء الإشعار
                        </button>
                    </div>

                </form>

            @endif

        </div>
    </div>

    {{-- سجل الإشعارات --}}
    <div class="ev-card">

        <div class="ev-card-head">
            <div>
                <h2 class="ev-section-title">سجل الإشعارات</h2>
                <p class="ev-section-subtitle">
                    عرض الإشعارات المنشأة وعدد المستخدمين المرتبطين بكل إشعار
                </p>
            </div>
        </div>

        <div class="table-responsive">

            <table class="table ev-table table-hover">

                <thead>
                    <tr>
                        <th>رقم الإشعار</th>
                        <th>العنوان</th>
                        <th>نوع الإشعار</th>
                        <th>المحتوى</th>
                        <th>تاريخ الإشعار</th>
                        <th>عدد المستلمين</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($notifications as $notification)

                        <tr>

                            <td>{{ $notification->notification_id }}</td>

                            <td>
                                <span class="ev-primary-text">
                                    {{ $notification->notification_title }}
                                </span>
                            </td>

                            <td>
                                <span class="ev-status st-muted">
                                    {{ $notification->notification_type }}
                                </span>
                            </td>

                            <td>
                                <span title="{{ $notification->content }}">
                                    {{ \Illuminate\Support\Str::limit($notification->content, 65) }}
                                </span>
                            </td>

                            <td>
                                {{ $notification->notification_time?->format('Y-m-d H:i') ?? '—' }}
                            </td>

                            <td>
                                <span class="badge text-bg-light">
                                    <i class="bi bi-people ms-1"></i>
                                    {{ $notification->users_count }}
                                </span>
                            </td>

                            <td>
                                <form
                                    method="POST"
                                    action="{{ route('admin.notifications.destroy', $notification->notification_id) }}"
                                    onsubmit="return confirm('هل أنت متأكدة من حذف هذا الإشعار؟');"
                                >
                                    @csrf
                                    @method('DELETE')

                                    <button
                                        type="submit"
                                        class="ev-action danger"
                                        title="حذف الإشعار"
                                        aria-label="حذف الإشعار"
                                    >
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="7">
                                <div class="ev-empty">
                                    <i class="bi bi-bell"></i>
                                    <strong>لا توجد إشعارات حاليًا</strong>
                                    <p>
                                        ستظهر الإشعارات المنشأة هنا بعد إضافتها.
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
                عرض {{ $notifications->count() }} من إجمالي {{ $notifications->total() }} إشعار
            </span>
        </div>

        <div class="px-3 pb-3">
            {{ $notifications->links() }}
        </div>

    </div>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const audience = document.getElementById('notificationAudience');
    const users = document.getElementById('notificationUsers');

    if (!audience || !users) return;

    function filterUsers() {
        const selectedAudience = audience.value;

        Array.from(users.options).forEach(option => {
            const matches = selectedAudience === 'all'
                || option.dataset.userType === selectedAudience;

            if (!matches && option.selected) {
                option.selected = false;
            }

            option.hidden = !matches;
        });
    }

    audience.addEventListener('change', filterUsers);
    filterUsers();
});
</script>
@endpush
