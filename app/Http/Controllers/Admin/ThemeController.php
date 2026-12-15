<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RestaurantTheme;
use App\Models\ThemePreset;
use App\Services\ThemeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Platform default theme presets offered to every restaurant. */
class ThemeController extends Controller
{
    public function index()
    {
        return view('admin.themes.index', ['themes' => ThemePreset::orderByDesc('is_default')->orderBy('name')->get()]);
    }

    public function create()
    {
        return view('admin.themes.form', ['theme' => new ThemePreset(['settings' => ThemeService::FALLBACK, 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        ThemePreset::create($this->validated($request));

        return redirect()->route('admin.themes.index')->with('success', 'Theme preset created.');
    }

    public function edit(ThemePreset $theme)
    {
        return view('admin.themes.form', compact('theme'));
    }

    public function update(Request $request, ThemePreset $theme)
    {
        $theme->update($this->validated($request, $theme->id));

        return redirect()->route('admin.themes.index')->with('success', 'Theme preset updated.');
    }

    public function destroy(ThemePreset $theme)
    {
        if ($theme->is_default) {
            return back()->with('error', 'The default theme cannot be deleted.');
        }
        $theme->delete();

        return back()->with('success', 'Theme preset deleted.');
    }

    public function makeDefault(ThemePreset $theme)
    {
        DB::transaction(function () use ($theme) {
            ThemePreset::query()->update(['is_default' => false]);
            $theme->update(['is_default' => true, 'is_active' => true]);
        });

        return back()->with('success', $theme->name.' is now the platform default theme for new restaurants.');
    }

    private function validated(Request $request, ?int $ignore = null): array
    {
        $hex = ['required', 'regex:/^#[0-9a-fA-F]{6}$/'];
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('theme_presets', 'name')->ignore($ignore)],
            'settings.primary_color' => $hex,
            'settings.secondary_color' => $hex,
            'settings.background_color' => $hex,
            'settings.text_color' => $hex,
            'settings.button_color' => $hex,
            'settings.font_family' => ['required', Rule::in(RestaurantTheme::FONTS)],
            'settings.card_style' => ['required', Rule::in(RestaurantTheme::CARD_STYLES)],
            'settings.header_style' => ['required', Rule::in(RestaurantTheme::HEADER_STYLES)],
            'settings.mode' => ['required', 'in:light,dark'],
        ]);

        return [
            'name' => $data['name'],
            'slug' => Str::slug($data['name']),
            'settings' => $data['settings'],
            'is_active' => $request->boolean('is_active'),
        ];
    }
}
