<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\Review;
use App\Notifications\NewReviewReceived;
use App\Services\ImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

class ReviewController extends Controller
{
    public function store(Request $request, string $slug, ImageService $images)
    {
        $restaurant = Restaurant::publiclyVisible()->where('slug', $slug)->firstOrFail();

        // Honeypot: real users never fill the hidden "website" field.
        if ($request->filled('website')) {
            return back()->with('success', 'Thank you for your review!');
        }

        $data = $request->validate([
            'customer_name' => ['required', 'string', 'min:2', 'max:100'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'title' => ['required', 'string', 'min:3', 'max:150'],
            'body' => ['required', 'string', 'min:10', 'max:2000'],
            'photo' => ImageService::rules(false, 'min_width=200,min_height=200,max_width=8000,max_height=8000'),
        ]);

        // Duplicate / spam protection: one review per restaurant per device+IP per 24h,
        // and no identical text re-posted.
        $fingerprint = hash('sha256', $request->ip().'|'.$request->userAgent().'|'.$restaurant->id);
        $duplicate = Review::withTrashed()->where('restaurant_id', $restaurant->id)
            ->where(fn ($q) => $q->where('fingerprint', $fingerprint)->where('created_at', '>=', now()->subDay())
                ->orWhere(fn ($q2) => $q2->where('body', $data['body'])->where('title', $data['title'])))
            ->exists();
        if ($duplicate) {
            return back()->withErrors(['body' => 'You have already reviewed this restaurant recently.'])->withInput()->withFragment('reviews');
        }

        $photo = null;
        if ($request->hasFile('photo')) {
            try {
                $photo = $images->store($request->file('photo'), 'reviews/'.$restaurant->id, 1200, 1200);
            } catch (RuntimeException $e) {
                return back()->withErrors(['photo' => $e->getMessage()])->withInput();
            }
        }

        $autoApprove = setting('auto_approve_reviews', '0') === '1';
        $review = $restaurant->reviews()->create([
            'customer_id' => Auth::guard('customer')->id(),
            'customer_name' => strip_tags($data['customer_name']),
            'rating' => $data['rating'],
            'title' => strip_tags($data['title']),
            'body' => strip_tags($data['body']),
            'photo_path' => $photo,
            'status' => $autoApprove ? Review::STATUS_APPROVED : Review::STATUS_PENDING,
            'ip_address' => $request->ip(),
            'fingerprint' => $fingerprint,
        ]);

        $restaurant->owner?->notify(new NewReviewReceived($review->setRelation('restaurant', $restaurant)));

        return redirect()->to(route('restaurant.show', $restaurant->slug).'#reviews')->with('success',
            $autoApprove ? 'Thank you! Your review is live.' : 'Thank you! Your review will appear after moderation.');
    }
}
