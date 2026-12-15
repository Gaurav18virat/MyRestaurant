<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlatformSetting;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function edit()
    {
        $settings = collect(PlatformSetting::DEFAULTS)->mapWithKeys(fn ($v, $k) => [$k => setting($k, $v)]);

        return view('admin.settings', compact('settings'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'site_name' => ['required', 'string', 'max:60'],
            'tagline' => ['nullable', 'string', 'max:160'],
            'support_email' => ['nullable', 'email', 'max:255'],
            'support_phone' => ['nullable', 'string', 'max:20'],
        ]);
        $data['auto_approve_reviews'] = $request->boolean('auto_approve_reviews') ? '1' : '0';
        $data['allow_registrations'] = $request->boolean('allow_registrations') ? '1' : '0';

        foreach ($data as $key => $value) {
            PlatformSetting::put($key, $value);
        }
        AuditLogger::log('admin.settings_updated', null, [], $data);

        return back()->with('success', 'Platform settings saved.');
    }
}
