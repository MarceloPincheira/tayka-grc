<?php

namespace App\Identity\Services;

use GdImage;
use RuntimeException;

final class JpegOrientation
{
    /** Corregir la orientación en la miniatura evita rotar el original a tamaño completo. */
    public static function apply(GdImage $image, string $path): GdImage
    {
        $orientation = (int) (@exif_read_data($path, 'IFD0')['Orientation'] ?? 1);
        if (in_array($orientation, [2, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        } elseif ($orientation === 4) {
            imageflip($image, IMG_FLIP_VERTICAL);
        }

        $rotated = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            5, 8 => imagerotate($image, 90, 0),
            6, 7 => imagerotate($image, -90, 0),
            default => $image,
        };

        return $rotated ?: throw new RuntimeException('No se pudo orientar la imagen.');
    }
}
