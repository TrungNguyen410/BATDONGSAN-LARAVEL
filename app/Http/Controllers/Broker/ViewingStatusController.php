<?php

namespace App\Http\Controllers\Broker;

use App\Enums\AppointmentStatus;
use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Services\Booking\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** changeViewingStatus() of BrokerDashboard.jsx (PATCH /viewings/mine/{id}/status). No notice on success. */
class ViewingStatusController extends Controller
{
    public function __invoke(Request $request, string $appointmentId, BookingService $bookings): RedirectResponse
    {
        try {
            $bookings->updateStatusForBrokerOwner($appointmentId, self::status($request), $request->user()->id);
        } catch (BusinessException $exception) {
            return back()->with('error', $exception->getMessage() ?: 'Không thể cập nhật trạng thái lịch hẹn.');
        }

        return back();
    }

    /** UpdateViewingStatusRequest: missing => validation error, unknown => unreadable body. */
    public static function status(Request $request): AppointmentStatus
    {
        $value = $request->input('status');
        if ($value === null || $value === '') {
            throw BusinessException::badRequest('Dữ liệu không hợp lệ');
        }

        return (is_string($value) ? AppointmentStatus::tryFrom($value) : null)
            ?? throw BusinessException::badRequest('Nội dung yêu cầu không hợp lệ');
    }
}
