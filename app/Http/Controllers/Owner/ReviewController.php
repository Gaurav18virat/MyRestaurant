<?php

namespace App\Http\Controllers\Owner;

use App\Models\Review;
use Illuminate\Http\Request;

/** Owners can read their reviews; moderation is done by the platform admin. */
class ReviewController extends OwnerController
{
    public function index(Request $request)
    {
        $base = Review::forRestaurant($this->restaurant());

        return view('owner.reviews', [
            'reviews' => (clone $base)->when($request->rating, fn ($q, $r) => $q->where('rating', (int) $r))
                ->when($request->status, fn ($q, $s) => $q->where('status', $s))
                ->latest()->paginate(15)->withQueryString(),
            'average' => round((float) (clone $base)->where('status', 'approved')->avg('rating'), 1),
            'total' => (clone $base)->where('status', 'approved')->count(),
            'distribution' => (clone $base)->where('status', 'approved')->selectRaw('rating, COUNT(*) c')->groupBy('rating')->pluck('c', 'rating'),
        ]);
    }
}
