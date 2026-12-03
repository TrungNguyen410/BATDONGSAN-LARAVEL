<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

/** Java ResetPasswordRequest + the React form's confirmation field. */
class ResetPasswordRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'otp_code' => ['required', 'regex:/^\d{6}$/'],
            'new_password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Vui lòng nhập email',
            'email.email' => 'Email không hợp lệ',
            'otp_code.required' => 'Mã OTP phải gồm 6 chữ số',
            'otp_code.regex' => 'Mã OTP phải gồm 6 chữ số',
            'new_password.required' => 'Vui lòng nhập mật khẩu mới',
            'new_password.min' => 'Mật khẩu mới phải có ít nhất 8 ký tự',
            'new_password.confirmed' => 'Mật khẩu xác nhận không khớp.',
        ];
    }
}
