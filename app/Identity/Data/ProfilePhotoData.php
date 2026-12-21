<?php

namespace App\Identity\Data;

use Illuminate\Http\UploadedFile;
use Spatie\LaravelData\Data;

final class ProfilePhotoData extends Data
{
    public function __construct(public UploadedFile $photo) {}

    /** @return array<string, list<string>> */
    public static function rules(): array
    {
        return [
            'photo' => [
                'bail', 'required', 'file', 'max:2048', 'extensions:jpg,jpeg,png', 'mimetypes:image/jpeg,image/png',
                'dimensions:min_width=1,min_height=1,max_width=4096,max_height=4096',
            ],
        ];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'photo.max' => 'La foto debe pesar como máximo 2 MB.',
            'photo.dimensions' => 'Elige una foto válida de hasta 4096 píxeles por lado.',
            'photo.*' => 'Elige una foto en formato JPEG o PNG de hasta 2 MB.',
        ];
    }
}
