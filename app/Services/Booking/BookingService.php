<?php

namespace App\Services\Booking;

use App\Enums\AppointmentStatus;
use App\Enums\PropertyStatus;
use App\Exceptions\BusinessException;
use App\Models\Property;
use App\Models\ViewingAppointment;
use App\Support\Notification\SmsSender;
use App\Support\Security\AttemptLimiter;
use App\Support\Security\OtpStore;
use App\Services\Property\PageRequest;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Port of BookingService (public side): request an SMS OTP, then verify it and create the viewing.
 * The OTP is keyed by phone number only, not by listing, exactly as in Java. When
 * VIEWING_OTP_REQUIRED is false (the default), no SMS is sent and the OTP code is ignored.
 */
class BookingService
{
    private const VN_ZONE = 'Asia/Ho_Chi_Minh';

    private const OTP_TTL_SECONDS = 600;

    private const REQUEST_LIMIT = 3;

    private const REQUEST_WINDOW_SECONDS = 900;

    private const VERIFY_LIMIT = 5;

    private const VERIFY_WINDOW_SECONDS = 300;

    private const INVALID_OTP_MESSAGE = 'Mã OTP không hợp lệ hoặc đã hết hạn';

    private const PROPERTY_NOT_FOUND = 'Không tìm thấy bất động sản';

    private const APPOINTMENT_NOT_FOUND = 'Không tìm thấy lịch hẹn';

    public function __construct(
        private readonly OtpStore $otpStore,
        private readonly AttemptLimiter $limiter,
        private readonly SmsSender $smsSender,
    ) {
    }

    public function otpRequired(): bool
    {
        return (bool) config('viewing.otp_required');
    }

    /** @return array{message: string, otpRequired: bool} */
    public function requestOtp(string $propertyId, string $visitorPhone): array
    {
        $this->findAvailableProperty($propertyId);
        if (! $this->otpRequired()) {
            return ['message' => 'Xác minh OTP tạm thời không bắt buộc.', 'otpRequired' => false];
        }

        $phone = trim($visitorPhone);
        if (! $this->limiter->tryAcquire('viewing-otp-request:'.$phone, self::REQUEST_LIMIT, self::REQUEST_WINDOW_SECONDS)) {
            throw BusinessException::tooManyRequests();
        }
        $code = $this->otpStore->generate('viewing-otp:'.$phone, self::OTP_TTL_SECONDS);
        $this->smsSender->send($phone, 'Ma OTP xac minh dat lich xem nha cua ban la: '.$code.'. Ma co hieu luc 10 phut.');

        return ['message' => 'Mã OTP đã được gửi qua SMS.', 'otpRequired' => true];
    }

    public function verifyOtpAndCreate(string $propertyId, ViewingBookingData $booking, ?string $otpCode): ViewingAppointment
    {
        if (! $this->otpRequired()) {
            return $this->create($propertyId, $booking);
        }

        $phone = trim($booking->visitorPhone);
        if (! $this->limiter->tryAcquire('viewing-otp-verify:'.$phone, self::VERIFY_LIMIT, self::VERIFY_WINDOW_SECONDS)) {
            throw BusinessException::tooManyRequests();
        }
        if (! $this->otpStore->verify('viewing-otp:'.$phone, $otpCode)) {
            throw BusinessException::badRequest(self::INVALID_OTP_MESSAGE);
        }

        return $this->create($propertyId, $booking);
    }

    public function create(string $propertyId, ViewingBookingData $booking): ViewingAppointment
    {
        return DB::transaction(function () use ($propertyId, $booking) {
            $property = $this->findAvailableProperty($propertyId);
            $this->validateSchedule($booking);

            return ViewingAppointment::create([
                'property_id' => $property->id,
                'room_label' => self::trimToNull($booking->roomLabel),
                'visitor_name' => trim($booking->visitorName),
                'visitor_phone' => trim($booking->visitorPhone),
                'note' => self::trimToNull($booking->note),
                'expected_move_in' => self::trimToNull($booking->expectedMoveIn),
                'occupants' => $booking->occupants,
                'vehicles' => $booking->vehicles,
                'pets' => $booking->pets,
                'requested_at' => $booking->requestedAt,
                'status' => AppointmentStatus::PENDING,
            ]);
        });
    }

    /**
     * GET /viewings/mine: every appointment on the broker's listings, newest first. Like Java, the
     * broker account itself is not re-checked here (the route already requires the BROKER role).
     *
     * @return Collection<int, ViewingAppointment>
     */
    public function listForBroker(string $brokerId): Collection
    {
        $propertyIds = Property::where('broker_id', $brokerId)->pluck('id');
        if ($propertyIds->isEmpty()) {
            return new Collection();
        }

        return ViewingAppointment::whereIn('property_id', $propertyIds)->orderByDesc('created_at')->get();
    }

    /** Not the owner answers 404, like a missing appointment, so ownership cannot be probed. */
    public function updateStatusForBrokerOwner(string $appointmentId, AppointmentStatus $status, string $brokerId): ViewingAppointment
    {
        $appointment = ViewingAppointment::find($appointmentId)
            ?? throw BusinessException::notFound(self::APPOINTMENT_NOT_FOUND);
        $owns = Property::whereKey($appointment->property_id)->where('broker_id', $brokerId)->exists();
        if (! $owns) {
            throw BusinessException::notFound(self::APPOINTMENT_NOT_FOUND);
        }
        $appointment->status = $status;
        $appointment->save();

        return $appointment;
    }

    /** GET /admin/viewings: q matches the visitor name or phone (LIKE, case-insensitive), newest first. */
    public function listAll(?string $query, ?AppointmentStatus $status, PageRequest $page): LengthAwarePaginator
    {
        $builder = ViewingAppointment::query()
            ->when($status, fn ($q) => $q->where('status', $status->value))
            ->when($query !== null && trim($query) !== '', function ($q) use ($query) {
                $like = '%'.mb_strtolower(trim($query)).'%';
                $q->where(fn ($inner) => $inner
                    ->whereRaw('LOWER(visitor_name) COLLATE utf8mb4_bin LIKE ?', [$like])
                    ->orWhereRaw('LOWER(visitor_phone) COLLATE utf8mb4_bin LIKE ?', [$like]));
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id');
        $total = (clone $builder)->count();
        $items = $builder->offset($page->page * $page->size)->limit($page->size)->get();

        return new LengthAwarePaginator($items, $total, $page->size, $page->page + 1);
    }

    public function updateStatus(string $appointmentId, AppointmentStatus $status): ViewingAppointment
    {
        $appointment = ViewingAppointment::find($appointmentId)
            ?? throw BusinessException::notFound(self::APPOINTMENT_NOT_FOUND);
        $appointment->status = $status;
        $appointment->save();

        return $appointment;
    }

    private function findAvailableProperty(string $propertyId): Property
    {
        $property = Property::find($propertyId);
        if ($property === null || $property->status !== PropertyStatus::AVAILABLE) {
            throw BusinessException::notFound(self::PROPERTY_NOT_FOUND);
        }

        return $property;
    }

    private function validateSchedule(ViewingBookingData $booking): void
    {
        $requestedAt = $booking->requestedAt;
        if ($requestedAt === null) {
            return;
        }
        if ($requestedAt->lessThan(CarbonImmutable::now())) {
            throw BusinessException::badRequest('Ngày xem không được ở quá khứ');
        }
        $expectedMoveIn = $booking->expectedMoveIn;
        if ($expectedMoveIn === null || trim($expectedMoveIn) === '') {
            return;
        }
        $moveIn = self::parseIsoLocalDate(trim($expectedMoveIn));
        if ($moveIn === null) {
            // expectedMoveIn is free-form text; the cross-field check only applies to an ISO date.
            return;
        }
        $viewDate = $requestedAt->setTimezone(self::VN_ZONE)->format('Y-m-d');
        if ($moveIn < $viewDate) {
            throw BusinessException::badRequest('Ngày vào ở không được trước ngày xem');
        }
    }

    /** LocalDate.parse: strict yyyy-MM-dd with a real calendar date. */
    private static function parseIsoLocalDate(string $value): ?string
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $match) !== 1) {
            return null;
        }

        return checkdate((int) $match[2], (int) $match[3], (int) $match[1]) ? $value : null;
    }

    private static function trimToNull(?string $value): ?string
    {
        return $value === null || trim($value) === '' ? null : trim($value);
    }
}
