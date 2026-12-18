<?php

namespace App\Http\Controllers\Api\StationOwner;

use App\Http\Controllers\Controller;
use App\Models\Charger;
use App\Models\Rating;
use App\Models\Station;
use App\Models\StationDocument;
use App\Models\StationOwner;
use App\Models\StationOwnerBranch;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class StationOwnerController extends Controller
{
    private const CHARGER_STATUSES = ['available', 'unavailable', 'occupied', 'maintenance'];

    public function dashboard(Request $request): JsonResponse
    {
        $owner = $this->owner($request);
        $stations = $owner->stations()->with('chargers')->get();
        $stationIds = $stations->pluck('station_id');
        $ratings = Rating::query()->whereIn('station_id', $stationIds);
        $ratingGroups = (clone $ratings)
            ->selectRaw('station_id, COUNT(*) as rating_count, AVG(number_of_stars) as average_rating')
            ->groupBy('station_id')
            ->get()
            ->keyBy('station_id');
        $highestRatedStation = $stations
            ->filter(fn (Station $station) => (int) ($ratingGroups[$station->station_id]->rating_count ?? 0) > 0)
            ->sortByDesc(fn (Station $station) => (float) ($ratingGroups[$station->station_id]->average_rating ?? 0))
            ->first();
        $chargerStatuses = $stations->flatMap(fn (Station $station) => $station->chargers)->countBy('charger_status');
        return response()->json(['data' => [
            'active_stations_count' => $stations->where('review_status', 'approved')->where('station_status', 'open')->count(),
            'station_counts' => [
                'total' => $stations->count(),
                'approved' => $stations->where('review_status', 'approved')->count(),
                'pending' => $stations->where('review_status', 'pending')->count(),
                'not_submitted' => $stations->where('review_status', 'not_submitted')->count(),
                'rejected' => $stations->where('review_status', 'rejected')->count(),
            ],
            'total_chargers_count' => $stations->sum(fn (Station $station) => $station->chargers->count()),
            'charger_counts' => [
                'available' => (int) ($chargerStatuses['available'] ?? 0),
                'occupied' => (int) ($chargerStatuses['occupied'] ?? 0),
                'unavailable' => (int) ($chargerStatuses['unavailable'] ?? 0),
                'maintenance' => (int) ($chargerStatuses['maintenance'] ?? 0),
            ],
            'available_chargers_count' => (int) ($chargerStatuses['available'] ?? 0),
            'total_ratings_count' => (clone $ratings)->count(),
            'average_rating' => (clone $ratings)->avg('number_of_stars') === null ? null : round((float) (clone $ratings)->avg('number_of_stars'), 2),
            'highest_rated_station' => $highestRatedStation ? [
                'station_id' => $highestRatedStation->station_id,
                'station_name' => $highestRatedStation->station_name,
                'average_rating' => round((float) $ratingGroups[$highestRatedStation->station_id]->average_rating, 2),
            ] : null,
            'stations' => $stations->map(function (Station $station) use ($ratingGroups) {
                $data = $this->stationData($station);
                $summary = $ratingGroups[$station->station_id] ?? null;
                $data['rating_count'] = (int) ($summary->rating_count ?? 0);
                $data['average_rating'] = $summary?->average_rating === null ? null : round((float) $summary->average_rating, 2);
                return $data;
            })->values(),
        ]]);
    }

    public function stations(Request $request): JsonResponse
    {
        $stations = $this->owner($request)->stations()->with('chargers')->orderByDesc('station_id')->paginate(30);
        $stations->through(fn (Station $station) => $this->stationData($station));
        return response()->json($stations);
    }

    public function branches(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->owner($request)->branches()->orderBy('branch_name')->get()]);
    }

    public function storeBranch(Request $request): JsonResponse
    {
        $owner = $this->approvedOwner($request);
        $data = $request->validate(['branch_name' => ['required', 'string', 'max:255'], 'address' => ['required', 'string', 'max:255'], 'contact_number' => ['nullable', 'string', 'max:20'], 'latitude' => ['nullable', 'numeric', 'between:-90,90'], 'longitude' => ['nullable', 'numeric', 'between:-180,180']]);
        return response()->json(['data' => $owner->branches()->create($data)], 201);
    }

    public function updateBranch(Request $request, int $branch): JsonResponse
    {
        $record = StationOwnerBranch::query()->where('owner_id', $request->user()->id)->findOrFail($branch);
        $data = $request->validate(['branch_name' => ['sometimes', 'required', 'string', 'max:255'], 'address' => ['sometimes', 'required', 'string', 'max:255'], 'contact_number' => ['sometimes', 'nullable', 'string', 'max:20'], 'latitude' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'], 'longitude' => ['sometimes', 'nullable', 'numeric', 'between:-180,180']]);
        $record->update($data);
        return response()->json(['data' => $record->fresh()]);
    }

    public function deleteBranch(Request $request, int $branch): JsonResponse
    {
        StationOwnerBranch::query()->where('owner_id', $request->user()->id)->findOrFail($branch)->delete();
        return response()->json(['message' => 'تم حذف الفرع.']);
    }

    public function storeStation(Request $request): JsonResponse
    {
        $owner = $this->approvedOwner($request);
        $rules = $this->stationRules(true);
        $rules['station_documents'] = ['sometimes', 'array', 'min:1'];
        $rules['station_documents.*'] = ['required_with:station_documents', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:10240'];
        $data = $request->validate($rules);
        $documents = $data['station_documents'] ?? [];
        unset($data['station_documents']);
        $storedPaths = [];

        try {
            $station = DB::transaction(function () use ($request, $owner, $data, $documents, &$storedPaths) {
                $image = isset($data['station_image'])
                    ? $request->file('station_image')->storePublicly("station-owners/{$owner->user_id}/stations", 'public')
                    : 'stations/default.jpg';
                if ($image !== 'stations/default.jpg') $storedPaths[] = $image;

                $station = $owner->stations()->create([
                    'station_name' => $data['station_name'],
                    'city' => $data['city'],
                    'address' => $data['address'],
                    'charger_count' => 0,
                    'station_image' => $image,
                    'latitude' => $data['latitude'],
                    'longitude' => $data['longitude'],
                    'contact_number' => $data['contact_number'],
                    'opening_time' => $data['opening_time'],
                    'closing_time' => $data['closing_time'],
                    'station_status' => $data['station_status'] ?? 'open',
                    'admin_id' => null,
                    'review_status' => $documents !== [] ? 'pending' : 'not_submitted',
                ]);

                $this->persistStationDocuments($station, $documents, $storedPaths, $owner->user_id);
                return $station->load(['chargers', 'documents']);
            });
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($storedPaths);
            throw $exception;
        }

        return response()->json([
            'message' => $station->review_status === 'pending'
                ? 'تم إنشاء المحطة وإرسالها للمراجعة.'
                : 'تم إنشاء المحطة. ارفع وثائقها ثم أرسلها للمراجعة.',
            'data' => $this->stationData($station),
        ], 201);
    }

    public function showStation(Request $request, int $station): JsonResponse
    {
        return response()->json(['data' => $this->stationData($this->ownedStation($request, $station)->load(['chargers', 'documents']))]);
    }

    public function updateStation(Request $request, int $station): JsonResponse
    {
        $record = $this->ownedStation($request, $station);
        $rules = $this->stationRules(false);
        $rules['station_documents'] = ['sometimes', 'array', 'min:1'];
        $rules['station_documents.*'] = ['required_with:station_documents', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:10240'];
        $data = $request->validate($rules);
        $documents = $data['station_documents'] ?? [];
        unset($data['station_documents']);
        abort_if(
            $documents !== [] && ! in_array($record->review_status, ['not_submitted', 'rejected'], true),
            409,
            'رفع الوثائق متاح للمحطات غير المرسلة أو المرفوضة فقط.'
        );
        if (isset($data['station_image'])) {
            $path = $request->file('station_image')->storePublicly("station-owners/{$request->user()->id}/stations", 'public');
            if ($record->station_image !== 'stations/default.jpg') Storage::disk('public')->delete($record->station_image);
            $data['station_image'] = $path;
        }
        $storedPaths = [];
        try {
            $record = DB::transaction(function () use ($record, $data, $documents, &$storedPaths, $request) {
                $record->fill($data)->save();
                if ($documents !== []) {
                    $this->persistStationDocuments($record, $documents, $storedPaths, $request->user()->id);
                }
                return $record->fresh()->load(['chargers', 'documents']);
            });
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($storedPaths);
            throw $exception;
        }
        return response()->json(['message' => 'تم تحديث بيانات المحطة.', 'data' => $this->stationData($record)]);
    }

    public function uploadStationDocuments(Request $request, int $station): JsonResponse
    {
        $record = $this->ownedStation($request, $station);
        abort_unless(
            in_array($record->review_status, ['not_submitted', 'rejected'], true),
            409,
            'رفع الوثائق متاح للمحطات غير المرسلة أو المرفوضة فقط.'
        );
        $data = $request->validate([
            'station_documents' => ['required', 'array', 'min:1'],
            'station_documents.*' => ['required', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:10240'],
        ]);
        $storedPaths = [];
        try {
            DB::transaction(function () use ($record, $data, &$storedPaths, $request) {
                $this->persistStationDocuments($record, $data['station_documents'], $storedPaths, $request->user()->id);
            });
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($storedPaths);
            throw $exception;
        }

        return response()->json([
            'message' => 'تم رفع وثائق المحطة.',
            'data' => $this->stationData($record->fresh()->load(['chargers', 'documents'])),
        ]);
    }

    public function submitStationForReview(Request $request, int $station): JsonResponse
    {
        $record = $this->ownedStation($request, $station);
        abort_unless(
            in_array($record->review_status, ['not_submitted', 'rejected'], true),
            409,
            'هذه المحطة ليست جاهزة لإعادة الإرسال للمراجعة.'
        );
        abort_if(
            ! StationDocument::query()->where('station_id', $station)->exists(),
            422,
            'ارفع وثيقة واحدة على الأقل قبل إرسال المحطة للمراجعة.'
        );

        DB::table('stations')->where('station_id', $station)->update([
            'review_status' => 'pending',
            'rejection_reason' => null,
            'reviewed_at' => null,
        ]);

        return response()->json([
            'message' => 'تم إرسال المحطة للمراجعة.',
            'data' => $this->stationData($record->fresh()->load(['chargers', 'documents'])),
        ]);
    }

    public function deleteStation(Request $request, int $station): JsonResponse
    {
        $record = $this->ownedStation($request, $station);
        if ($record->station_image !== 'stations/default.jpg') Storage::disk('public')->delete($record->station_image);
        $record->delete();
        return response()->json(['message' => 'تم حذف المحطة.']);
    }

    public function stationStatus(Request $request, int $station): JsonResponse
    {
        $record = $this->ownedStation($request, $station);
        $data = $request->validate(['station_status' => ['required', Rule::in(['open', 'closed'])]]);
        $record->update($data);
        return response()->json(['data' => $this->stationData($record->fresh()->load('chargers'))]);
    }

    public function storeCharger(Request $request, int $station): JsonResponse
    {
        $stationRecord = $this->approvedStation($request, $station);
        $data = $request->validate($this->chargerRules(true, $station));
        $charger = DB::transaction(function () use ($stationRecord, $data) {
            $stationRecord->newQuery()->whereKey($stationRecord->getKey())->lockForUpdate()->firstOrFail();
            $nextId = ((int) Charger::query()->where('station_id', $stationRecord->station_id)->max('charger_id')) + 1;
            $charger = new Charger($data);
            $charger->station_id = $stationRecord->station_id;
            $charger->charger_id = $nextId;
            $charger->charger_status = $data['charger_status'] ?? 'available';
            $charger->tariff_currency = $data['tariff_currency'] ?? 'YER';
            $charger->save();
            $stationRecord->update(['charger_count' => Charger::query()->where('station_id', $stationRecord->station_id)->count()]);
            return $charger;
        });
        return response()->json(['message' => 'تمت إضافة الشاحن.', 'data' => $charger], 201);
    }

    public function updateCharger(Request $request, int $station, int $chargerId): JsonResponse
    {
        $record = $this->ownedCharger($request, $station, $chargerId);
        $data = $request->validate($this->chargerRules(false, $station, $chargerId));
        $record->fill($data)->save();
        return response()->json(['data' => $record->fresh()]);
    }

    public function deleteCharger(Request $request, int $station, int $chargerId): JsonResponse
    {
        $record = $this->ownedCharger($request, $station, $chargerId);
        DB::transaction(function () use ($record, $station) {
            $record->delete();
            Station::query()->where('station_id', $station)->update(['charger_count' => Charger::query()->where('station_id', $station)->count()]);
        });
        return response()->json(['message' => 'تم حذف الشاحن.']);
    }

    public function chargerStatus(Request $request, int $station, int $chargerId): JsonResponse
    {
        $record = $this->ownedCharger($request, $station, $chargerId);
        $data = $request->validate(['charger_status' => ['required', Rule::in(self::CHARGER_STATUSES)]]);
        abort_if($record->charger_status === 'occupied' && $data['charger_status'] !== 'occupied', 409, 'لا يمكن تغيير حالة شاحن عليه جلسة نشطة.');
        $record->update($data);
        return response()->json(['data' => $record->fresh()]);
    }

    public function reviews(Request $request): JsonResponse
    {
        $owner = $this->owner($request);
        $data = $request->validate(['station_id' => ['sometimes', 'integer'], 'per_page' => ['sometimes', 'integer', 'between:1,100']]);
        $query = Rating::query()->whereIn('station_id', $owner->stations()->select('station_id'))
            ->with(['customer.user:id,name', 'station:station_id,station_name']);
        if (isset($data['station_id'])) $query->where('station_id', $data['station_id']);
        return response()->json($query->orderByDesc('rating_date')->paginate($data['per_page'] ?? 30));
    }

    public function replyToReview(Request $request, int $rating): JsonResponse
    {
        $data = $request->validate(['owner_reply' => ['required', 'string', 'max:5000']]);
        $record = Rating::query()->whereIn('station_id', $this->owner($request)->stations()->select('station_id'))->findOrFail($rating);
        $record->update(['owner_reply' => $data['owner_reply'], 'replied_at' => now()]);
        return response()->json(['message' => 'تم حفظ الرد.', 'data' => $record->fresh()]);
    }

    public function notifications(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $notifications = $request->user()->projectNotifications()->withPivot(['is_read', 'read_at'])
            ->orderByDesc('notification_time')
            ->orderByDesc('notifications.notification_id')
            ->paginate(30);
        $notifications->through(function ($notification) {
            $notification->setAttribute('is_read', (bool) $notification->pivot->is_read);
            $notification->setAttribute('read_at', $notification->pivot->read_at);
            unset($notification->pivot);
            return $notification;
        });
        $payload = $notifications->toArray();
        $payload['unread_count'] = DB::table('user_notifications')
            ->where('user_id', $userId)
            ->where('is_read', false)
            ->count();
        return response()->json($payload);
    }

    public function markNotificationRead(Request $request, int $notification): JsonResponse
    {
        $pivot = DB::table('user_notifications')->where('user_id', $request->user()->id)->where('notification_id', $notification)->first();
        abort_unless($pivot, 404, 'الإشعار غير موجود في حسابك.');
        $userId = $request->user()->id;
        DB::table('user_notifications')->where('user_id', $userId)->where('notification_id', $notification)->update(['is_read' => true, 'read_at' => now()]);
        $unreadCount = DB::table('user_notifications')->where('user_id', $userId)->where('is_read', false)->count();
        return response()->json(['message' => 'تم تعليم الإشعار كمقروء.', 'unread_count' => $unreadCount]);
    }

    public function markAllNotificationsRead(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $count = DB::table('user_notifications')->where('user_id', $userId)->where('is_read', false)->update(['is_read' => true, 'read_at' => now()]);
        $unreadCount = DB::table('user_notifications')->where('user_id', $userId)->where('is_read', false)->count();
        return response()->json(['message' => 'تم تعليم الإشعارات كمقروءة.', 'updated_count' => $count, 'unread_count' => $unreadCount]);
    }

    public function profile(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->profileData($request->user()->load(['stationOwner', 'verifiedUser.documents']))]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['sometimes', 'required', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($user->id)],
            'facility_name' => ['sometimes', 'required', 'string', 'max:255'], 'facility_type' => ['sometimes', 'nullable', 'string', 'max:120'],
            'city' => ['sometimes', 'required', 'string', 'max:120'], 'address' => ['sometimes', 'required', 'string', 'max:255'],
            'commercial_register' => ['sometimes', 'nullable', 'string', 'max:120'],
            'latitude' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'], 'longitude' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
            'facility_image' => ['sometimes', 'nullable', 'image', 'max:5120'],
        ]);
        $user->fill(array_intersect_key($data, array_flip(['name', 'email', 'phone'])))->save();
        $owner = $this->owner($request);
        if (isset($data['facility_image'])) {
            $path = $request->file('facility_image')->storePublicly("station-owners/{$user->id}/facility", 'public');
            if ($owner->facility_image) Storage::disk('public')->delete($owner->facility_image);
            $data['facility_image'] = $path;
        }
        $owner->fill(array_intersect_key($data, array_flip(['facility_name', 'facility_type', 'city', 'address', 'commercial_register', 'latitude', 'longitude', 'facility_image'])))->save();
        return response()->json(['message' => 'تم تحديث الملف الشخصي.', 'data' => $this->profileData($user->fresh()->load(['stationOwner', 'verifiedUser.documents']))]);
    }

    public function notificationPreferences(Request $request): JsonResponse
    {
        $owner = $this->owner($request);
        $data = $request->validate(['reviews' => ['sometimes', 'required', 'boolean'], 'station' => ['sometimes', 'required', 'boolean'], 'account' => ['sometimes', 'required', 'boolean'], 'language' => ['sometimes', 'required', Rule::in(['العربية', 'English'])]]);
        $owner->update(['notification_preferences' => array_merge($owner->notification_preferences ?? ['reviews' => true, 'station' => true, 'account' => true], $data)]);
        return response()->json(['data' => $owner->fresh()->notification_preferences]);
    }

    private function owner(Request $request): StationOwner
    {
        return StationOwner::query()->where('user_id', $request->user()->id)->firstOrFail();
    }

    private function approvedOwner(Request $request): StationOwner
    {
        $owner = $this->owner($request);
        abort_unless($request->user()->verifiedUser?->request_status === 'approved', 403, 'يجب اعتماد طلب الحساب قبل إدارة المحطات.');
        return $owner;
    }

    private function ownedStation(Request $request, int $station): Station
    {
        return Station::query()->where('owner_id', $request->user()->id)->findOrFail($station);
    }

    private function approvedStation(Request $request, int $station): Station
    {
        $this->approvedOwner($request);
        return $this->ownedStation($request, $station);
    }

    private function ownedCharger(Request $request, int $station, int $charger): Charger
    {
        $this->ownedStation($request, $station);
        return Charger::query()->where('station_id', $station)->where('charger_id', $charger)->firstOrFail();
    }

    private function stationRules(bool $required): array
    {
        $r = $required ? 'required' : 'sometimes';
        return [
            'station_name' => [$r, 'string', 'max:255'], 'city' => [$r, 'string', 'max:120'],
            'address' => [$r, 'string', 'max:255'],
            'contact_number' => [$r, 'string', 'max:20'], 'latitude' => [$r, 'numeric', 'between:-90,90'],
            'longitude' => [$r, 'numeric', 'between:-180,180'], 'opening_time' => [$r, 'date_format:H:i'],
            'closing_time' => [$r, 'date_format:H:i'], 'station_status' => ['sometimes', Rule::in(['open', 'closed'])],
            'station_image' => ['sometimes', 'nullable', 'image', 'max:5120'],
        ];
    }

    private function chargerRules(bool $required, int $station, ?int $ignoreId = null): array
    {
        $r = $required ? 'required' : 'sometimes';
        return [
            'charger_code' => ['nullable', 'string', 'max:80', Rule::unique('chargers', 'charger_code')->where('station_id', $station)->ignore($ignoreId, 'charger_id')],
            'charger_type' => [$r, 'string', 'max:100'], 'charger_capacity' => [$r, 'numeric', 'gt:0', 'max:999999'],
            'price_per_kwh' => [$r, 'numeric', 'min:0', 'max:99999999.99'],
            'tariff_currency' => ['sometimes', Rule::in(['USD', 'SAR', 'YER'])],
            'charger_status' => ['sometimes', Rule::in(self::CHARGER_STATUSES)],
        ];
    }

    private function stationData(Station $station): array
    {
        $station->loadMissing(['chargers', 'documents']);
        $station->setAttribute('station_image_url', $this->stationImageUrl($station->station_image));
        $station->chargers->each(function (Charger $charger): void {
            $charger->setAttribute('price_per_kwh', (float) $charger->price_per_kwh);
            $charger->setAttribute('tariff_currency', $charger->tariff_currency ?: 'YER');
        });
        return $station->toArray();
    }

    private function stationImageUrl(?string $path): ?string
    {
        if (! $path || $path === 'stations/default.jpg') {
            return null;
        }

        $url = Storage::disk('public')->url($path);
        if (config('filesystems.disks.public.driver') === 'local') {
            $urlPath = parse_url($url, PHP_URL_PATH);
            if (is_string($urlPath) && $urlPath !== '') {
                return request()->getSchemeAndHttpHost().$urlPath;
            }
        }

        return $url;
    }

    private function persistStationDocuments(Station $station, array $documents, array &$storedPaths, int $userId): void
    {
        foreach ($documents as $type => $file) {
            $path = $file->storePublicly("station-owners/{$userId}/stations/{$station->station_id}/documents", 'public');
            $storedPaths[] = $path;
            StationDocument::query()->create([
                'station_id' => $station->station_id,
                'document_type' => (string) $type,
                'document_name' => $file->getClientOriginalName(),
                'document_link' => $path,
                'review_status' => 'pending',
                'submission_date' => now()->toDateString(),
            ]);
        }
    }

    private function profileData(User $user): array
    {
        $owner = $user->stationOwner;
        return [
            'user' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'phone' => $user->phone],
            'facility' => $owner,
            'facility_image_url' => $owner?->facility_image ? Storage::disk('public')->url($owner->facility_image) : null,
            'application_status' => $user->verifiedUser?->request_status,
            'rejection_reason' => $user->verifiedUser?->rejection_reason,
            'documents' => $user->verifiedUser?->documents->map(fn ($doc) => [
                'document_id' => $doc->document_id, 'document_type' => $doc->document_type,
                'name' => basename($doc->document_link), 'url' => Storage::disk('public')->url($doc->document_link),
            ])->values() ?? [],
        ];
    }

}
