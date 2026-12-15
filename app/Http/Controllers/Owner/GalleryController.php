<?php

namespace App\Http\Controllers\Owner;

use App\Models\GalleryImage;
use App\Services\ImageService;
use Illuminate\Http\Request;
use RuntimeException;

class GalleryController extends OwnerController
{
    public function __construct(private ImageService $images)
    {
    }

    public function index()
    {
        return view('owner.gallery', ['images' => $this->restaurant()->gallery()->paginate(24)]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'images' => ['required', 'array', 'min:1', 'max:10'],
            'images.*' => ImageService::rules(true, 'min_width=300,min_height=300,max_width=8000,max_height=8000'),
            'caption' => ['nullable', 'string', 'max:150'],
        ], ['images.max' => 'You can upload up to 10 photos at a time.']);

        $count = 0;
        foreach ($request->file('images') as $file) {
            try {
                $path = $this->images->store($file, 'restaurants/'.$this->restaurant()->id.'/gallery', 1600, 1600);
                $this->restaurant()->gallery()->create(['image_path' => $path, 'caption' => $request->caption]);
                $count++;
            } catch (RuntimeException) {
                // skip unreadable file, report below
            }
        }

        return back()->with($count ? 'success' : 'error', $count ? $count.' photo(s) uploaded.' : 'No photos could be processed.');
    }

    public function destroy(GalleryImage $image)
    {
        $this->images->delete($image->image_path);
        $image->delete();

        return $this->respond('Photo deleted.');
    }
}
