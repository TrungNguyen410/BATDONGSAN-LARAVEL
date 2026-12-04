<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditAction;
use App\Enums\PropertyStatus;
use App\Enums\UserStatus;
use App\Exceptions\BusinessException;
use App\Http\Controllers\Broker\ListingController;
use App\Http\Controllers\Broker\ViewingStatusController;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CreateBrokerRequest;
use App\Services\Admin\AuditService;
use App\Services\Booking\BookingService;
use App\Services\Property\PropertyWriteService;
use App\Services\User\ProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The `actions` of AdminDashboard.jsx (runAction: notice on success, the API message on failure)
 * and the audit entries the Java admin controllers write after each change.
 */
class ActionController extends Controller
{
    public function __construct(private readonly AuditService $audit)
    {
    }

    /** createBrokerAccount → AdminBrokerController.createBroker. The form is emptied on success. */
    public function createBroker(CreateBrokerRequest $request, ProfileService $profiles): RedirectResponse
    {
        try {
            $created = $profiles->createBroker($request->validated());
        } catch (BusinessException $exception) {
            return back()->withInput($request->except('password'))
                ->with('error', $exception->getMessage() ?: 'Thao tác thất bại.');
        }
        $this->audit->record($request->user()->id, AuditAction::CREATE_BROKER, 'User', $created->id,
            $created->full_name, 'Cấp tài khoản môi giới mới');

        return back()->with('notice', 'Đã cấp tài khoản môi giới.');
    }

    /** toggleUserStatus → AdminBrokerController.updateUserStatus. */
    public function userStatus(Request $request, string $userId, ProfileService $profiles): RedirectResponse
    {
        $status = self::userStatusFrom($request);
        try {
            $updated = $profiles->updateUserStatus($userId, $status);
        } catch (BusinessException $exception) {
            return back()->with('error', $exception->getMessage() ?: 'Thao tác thất bại.');
        }
        $locked = $status === UserStatus::LOCKED;
        $this->audit->record($request->user()->id, $locked ? AuditAction::LOCK_USER : AuditAction::UNLOCK_USER, 'User',
            $userId, $updated->full_name, $locked ? 'Khóa tài khoản' : 'Mở khóa tài khoản');

        return back()->with('notice', 'Đã cập nhật trạng thái tài khoản.');
    }

    /** changePropertyStatus → AdminPropertyController.updatePropertyStatus. */
    public function propertyStatus(Request $request, string $propertyId, PropertyWriteService $properties): RedirectResponse
    {
        $status = ListingController::status($request);
        try {
            $updated = $properties->adminUpdateStatus($propertyId, $status);
        } catch (BusinessException $exception) {
            return back()->with('error', $exception->getMessage() ?: 'Thao tác thất bại.');
        }
        $hidden = $status === PropertyStatus::HIDDEN;
        $this->audit->record($request->user()->id, $hidden ? AuditAction::HIDE_PROPERTY : AuditAction::UPDATE_PROPERTY_STATUS,
            'Property', $propertyId, $updated->title,
            $hidden ? 'Gỡ bài đăng khỏi trang công khai' : 'Đổi trạng thái sang '.$status->value);

        return back()->with('notice', $hidden ? 'Đã gỡ bài đăng khỏi trang công khai.' : 'Đã cập nhật trạng thái bài đăng.');
    }

    /** changeViewingStatus → AdminBookingController.updateViewingStatus. */
    public function viewingStatus(Request $request, string $appointmentId, BookingService $bookings): RedirectResponse
    {
        $status = ViewingStatusController::status($request);
        try {
            $updated = $bookings->updateStatus($appointmentId, $status);
        } catch (BusinessException $exception) {
            return back()->with('error', $exception->getMessage() ?: 'Thao tác thất bại.');
        }
        $this->audit->record($request->user()->id, AuditAction::UPDATE_VIEWING_STATUS, 'ViewingAppointment',
            $appointmentId, $updated->visitor_name, 'Đổi trạng thái lịch hẹn sang '.$status->value);

        return back()->with('notice', 'Đã cập nhật lịch hẹn.');
    }

    /**
     * UpdateUserStatusRequest: missing => validation error, unknown => unreadable body. This screen only locks
     * and unlocks, so DELETED is refused too: it ends an account for good and would be audited as an unlock.
     */
    private static function userStatusFrom(Request $request): UserStatus
    {
        $value = $request->input('status');
        if ($value === null || $value === '') {
            throw BusinessException::badRequest('Dữ liệu không hợp lệ');
        }
        $status = is_string($value) ? UserStatus::tryFrom($value) : null;
        if ($status !== UserStatus::ACTIVE && $status !== UserStatus::LOCKED) {
            throw BusinessException::badRequest('Nội dung yêu cầu không hợp lệ');
        }

        return $status;
    }
}
