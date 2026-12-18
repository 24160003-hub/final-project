<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Models\Car;
use App\Models\Notification;
use App\Models\Rating;
use App\Models\VerifiedUser;
use App\Models\Showroom;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class ActivityNotificationController extends Controller
{
    public function index(): JsonResponse
    {
        $latestVerificationId = (int) (VerifiedUser::max('user_id') ?? 0);
        $latestRatingId = (int) (Rating::query()->platform()->max('rating_id') ?? 0);
        $adminId = (int) auth()->id();
        $latestNotificationId = $this->latestAdminActivityNotificationId($adminId);

        $state = $this->stateForCurrentAdmin(
            $latestVerificationId,
            $latestRatingId,
            $latestNotificationId
        );
        $seenVerificationId = (int) $state->last_verification_id;
        $seenRatingId = (int) $state->last_rating_id;
        $seenNotificationId = (int) $state->last_notification_id;

        $verificationItems = VerifiedUser::query()
            ->with('user:id,name,created_at')
            ->where('request_status', 'pending')
            ->orderByDesc('user_id')
            ->limit(6)
            ->get()
            ->map(function (VerifiedUser $verification) use ($seenVerificationId) {
                $user = $verification->user;
                $createdAt = $user?->created_at;
                $isUnread = (int) $verification->user_id > $seenVerificationId;
                $userName = \Illuminate\Support\Str::limit(
                    trim((string) ($user?->name ?: 'المستخدم')),
                    12,
                    '…'
                );

                return [
                    'id' => 'verification-' . $verification->user_id,
                    'type' => 'verification',
                    'title' => $isUnread ? 'طلب توثيق جديد' : 'توثيق بانتظار المراجعة',
                    'message' => 'الحساب: ' . $userName,
                    'time' => $createdAt?->format('Y-m-d H:i') ?? '—',
                    'sort_at' => $createdAt?->timestamp ?? (int) $verification->user_id,
                    'url' => route('admin.verification.show', $verification->user_id),
                    'icon' => 'bi-patch-check',
                    'is_unread' => $isUnread,
                ];
            });

        $ratingItems = Rating::query()
            ->platform()
            ->with(['customer.user:id,name', 'reviewerUser:id,name,user_type'])
            ->orderByDesc('rating_id')
            ->limit(6)
            ->get()
            ->map(function (Rating $rating) use ($seenRatingId) {
                $author = $rating->reviewerUser ?? $rating->customer?->user;
                $customerName = $author?->name ?: 'مستخدم';
                $ratingDate = $rating->rating_date;
                $isUnread = (int) $rating->rating_id > $seenRatingId;
                $customerName = \Illuminate\Support\Str::limit(trim($customerName), 12, '…');

                return [
                    'id' => 'rating-' . $rating->rating_id,
                    'type' => 'rating',
                    'title' => $isUnread
                        ? 'تقييم جديد · ' . $rating->number_of_stars . '/5'
                        : 'تقييم · ' . $rating->number_of_stars . '/5',
                    'message' => 'من ' . $customerName,
                    'time' => $ratingDate?->format('Y-m-d') ?? '—',
                    'sort_at' => $ratingDate?->timestamp ?? (int) $rating->rating_id,
                    'url' => route('admin.ratings.index', ['search' => $rating->rating_id]),
                    'icon' => 'bi-star',
                    'is_unread' => $isUnread,
                ];
            });

        $branchItems = Notification::query()
            ->whereIn('notification_type', ['branch_review', 'provider_documents_resubmission', 'showroom_review'])
            ->whereHas('users', fn ($query) => $query->where('users.id', $adminId))
            ->orderByDesc('notification_time')
            ->orderByDesc('notification_id')
            ->limit(6)
            ->get()
            ->filter(function (Notification $notification): bool {
                if (! preg_match('/#([0-9]+)$/', $notification->notification_title, $matches)) {
                    return false;
                }

                return match ($notification->notification_type) {
                    'branch_review' => Facility::query()
                        ->where('facility_id', (int) $matches[1])->exists(),
                    'provider_documents_resubmission' => VerifiedUser::query()
                        ->where('user_id', (int) $matches[1])->exists(),
                    'car_review' => Car::query()
                        ->where('car_id', (int) $matches[1])
                        ->where('review_status', 'pending')->exists(),
                    'showroom_review' => Showroom::query()
                        ->where('showroom_id', (int) $matches[1])
                        ->where('review_status', 'pending')->exists(),
                    default => false,
                };
            })
            ->map(function (Notification $notification) use ($seenNotificationId): array {
                preg_match('/#([0-9]+)$/', $notification->notification_title, $matches);
                $recordId = (int) $matches[1];
                $isResubmission = $notification->notification_type === 'provider_documents_resubmission';
                $isCarReview = $notification->notification_type === 'car_review';
                $isShowroomReview = $notification->notification_type === 'showroom_review';

                return [
                    'id' => ($isResubmission ? 'provider-documents-' : ($isCarReview ? 'car-review-' : ($isShowroomReview ? 'showroom-review-' : 'branch-review-'))).$notification->notification_id,
                    'type' => $notification->notification_type,
                    'title' => $isResubmission
                        ? 'وثائق مزود خدمة بانتظار المراجعة'
                        : ($isCarReview ? 'سيارة جديدة بانتظار المراجعة' : ($isShowroomReview ? 'فرع معرض بانتظار المراجعة' : 'فرع جديد بانتظار المراجعة')),
                    'message' => $notification->content,
                    'time' => $notification->notification_time?->format('Y-m-d H:i') ?? '—',
                    'sort_at' => $notification->notification_time?->timestamp
                        ?? (int) $notification->notification_id,
                    'url' => $isResubmission
                        ? route('admin.verification.show', $recordId)
                        : route('admin.verification.services.show', [
                            'type' => $isCarReview ? 'car' : ($isShowroomReview ? 'showroom' : 'facility'),
                            'id' => $recordId,
                        ]),
                    'icon' => $isResubmission ? 'bi-file-earmark-check' : ($isCarReview ? 'bi-car-front' : ($isShowroomReview ? 'bi-shop' : 'bi-building-check')),
                    'is_unread' => (int) $notification->notification_id > $seenNotificationId,
                ];
            });

        $items = $verificationItems
            ->concat($ratingItems)
            ->concat($branchItems)
            ->sortByDesc('sort_at')
            ->take(8)
            ->values()
            ->map(function (array $item) {
                unset($item['sort_at']);

                return $item;
            });

        $unreadCount = VerifiedUser::query()
            ->where('user_id', '>', $seenVerificationId)
            ->count()
            + Rating::query()->platform()
                ->where('rating_id', '>', $seenRatingId)
                ->count()
            + Notification::query()
                ->whereIn('notification_type', ['branch_review', 'provider_documents_resubmission', 'showroom_review'])
                ->whereHas('users', fn ($query) => $query->where('users.id', $adminId))
                ->where('notification_id', '>', $seenNotificationId)
                ->count();

        return response()->json([
            'items' => $items,
            'unread_count' => $unreadCount,
        ]);
    }

    public function markRead(): JsonResponse
    {
        $adminId = (int) auth()->id();
        $verificationId = (int) (VerifiedUser::max('user_id') ?? 0);
        $ratingId = (int) (Rating::query()->platform()->max('rating_id') ?? 0);
        $notificationId = $this->latestAdminActivityNotificationId($adminId);

        DB::table('admin_activity_notification_states')->updateOrInsert(
            ['admin_id' => $adminId],
            [
                'last_verification_id' => $verificationId,
                'last_rating_id' => $ratingId,
                'last_notification_id' => $notificationId,
            ]
        );

        return response()->json(['unread_count' => 0]);
    }

    private function stateForCurrentAdmin(
        int $latestVerificationId,
        int $latestRatingId,
        int $latestNotificationId
    ): object
    {
        $adminId = (int) auth()->id();
        $state = DB::table('admin_activity_notification_states')
            ->where('admin_id', $adminId)
            ->first();

        if ($state) {
            return $state;
        }

        DB::table('admin_activity_notification_states')->insertOrIgnore([
            'admin_id' => $adminId,
            'last_verification_id' => $latestVerificationId,
            'last_rating_id' => $latestRatingId,
            'last_notification_id' => $latestNotificationId,
        ]);

        $state = DB::table('admin_activity_notification_states')
            ->where('admin_id', $adminId)
            ->first();

        if (!$state) {
            throw new \RuntimeException('Unable to initialize the admin notification state.');
        }

        return $state;
    }

    private function latestAdminActivityNotificationId(int $adminId): int
    {
        return (int) Notification::query()
                ->whereIn('notification_type', ['branch_review', 'provider_documents_resubmission', 'showroom_review'])
            ->whereHas('users', fn ($query) => $query->where('users.id', $adminId))
            ->max('notifications.notification_id');
    }
}
