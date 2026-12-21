<?php

namespace App\Identity\Actions;

use App\Identity\Data\ProfilePhotoData;
use App\Identity\Models\ProfilePhoto;
use App\Identity\Policies\ProfilePolicy;
use App\Identity\Services\JpegOrientation;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class ManageProfilePhoto
{
    public function save(User $actor, int $sessionVersion, ProfilePhotoData $data): void
    {
        $jpeg = $this->thumbnail($data->photo);

        DB::transaction(function () use ($actor, $sessionVersion, $jpeg) {
            $user = ProfilePolicy::lock($actor, $sessionVersion);
            ProfilePhoto::upsert([
                'user_id' => $user->id, 'version' => (string) Str::uuid(), 'jpeg' => $jpeg,
            ], ['user_id'], ['version', 'jpeg']);
            Audit::record('profile.photo_saved', 'user', $user->id);
        });
    }

    public function remove(User $actor, int $sessionVersion): void
    {
        DB::transaction(function () use ($actor, $sessionVersion) {
            $user = ProfilePolicy::lock($actor, $sessionVersion);
            if (ProfilePhoto::whereKey($user->id)->delete()) {
                Audit::record('profile.photo_deleted', 'user', $user->id);
            }
        });
    }

    private function thumbnail(UploadedFile $file): string
    {
        $path = $file->getPathname();
        $png = strtolower($file->getClientOriginalExtension()) === 'png';
        $source = $png ? @imagecreatefrompng($path) : @imagecreatefromjpeg($path);
        if (! $source) {
            throw ValidationException::withMessages(['photo' => 'No se pudo leer la foto. Elige otro archivo JPEG o PNG.']);
        }

        $side = min(imagesx($source), imagesy($source));
        $size = min(320, $side);
        $x = intdiv(imagesx($source) - $side, 2);
        $y = intdiv(imagesy($source) - $side, 2);
        $image = imagecreatetruecolor($size, $size);
        if (! $image) {
            throw new RuntimeException('No se pudo generar la foto de perfil.');
        }
        imagefill($image, 0, 0, 0xFFFFFF);
        imagecopyresampled($image, $source, 0, 0, $x, $y, $size, $size, $side, $side);
        unset($source);
        if (! $png) {
            $image = JpegOrientation::apply($image, $path);
        }

        ob_start();
        try {
            if (! imagejpeg($image, null, 88) || ! ($jpeg = ob_get_contents())) {
                throw new RuntimeException('No se pudo generar la foto de perfil.');
            }

            return base64_encode($jpeg);
        } finally {
            ob_end_clean();
        }
    }
}
