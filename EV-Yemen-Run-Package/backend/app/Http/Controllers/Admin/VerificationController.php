<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Admin\ServiceReviewController;
use App\Models\VerifiedUser;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Mail\Mailable;
use Illuminate\Validation\Rule;

class VerificationController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));
        $status = (string) $request->query('status', 'all');
        $kind = (string) $request->query('kind', 'all');
        if (! in_array($status, ['all', 'pending', 'approved', 'rejected'], true)) {
            $status = 'all';
        }
        if (! in_array($kind, ['all', 'account', 'service', 'car'], true)) {
            $kind = 'all';
        }

        $requestsQuery = VerifiedUser::with([
            'user',
            'documents',
            'stationOwner',
            'serviceProvider',
            'carDealer',
        ]);

        if (! in_array($kind, ['service', 'car'], true) && $status !== 'all') {
            $requestsQuery->where('request_status', $status);
        }

        if ($search !== '') {
            $requestsQuery->where(function ($query) use ($search) {
                $query->whereHas('user', function ($userQuery) use ($search) {
                    $userQuery->where('name', 'like', '%' . $search . '%')
                        ->orWhere('email', 'like', '%' . $search . '%')
                        ->orWhere('phone', 'like', '%' . $search . '%');
                });

                if (ctype_digit($search)) {
                    $query->orWhere('user_id', (int) $search);
                }
            });
        }

        $accountRequests = in_array($kind, ['service', 'car'], true)
            ? collect()
            : $requestsQuery->orderByDesc('user_id')->get()->map(function (VerifiedUser $verification) {
                $user = $verification->user;
                $latestDocument = $verification->documents
                    ->sortByDesc('submission_date')
                    ->first();
                $submittedAt = $latestDocument?->submission_date ?? $user?->created_at;
                $roleLabels = [
                    'station_owner' => 'مالك محطة',
                    'car_dealer' => 'وكيل سيارات',
                    'service_provider' => 'مزود خدمة',
                    'customer' => 'عميل',
                    'admin' => 'مدير النظام',
                ];

                return (object) [
                    'kind' => 'account',
                    'type' => $user?->user_type ?? 'unknown',
                    'type_label' => 'توثيق حساب · '.($roleLabels[$user?->user_type ?? ''] ?? 'غير محدد'),
                    'id' => (int) $verification->user_id,
                    'request_id' => 'account:'.$verification->user_id,
                    'title' => $user?->name ?? 'حساب غير موجود',
                    'owner_name' => $user?->name ?? 'حساب غير موجود',
                    'owner_email' => $user?->email ?? '—',
                    'owner_phone' => $user?->phone ?? '—',
                    'address' => null,
                    'documents_count' => $verification->documents->count(),
                    'submitted_at' => $submittedAt,
                    'reviewed_at' => $verification->reviewed_at,
                    'status' => $verification->request_status,
                    'rejection_reason' => $verification->rejection_reason,
                    // Service tables do not have submission timestamps. Use the
                    // corresponding record IDs for a comparable cross-table order.
                    'sort_at' => (int) $verification->user_id,
                    'url' => route('admin.verification.show', $verification->user_id),
                ];
            });

        $serviceReviewController = app(ServiceReviewController::class);
        $serviceRequests = $kind === 'account'
            ? collect()
            : $serviceReviewController->queueItems($status, $search, $kind === 'car' ? 'car' : 'all');

        if ($kind === 'account' || $kind === 'all') {
            $accountRequests = $accountRequests->when($search !== '', function ($items) use ($search) {
                $needle = mb_strtolower($search);

                return $items->filter(fn ($item) => str_contains(
                    mb_strtolower($item->owner_name.' '.$item->owner_email.' '.$item->owner_phone),
                    $needle
                ));
            });
        }

        $allServiceRequests = $serviceReviewController->queueItems('all', '');
        $items = $accountRequests
            ->concat($serviceRequests)
            ->values();
        $items = $items->sort(function ($left, $right) use ($status) {
            // Keep actionable work at the top of the unified queue. The
            // service content tables have no created_at column, so compare
            // record IDs after status priority rather than mixing IDs with
            // Unix timestamps (which hid service requests on later pages).
            $leftPending = $left->status === 'pending' ? 1 : 0;
            $rightPending = $right->status === 'pending' ? 1 : 0;

            if ($status === 'all' && $leftPending !== $rightPending) {
                return $rightPending <=> $leftPending;
            }

            return (int) $right->sort_at <=> (int) $left->sort_at;
        })->values();
        $perPage = 15;
        $page = LengthAwarePaginator::resolveCurrentPage();
        $requests = new LengthAwarePaginator(
            $items->forPage($page, $perPage)->values(),
            $items->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $stats = [
            'total' => VerifiedUser::count() + $allServiceRequests->count(),
            'pending' => VerifiedUser::where('request_status', 'pending')->count()
                + $allServiceRequests->where('status', 'pending')->count(),
            'approved' => VerifiedUser::where('request_status', 'approved')->count()
                + $allServiceRequests->where('status', 'approved')->count(),
            'rejected' => VerifiedUser::where('request_status', 'rejected')->count()
                + $allServiceRequests->where('status', 'rejected')->count(),
        ];

        return view('admin.verification.requests', compact(
            'requests',
            'stats',
            'status',
            'kind'
        ));
    }

    public function show(int $userId): View
    {
        $verification = VerifiedUser::with([
            'user',
            'documents',
            'stationOwner',
            'serviceProvider',
            'carDealer',
        ])->findOrFail($userId);

        if ($verification->user?->user_type === 'car_dealer') {
            $fileController = app(VerificationDocumentController::class);
            $verification->documents->each(function ($document) use ($fileController): void {
                $document->setAttribute(
                    'is_image_document',
                    $fileController->isImageDocument($document)
                );
                $document->setAttribute(
                    'admin_image_data_uri',
                    $fileController->imageDataUri($document)
                );
            });
        }

        // جلب بيانات الخدمات المرتبطة بالمستخدم
        $serviceData = [
            'stations'  => DB::table('stations')
                ->where('owner_id', $userId)
                ->get(),
            'facilities' => DB::table('facilities')
                ->where('user_id', $userId)
                ->get(),
            'showrooms'  => DB::table('showrooms')
                ->where('user_id', $userId)
                ->get(),
            'cars'       => DB::table('cars')
                ->where('dealer_id', $userId)
                ->leftJoin('models', 'models.model_id', '=', 'cars.model_id')
                ->select('cars.*', 'models.model_name')
                ->get(),
        ];

        return view('admin.verification.show', compact('verification', 'serviceData'));
    }

    public function updateStatus(Request $request, int $userId): RedirectResponse
    {
        $data = $request->validate([
            'request_status' => [
                'required',
                Rule::in(['pending', 'approved', 'rejected']),
            ],

            'rejection_reason' => [
                'required_if:request_status,rejected',
                'nullable',
                'string',
                'max:5000',
            ],
        ], [
            'rejection_reason.required_if' => 'يرجى كتابة سبب رفض طلب التوثيق.',
            'rejection_reason.max' => 'سبب الرفض يجب ألا يتجاوز 5000 حرف.',
        ]);

        $result = DB::transaction(function () use ($userId, $data) {
            $verification = VerifiedUser::where('user_id', $userId)
                ->lockForUpdate()
                ->firstOrFail();

            $newStatus = $data['request_status'];
            $oldStatus = $verification->request_status;

            // منع إنشاء قرار وإشعار مكرر عند عدم تغير الحالة
            if ($oldStatus === $newStatus) {
                return 'unchanged';
            }

            if ($newStatus === 'pending') {
                $verification->update([
                    'request_status' => 'pending',
                    'rejection_reason' => null,
                    'reviewed_at' => null,
                ]);

                $verification->serviceProvider?->update([
                    'service_provider_status' => 'pending',
                ]);

                return 'pending';
            }

            $reason = $newStatus === 'rejected'
                ? trim($data['rejection_reason'])
                : null;

            $verification->update([
                'request_status' => $newStatus,
                'rejection_reason' => $reason,
                'reviewed_at' => now(),
            ]);

            $verification->serviceProvider?->update([
                'service_provider_status' => $newStatus === 'approved'
                    ? 'active'
                    : 'inactive',
            ]);

            $user = $verification->user;

            if (!$user) {
                throw new \RuntimeException(
                    'تعذر العثور على صاحب طلب التوثيق.'
                );
            }

            $isApproved = $newStatus === 'approved';

            $isStationOwner = $user->user_type === 'station_owner';
            $stationName = null;
            if ($isStationOwner) {
                $stationName = DB::table('stations')->where('owner_id', $user->id)->orderBy('station_id')->value('station_name');
                $stationName = $stationName ?: $verification->stationOwner?->facility_name ?: 'محطة الشحن';
            }

            $notification = Notification::create([
                'notification_title' => $isApproved
                    ? ($isStationOwner ? 'تم اعتماد طلب محطة «' . $stationName . '»' : 'تمت الموافقة على طلب التوثيق')
                    : ($isStationOwner ? 'تم رفض طلب محطة «' . $stationName . '»' : 'تم رفض طلب التوثيق'),

                'content' => $isStationOwner
                    ? ($isApproved
                        ? 'تم اعتماد طلب صاحب المحطة للمحطة «' . $stationName . '». يمكنك متابعة إدارة محطتك.'
                        : 'تم رفض طلب صاحب المحطة للمحطة «' . $stationName . '». سبب الرفض: ' . $reason)
                    : ($isApproved
                        ? 'تهانينا! تمت الموافقة على طلب توثيق حسابك. يمكنك متابعة استخدام الخدمات المتاحة لنوع حسابك.'
                        : 'نأسف لإبلاغك بأنه تم رفض طلب التوثيق. سبب الرفض: ' . $reason),

                'notification_type' => $isStationOwner ? 'station_owner_review' : 'verification',
                'notification_time' => now(),
            ]);

            // إرسال الإشعار لصاحب الطلب فقط
            $notification->users()->sync([$user->id]);

            return 'updated';
        });

        if ($result === 'unchanged') {
            return back()->with(
                'info',
                'حالة الطلب لم تتغير، لذلك لم يتم إنشاء إشعار جديد.'
            );
        }

        if ($result === 'pending') {
            return back()->with(
                'success',
                'تمت إعادة الطلب إلى قائمة المراجعة.'
            );
        }

        if ($result === 'updated') {
            $verification = VerifiedUser::with('user')->where('user_id', $userId)->first();
            $user = $verification?->user;
            if ($user?->user_type === 'service_provider' && $user->email) {
                $approved = $data['request_status'] === 'approved';
                $subject = $approved ? 'تمت الموافقة على طلب EV Yemen' : 'تحديث طلبك في EV Yemen';
                $reason = $approved ? '' : '<p><strong>سبب الرفض:</strong> '.e((string) $data['rejection_reason']).'</p>';
                $body = $approved
                    ? '<p>تمت الموافقة على طلب مزود الخدمة. يمكنك تسجيل الدخول واستخدام التطبيق بعد تأكيد بريدك الإلكتروني.</p>'
                    : '<p>نأسف، تم رفض طلب مزود الخدمة.</p>'.$reason;
                try {
                    Mail::to($user->email)->send((new Mailable())
                        ->subject($subject)
                        ->html('<!doctype html><html lang="ar" dir="rtl"><meta charset="utf-8"><body style="font-family:Arial,sans-serif;line-height:1.8"><h2>'.e($subject).'</h2><p>مرحبًا '.e($user->name).'</p>'.$body.'<p>EV Yemen</p></body></html>'));
                } catch (\Throwable $exception) {
                    Log::error('Provider decision email could not be sent.', ['user_id' => $userId, 'exception' => $exception::class]);
                }
            } elseif ($user?->user_type === 'car_dealer' && $user->email) {
                $approved = $data['request_status'] === 'approved';
                $subject = $approved
                    ? 'تمت الموافقة على طلب وكيل السيارات - EV Yemen'
                    : 'تحديث طلب توثيق وكيل السيارات - EV Yemen';
                $reason = $approved || empty($data['rejection_reason'])
                    ? ''
                    : '<p><strong>سبب الرفض:</strong> '.e(trim((string) $data['rejection_reason'])).'</p>';
                $body = $approved
                    ? '<p>تمت الموافقة على طلب توثيق حساب وكيل السيارات. يمكنك الآن تسجيل الدخول إلى التطبيق واستخدام حسابك.</p>'
                    : '<p>نأسف لإبلاغك بأنه تم رفض طلب توثيق حساب وكيل السيارات.</p>'.$reason;

                try {
                    Mail::to($user->email)->send((new Mailable())
                        ->subject($subject)
                        ->html('<!doctype html><html lang="ar" dir="rtl"><meta charset="utf-8"><body style="font-family:Arial,sans-serif;line-height:1.8"><h2>'.e($subject).'</h2><p>مرحبًا '.e($user->name).'</p>'.$body.'<p>EV Yemen</p></body></html>'));
                } catch (\Throwable $exception) {
                    Log::error('Car dealer decision email could not be sent.', [
                        'user_id' => $userId,
                        'exception' => $exception::class,
                    ]);
                }
            }
        }

        return back()->with(
            'success',
            $data['request_status'] === 'approved'
                ? 'تمت الموافقة على طلب التوثيق وإرسال إشعار لصاحب الحساب.'
                : 'تم رفض طلب التوثيق وحفظ السبب وإرسال إشعار لصاحب الحساب.'
        );
    }
}
