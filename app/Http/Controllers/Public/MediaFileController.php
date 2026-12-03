<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\Media\LocalMediaStorage;
use Symfony\Component\HttpFoundation\Response;

/** Java's StaticMediaConfig: GET /media/** reads straight from the storage folder, no login needed. */
class MediaFileController extends Controller
{
    public function __invoke(string $path, LocalMediaStorage $storage): Response
    {
        $disk = $storage->disk();
        // fileExists, not exists: exists() is also true for a folder, which response() cannot serve.
        abort_if(str_contains($path, '..') || ! $disk->fileExists($path), 404);

        return $disk->response($path, null, ['X-Content-Type-Options' => 'nosniff']);
    }
}
