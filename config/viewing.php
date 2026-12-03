<?php

return [
    // Java: app.viewing.otp-required (${VIEWING_OTP_REQUIRED:false}). When false, booking a viewing skips SMS.
    'otp_required' => (bool) env('VIEWING_OTP_REQUIRED', false),
];
