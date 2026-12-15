<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Services\AuditLogger;
use App\Services\ImageService;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->status, ['pending', 'approved', 'rejected'], true) ? $request->status : 'pending';

        return view('admin.reviews', [
            'status' => $status,
            'reviews' => Review::with('restaurant')->where('status', $status)
                ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('title', 'like', "%$s%")->orWhere('customer_name', 'like', "%$s%")))
                ->latest()->paginate(15)->withQueryString(),
            'counts' => Review::selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function update(Request $request, Review $review)
    {
        $data = $request->validate(['status' => ['required', 'in:approved,rejected,pending']]);
        $old = $review->status;
        $review->update($data);
        AuditLogger::log('admin.review_'.$data['status'], $review, ['status' => $old], $data);

        return $this->done('Review '.$data['status'].'.');
    }

    public function destroy(Review $review, ImageService $images)
    {
        AuditLogger::log('admin.review_deleted', $review, $review->only(['title', 'rating']));
        $images->delete($review->photo_path);
        $review->update(['photo_path' => null]);
        $review->delete();

        return $this->done('Review deleted.');
    }

    private function done(string $msg)
    {
        return request()->expectsJson() ? response()->json(['message' => $msg]) : back()->with('success', $msg);
    }
}
