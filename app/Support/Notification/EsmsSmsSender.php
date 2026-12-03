<?php

namespace App\Support\Notification;

use App\Exceptions\BusinessException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Port of EsmsSmsSender: eSMS.vn SendMultipleMessage_V4_post_json, success only when CodeResult is "100". */
class EsmsSmsSender implements SmsSender
{
    private const SUCCESS_CODE = '100';

    private const FAILURE_MESSAGE = 'Không thể gửi SMS lúc này, vui lòng thử lại sau.';

    public function send(string $phone, string $message): void
    {
        $config = config('services.esms');
        $body = [
            'ApiKey' => $config['api_key'],
            'SecretKey' => $config['secret_key'],
            'Phone' => $phone,
            'Content' => $message,
            'SmsType' => $config['sms_type'],
            'IsUnicode' => '1',
        ];
        if (is_string($config['brandname']) && trim($config['brandname']) !== '') {
            $body['Brandname'] = $config['brandname'];
        }

        try {
            $response = Http::asJson()->acceptJson()->post($config['api_url'], $body)->throw()->json();
        } catch (Throwable $exception) {
            Log::error('eSMS request failed for phone '.$phone, ['exception' => $exception]);
            throw BusinessException::serviceUnavailable(self::FAILURE_MESSAGE);
        }

        $codeResult = is_array($response) && array_key_exists('CodeResult', $response)
            ? (string) $response['CodeResult']
            : null;
        if ($codeResult !== self::SUCCESS_CODE) {
            Log::error('eSMS rejected message for phone '.$phone.': CodeResult='.($codeResult ?? 'null'));
            throw BusinessException::serviceUnavailable(self::FAILURE_MESSAGE);
        }
    }
}
