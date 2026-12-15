<?php

namespace App\Http\Controllers\Owner;

use App\Models\RestaurantTheme;
use App\Models\ThemePreset;
use App\Services\ThemeService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ThemeController extends OwnerController
{
    public function edit(ThemeService $themes)
    {
        $restaurant = $this->restaurant()->load('profile', 'theme');

        return view('owner.theme', [
            'restaurant' => $restaurant,
            'settings' => $themes->settingsFor($restaurant),
            'presets' => ThemePreset::where('is_active', true)->orderByDesc('is_default')->orderBy('name')->get(),
            'currentPreset' => $restaurant->theme?->theme_preset_id,
        ]);
    }

    public function update(Request $request)
    {
        $hex = ['required', 'regex:/^#[0-9a-fA-F]{6}$/'];
        $data = $request->validate([
            'theme_preset_id' => ['nullable', Rule::exists('theme_presets', 'id')->where('is_active', true)],
            'primary_color' => $hex,
            'secondary_color' => $hex,
            'background_color' => $hex,
            'text_color' => $hex,
            'button_color' => $hex,
            'font_family' => ['required', Rule::in(RestaurantTheme::FONTS)],
            'card_style' => ['required', Rule::in(RestaurantTheme::CARD_STYLES)],
            'header_style' => ['required', Rule::in(RestaurantTheme::HEADER_STYLES)],
            'mode' => ['required', 'in:light,dark'],
        ]);

        $this->restaurant()->theme()->updateOrCreate(['restaurant_id' => $this->restaurant()->id], $data);

        return back()->with('success', 'Theme saved. Your public page is updated.');
    }
}
