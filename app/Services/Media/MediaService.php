<?php

namespace App\Services\Media;

use App\Enums\MediaType;
use App\Exceptions\BusinessException;
use App\Models\Media;
use App\Models\Property;
use App\Services\Property\BrokerAccess;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Port of MediaService (write side): at most 7 images and 1 video (file or link) per listing. The
 * listing row is locked while counting, like Java's findByIdForUpdate, so parallel uploads cannot
 * slip past the limits.
 */
class MediaService
{
    private const MAX_IMAGES_PER_PROPERTY = 7;

    private const VIDEO_TYPES = [MediaType::VIDEO_LINK, MediaType::VIDEO_FILE];

    private const NOT_FOUND = 'Không tìm thấy bất động sản';

    public function __construct(
        private readonly BrokerAccess $access,
        private readonly LocalMediaStorage $storage,
    ) {
    }

    /**
     * A new cover replaces the previous one: otherwise every cover change added an image, old covers
     * stayed in the public gallery, and after a few changes the 7-image limit blocked all uploads.
     */
    public function uploadImage(string $brokerId, string $propertyId, ?UploadedFile $file, bool $thumbnail): Media
    {
        $replacedUrls = [];
        $media = DB::transaction(function () use ($brokerId, $propertyId, $file, $thumbnail, &$replacedUrls) {
            $property = $this->requireOwnedPropertyForUpdate($brokerId, $propertyId);
            $images = Media::where('property_id', $property->id)->where('media_type', MediaType::IMAGE);
            $previousCovers = $thumbnail ? (clone $images)->where('is_thumbnail', true)->get() : collect();
            if ($images->count() - $previousCovers->count() >= self::MAX_IMAGES_PER_PROPERTY) {
                throw BusinessException::unprocessable('Mỗi bất động sản chỉ được tối đa 7 ảnh');
            }
            $url = $this->storage->store($property->id, $file, MediaType::IMAGE);
            $saved = $this->saveWithFileCleanup($property, MediaType::IMAGE, $url, $thumbnail);

            foreach ($previousCovers as $previous) {
                $previous->delete();
                $replacedUrls[] = $previous->url;
            }

            return $saved;
        });

        // Files go only once the rows are gone for good; a leftover file is harmless, a missing one is not.
        foreach ($replacedUrls as $url) {
            try {
                $this->storage->deleteIfLocal($url);
            } catch (Throwable) {
                // deleteIfLocal reports a failure as a BusinessException; the new cover is saved either way.
            }
        }

        return $media;
    }

    public function uploadVideoFile(string $brokerId, string $propertyId, ?UploadedFile $file): Media
    {
        return DB::transaction(function () use ($brokerId, $propertyId, $file) {
            $property = $this->requireOwnedPropertyForUpdate($brokerId, $propertyId);
            $this->ensureNoVideo($property->id);
            $url = $this->storage->store($property->id, $file, MediaType::VIDEO_FILE);

            return $this->saveWithFileCleanup($property, MediaType::VIDEO_FILE, $url, false);
        });
    }

    public function addVideoLink(string $brokerId, string $propertyId, string $url): Media
    {
        return DB::transaction(function () use ($brokerId, $propertyId, $url) {
            $property = $this->requireOwnedPropertyForUpdate($brokerId, $propertyId);
            $this->ensureNoVideo($property->id);

            return $this->saveMedia($property, MediaType::VIDEO_LINK, self::normalizeVideoLink($url), false);
        });
    }

    public function delete(string $brokerId, string $propertyId, string $mediaId): void
    {
        DB::transaction(function () use ($brokerId, $propertyId, $mediaId) {
            $property = $this->requireOwnedPropertyForUpdate($brokerId, $propertyId);
            $existing = Media::where('id', $mediaId)->where('property_id', $property->id)->first()
                ?? throw BusinessException::notFound('Không tìm thấy tệp media');
            $existing->delete();
            $this->storage->deleteIfLocal($existing->url);
        });
    }

    private function ensureNoVideo(string $propertyId): void
    {
        $exists = Media::where('property_id', $propertyId)
            ->whereIn('media_type', array_map(fn (MediaType $type) => $type->value, self::VIDEO_TYPES))
            ->exists();
        if ($exists) {
            throw BusinessException::unprocessable('Mỗi bất động sản chỉ được tối đa 1 video');
        }
    }

    private function requireOwnedPropertyForUpdate(string $brokerId, string $propertyId): Property
    {
        $user = $this->access->requireActiveBroker($brokerId);
        $property = Property::whereKey($propertyId)->lockForUpdate()->first()
            ?? throw BusinessException::notFound(self::NOT_FOUND);
        if ($property->broker_id !== $user->id) {
            throw BusinessException::notFound(self::NOT_FOUND);
        }

        return $property;
    }

    /** java.net.URI: an absolute http(s) URL with a host; anything unparsable is "không hợp lệ". */
    private static function normalizeVideoLink(string $value): string
    {
        $url = trim($value);
        if ($url === '' || preg_match('/\s/', $url) === 1) {
            throw BusinessException::badRequest('Liên kết video không hợp lệ');
        }
        $parts = parse_url($url);
        if ($parts === false) {
            throw BusinessException::badRequest('Liên kết video không hợp lệ');
        }
        $scheme = strtolower($parts['scheme'] ?? '');
        if (! in_array($scheme, ['http', 'https'], true) || ($parts['host'] ?? '') === '') {
            throw BusinessException::badRequest('Liên kết video phải là URL HTTP(S) đầy đủ');
        }

        return $url;
    }

    private function saveWithFileCleanup(Property $property, MediaType $type, string $url, bool $thumbnail): Media
    {
        try {
            return $this->saveMedia($property, $type, $url, $thumbnail);
        } catch (Throwable $exception) {
            try {
                $this->storage->deleteIfLocal($url);
            } catch (Throwable) {
                // Java keeps the cleanup failure as a suppressed exception; the save error wins.
            }
            throw $exception;
        }
    }

    private function saveMedia(Property $property, MediaType $type, string $url, bool $thumbnail): Media
    {
        try {
            return Media::create([
                'property_id' => $property->id,
                'media_type' => $type,
                'url' => $url,
                'is_thumbnail' => $thumbnail,
            ]);
        } catch (QueryException $exception) {
            if (str_contains($exception->getMessage(), 'uk_media_single_video_per_property')) {
                throw new BusinessException(422, 'Mỗi bất động sản chỉ được tối đa 1 video', $exception);
            }
            throw $exception;
        }
    }
}
