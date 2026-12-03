<?php

namespace App\Services\Media;

use App\Enums\MediaType;
use App\Exceptions\BusinessException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Port of infrastructure/storage/LocalMediaStorage. Files go to the "public" disk under
 * properties/<id>/ or users/<id>/ and are served at /media/... like Java's /media/** handler.
 * The declared content type must be on the allow list and the first 16 bytes must carry its signature.
 */
class LocalMediaStorage
{
    private const IMAGE_CONTENT_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    private const VIDEO_CONTENT_TYPES = ['video/mp4', 'video/webm', 'video/quicktime'];

    private const EXTENSIONS_BY_CONTENT_TYPE = [
        'image/jpeg' => '.jpg',
        'image/png' => '.png',
        'image/webp' => '.webp',
        'image/gif' => '.gif',
        'video/mp4' => '.mp4',
        'video/webm' => '.webm',
        'video/quicktime' => '.mov',
    ];

    private const ACTIVE_CONTENT_PREFIXES = ['<html', '<script', '<?xml', '%pdf', 'pk', 'mz', '#!'];

    /** The type a stored file is served as, from the extension it was saved with; null for anything else. */
    public static function contentTypeForPath(string $path): ?string
    {
        $extension = '.'.strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $contentType = array_search($extension, self::EXTENSIONS_BY_CONTENT_TYPE, true);

        return $contentType === false ? null : $contentType;
    }

    public function store(string $propertyId, ?UploadedFile $file, MediaType $mediaType): string
    {
        return $this->storeIn('properties', $propertyId, $file, $mediaType);
    }

    public function storeUserAvatar(string $userId, ?UploadedFile $file): string
    {
        return $this->storeIn('users', $userId, $file, MediaType::IMAGE);
    }

    public function deleteIfLocal(?string $url): void
    {
        $path = $this->localPathFromPublicUrl($url);
        if ($path === null || str_contains($path, '..')) {
            return;
        }
        try {
            $this->disk()->delete($path);
        } catch (Throwable $exception) {
            throw new BusinessException(500, 'Không thể xoá tệp media', $exception);
        }
    }

    public function publicUrlPrefix(): string
    {
        $prefix = trim((string) config('filesystems.media_url_prefix', '/media'));
        $prefix = $prefix === '' ? '/media' : $prefix;
        if (! str_starts_with($prefix, '/')) {
            $prefix = '/'.$prefix;
        }

        return strlen($prefix) > 1 ? rtrim($prefix, '/') : $prefix;
    }

    public function disk(): \Illuminate\Contracts\Filesystem\Filesystem
    {
        return Storage::disk((string) config('filesystems.media_disk', 'public'));
    }

    private function storeIn(string $namespace, string $ownerId, ?UploadedFile $file, MediaType $mediaType): string
    {
        if ($file === null || ! $file->isValid() || $file->getSize() === 0) {
            throw BusinessException::badRequest('Yêu cầu tệp media');
        }
        $contentType = strtolower((string) $file->getClientMimeType());
        $this->validateContentType($mediaType, $contentType);
        $this->validateFileSignature($file, $contentType);

        if (! Str::isUuid($ownerId)) {
            throw BusinessException::badRequest('Đường dẫn lưu trữ không hợp lệ');
        }
        $filename = Str::uuid()->toString().self::EXTENSIONS_BY_CONTENT_TYPE[$contentType];
        $directory = $namespace.'/'.$ownerId;
        try {
            $stored = $this->disk()->putFileAs($directory, $file, $filename);
        } catch (Throwable $exception) {
            throw new BusinessException(500, 'Không thể lưu tệp media', $exception);
        }
        if ($stored === false) {
            throw new BusinessException(500, 'Không thể lưu tệp media');
        }

        return $this->publicUrlPrefix().'/'.$directory.'/'.$filename;
    }

    private function validateContentType(MediaType $mediaType, string $contentType): void
    {
        if ($mediaType === MediaType::IMAGE && ! in_array($contentType, self::IMAGE_CONTENT_TYPES, true)) {
            throw new BusinessException(415, 'Chỉ chấp nhận tải ảnh lên');
        }
        if ($mediaType === MediaType::VIDEO_FILE && ! in_array($contentType, self::VIDEO_CONTENT_TYPES, true)) {
            throw new BusinessException(415, 'Chỉ chấp nhận tải video lên');
        }
    }

    private function validateFileSignature(UploadedFile $file, string $contentType): void
    {
        $handle = @fopen($file->getRealPath(), 'rb');
        $header = $handle === false ? false : fread($handle, 16);
        if ($handle !== false) {
            fclose($handle);
        }
        if ($handle === false || $header === false) {
            throw BusinessException::badRequest('Không thể đọc tệp media');
        }
        if ($header === '') {
            throw BusinessException::badRequest('Yêu cầu tệp media');
        }

        $detected = self::detectKnownContentType($header);
        if (in_array($contentType, self::VIDEO_CONTENT_TYPES, true)) {
            if ($detected === null || ! self::isVideoContainerMatch($detected, $contentType)) {
                throw new BusinessException(415, 'Nội dung tệp không khớp với loại đã khai báo');
            }

            return;
        }
        // Every allowed image type has a signature, so unrecognised bytes (HTML, SVG, text) are refused.
        if ($detected !== $contentType) {
            throw new BusinessException(415, 'Nội dung tệp không khớp với loại đã khai báo');
        }
        if (self::looksLikeActiveContent($header)) {
            throw new BusinessException(415, 'Nội dung tệp không thuộc loại được phép tải lên');
        }
    }

    private static function isVideoContainerMatch(string $detected, string $declared): bool
    {
        return match ($detected) {
            'video/webm' => $declared === 'video/webm',
            'video/mp4' => $declared === 'video/mp4' || $declared === 'video/quicktime',
            default => false,
        };
    }

    private static function detectKnownContentType(string $header): ?string
    {
        $read = strlen($header);
        $byte = fn (int $i): int => ord($header[$i]);

        if ($read >= 3 && $byte(0) === 0xFF && $byte(1) === 0xD8 && $byte(2) === 0xFF) {
            return 'image/jpeg';
        }
        if ($read >= 8 && substr($header, 0, 8) === "\x89PNG\r\n\x1a\n") {
            return 'image/png';
        }
        if ($read >= 6 && (substr($header, 0, 6) === 'GIF87a' || substr($header, 0, 6) === 'GIF89a')) {
            return 'image/gif';
        }
        if ($read >= 12 && substr($header, 0, 4) === 'RIFF' && substr($header, 8, 4) === 'WEBP') {
            return 'image/webp';
        }
        if ($read >= 8 && substr($header, 4, 4) === 'ftyp') {
            return 'video/mp4';
        }
        if ($read >= 4 && substr($header, 0, 4) === "\x1a\x45\xdf\xa3") {
            return 'video/webm';
        }

        return null;
    }

    /** Java decodes the bytes as ISO-8859-1, trims, lower-cases, then checks the prefixes. */
    private static function looksLikeActiveContent(string $header): bool
    {
        // String.trim() drops every char <= U+0020 at both ends.
        $prefix = strtolower(trim($header, implode('', array_map('chr', range(0, 32)))));
        foreach (self::ACTIVE_CONTENT_PREFIXES as $marker) {
            if (str_starts_with($prefix, $marker)) {
                return true;
            }
        }

        return false;
    }

    private function localPathFromPublicUrl(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }
        $url = trim($url);
        $configuredPrefix = $this->publicUrlPrefix().'/';
        if (str_starts_with($url, $configuredPrefix)) {
            return substr($url, strlen($configuredPrefix));
        }
        if ($this->publicUrlPrefix() !== '/media' && str_starts_with($url, '/media/')) {
            return substr($url, strlen('/media/'));
        }

        return null;
    }
}
