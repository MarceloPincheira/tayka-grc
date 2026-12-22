<?php

namespace App\Assistance\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\UnableToReadFile;

/** @property array<string,mixed>|null $details */
final class IntakeSource extends Model
{
    protected $hidden = ['object_key'];

    protected function casts(): array
    {
        return ['details' => 'encrypted:array'];
    }

    public function bytes(): string
    {
        try {
            $data = base64_decode(Crypt::decryptString(Storage::disk('private')->get($this->object_key)), true);
        } catch (DecryptException|UnableToReadFile) {
            abort(409, 'La fuente no está íntegra o disponible.');
        }
        abort_unless(is_string($data) && hash_equals($this->sha256, hash('sha256', $data)), 409);

        return $data;
    }
}
