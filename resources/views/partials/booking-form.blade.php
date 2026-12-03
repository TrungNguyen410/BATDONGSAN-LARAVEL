{{--
    Port of components/property/BookingForm.jsx. Expects $propertyId, $step (form | otp | success) and $pendingPhone.
    Errors from the server come back as the field errors or as errors.general (submitError / otpError in React).
--}}
<div id="dat-lich">
@if ($step === 'success')
    <div class="booking-form-success">
        <x-icon name="CalendarCheck" size="32" class="icon-accent" />
        <p class="booking-form-success-text">Đã gửi yêu cầu đặt lịch, môi giới sẽ liên hệ bạn sớm.</p>
    </div>
@elseif ($step === 'otp')
    @php($otpError = $errors->first('otp_code') ?: $errors->first('general'))
    <form class="booking-form" method="POST" action="{{ route('viewings.verify-otp', $propertyId) }}" novalidate data-busy-form>
        @csrf
        <h3 class="booking-form-title">
            <x-icon name="Calendar" size="18" class="icon-accent" />
            Xác minh OTP
        </h3>

        <p class="booking-form-success-text">Đã gửi mã OTP đến số {{ $pendingPhone }}.</p>

        <div class="booking-form-field">
            <label class="booking-form-label" for="bf-otpCode">Mã OTP <span class="booking-form-required">*</span></label>
            <input id="bf-otpCode" name="otp_code" type="text" inputmode="numeric" maxlength="6" placeholder="123456"
                   class="booking-form-input{{ $otpError ? ' booking-form-input--error' : '' }}" autocomplete="one-time-code">
            @if ($otpError)
                <p class="booking-form-error">{{ $otpError }}</p>
            @endif
        </div>

        <button type="submit" class="btn btn-primary btn-md btn-full booking-form-submit" data-busy-label="Đang xác minh...">
            <x-icon name="CalendarCheck" size="16" />
            Xác nhận
        </button>

        <button type="submit" class="btn btn-secondary btn-sm btn-full"
                formaction="{{ route('viewings.change-phone', $propertyId) }}" formnovalidate>
            Đổi số điện thoại
        </button>
    </form>
@else
    <form class="booking-form" method="POST" action="{{ route('viewings.request-otp', $propertyId) }}" novalidate data-busy-form>
        @csrf
        <h3 class="booking-form-title">
            <x-icon name="Calendar" size="18" class="icon-accent" />
            Đặt lịch xem
        </h3>

        <div class="booking-form-field">
            <label class="booking-form-label" for="bf-visitorName">Tên khách hàng <span class="booking-form-required">*</span></label>
            <input id="bf-visitorName" name="visitor_name" type="text" placeholder="Nguyễn Văn A" value="{{ old('visitor_name') }}"
                   class="booking-form-input{{ $errors->has('visitor_name') ? ' booking-form-input--error' : '' }}">
            @error('visitor_name')
                <p class="booking-form-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="booking-form-field">
            <label class="booking-form-label" for="bf-visitorPhone">Số điện thoại <span class="booking-form-required">*</span></label>
            <input id="bf-visitorPhone" name="visitor_phone" type="tel" placeholder="0901 234 567" value="{{ old('visitor_phone') }}"
                   class="booking-form-input{{ $errors->has('visitor_phone') ? ' booking-form-input--error' : '' }}">
            @error('visitor_phone')
                <p class="booking-form-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="booking-form-field">
            <label class="booking-form-label" for="bf-note">Ghi chú</label>
            <textarea id="bf-note" name="note" rows="3" placeholder="Yêu cầu thêm..."
                      class="booking-form-input booking-form-textarea">{{ old('note') }}</textarea>
            @error('note')
                <p class="booking-form-error">{{ $message }}</p>
            @enderror
        </div>

        @error('general')
            <p class="booking-form-error booking-form-error--submit">{{ $message }}</p>
        @enderror

        <button type="submit" class="btn btn-primary btn-md btn-full booking-form-submit" data-busy-label="Đang gửi...">
            <x-icon name="CalendarCheck" size="16" />
            Đặt lịch hẹn
        </button>
    </form>
@endif
</div>
