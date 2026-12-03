<?php

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;

/** Port of UpdateProfileRequest (PATCH /users/me). */
class UpdateProfileRequest extends FormRequest
{
    public const PHONE_PATTERN = '/^\s*$|^0(3[2-9]|5[25689]|7[06-9]|8[1-9]|9[0-46-9])[0-9]{7}$/D';

    /** Java's matches() covers the whole value; "/D" stops "$" from accepting a trailing newline. */
    public const URL_PATTERN = '/^$|^https?:\/\/.*$/D';

    public function rules(): array
    {
        return [
            'fullName' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:'.self::PHONE_PATTERN],
            'facebookUrl' => ['nullable', 'string', 'max:2048', 'regex:'.self::URL_PATTERN],
            'tiktokUrl' => ['nullable', 'string', 'max:2048', 'regex:'.self::URL_PATTERN],
        ];
    }

    public function messages(): array
    {
        return [
            'fullName.required' => 'Vui lòng nhập họ tên',
            'fullName.max' => 'Họ tên không được vượt quá 150 ký tự',
            'phone.regex' => 'Số điện thoại không hợp lệ',
            'phone.max' => 'Số điện thoại không được vượt quá 30 ký tự',
            'facebookUrl.regex' => 'Đường dẫn Facebook không hợp lệ',
            'facebookUrl.max' => 'Đường dẫn Facebook không được vượt quá 2048 ký tự',
            'tiktokUrl.regex' => 'Đường dẫn TikTok không hợp lệ',
            'tiktokUrl.max' => 'Đường dẫn TikTok không được vượt quá 2048 ký tự',
            'string' => 'Nội dung yêu cầu không hợp lệ',
        ];
    }
}
