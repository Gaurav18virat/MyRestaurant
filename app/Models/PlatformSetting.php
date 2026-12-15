<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class PlatformSetting extends Model
{
    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        'site_name' => 'MyRestaurant',
        'tagline' => "Discover today's menu at restaurants near you",
        'support_email' => 'support@myrestaurant.test',
        'support_phone' => '',
        'auto_approve_reviews' => '0',
        'allow_registrations' => '1',
        'max_upload_kb' => '2048',
    ];

    public static function get(string $key, $default = null)
    {
        $all = Cache::rememberForever('platform_settings', fn () => static::query()->pluck('value', 'key')->all());

        return $all[$key] ?? $default ?? (self::DEFAULTS[$key] ?? null);
    }

    public static function put(string $key, $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget('platform_settings');
    }
}
