<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\Media\LocalMediaStorage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Java's StaticMediaConfig: GET /media/** reads straight from the storage folder, no login needed.
 * Like Spring's resource handler the type comes from the extension, never from the bytes, so a file
 * that holds HTML or SVG is still served as an image and cannot run script on this origin.
 */
class MediaFileController extends Controller
{
    public function __invoke(string $path, LocalMediaStorage $storage): Response
    {
        $disk = $storage->disk();
        abort_if(str_contains($path, '..') || ! $disk->exists($path), 404);

        return $disk->response($path, null, [
            'Content-Type' => LocalMediaStorage::contentTypeForPath($path) ?? 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => 'sandbox',
        ]);
    }
}
