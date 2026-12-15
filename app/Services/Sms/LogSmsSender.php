<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Log;

/**
 * Development driver: writes SMS to the log. Replace with a real gateway
 * (MSG91, Twilio, Fast2SMS...) by implementing SmsSender and binding it in
 * AppServiceProvider when SMS_DRIVER is set.
 */
class LogSmsSender implements SmsSender
{
    public function send(string $mobile, string $message): void
    {
        Log::info('[SMS] to '.mask_mobile($mobile).': '.$message);
    }
}
