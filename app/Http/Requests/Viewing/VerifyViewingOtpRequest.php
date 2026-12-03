<?php

namespace App\Http\Requests\Viewing;

use Illuminate\Foundation\Http\FormRequest;

/** Step 2 of BookingForm.jsx (VerifyViewingOtpRequest.otpCode). */
class VerifyViewingOtpRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'otp_code' => ['required', 'regex:/^\d{6}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'otp_code.required' => 'Mã OTP phải gồm 6 chữ số.',
            'otp_code.regex' => 'Mã OTP phải gồm 6 chữ số.',
        ];
    }
}
