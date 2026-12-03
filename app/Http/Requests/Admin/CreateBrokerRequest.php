<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** Port of CreateBrokerRequest (POST /admin/brokers). */
class CreateBrokerRequest extends FormRequest
{
    public const PHONE_PATTERN = '/^0(3[2-9]|5[25689]|7[06-9]|8[1-9]|9[0-46-9])[0-9]{7}$/D';

    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[A-Za-z0-9_.-]+$/D'],
            'email' => ['required', 'string', 'email', 'max:254'],
            'password' => ['required', 'string', 'min:8', 'max:72'],
            'fullName' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30', 'regex:'.self::PHONE_PATTERN],
        ];
    }

    public function messages(): array
    {
        return [
            'username.required' => 'Vui lòng nhập tên đăng nhập',
            'username.min' => 'Tên đăng nhập phải từ 3 đến 50 ký tự',
            'username.max' => 'Tên đăng nhập phải từ 3 đến 50 ký tự',
            'username.regex' => 'Tên đăng nhập chỉ được chứa chữ, số và các ký tự _.-',
            'email.required' => 'Vui lòng nhập email',
            'email.email' => 'Email không hợp lệ',
            'email.max' => 'Email không được vượt quá 254 ký tự',
            'password.required' => 'Vui lòng nhập mật khẩu',
            'password.min' => 'Mật khẩu phải từ 8 đến 72 ký tự',
            'password.max' => 'Mật khẩu phải từ 8 đến 72 ký tự',
            'fullName.required' => 'Vui lòng nhập họ tên',
            'fullName.max' => 'Họ tên không được vượt quá 150 ký tự',
            'phone.required' => 'Vui lòng nhập số điện thoại',
            'phone.max' => 'Số điện thoại không được vượt quá 30 ký tự',
            'phone.regex' => 'Số điện thoại không hợp lệ',
            'string' => 'Nội dung yêu cầu không hợp lệ',
        ];
    }
}
