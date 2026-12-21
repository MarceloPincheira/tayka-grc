<?php

namespace App\Identity\Data;

use Illuminate\Http\UploadedFile;
use Spatie\LaravelData\Data;

final class GroupLogoData extends Data
{
    public function __construct(
        public int $revision,
        public string $alignment,
        public int $width,
        public ?UploadedFile $logo = null,
    ) {}

    /** @return array<string, string> */
    public static function revisionRules(): array
    {
        return [
            'id' => 'missing', 'actor' => 'missing', 'actor_id' => 'missing', 'user_id' => 'missing',
            'company_id' => 'missing', 'group_id' => 'missing',
            'revision' => 'required|integer|min:0',
        ];
    }

    /** @return array<string, string|list<string>> */
    public static function rules(): array
    {
        return self::revisionRules() + [
            'alignment' => 'required|string|in:left,center,right',
            'width' => 'required|integer|between:40,320',
            'logo' => [
                'bail', 'nullable', 'file', 'max:2048', 'extensions:jpg,jpeg,png', 'mimetypes:image/jpeg,image/png',
                'dimensions:min_width=1,min_height=1,max_width=4096,max_height=4096',
            ],
        ];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'alignment.*' => 'Elige izquierda, centro o derecha.',
            'width.*' => 'Indica un ancho entero entre 40 y 320 píxeles.',
            'logo.max' => 'El logo debe pesar como máximo 2 MiB.',
            'logo.dimensions' => 'Elige una imagen de hasta 4096 píxeles por lado.',
            'logo.*' => 'Elige una imagen PNG o JPEG de hasta 2 MiB.',
        ];
    }
}
