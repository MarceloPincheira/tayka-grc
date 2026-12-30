<?php

namespace App\Assistance\Data;

use Illuminate\Http\UploadedFile;
use Spatie\LaravelData\Data;

final class UploadData extends Data
{
    /** @param list<UploadedFile> $files
     * @param list<string> $paths */
    public function __construct(public int $company, public array $files, public array $paths = []) {}

    /** @return array<string,string> */
    public static function rules(): array
    {
        return ['company' => 'required|integer|min:1', 'files' => 'required|array|list|min:1|max:20', 'files.*' => 'required|file|max:10240', 'paths' => 'sometimes|array|list|max:20', 'paths.*' => 'string|max:500'];
    }
}
