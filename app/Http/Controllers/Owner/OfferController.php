<?php

namespace App\Http\Controllers\Owner;

use App\Models\Offer;
use App\Services\ImageService;
use Illuminate\Http\Request;

class OfferController extends OwnerController
{
    public function __construct(private ImageService $images)
    {
    }

    public function index()
    {
        return view('owner.offers.index', [
            'offers' => $this->restaurant()->offers()->latest()->paginate(12),
            'today' => $this->restaurant()->today(),
        ]);
    }

    public function create()
    {
        $today = $this->restaurant()->today();

        return view('owner.offers.form', ['offer' => new Offer(['discount_type' => 'percentage', 'is_active' => true, 'start_date' => $today, 'end_date' => $today])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        if ($request->hasFile('image')) {
            $data['image_path'] = $this->images->store($request->file('image'), 'restaurants/'.$this->restaurant()->id.'/offers', 1400, 1000);
        }
        $this->restaurant()->offers()->create($data);

        return redirect()->route('owner.offers.index')->with('success', 'Offer created.');
    }

    public function edit(Offer $offer)
    {
        return view('owner.offers.form', compact('offer'));
    }

    public function update(Request $request, Offer $offer)
    {
        $data = $this->validated($request);
        if ($request->hasFile('image')) {
            $data['image_path'] = $this->images->replace($offer->image_path, $request->file('image'), 'restaurants/'.$this->restaurant()->id.'/offers', 1400, 1000);
        } elseif ($request->boolean('remove_image')) {
            $this->images->delete($offer->image_path);
            $data['image_path'] = null;
        }
        $offer->update($data);

        return redirect()->route('owner.offers.index')->with('success', 'Offer updated.');
    }

    public function destroy(Offer $offer)
    {
        $this->images->delete($offer->image_path);
        $offer->delete();

        return back()->with('success', 'Offer deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'discount_type' => ['required', 'in:percentage,fixed'],
            'discount_value' => ['required', 'numeric', 'min:1', $request->discount_type === 'percentage' ? 'max:100' : 'max:999999'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'image' => ImageService::rules(),
        ]);
        unset($data['image']);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
