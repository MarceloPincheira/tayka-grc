<?php

namespace App\Identity\Actions;

use App\Identity\Data\GroupLogoData;
use App\Identity\Models\GroupLogo;
use App\Identity\Policies\AccessPolicy;
use App\Identity\Policies\ProfilePolicy;
use App\Identity\Services\JpegOrientation;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class ManageGroupLogo
{
    public function __construct(private AccessPolicy $policy) {}

    public function save(User $actor, int $sessionVersion, GroupLogoData $data): void
    {
        $image = $data->logo ? $this->normalize($data->logo) : [];
        DB::transaction(function () use ($actor, $sessionVersion, $data, $image) {
            $logo = $this->lock($actor, $sessionVersion, $data->revision);
            if ($logo->pixel_width === null && ! $image) {
                throw ValidationException::withMessages(['logo' => 'Selecciona el logo de la organización en PNG o JPEG.']);
            }
            $event = match (true) {
                $logo->pixel_width === null => 'group.logo.created',
                (bool) $image => 'group.logo.replaced',
                default => 'group.logo.updated',
            };
            $logo->forceFill($image + ['alignment' => $data->alignment, 'width' => $data->width]);
            $this->record($logo, $event);
        });
    }

    public function remove(User $actor, int $sessionVersion, int $revision): void
    {
        DB::transaction(function () use ($actor, $sessionVersion, $revision) {
            $logo = $this->lock($actor, $sessionVersion, $revision);
            if ($logo->pixel_width !== null) {
                $logo->forceFill([
                    'image' => null, 'pixel_width' => null, 'pixel_height' => null, 'alignment' => 'left', 'width' => 160,
                ]);
                $this->record($logo, 'group.logo.removed');
            }
        });
    }

    private function lock(User $actor, int $sessionVersion, int $revision): GroupLogo
    {
        abort_unless($this->policy->manageGroupLogo(ProfilePolicy::lock($actor, $sessionVersion)), 403);
        $logo = GroupLogo::query()->lockForUpdate()->sole();
        if ($logo->revision !== $revision) {
            throw ValidationException::withMessages(['revision' => 'El logo de la organización cambió. Actualiza la página antes de editar.']);
        }

        return $logo;
    }

    private function record(GroupLogo $logo, string $event): void
    {
        $logo->revision++;
        $logo->saveOrFail();
        Audit::record($event, 'group_logo', $logo->id, $logo->only('revision', 'alignment', 'width'));
    }

    /** @return array{image:string,pixel_width:int,pixel_height:int} */
    private function normalize(UploadedFile $file): array
    {
        $path = $file->getPathname();
        $isPng = strtolower($file->getClientOriginalExtension()) === 'png';
        $source = $isPng ? @imagecreatefrompng($path) : @imagecreatefromjpeg($path);
        if (! $source) {
            throw ValidationException::withMessages(['logo' => 'No se pudo leer el logo. Elige otro archivo PNG o JPEG.']);
        }

        $scale = min(1, 1024 / max(imagesx($source), imagesy($source)));
        $width = max(1, (int) round(imagesx($source) * $scale));
        $height = max(1, (int) round(imagesy($source) * $scale));
        $image = imagecreatetruecolor($width, $height);
        if (! $image) {
            throw new RuntimeException('No se pudo generar el logo de la organización.');
        }
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagecopyresampled($image, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));
        unset($source);
        if (! $isPng) {
            $image = JpegOrientation::apply($image, $path);
        }

        ob_start();
        try {
            if (! imagepng($image) || ! ($png = ob_get_contents())) {
                throw new RuntimeException('No se pudo generar el logo de la organización.');
            }

            return ['image' => $png, 'pixel_width' => imagesx($image), 'pixel_height' => imagesy($image)];
        } finally {
            ob_end_clean();
        }
    }
}
