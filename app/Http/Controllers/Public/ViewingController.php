<?php

namespace App\Http\Controllers\Public;

use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Viewing\BookViewingRequest;
use App\Http\Requests\Viewing\VerifyViewingOtpRequest;
use App\Services\Booking\BookingService;
use App\Services\Booking\ViewingBookingData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The two booking steps of BookingForm.jsx, server-side:
 * 1. request-otp: validate the booking and ask for an OTP. When OTP is not required, the booking is
 *    created at once (React then calls verify-otp with a placeholder code, which the service ignores).
 * 2. verify-otp: check the SMS code and create the booking kept in the session by step 1.
 */
class ViewingController extends Controller
{
    public const PENDING_KEY = 'viewing_bookings';

    public const BOOKED_FLASH = 'viewing_booked';

    /** Java's verify request still requires six digits even when OTP is switched off. */
    private const OTP_NOT_REQUIRED_PLACEHOLDER_CODE = '000000';

    public function __construct(private readonly BookingService $bookings)
    {
    }

    public function requestOtp(BookViewingRequest $request, string $propertyId): RedirectResponse
    {
        $booking = ViewingBookingData::fromArray($request->validated());
        $result = $this->bookings->requestOtp($propertyId, $booking->visitorPhone);

        if (! $result['otpRequired']) {
            $this->bookings->verifyOtpAndCreate($propertyId, $booking, self::OTP_NOT_REQUIRED_PLACEHOLDER_CODE);

            return $this->toForm($propertyId)->with(self::BOOKED_FLASH, true);
        }

        $request->session()->put(self::pendingKey($propertyId), $booking->toArray());

        return $this->toForm($propertyId)->with('status', $result['message']);
    }

    public function verifyOtp(VerifyViewingOtpRequest $request, string $propertyId): RedirectResponse
    {
        $pending = $request->session()->get(self::pendingKey($propertyId));
        if (! is_array($pending)) {
            throw BusinessException::badRequest('Vui lòng nhập thông tin đặt lịch');
        }

        $this->bookings->verifyOtpAndCreate(
            $propertyId,
            ViewingBookingData::fromArray($pending),
            $request->string('otp_code')->toString(),
        );
        $request->session()->forget(self::pendingKey($propertyId));

        return $this->toForm($propertyId)->with(self::BOOKED_FLASH, true);
    }

    /** "Đổi số điện thoại": back to step 1 with the fields as they were. */
    public function changePhone(Request $request, string $propertyId): RedirectResponse
    {
        $pending = $request->session()->pull(self::pendingKey($propertyId));

        return $this->toForm($propertyId)->withInput(is_array($pending) ? [
            'visitor_name' => $pending['visitor_name'] ?? '',
            'visitor_phone' => $pending['visitor_phone'] ?? '',
            'note' => $pending['note'] ?? '',
        ] : []);
    }

    public static function pendingKey(string $propertyId): string
    {
        return self::PENDING_KEY.'.'.$propertyId;
    }

    private function toForm(string $propertyId): RedirectResponse
    {
        return redirect()->to(route('properties.show', $propertyId).'#dat-lich');
    }
}
