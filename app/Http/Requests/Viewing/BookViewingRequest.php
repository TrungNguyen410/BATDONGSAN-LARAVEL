<?php

namespace App\Http\Requests\Viewing;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Step 1 of BookingForm.jsx. Name and phone use the form's own messages (shown before the request
 * leaves the browser in React); the remaining rules and messages come from CreateViewingRequest.
 */
class BookViewingRequest extends FormRequest
{
    public const VN_MOBILE_PATTERN = '/^(0|\+84)(3[2-9]|5[2689]|7[06-9]|8[1-9]|9[0-9])\d{7}$/';

    public function rules(): array
    {
        return [
            'visitor_name' => ['required', 'string', 'max:150'],
            'visitor_phone' => ['required', 'string', 'max:30', 'regex:'.self::VN_MOBILE_PATTERN],
            'note' => ['nullable', 'string', 'max:1000'],
            'room_label' => ['nullable', 'string', 'max:100'],
            'expected_move_in' => ['nullable', 'string', 'max:50'],
            // The columns are 32-bit INT, as Java's Integer was: a larger value made MySQL fail with a 500.
            'occupants' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
            'vehicles' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
            'pets' => ['nullable', 'boolean'],
            'requested_at' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        $malformed = 'Nội dung yêu cầu không hợp lệ';

        return [
            'visitor_name.required' => 'Vui lòng nhập tên khách hàng.',
            'visitor_name.max' => 'Họ tên không được vượt quá 150 ký tự',
            'visitor_phone.required' => 'Vui lòng nhập số điện thoại.',
            'visitor_phone.max' => 'Số điện thoại không được vượt quá 30 ký tự',
            'visitor_phone.regex' => 'Số điện thoại di động không hợp lệ.',
            'note.max' => 'Ghi chú không được vượt quá 1000 ký tự',
            'room_label.max' => 'Tên phòng không được vượt quá 100 ký tự',
            'expected_move_in.max' => 'Ngày dự kiến vào ở không được vượt quá 50 ký tự',
            'string' => $malformed,
            'occupants.integer' => $malformed,
            'occupants.min' => $malformed,
            'occupants.max' => $malformed,
            'vehicles.integer' => $malformed,
            'vehicles.min' => $malformed,
            'vehicles.max' => $malformed,
            'pets.boolean' => $malformed,
            'requested_at.date' => $malformed,
        ];
    }
}
