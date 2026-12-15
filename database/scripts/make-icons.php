<?php

// Generates the PWA icons with GD: php database/scripts/make-icons.php
$out = __DIR__.'/../../public/icons';
@mkdir($out, 0775, true);

function mr_icon(int $size, bool $maskable, string $file): void
{
    $im = imagecreatetruecolor($size, $size);
    imagesavealpha($im, true);
    imagefill($im, 0, 0, imagecolorallocatealpha($im, 0, 0, 0, 127));

    // diagonal orange gradient
    for ($y = 0; $y < $size; $y++) {
        $t = $y / $size;
        $c = imagecolorallocate($im, 255, (int) (122 - 61 * $t), (int) (69 - 69 * $t));
        imageline($im, 0, $y, $size, $y, $c);
    }

    if (! $maskable) {
        // rounded corners
        $r = (int) ($size * 0.22);
        $clear = imagecolorallocatealpha($im, 0, 0, 0, 127);
        imagealphablending($im, false);
        for ($x = 0; $x < $r; $x++) {
            for ($y = 0; $y < $r; $y++) {
                if (($r - $x) ** 2 + ($r - $y) ** 2 > $r ** 2) {
                    foreach ([[$x, $y], [$size - 1 - $x, $y], [$x, $size - 1 - $y], [$size - 1 - $x, $size - 1 - $y]] as [$px, $py]) {
                        imagesetpixel($im, $px, $py, $clear);
                    }
                }
            }
        }
        imagealphablending($im, true);
    }

    // fork & knife glyph made of simple shapes
    $white = imagecolorallocate($im, 255, 255, 255);
    $s = $maskable ? $size * 0.7 : $size;
    $o = ($size - $s) / 2;
    $w = (int) max(2, $s * 0.06);
    // fork
    $fx = (int) ($o + $s * 0.36);
    foreach ([-1, 0, 1] as $i) {
        imagefilledrectangle($im, (int) ($fx + $i * $s * 0.07 - $w / 2), (int) ($o + $s * 0.2), (int) ($fx + $i * $s * 0.07 + $w / 2), (int) ($o + $s * 0.42), $white);
    }
    imagefilledrectangle($im, (int) ($fx - $s * 0.09), (int) ($o + $s * 0.4), (int) ($fx + $s * 0.09), (int) ($o + $s * 0.47), $white);
    imagefilledrectangle($im, (int) ($fx - $w * 0.8), (int) ($o + $s * 0.45), (int) ($fx + $w * 0.8), (int) ($o + $s * 0.8), $white);
    // knife
    $kx = (int) ($o + $s * 0.64);
    imagefilledellipse($im, $kx, (int) ($o + $s * 0.36), (int) ($s * 0.16), (int) ($s * 0.36), $white);
    imagefilledrectangle($im, (int) ($kx - $s * 0.08), (int) ($o + $s * 0.36), $kx, (int) ($o + $s * 0.56), $white);
    imagefilledrectangle($im, (int) ($kx - $w * 0.8), (int) ($o + $s * 0.5), (int) ($kx + $w * 0.8), (int) ($o + $s * 0.8), $white);

    imagepng($im, $file);
    imagedestroy($im);
}

mr_icon(192, false, $out.'/icon-192.png');
mr_icon(512, false, $out.'/icon-512.png');
mr_icon(512, true, $out.'/icon-maskable-512.png');
mr_icon(180, true, $out.'/apple-touch-icon.png');
copy($out.'/icon-192.png', __DIR__.'/../../public/favicon.png');
echo "Icons written to public/icons\n";
