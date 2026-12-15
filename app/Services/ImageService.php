<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Secure image storage: every upload is decoded and re-encoded with GD.
 * This strips EXIF/metadata and any payload appended to the file, normalises
 * the format, and resizes to a sane maximum. The original bytes are never stored.
 */
class ImageService
{
    public function store(UploadedFile $file, string $directory, int $maxWidth = 1600, int $maxHeight = 1600): string
    {
        $data = @file_get_contents($file->getRealPath());
        $info = $data ? @getimagesizefromstring($data) : false;

        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw new RuntimeException('Unsupported image file.');
        }

        $src = @imagecreatefromstring($data);
        if (! $src) {
            throw new RuntimeException('The image could not be processed.');
        }

        [$w, $h] = [imagesx($src), imagesy($src)];
        $ratio = min(1, $maxWidth / $w, $maxHeight / $h);
        $nw = max(1, (int) round($w * $ratio));
        $nh = max(1, (int) round($h * $ratio));

        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

        ob_start();
        imagewebp($dst, null, 82);
        $encoded = ob_get_clean();
        imagedestroy($src);
        imagedestroy($dst);

        $path = trim($directory, '/').'/'.date('Y/m').'/'.Str::random(40).'.webp';
        Storage::disk('public')->put($path, $encoded);

        return $path;
    }

    public function replace(?string $oldPath, UploadedFile $file, string $directory, int $maxWidth = 1600, int $maxHeight = 1600): string
    {
        $new = $this->store($file, $directory, $maxWidth, $maxHeight);
        $this->delete($oldPath);

        return $new;
    }

    public function delete(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    /** Shared validation rule set for image uploads. */
    public static function rules(bool $required = false, ?string $dimensions = 'min_width=100,min_height=100,max_width=6000,max_height=6000'): array
    {
        return array_values(array_filter([
            $required ? 'required' : 'nullable',
            'file',
            'image',
            'mimes:'.config('myrestaurant.images.mimes'),
            'max:'.config('myrestaurant.images.max_kb'),
            $dimensions ? 'dimensions:'.$dimensions : null,
        ]));
    }
}
