<?php

use App\Models\PlatformSetting;

if (! function_exists('money')) {
    function money($amount, bool $decimals = true): string
    {
        $symbol = config('myrestaurant.currency_symbol', '₹');
        $amount = (float) $amount;
        $sign = $amount < 0 ? '-' : '';

        return $sign.$symbol.indian_number(abs($amount), $decimals ? 2 : 0);
    }
}

if (! function_exists('indian_number')) {
    /** 1234567.5 => 12,34,567.50 (Indian digit grouping, no intl extension required). */
    function indian_number(float $n, int $decimals = 2): string
    {
        $formatted = number_format($n, $decimals, '.', '');
        [$int, $dec] = array_pad(explode('.', $formatted), 2, null);
        if (strlen($int) > 3) {
            $last3 = substr($int, -3);
            $rest = substr($int, 0, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $int = $rest.','.$last3;
        }
        if ($dec !== null && (int) $dec === 0 && $decimals > 0) {
            return $int;
        }

        return $dec !== null ? $int.'.'.$dec : $int;
    }
}

if (! function_exists('mask_mobile')) {
    function mask_mobile(?string $mobile): string
    {
        if (! $mobile) {
            return '';
        }

        return strlen($mobile) > 4 ? str_repeat('•', strlen($mobile) - 4).substr($mobile, -4) : $mobile;
    }
}

if (! function_exists('setting')) {
    function setting(string $key, $default = null)
    {
        try {
            return PlatformSetting::get($key, $default);
        } catch (\Throwable) {
            return $default ?? (PlatformSetting::DEFAULTS[$key] ?? null);
        }
    }
}

if (! function_exists('normalize_mobile')) {
    /** Keep digits only and drop an Indian +91 / 0 prefix so one person = one account. */
    function normalize_mobile(?string $mobile): string
    {
        $digits = preg_replace('/\D+/', '', (string) $mobile);
        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            $digits = substr($digits, 2);
        } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        return $digits;
    }
}
