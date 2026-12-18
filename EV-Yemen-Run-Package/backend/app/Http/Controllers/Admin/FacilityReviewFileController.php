<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Models\FacilityDocument;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class FacilityReviewFileController extends Controller
{
    public function image(int $facilityId): Response
    {
        $facility = Facility::query()->findOrFail($facilityId);
        if (! $facility->facility_image_path) {
            return response('تعذر تحميل صورة الفرع؛ لا توجد صورة محفوظة.', 404)
                ->header('Content-Type', 'text/plain; charset=UTF-8');
        }

        return $this->storedFileResponse($facility->facility_image_path)
            ?? response('تعذر تحميل صورة الفرع؛ الملف غير موجود أو غير مقروء.', 404)
                ->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    public function document(int $facilityId, int $documentId): Response
    {
        $document = FacilityDocument::query()
            ->where('facility_id', $facilityId)
            ->whereKey($documentId)
            ->firstOrFail();
        return $this->storedFileResponse(
            $document->document_link,
            $document->original_name
        ) ?? response('تعذر فتح مستند الفرع؛ الملف غير موجود أو غير مقروء.', 404)
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    private function storedFileResponse(
        string $storedPath,
        ?string $downloadName = null
    ): ?BinaryFileResponse {
        $path = str_replace('\\', '/', trim($storedPath));
        $urlPath = parse_url($path, PHP_URL_PATH);
        if (is_string($urlPath) && $urlPath !== '') {
            $path = $urlPath;
        }

        // Legacy rows may contain an absolute server path or a storage URL.
        if (preg_match('~(?:^|/)storage/app/(?:public|private)/(.+)$~i', $path, $matches)) {
            $path = $matches[1];
        } elseif (preg_match('~(?:^|/)storage/(.+)$~i', $path, $matches)) {
            $path = $matches[1];
        }

        $candidates = [ltrim($path, '/')];
        $prefixes = ['storage/', 'app/public/', 'app/private/', 'public/', 'private/'];
        for ($index = 0; $index < count($candidates); $index++) {
            foreach ($prefixes as $prefix) {
                if (str_starts_with($candidates[$index], $prefix)) {
                    $stripped = substr($candidates[$index], strlen($prefix));
                    if ($stripped !== '' && ! in_array($stripped, $candidates, true)) {
                        $candidates[] = $stripped;
                    }
                }
            }
        }

        foreach ($candidates as $candidate) {
            if ($candidate === '' || in_array('..', explode('/', $candidate), true)) {
                continue;
            }
            foreach (['local', 'public'] as $disk) {
                if (Storage::disk($disk)->exists($candidate)) {
                    $absolutePath = Storage::disk($disk)->path($candidate);
                    $mimeType = $this->detectStoredMimeType($absolutePath);
                    $inlineTypes = [
                        'application/pdf',
                        'image/jpeg',
                        'image/png',
                        'image/gif',
                        'image/webp',
                        'image/bmp',
                    ];
                    $disposition = in_array(strtolower($mimeType), $inlineTypes, true)
                        ? 'inline'
                        : 'attachment';
                    $name = basename(str_replace('\\', '/', $downloadName ?: $candidate));
                    $name = preg_replace('/[\\x00-\\x1F\\x7F]/u', '_', $name)
                        ?: basename($candidate);

                    $response = new BinaryFileResponse($absolutePath, 200, [
                        'Content-Type' => $mimeType,
                        'X-Content-Type-Options' => 'nosniff',
                        'Cache-Control' => 'private, no-store',
                    ]);
                    $response->setContentDisposition($disposition, $name);

                    return $response;
                }
            }
        }

        return null;
    }

    private function detectStoredMimeType(string $absolutePath): string
    {
        $image = @getimagesize($absolutePath);
        if (is_array($image) && is_string($image['mime'] ?? null)) {
            return strtolower($image['mime']);
        }

        $handle = @fopen($absolutePath, 'rb');
        if ($handle !== false) {
            $header = fread($handle, 1024);
            fclose($handle);
            if (is_string($header) && preg_match('/%PDF-\\d\\.\\d/', $header) === 1) {
                return 'application/pdf';
            }
        }

        $fileInfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeType = $fileInfo->file($absolutePath);

        return is_string($mimeType) ? strtolower($mimeType) : 'application/octet-stream';
    }
}
