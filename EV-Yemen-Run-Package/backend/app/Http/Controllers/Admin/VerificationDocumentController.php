<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Document;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class VerificationDocumentController extends Controller
{
    public function isImageDocument(Document $document): bool
    {
        $resolved = $this->resolveStoredFile($document->document_link);
        if ($resolved === null) {
            return false;
        }

        [$disk, $path] = $resolved;

        return str_starts_with(
            $this->detectMimeType(Storage::disk($disk)->path($path)),
            'image/'
        );
    }

    /**
     * Build the same authenticated inline preview used by facility reviews.
     * The review page itself is protected by the admin middleware, so the
     * private image bytes never need a public storage URL.
     */
    public function imageDataUri(Document $document): ?string
    {
        $resolved = $this->resolveStoredFile($document->document_link);
        if ($resolved === null) {
            return null;
        }

        [$disk, $path] = $resolved;
        $contents = Storage::disk($disk)->get($path);
        $image = @getimagesizefromstring($contents);
        $mimeType = is_array($image) && is_string($image['mime'] ?? null)
            ? strtolower($image['mime'])
            : '';

        if (! in_array($mimeType, [
            'image/jpeg',
            'image/png',
            'image/webp',
            'image/gif',
            'image/bmp',
        ], true)) {
            return null;
        }

        return 'data:'.$mimeType.';base64,'.base64_encode($contents);
    }

    public function show(int $documentId): BinaryFileResponse
    {
        $document = Document::findOrFail($documentId);
        $resolved = $this->resolveStoredFile($document->document_link);
        abort_unless($resolved !== null, 404, 'ملف التحقق غير موجود.');

        [$disk, $path] = $resolved;
        $absolutePath = Storage::disk($disk)->path($path);
        $mimeType = $this->detectMimeType($absolutePath);
        $inlineTypes = [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'image/webp',
            'image/gif',
            'image/bmp',
        ];
        $disposition = in_array($mimeType, $inlineTypes, true) ? 'inline' : 'attachment';
        $name = $this->safeFileName($document->original_name ?: basename($path));

        $response = new BinaryFileResponse($absolutePath, Response::HTTP_OK, [
            'Content-Type' => $mimeType,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
        $response->setContentDisposition($disposition, $name);

        return $response;
    }

    /**
     * Accept current relative disk paths and legacy storage-prefixed paths,
     * while resolving files only from Laravel's configured local disks.
     *
     * @return array{0:string,1:string}|null
     */
    private function resolveStoredFile(string $storedPath): ?array
    {
        $path = str_replace('\\', '/', trim($storedPath));
        $urlPath = parse_url($path, PHP_URL_PATH);
        if (is_string($urlPath) && $urlPath !== '') {
            $path = $urlPath;
        }

        if (preg_match('~(?:^|/)storage/app/(?:private|public)/(.+)$~i', $path, $matches)) {
            $path = $matches[1];
        } elseif (preg_match('~(?:^|/)app/(?:private|public)/(.+)$~i', $path, $matches)) {
            $path = $matches[1];
        } elseif (preg_match('~(?:^|/)storage/(.+)$~i', $path, $matches)) {
            $path = $matches[1];
        }

        $candidates = [ltrim($path, '/')];
        foreach (['storage/', 'app/private/', 'app/public/', 'private/', 'public/'] as $prefix) {
            foreach ($candidates as $candidate) {
                if (str_starts_with($candidate, $prefix)) {
                    $normalized = substr($candidate, strlen($prefix));
                    if ($normalized !== '' && ! in_array($normalized, $candidates, true)) {
                        $candidates[] = $normalized;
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
                    return [$disk, $candidate];
                }
            }
        }

        return null;
    }

    private function detectMimeType(string $absolutePath): string
    {
        $image = @getimagesize($absolutePath);
        if (is_array($image) && is_string($image['mime'] ?? null)) {
            return strtolower($image['mime']);
        }

        $handle = @fopen($absolutePath, 'rb');
        if ($handle !== false) {
            $header = fread($handle, 1024);
            fclose($handle);
            if (is_string($header) && preg_match('/%PDF-\d\.\d/', $header) === 1) {
                return 'application/pdf';
            }
        }

        $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->file($absolutePath);

        return is_string($mimeType) ? strtolower($mimeType) : 'application/octet-stream';
    }

    private function safeFileName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $safe = preg_replace('/[\x00-\x1F\x7F]/u', '_', $name);

        return $safe ?: 'verification-document';
    }
}
