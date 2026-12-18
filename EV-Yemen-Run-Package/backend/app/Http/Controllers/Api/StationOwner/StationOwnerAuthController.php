<?php

namespace App\Http\Controllers\Api\StationOwner;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\StationOwner;
use App\Models\Station;
use App\Models\User;
use App\Models\VerifiedUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\Mail\Mailable;
use Throwable;

class StationOwnerAuthController extends Controller
{
    private const DOCUMENT_TYPES = ['identity', 'commercial_register', 'activity_license', 'premises_proof'];

    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:20', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'facility_name' => ['required', 'string', 'max:255'],
            'facility_type' => ['required', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:120'],
            'address' => ['required', 'string', 'max:255'],
            'commercial_register' => ['required', 'string', 'max:120'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'opening_time' => ['required', 'date_format:H:i'],
            'closing_time' => ['required', 'date_format:H:i'],
            'facility_image' => ['required', 'image', 'max:5120'],
            'documents.identity' => ['required', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:5120'],
            'documents.commercial_register' => ['required', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:5120'],
            'documents.activity_license' => ['required', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:5120'],
            'documents.premises_proof' => ['required', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:5120'],
        ]);

        $facilityImage = $request->file('facility_image')->storePublicly('station-owners/facilities', 'public');
        $stationImage = $request->file('facility_image')->storePublicly('station-owners/stations', 'public');
        $documents = [];
        foreach (self::DOCUMENT_TYPES as $type) {
            $documents[$type] = $request->file("documents.$type")->storePublicly('station-owners/documents', 'public');
        }

        try {
            $created = DB::transaction(function () use ($data, $facilityImage, $stationImage, $documents) {
                $user = new User();
                $user->name = $data['name'];
                $user->email = strtolower(trim($data['email']));
                $user->phone = $data['phone'];
                $user->password = $data['password'];
                $user->user_type = 'station_owner';
                if (Schema::hasColumn('users', 'status')) {
                    $user->status = 'active';
                }
                $user->save();

                VerifiedUser::create(['user_id' => $user->id, 'request_status' => 'pending']);
                StationOwner::create([
                    'user_id' => $user->id,
                    'facility_name' => $data['facility_name'],
                    'facility_type' => $data['facility_type'],
                    'city' => $data['city'],
                    'address' => $data['address'],
                    'commercial_register' => $data['commercial_register'],
                    'latitude' => $data['latitude'],
                    'longitude' => $data['longitude'],
                    'facility_image' => $facilityImage,
                ]);

                $station = Station::create([
                    'station_name' => $data['facility_name'],
                    'city' => $data['city'],
                    'address' => $data['address'],
                    'charger_count' => 0,
                    'station_image' => $stationImage,
                    'latitude' => $data['latitude'],
                    'longitude' => $data['longitude'],
                    'contact_number' => $data['phone'],
                    'opening_time' => $data['opening_time'],
                    'closing_time' => $data['closing_time'],
                    'station_status' => 'open',
                    'owner_id' => $user->id,
                    'admin_id' => null,
                    'review_status' => count($documents) > 0 ? 'pending' : 'not_submitted',
                ]);

                foreach ($documents as $type => $path) {
                    Document::create([
                        'document_type' => $type,
                        'document_link' => $path,
                        'submission_date' => now()->toDateString(),
                        'user_id' => $user->id,
                    ]);
                    \App\Models\StationDocument::create([
                        'station_id' => $station->station_id,
                        'document_type' => $type,
                        'document_name' => basename($path),
                        'document_link' => $path,
                        'review_status' => 'pending',
                        'submission_date' => now()->toDateString(),
                    ]);
                }

                return ['user' => $user, 'station' => $station];
            });
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete([$facilityImage, $stationImage, ...array_values($documents)]);
            throw $exception;
        }

        $user = $created['user'];
        $station = $created['station'];
        $verificationEmailSent = $this->sendVerificationLink($user);

        return response()->json([
            'message' => $verificationEmailSent
                ? 'تم إرسال طلب التسجيل ورابط تأكيد البريد. أكد بريدك ثم سجّل الدخول.'
                : 'تم حفظ طلب التسجيل، لكن تعذر إرسال رابط تأكيد البريد. اطلب إرساله مجددًا.',
            'data' => [
                'user' => $this->userData($user),
                'email_verified' => false,
                'verification_email_sent' => $verificationEmailSent,
                'station_owner' => $user->stationOwner,
                'station' => $this->stationData($station),
                'application_status' => $this->applicationData($user),
            ],
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate(['identifier' => ['required', 'string', 'max:255'], 'password' => ['required', 'string']]);
        $identifier = trim($data['identifier']);
        // Registration stores emails in lowercase. Normalize the login value too
        // so authentication does not depend on the MySQL column collation.
        $emailIdentifier = strtolower($identifier);
        $user = User::query()->where('user_type', 'station_owner')
            ->where(fn ($query) => $query->whereRaw('LOWER(email) = ?', [$emailIdentifier])->orWhere('phone', $identifier))
            ->with(['stationOwner', 'verifiedUser.documents'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'بيانات الدخول غير صحيحة.', 'code' => 'invalid_credentials'], 401);
        }
        // Previously approved station owners may predate email verification.
        // The admin's document review is required before this exception applies;
        // password and station-owner role checks above still apply unchanged.
        if (! $user->email_verified_at && $user->verifiedUser?->request_status !== 'approved') {
            return response()->json([
                'message' => 'أكد بريدك الإلكتروني من رابط التأكيد قبل تسجيل الدخول.',
                'code' => 'email_not_verified',
            ], 403);
        }
        if ($user->isSuspended()) {
            return response()->json(['message' => 'الحساب غير نشط.', 'code' => 'account_inactive'], 403);
        }

        return response()->json(['message' => 'تم تسجيل الدخول بنجاح.', 'data' => [
            'token' => $user->createToken('station-owner-api')->plainTextToken,
            'token_type' => 'Bearer', 'user' => $this->userData($user),
            'station_owner' => $user->stationOwner,
            'station' => $this->stationData($user->stationOwner?->stations()->with(['chargers', 'documents'])->first()),
            'application_status' => $this->applicationData($user),
        ]]);
    }

    public function verifyEmail(Request $request, int $id, string $hash)
    {
        abort_unless($request->hasValidSignature(), 403, 'رابط التأكيد غير صالح أو منتهي الصلاحية.');
        $user = User::query()->whereKey($id)->where('user_type', 'station_owner')->firstOrFail();
        abort_unless(hash_equals(sha1($user->email), $hash), 403, 'البريد تغيّر؛ اطلب رابطًا جديدًا.');
        abort_if($user->email_verified_at, 410, 'تم استخدام رابط التأكيد مسبقًا.');
        $user->forceFill(['email_verified_at' => now()])->save();

        return response('<!doctype html><html lang="ar" dir="rtl"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>تأكيد البريد</title><h1>تم تأكيد البريد الإلكتروني</h1><p>يمكنك الآن تسجيل الدخول. يبقى طلب المحطة قيد مراجعة الإدارة.</p></html>')
            ->header('Content-Type', 'text/html; charset=UTF-8');
    }

    public function resendVerification(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $user = User::query()->where('email', strtolower(trim($data['email'])))->where('user_type', 'station_owner')->first();
        $sent = $user && ! $user->email_verified_at ? $this->sendVerificationLink($user) : false;

        return response()->json([
            'message' => $sent
                ? 'أُعيد إرسال رابط تأكيد البريد.'
                : 'إذا كان البريد مرتبطًا بطلب مالك محطة غير مؤكد، فسيُرسل إليه رابط التأكيد.',
        ], 202);
    }

    private function sendVerificationLink(User $user): bool
    {
        $url = URL::temporarySignedRoute('station-owner.email.verify', now()->addMinutes(60), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);

        try {
            Mail::to($user->email)->send((new Mailable())
                ->subject('تأكيد البريد الإلكتروني - EV Yemen')
                ->html('<!doctype html><html lang="ar" dir="rtl"><meta charset="utf-8"><body style="font-family:Arial,sans-serif;line-height:1.8"><h2>تأكيد البريد الإلكتروني</h2><p>مرحبًا '.e($user->name).'</p><p>اضغط الرابط التالي لتأكيد بريدك. تنتهي صلاحيته خلال 60 دقيقة:</p><p><a href="'.e($url).'">تأكيد البريد الإلكتروني</a></p></body></html>'));

            return true;
        } catch (Throwable $exception) {
            Log::warning('Station owner verification email delivery failed.', [
                'user_id' => $user->id,
                'mailer' => config('mail.default'),
                'exception' => $exception::class,
            ]);

            return false;
        }
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();
        return response()->json(['message' => 'تم تسجيل الخروج.']);
    }

    public function status(Request $request): JsonResponse
    {
        $user = $request->user()->load(['stationOwner', 'verifiedUser.documents']);
        return response()->json(['data' => $this->applicationData($user)]);
    }

    public function uploadDocuments(Request $request): JsonResponse
    {
        $data = $request->validate([
            'documents' => ['required', 'array', 'min:1'],
            'documents.*' => ['required', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:5120'],
        ]);
        $user = $request->user()->load('verifiedUser');
        abort_unless($user->verifiedUser?->request_status === 'rejected', 409, 'إعادة رفع الوثائق متاحة للطلبات المرفوضة فقط.');

        foreach ($data['documents'] as $type => $file) {
            abort_unless(in_array($type, self::DOCUMENT_TYPES, true), 422, 'نوع الوثيقة غير معروف.');
            $path = $file->storePublicly("station-owners/{$user->id}/documents", 'public');
            $old = Document::query()->where('user_id', $user->id)->where('document_type', $type)->first();
            if ($old) Storage::disk('public')->delete($old->document_link);
            Document::updateOrCreate(['user_id' => $user->id, 'document_type' => $type], [
                'document_link' => $path, 'submission_date' => now()->toDateString(),
            ]);
        }

        $user->verifiedUser->update(['request_status' => 'pending', 'rejection_reason' => null, 'reviewed_at' => null]);
        return response()->json(['message' => 'تم رفع الوثائق وإعادة الطلب للمراجعة.', 'data' => $this->applicationData($user->fresh()->load(['stationOwner', 'verifiedUser.documents']))]);
    }

    private function userData(User $user): array
    {
        return ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'phone' => $user->phone, 'facility' => $user->stationOwner];
    }

    private function applicationData(User $user): array
    {
        $verified = $user->verifiedUser;
        $owner = $user->stationOwner;
        return [
            'status' => $verified?->request_status ?? 'pending',
            'rejection_reason' => $verified?->rejection_reason,
            'reviewed_at' => $verified?->reviewed_at,
            'application_reference' => sprintf('EV-%s-%04d', now()->format('Y'), $user->id % 10000),
            'facility' => $owner,
            'facility_image_url' => $owner?->facility_image ? Storage::disk('public')->url($owner->facility_image) : null,
            'documents' => $verified?->documents->map(fn (Document $document) => [
                'document_id' => $document->document_id, 'document_type' => $document->document_type,
                'name' => basename($document->document_link), 'url' => Storage::disk('public')->url($document->document_link),
                'submission_date' => $document->submission_date,
            ])->values() ?? [],
        ];
    }

    private function stationData(?Station $station): ?array
    {
        if (! $station) return null;
        $station->loadMissing(['chargers', 'documents']);
        $station->setAttribute(
            'station_image_url',
            $station->station_image && $station->station_image !== 'stations/default.jpg'
                ? Storage::disk('public')->url($station->station_image)
                : null
        );
        return $station->toArray();
    }
}
