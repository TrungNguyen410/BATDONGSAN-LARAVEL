<?php

namespace App\Http\Controllers\Broker;

use App\Enums\PropertyStatus;
use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Broker\ListingForm;
use App\Models\Property;
use App\Models\User;
use App\Services\Media\MediaService;
use App\Services\Property\PropertyWriteService;
use App\Support\Http\Input;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

/**
 * saveListing(), changeStatus() and removeListing() of BrokerDashboard.jsx. Like React, saving is a
 * chain of separate calls (create or update, cover upload, extra images, then a second update that
 * stores the cover URL); a failure part-way keeps what was already saved and shows the error.
 */
class ListingController extends Controller
{
    public function __construct(
        private readonly PropertyWriteService $properties,
        private readonly MediaService $media,
    ) {
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, null);
    }

    public function update(Request $request, string $propertyId): RedirectResponse
    {
        return $this->save($request, $propertyId);
    }

    public function updateStatus(Request $request, string $propertyId): RedirectResponse
    {
        $status = self::status($request);
        try {
            $this->properties->updateStatus($request->user()->id, $propertyId, $status);
        } catch (BusinessException $exception) {
            return back()->with('error', $exception->getMessage() ?: 'Không cập nhật được trạng thái.');
        }

        return back()->with('notice', 'Đã cập nhật trạng thái tin.');
    }

    public function destroy(Request $request, string $propertyId): RedirectResponse
    {
        try {
            $this->properties->delete($request->user()->id, $propertyId);
        } catch (BusinessException $exception) {
            return back()->with('error', $exception->getMessage() ?: 'Không xóa được tin đăng.');
        }

        return back()->with('notice', 'Đã xóa tin đăng.');
    }

    private function save(Request $request, ?string $propertyId): RedirectResponse
    {
        $user = $request->user();
        $editing = $propertyId !== null;
        $cover = self::file($request, 'coverFile');
        $gallery = array_values(array_filter(
            (array) $request->file('galleryFiles', []),
            fn ($file) => $file instanceof UploadedFile,
        ));

        // Checks React made in the browser before calling the API.
        if (! self::profileReady($user)) {
            return $this->failed($request, 'Bạn cần cập nhật họ tên và số điện thoại môi giới trước khi đăng tin.');
        }
        if (! $editing && $cover === null && trim(Input::text($request->input('coverUrl'))) === '') {
            return $this->failed($request, 'Vui lòng chọn ảnh đại diện cho tin đăng.');
        }

        $existing = $editing ? Property::where('broker_id', $user->id)->find($propertyId) : null;
        $payload = ListingForm::payload($request, $existing);
        ListingForm::validate($payload);

        $notice = null;
        $saved = null;
        try {
            $saved = $editing
                ? $this->properties->update($user->id, $propertyId, $payload)
                : $this->properties->create($user->id, $payload);
            $notice = $editing ? 'Đã cập nhật tin đăng.' : 'Đã đăng tin mới.';

            $coverUrl = trim(Input::text($request->input('coverUrl')));
            if ($cover !== null) {
                $coverUrl = $this->media->uploadImage($user->id, $saved->id, $cover, true)->url;
            }
            foreach ($gallery as $file) {
                $this->media->uploadImage($user->id, $saved->id, $file, false);
            }
            if ($coverUrl !== '' && $coverUrl !== ($payload['attributes']['image'] ?? null)) {
                $payload['attributes']['image'] = $coverUrl;
                $this->properties->update($user->id, $saved->id, $payload);
            }
        } catch (BusinessException $exception) {
            $error = $exception->getMessage() ?: 'Không lưu được tin đăng.';
            if (! $editing && $saved !== null) {
                // The listing exists but an upload failed: going back to the create form would make
                // the broker post it a second time, so continue in its edit form instead.
                return redirect()->route('broker.properties', ['edit' => $saved->id])
                    ->with('error', $error)
                    ->with('notice', $notice);
            }

            return $this->failed($request, $error, $notice);
        }

        return redirect()->route('broker.properties')->with('notice', $notice);
    }

    private function failed(Request $request, string $error, ?string $notice = null): RedirectResponse
    {
        return back()->withInput($request->except(['coverFile', 'galleryFiles']))
            ->with('error', $error)
            ->with('notice', $notice);
    }

    private static function profileReady(User $user): bool
    {
        $fresh = User::find($user->id);

        return trim((string) $fresh?->full_name) !== '' && trim((string) $fresh?->phone) !== '';
    }

    /** UpdatePropertyStatusRequest: a missing status fails validation, an unknown one cannot be read. */
    public static function status(Request $request): PropertyStatus
    {
        $value = $request->input('status');
        if ($value === null || $value === '') {
            throw BusinessException::badRequest('Dữ liệu không hợp lệ');
        }

        return (is_string($value) ? PropertyStatus::tryFrom($value) : null)
            ?? throw BusinessException::badRequest('Nội dung yêu cầu không hợp lệ');
    }

    private static function file(Request $request, string $name): ?UploadedFile
    {
        $file = $request->file($name);

        return $file instanceof UploadedFile ? $file : null;
    }
}
