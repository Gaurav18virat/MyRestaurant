<?php

namespace App\Http\Controllers\Owner;

use App\Models\Restaurant;
use App\Models\RestaurantCategory;
use App\Services\AuditLogger;
use App\Services\ImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

class ProfileController extends OwnerController
{
    public function edit()
    {
        return view('owner.profile', [
            'restaurant' => $this->restaurant()->load('profile', 'category'),
            'categories' => RestaurantCategory::active()->get(),
            'timezones' => \DateTimeZone::listIdentifiers(),
        ]);
    }

    public function update(Request $request)
    {
        $restaurant = $this->restaurant();
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'restaurant_category_id' => ['required', Rule::exists('restaurant_categories', 'id')],
            'description' => ['nullable', 'string', 'max:2000'],
            'phone' => ['nullable', 'regex:/^[0-9+\-\s]{6,20}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'timezone' => ['required', 'timezone:all'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'facebook_url' => ['nullable', 'url:https,http', 'max:255'],
            'instagram_url' => ['nullable', 'url:https,http', 'max:255'],
            'twitter_url' => ['nullable', 'url:https,http', 'max:255'],
            'website_url' => ['nullable', 'url:https,http', 'max:255'],
            'whatsapp_number' => ['nullable', 'regex:/^[0-9+]{8,15}$/'],
        ]);

        $old = $restaurant->only(['name', 'address', 'city']);
        $restaurant->fill([
            'name' => $data['name'],
            'restaurant_category_id' => $data['restaurant_category_id'],
            'address' => $data['address'],
            'city' => $data['city'],
            'timezone' => $data['timezone'],
        ]);
        if ($restaurant->isDirty('name')) {
            $restaurant->slug = Restaurant::uniqueSlug($data['name'], $restaurant->id);
        }
        $restaurant->save();

        $restaurant->profile()->updateOrCreate(['restaurant_id' => $restaurant->id], collect($data)->only([
            'description', 'phone', 'email', 'latitude', 'longitude', 'facebook_url', 'instagram_url',
            'twitter_url', 'website_url', 'whatsapp_number',
        ])->all());

        AuditLogger::log('restaurant.profile_updated', $restaurant, $old, $restaurant->only(['name', 'address', 'city']));

        return back()->with('success', 'Restaurant profile updated.');
    }

    public function uploadImage(Request $request, string $type, ImageService $images)
    {
        $dimensions = $type === 'logo'
            ? 'min_width=100,min_height=100,max_width=4000,max_height=4000'
            : 'min_width=600,min_height=250,max_width=8000,max_height=6000';
        $request->validate(['image' => ImageService::rules(true, $dimensions)], [
            'image.dimensions' => $type === 'logo' ? 'Logo must be at least 100×100 px.' : 'Cover image must be at least 600×250 px.',
        ]);

        $profile = $this->restaurant()->profile()->firstOrCreate(['restaurant_id' => $this->restaurant()->id]);
        $column = $type.'_path';

        try {
            $path = $images->replace($profile->$column, $request->file('image'), 'restaurants/'.$this->restaurant()->id.'/'.$type,
                $type === 'logo' ? 600 : 1920, $type === 'logo' ? 600 : 1080);
        } catch (RuntimeException $e) {
            return $this->fail($e->getMessage());
        }

        $profile->update([$column => $path]);

        return $this->respond(ucfirst($type).' updated.', ['url' => $profile->{$type.'Url'}()]);
    }

    public function deleteImage(string $type, ImageService $images)
    {
        $profile = $this->restaurant()->profile;
        $column = $type.'_path';
        $images->delete($profile->$column);
        $profile->update([$column => null]);

        return $this->respond(ucfirst($type).' removed.');
    }

    public function password(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password:web'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);
        $request->user()->update(['password' => Hash::make($request->password)]);
        AuditLogger::log('account.password_changed', $request->user());

        return back()->with('success', 'Password changed successfully.');
    }

    private function fail(string $message)
    {
        if (request()->expectsJson()) {
            return response()->json(['message' => $message], 422);
        }

        return back()->with('error', $message);
    }
}
