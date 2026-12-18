<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class ServiceReviewController extends Controller
{
    private array $types = [
        'station' => [
            'table' => 'stations',
            'primary' => 'station_id',
            'owner' => 'owner_id',
            'title' => 'station_name',
            'address' => 'address',
            'label' => 'محطة شحن',
        ],
        'facility' => [
            'table' => 'facilities',
            'primary' => 'facility_id',
            'owner' => 'user_id',
            'title' => 'facility_name',
            'address' => 'facility_address',
            'label' => 'مرفق خدمات',
        ],
        'showroom' => [
            'table' => 'showrooms',
            'primary' => 'showroom_id',
            'owner' => 'user_id',
            'title' => 'showroom_name',
            'address' => 'showroom_address',
            'label' => 'معرض سيارات',
        ],
    ];

    public function index(Request $request)
    {
        $status = $request->query('status', 'pending');
        $type = $request->query('type', 'all');
        $search = trim($request->query('search', ''));

        $allowedStatuses = ['all', 'pending', 'approved', 'rejected'];

        if (!in_array($status, $allowedStatuses, true)) {
            $status = 'pending';
        }

        if ($type !== 'all' && !array_key_exists($type, $this->types)) {
            $type = 'all';
        }

        $items = $this->buildReviewItems($status, $type, $search)
            ->sortByDesc('id')
            ->values();

        $perPage = 15;
        $page = LengthAwarePaginator::resolveCurrentPage();

        $records = new LengthAwarePaginator(
            $items->forPage($page, $perPage)->values(),
            $items->count(),
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        $counts = [];

        foreach (['pending', 'approved', 'rejected'] as $state) {
            $counts[$state] = 0;

            foreach ($this->types as $definition) {
                $counts[$state] += DB::table($definition['table'])
                    ->where('review_status', $state)
                    ->count();
            }
        }

        return view('admin.service-reviews.index', compact(
            'records',
            'status',
            'type',
            'search',
            'counts'
        ));
    }

    public function queueItems(string $status, string $search, string $type = 'all'): \Illuminate\Support\Collection
    {
        return $this->buildReviewItems($status, $type, $search)
            ->map(function (object $item): object {
                $item->kind = 'service';
                $item->request_id = $item->type.':'.$item->id;
                $item->documents_count = $item->type === 'facility'
                    ? DB::table('facility_documents')
                        ->where('facility_id', $item->id)
                        ->count()
                    : ($item->type === 'car'
                        ? DB::table('car_images')->where('car_id', $item->id)->count()
                        : 0);
                $item->reviewed_at = $item->reviewed_at
                    ? Carbon::parse($item->reviewed_at)
                    : null;
                $item->submitted_at = $item->type === 'car' && $item->submitted_at
                    ? Carbon::parse($item->submitted_at)
                    : null;
                $item->sort_at = (int) $item->id;
                $item->url = route('admin.verification.services.show', [
                    'type' => $item->type,
                    'id' => $item->id,
                ]);

                return $item;
            });
    }

    private function buildReviewItems(string $status, string $type, string $search): \Illuminate\Support\Collection
    {
        $items = collect();

        foreach ($this->types as $key => $definition) {
            if ($type !== 'all' && $type !== $key) {
                continue;
            }

            $table = $definition['table'];
            $primary = $definition['primary'];
            $owner = $definition['owner'];

            $query = DB::table($table)
                ->join('users', 'users.id', '=', $table.'.'.$owner)
                ->select(
                    $table.'.'.$primary.' as record_id',
                    $table.'.review_status',
                    $table.'.rejection_reason',
                    $table.'.reviewed_at',
                    'users.name as owner_name',
                    'users.email as owner_email',
                    'users.phone as owner_phone'
                );

            if ($key === 'car') {
                $query->leftJoin('models', 'models.model_id', '=', 'cars.model_id')
                    ->leftJoin('manufacturers', 'manufacturers.manufacturer_id', '=', 'models.manufacturer_id')
                    ->addSelect(
                        'cars.model_id',
                        'cars.price',
                        'cars.car_status',
                        'cars.description',
                        'cars.submitted_at',
                        'models.model_name',
                        'models.manufacturing_year',
                        'manufacturers.manufacturer_name'
                    );
            } else {
                $query->addSelect(
                    $table.'.'.$definition['title'].' as record_title',
                    $table.'.'.$definition['address'].' as record_address'
                );
            }

            if ($status !== 'all') {
                $query->where($table.'.review_status', $status);
            }

            if ($search !== '') {
                $query->where(function ($q) use ($table, $definition, $key, $search) {
                    $q->where('users.name', 'like', "%{$search}%")
                        ->orWhere('users.email', 'like', "%{$search}%")
                        ->orWhere('users.phone', 'like', "%{$search}%");

                    if ($key === 'car') {
                        $q->orWhere('cars.description', 'like', "%{$search}%")
                            ->orWhere('models.model_name', 'like', "%{$search}%")
                            ->orWhere('manufacturers.manufacturer_name', 'like', "%{$search}%");
                    } else {
                        $q->orWhere($table.'.'.$definition['title'], 'like', "%{$search}%")
                            ->orWhere($table.'.'.$definition['address'], 'like', "%{$search}%");
                    }
                });
            }

            foreach ($query->get() as $record) {
                $items->push((object) [
                    'kind' => 'service',
                    'type' => $key,
                    'type_label' => $definition['label'],
                    'id' => $record->record_id,
                    'request_id' => $key.':'.$record->record_id,
                    'title' => $key === 'car'
                        ? (trim(($record->manufacturer_name ?? '').' '.($record->model_name ?? '').' '.($record->manufacturing_year ?? '')) ?: 'سيارة رقم '.$record->record_id)
                        : $record->record_title,
                    'address' => $record->record_address ?? null,
                    'owner_name' => $record->owner_name,
                    'owner_email' => $record->owner_email,
                    'owner_phone' => $record->owner_phone,
                    'status' => $record->review_status,
                    'submitted_at' => $key === 'car' ? ($record->submitted_at ?? null) : null,
                    'rejection_reason' => $record->rejection_reason,
                    'reviewed_at' => $record->reviewed_at,
                ]);
            }
        }

        return $items;
    }

    public function show(Request $request, string $type, int $id)
    {
        abort_unless(isset($this->types[$type]), 404);

        $definition = $this->types[$type];

        $record = DB::table($definition['table'])
            ->where($definition['primary'], $id)
            ->first();

        abort_unless($record, 404);

        $ownerId = $record->{$definition['owner']};

        $owner = DB::table('users')
            ->where('id', $ownerId)
            ->first(['id', 'name', 'email', 'phone', 'user_type']);

        if ($type === 'car') {
            $modelDetails = DB::table('models')
                ->leftJoin('manufacturers', 'manufacturers.manufacturer_id', '=', 'models.manufacturer_id')
                ->where('models.model_id', $record->model_id)
                ->first([
                    'models.model_name', 'models.manufacturing_year', 'models.battery_capacity',
                    'models.range_km', 'models.charger_type', 'manufacturers.manufacturer_name',
                ]);
            $record->model_name = $modelDetails?->model_name;
            $record->manufacturer_name = $modelDetails?->manufacturer_name;
            $record->manufacturing_year = $modelDetails?->manufacturing_year;
            $record->battery_capacity = $modelDetails?->battery_capacity;
            $record->range_km = $modelDetails?->range_km;
            $record->charger_type = $modelDetails?->charger_type;
            $record->images = DB::table('car_images')->where('car_id', $id)->orderBy('sort_order')->get();
            foreach ($record->images as $image) {
                // Keep protected images on the same origin as the admin panel.
                $image->admin_url = route('admin.service-reviews.cars.images.show', [
                    'carId' => $id,
                    'imageId' => $image->car_image_id,
                ], false);
                $image->admin_image_data_uri = $this->storedImageDataUri($image->image_path);
            }
        }

        $record->submitted_at = $type === 'car' ? ($record->submitted_at ?? null) : null;

        $facilityDocuments = $type === 'facility'
            ? DB::table('facility_documents')
                ->where('facility_id', $id)
                ->orderBy('facility_document_id')
                ->get()
            : collect();

        $stationDocuments = $type === 'station'
            ? DB::table('station_documents')->where('station_id', $id)->orderBy('station_document_id')->get()
            : collect();

        foreach ($facilityDocuments as $document) {
            $document->admin_image_data_uri = $this->facilityDocumentImageDataUri($document);
        }

        return view('admin.service-reviews.show', [
            'record' => $record,
            'owner' => $owner,
            'type' => $type,
            'typeLabel' => $definition['label'],
            'recordId' => $id,
            'facilityDocuments' => $facilityDocuments,
            'stationDocuments' => $stationDocuments,
            'unified' => $request->routeIs('admin.verification.services.show'),
        ]);
    }

    public function carImage(int $carId, int $imageId): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $image = DB::table('car_images')
            ->join('cars', 'cars.car_id', '=', 'car_images.car_id')
            ->where('cars.car_id', $carId)
            ->where('car_images.car_image_id', $imageId)
            ->first(['car_images.image_path']);
        abort_unless($image, 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($image->image_path), 404);
        $absolutePath = $disk->path($image->image_path);
        $details = @getimagesize($absolutePath);
        $mime = is_array($details) ? ($details['mime'] ?? null) : null;
        abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true), 404);

        return response()->file($absolutePath, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="'.basename($image->image_path).'"',
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function facilityDocumentImageDataUri(object $document): ?string
    {
        $extension = strtolower(pathinfo((string) $document->original_name, PATHINFO_EXTENSION));
        if (! in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return null;
        }

        $path = ltrim(str_replace('\\', '/', (string) $document->document_link), '/');
        foreach (['storage/app/private/', 'app/private/', 'private/'] as $prefix) {
            if (str_starts_with($path, $prefix)) {
                $path = substr($path, strlen($prefix));
                break;
            }
        }

        if ($path === '' || in_array('..', explode('/', $path), true)) {
            return null;
        }

        $disk = Storage::disk('local');
        if (! $disk->exists($path)) {
            return null;
        }

        $contents = $disk->get($path);
        $image = @getimagesizefromstring($contents);
        $mime = is_array($image) ? strtolower((string) ($image['mime'] ?? '')) : '';
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode($contents);
    }

    private function storedImageDataUri(string $path): ?string
    {
        $path = str_replace('\\', '/', $path);
        if ($path === '' || str_starts_with($path, '/') || in_array('..', explode('/', $path), true)) {
            return null;
        }

        $disk = Storage::disk('local');
        if (! $disk->exists($path)) {
            return null;
        }

        $contents = $disk->get($path);
        $image = @getimagesizefromstring($contents);
        $mime = is_array($image) ? strtolower((string) ($image['mime'] ?? '')) : '';
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode($contents);
    }

    public function updateStatus(Request $request, string $type, int $id)
    {
        abort_unless(isset($this->types[$type]), 404);

        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in(['approved', 'rejected']),
            ],
            'rejection_reason' => [
                Rule::requiredIf($request->input('status') === 'rejected'),
                'nullable',
                'string',
                'max:2000',
            ],
        ], [
            'status.required' => 'يجب تحديد القرار.',
            'status.in' => 'القرار المحدد غير صحيح.',
            'rejection_reason.required' => 'يرجى كتابة سبب الرفض.',
            'rejection_reason.max' => 'سبب الرفض طويل جدًا.',
        ]);

        $definition = $this->types[$type];

        $changed = DB::transaction(function () use ($definition, $id, $validated, $type) {
            $record = DB::table($definition['table'])
                ->where($definition['primary'], $id)
                ->lockForUpdate()
                ->first();

            abort_unless($record, 404);

            if ($record->review_status === $validated['status']) {
                return false;
            }

            if ($type === 'station') {
                abort_unless($record->review_status === 'pending', 409, 'لا يمكن مراجعة محطة غير مرسلة أو سبق اتخاذ قرار بشأنها.');
                abort_if(! DB::table('station_documents')->where('station_id', $id)->exists(), 422, 'لا يمكن اعتماد محطة دون وثائق مرفقة.');
            }

            $ownerId = $record->{$definition['owner']};

            $reason = $validated['status'] === 'rejected'
                ? $validated['rejection_reason']
                : null;

            DB::table($definition['table'])
                ->where($definition['primary'], $id)
                ->update([
                    'review_status' => $validated['status'],
                    'rejection_reason' => $reason,
                    'reviewed_at' => now(),
                ]);

            if ($type === 'station') {
                DB::table('station_documents')->where('station_id', $id)->update([
                    'review_status' => $validated['status'],
                ]);
            }

            $isApproved = $validated['status'] === 'approved';
            $isFacility = $type === 'facility';
            $isStation = $type === 'station';
            $title = $isStation
                ? ($isApproved ? 'تم اعتماد محطة «'.$record->station_name.'»' : 'تم رفض محطة «'.$record->station_name.'»')
                : ($isFacility
                ? ($isApproved ? 'تم اعتماد الفرع' : 'تم رفض الفرع')
                : ($isApproved ? 'تمت الموافقة على بياناتك' : 'تم رفض بياناتك'));
            $content = $isStation
                ? ($isApproved
                    ? 'تمت الموافقة على محطة «'.$record->station_name.'» وأصبحت معتمدة للظهور للعملاء.'
                    : 'تم رفض محطة «'.$record->station_name.'». سبب الرفض: '.$reason)
                : ($isFacility
                ? ($isApproved
                    ? 'تمت الموافقة على الفرع «'.$record->{$definition['title']}.'» (رقم الفرع '.$id.').'
                    : 'تم رفض الفرع «'.$record->{$definition['title']}.'» (رقم الفرع '.$id.'). سبب الرفض: '.$reason)
                : ($isApproved
                    ? 'تمت الموافقة على '.$definition['label'].' التي قدمتها.'
                    : 'تم رفض '.$definition['label'].' التي قدمتها. سبب الرفض: '.$reason));

            $notification = Notification::create([
                'notification_title' => $title,
                'content' => $content,
                'notification_type' => $isStation ? 'station_review' : ($isFacility ? 'facility_review_result' : 'service_review'),
                'notification_time' => now(),
            ]);

            $notification->users()->sync([$ownerId]);

            return true;
        });

        if (! $changed) {
            return back()->with('info', 'حالة الطلب لم تتغير، ولم يتم تكرار الإشعار.');
        }

        return redirect()
            ->route($request->routeIs('admin.verification.services.status')
                ? 'admin.verification.services.show'
                : 'admin.service-reviews.show', [
                'type' => $type,
                'id' => $id,
            ])
            ->with('success', 'تم حفظ قرار المراجعة وإرسال الإشعار لصاحب البيانات.');
    }
}
