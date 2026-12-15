<?php

namespace App\Services;

use App\Models\CustomerOtp;
use App\Services\Sms\SmsSender;
use Illuminate\Support\Facades\Hash;

/**
 * Mobile OTP for customer Khata access.
 * OTPs are stored hashed, expire quickly, allow limited attempts and are single-use.
 */
class OtpService
{
    public function __construct(private SmsSender $sms)
    {
    }

    /** Returns the plain code (only used to display it in local/demo mode). */
    public function send(string $mobile): string
    {
        $length = config('myrestaurant.otp.length', 6);
        $code = str_pad((string) random_int(0, (10 ** $length) - 1), $length, '0', STR_PAD_LEFT);

        // Invalidate earlier unused codes for this number.
        CustomerOtp::where('mobile', $mobile)->whereNull('consumed_at')->update(['consumed_at' => now()]);

        CustomerOtp::create([
            'mobile' => $mobile,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(config('myrestaurant.otp.ttl_minutes', 5)),
            'ip_address' => request()->ip(),
        ]);

        $this->sms->send($mobile, "Your MyRestaurant Khata verification code is {$code}. It expires in "
            .config('myrestaurant.otp.ttl_minutes', 5).' minutes. Do not share it.');

        return $code;
    }

    public function verify(string $mobile, string $code): bool
    {
        $otp = CustomerOtp::where('mobile', $mobile)->whereNull('consumed_at')->latest('id')->first();

        if (! $otp || $otp->expires_at->isPast() || $otp->attempts >= config('myrestaurant.otp.max_attempts', 5)) {
            return false;
        }

        $otp->increment('attempts');

        if (! Hash::check($code, $otp->code_hash)) {
            return false;
        }

        $otp->update(['consumed_at' => now()]);

        return true;
    }
}
