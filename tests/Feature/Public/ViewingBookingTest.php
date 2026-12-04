<?php

namespace Tests\Feature\Public;

use App\Enums\AppointmentStatus;
use App\Enums\PropertyStatus;
use App\Exceptions\BusinessException;
use App\Models\Property;
use App\Models\ViewingAppointment;
use App\Services\Booking\BookingService;
use App\Services\Booking\ViewingBookingData;
use App\Support\Notification\EsmsSmsSender;
use App\Support\Notification\SmsSender;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;

class ViewingBookingTest extends PublicTestCase
{
    private const PHONE = '0912345678';

    private Property $property;

    protected function setUp(): void
    {
        parent::setUp();
        $this->property = $this->listing('Nhà cần xem');
    }

    public function test_without_otp_the_booking_is_created_at_once(): void
    {
        config(['viewing.otp_required' => false]);

        $this->from($this->detailUrl())->post($this->requestUrl(), [
            'visitor_name' => '  Lê Văn Khách  ',
            'visitor_phone' => self::PHONE,
            'note' => '   ',
        ])->assertRedirect($this->detailUrl().'#dat-lich');

        $appointment = ViewingAppointment::sole();
        $this->assertSame('Lê Văn Khách', $appointment->visitor_name);
        $this->assertNull($appointment->note);
        $this->assertSame(AppointmentStatus::PENDING, $appointment->status);
        $this->assertSame([], $this->sms->sent);
        $this->get($this->detailUrl())->assertSee('Đã gửi yêu cầu đặt lịch, môi giới sẽ liên hệ bạn sớm.');
    }

    public function test_form_validation_messages(): void
    {
        $this->from($this->detailUrl())->post($this->requestUrl(), [
            'visitor_name' => ' ',
            'visitor_phone' => '0123456789',
            'note' => str_repeat('a', 1001),
        ])->assertSessionHasErrors([
            'visitor_name' => 'Vui lòng nhập tên khách hàng.',
            'visitor_phone' => 'Số điện thoại di động không hợp lệ.',
            'note' => 'Ghi chú không được vượt quá 1000 ký tự',
        ]);

        $this->from($this->detailUrl())->post($this->requestUrl(), ['visitor_name' => 'Khách'])
            ->assertSessionHasErrors(['visitor_phone' => 'Vui lòng nhập số điện thoại.']);
        $this->assertSame(0, ViewingAppointment::count());
    }

    public function test_occupants_and_vehicles_out_of_range_are_validation_errors(): void
    {
        config(['viewing.otp_required' => false]);

        foreach (['3000000000', '-1'] as $value) {
            $this->from($this->detailUrl())->post($this->requestUrl(), [
                'visitor_name' => 'Khách',
                'visitor_phone' => self::PHONE,
                'occupants' => $value,
                'vehicles' => $value,
            ])->assertSessionHasErrors([
                'occupants' => 'Nội dung yêu cầu không hợp lệ',
                'vehicles' => 'Nội dung yêu cầu không hợp lệ',
            ]);
        }
        $this->assertSame(0, ViewingAppointment::count());
    }

    public function test_only_available_listings_can_be_booked(): void
    {
        $rented = $this->listing('Nhà đã thuê', status: PropertyStatus::RENTED);
        $url = route('properties.show', $rented->id);

        $this->from($url)->post(route('viewings.request-otp', $rented->id), [
            'visitor_name' => 'Khách',
            'visitor_phone' => self::PHONE,
        ])->assertRedirect($url)->assertSessionHasErrors(['general' => 'Không tìm thấy bất động sản']);
        $this->assertSame(0, ViewingAppointment::count());
    }

    public function test_with_otp_the_code_is_sent_by_sms_and_verified(): void
    {
        config(['viewing.otp_required' => true]);

        $this->from($this->detailUrl())->post($this->requestUrl(), [
            'visitor_name' => 'Khách',
            'visitor_phone' => self::PHONE,
            'note' => 'Xem buổi sáng',
        ])->assertSessionHas('status', 'Mã OTP đã được gửi qua SMS.');

        $this->assertCount(1, $this->sms->sent);
        $code = $this->sms->lastOtpFor(self::PHONE);
        $this->assertSame(
            'Ma OTP xac minh dat lich xem nha cua ban la: '.$code.'. Ma co hieu luc 10 phut.',
            $this->sms->sent[0]['message'],
        );
        $this->get($this->detailUrl())->assertSee('Đã gửi mã OTP đến số '.self::PHONE.'.');

        $this->from($this->detailUrl())->post($this->verifyUrl(), ['otp_code' => $code === '000000' ? '111111' : '000000'])
            ->assertSessionHasErrors(['general' => 'Mã OTP không hợp lệ hoặc đã hết hạn']);
        $this->assertSame(0, ViewingAppointment::count());

        $this->from($this->detailUrl())->post($this->verifyUrl(), ['otp_code' => $code])
            ->assertRedirect($this->detailUrl().'#dat-lich');
        $this->assertSame('Xem buổi sáng', ViewingAppointment::sole()->note);

        // The code is single-use.
        $this->from($this->detailUrl())->post($this->requestUrl(), ['visitor_name' => 'Khách', 'visitor_phone' => self::PHONE]);
        $this->from($this->detailUrl())->post($this->verifyUrl(), ['otp_code' => $code])
            ->assertSessionHasErrors('general');
    }

    public function test_otp_format_and_missing_booking(): void
    {
        config(['viewing.otp_required' => true]);

        $this->from($this->detailUrl())->post($this->verifyUrl(), ['otp_code' => '12ab'])
            ->assertSessionHasErrors(['otp_code' => 'Mã OTP phải gồm 6 chữ số.']);
        $this->from($this->detailUrl())->post($this->verifyUrl(), ['otp_code' => '123456'])
            ->assertSessionHasErrors(['general' => 'Vui lòng nhập thông tin đặt lịch']);
    }

    public function test_changing_the_phone_returns_to_the_form_with_its_values(): void
    {
        config(['viewing.otp_required' => true]);
        $this->from($this->detailUrl())->post($this->requestUrl(), ['visitor_name' => 'Khách', 'visitor_phone' => self::PHONE]);

        $this->post(route('viewings.change-phone', $this->property->id))
            ->assertRedirect($this->detailUrl().'#dat-lich')
            ->assertSessionHasInput('visitor_name', 'Khách');
        $this->get($this->detailUrl())->assertSee('Đặt lịch hẹn')->assertDontSee('Xác minh OTP');
    }

    public function test_fourth_otp_request_for_a_phone_within_15_minutes_is_refused(): void
    {
        config(['viewing.otp_required' => true]);
        $booking = ['visitor_name' => 'Khách', 'visitor_phone' => self::PHONE];

        for ($i = 0; $i < 3; $i++) {
            $this->from($this->detailUrl())->post($this->requestUrl(), $booking)->assertSessionHasNoErrors();
        }
        $this->from($this->detailUrl())->post($this->requestUrl(), $booking)
            ->assertSessionHasErrors(['general' => 'Quá nhiều yêu cầu. Vui lòng thử lại sau.']);
        $this->assertCount(3, $this->sms->sent);
    }

    public function test_the_otp_belongs_to_the_phone_not_the_listing(): void
    {
        config(['viewing.otp_required' => true]);
        $other = $this->listing('Nhà khác');

        $this->from($this->detailUrl())->post($this->requestUrl(), ['visitor_name' => 'Khách', 'visitor_phone' => self::PHONE]);
        $code = $this->sms->lastOtpFor(self::PHONE);

        $booking = app(BookingService::class)->verifyOtpAndCreate(
            $other->id,
            new ViewingBookingData('Khách', self::PHONE),
            $code,
        );
        $this->assertSame($other->id, $booking->property_id);
    }

    public function test_a_requested_time_without_an_offset_is_vietnam_time(): void
    {
        config(['viewing.otp_required' => false]);
        $post = fn (string $requestedAt) => $this->from($this->detailUrl())->post($this->requestUrl(), [
            'visitor_name' => 'Khách',
            'visitor_phone' => self::PHONE,
            'requested_at' => $requestedAt,
        ])->assertSessionHasNoErrors();

        $post('2030-01-02 10:00');
        $post('2030-01-02T10:00:00Z');

        $this->assertSame(
            ['2030-01-02 03:00:00', '2030-01-02 10:00:00'],
            ViewingAppointment::orderBy('requested_at')->get()
                ->map(fn ($a) => $a->requested_at->utc()->format('Y-m-d H:i:s'))->all(),
        );
    }

    public function test_schedule_rules_of_the_java_service(): void
    {
        $service = app(BookingService::class);
        $book = fn (?string $requestedAt, ?string $moveIn) => $service->create($this->property->id, new ViewingBookingData(
            visitorName: 'Khách',
            visitorPhone: self::PHONE,
            expectedMoveIn: $moveIn,
            requestedAt: $requestedAt === null ? null : CarbonImmutable::parse($requestedAt),
        ));
        $this->travelTo(CarbonImmutable::parse('2026-12-02T10:00:00Z'));

        $this->assertBusinessError('Ngày xem không được ở quá khứ', fn () => $book('2026-12-01T10:00:00Z', null));
        // 2026-12-05 20:00 UTC is already 6 Dec in Vietnam.
        $this->assertBusinessError('Ngày vào ở không được trước ngày xem', fn () => $book('2026-12-05T20:00:00Z', '2026-12-05'));
        $this->assertSame('2026-12-06', $book('2026-12-05T20:00:00Z', '2026-12-06')->expected_move_in);
        // A free-text move-in date skips the check.
        $this->assertSame('đầu tháng sau', $book('2026-12-05T20:00:00Z', ' đầu tháng sau ')->expected_move_in);
        $this->assertSame(2, ViewingAppointment::count());
    }

    public function test_esms_failures_become_503_with_the_java_message(): void
    {
        config([
            'viewing.otp_required' => true,
            'services.sms.driver' => 'esms',
            'services.esms.api_url' => 'https://esms.test/send',
        ]);
        $this->app->instance(SmsSender::class, new EsmsSmsSender());
        Http::fake(['esms.test/*' => Http::response(['CodeResult' => '99'])]);

        $this->from($this->detailUrl())->post($this->requestUrl(), ['visitor_name' => 'Khách', 'visitor_phone' => self::PHONE])
            ->assertSessionHasErrors(['general' => 'Không thể gửi SMS lúc này, vui lòng thử lại sau.']);

        Http::assertSent(fn ($request) => $request['Phone'] === self::PHONE
            && $request['IsUnicode'] === '1'
            && $request['SmsType'] === '2'
            && ! isset($request['Brandname']));
    }

    private function assertBusinessError(string $message, callable $action): void
    {
        try {
            $action();
            $this->fail('Expected: '.$message);
        } catch (BusinessException $exception) {
            $this->assertSame(400, $exception->status());
            $this->assertSame($message, $exception->getMessage());
        }
    }

    private function detailUrl(): string
    {
        return route('properties.show', $this->property->id);
    }

    private function requestUrl(): string
    {
        return route('viewings.request-otp', $this->property->id);
    }

    private function verifyUrl(): string
    {
        return route('viewings.verify-otp', $this->property->id);
    }
}
