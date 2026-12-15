<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Storage;

trait HasImage
{
    public function imageUrl(): ?string
    {
        $path = $this->{$this->imageColumn ?? 'image_path'} ?? null;

        return $path ? Storage::disk('public')->url($path) : null;
    }
}
