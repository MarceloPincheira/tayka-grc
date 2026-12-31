<?php

namespace App\Identity\Models;

use Illuminate\Database\Eloquent\Model;
use UnexpectedValueException;

final class GroupLogo extends Model
{
    private const MAX_SIDE = 320;

    protected $hidden = ['image'];

    protected function casts(): array
    {
        return ['image' => 'encrypted'];
    }

    public static function configured(): bool
    {
        return self::query()->whereNotNull('image')->exists();
    }

    public static function current(bool $lock = false): ?self
    {
        $query = self::query();
        if ($lock) {
            // También se bloquea la fila sin imagen para no mezclar dos revisiones al emitir.
            $query->sharedLock();
        }
        $logo = $query->sole();

        return $logo->pixel_width === null ? null : $logo;
    }

    /** @return array{url:?string,alignment:string,width:int,revision:int} */
    public static function settings(): array
    {
        $logo = self::query()->sole(['pixel_width', 'alignment', 'width', 'revision']);

        return [
            'url' => $logo->pixel_width === null ? null : '/organizacion/grupo/logo?v='.$logo->revision,
            'alignment' => $logo->alignment,
            'width' => $logo->width,
            'revision' => $logo->revision,
        ];
    }

    public function png(): string
    {
        return $this->image ?? throw new UnexpectedValueException('La organización no tiene un logo configurado.');
    }

    public function displayWidth(): int
    {
        return max(1, min($this->width, (int) round(self::MAX_SIDE * $this->pixel_width / $this->pixel_height)));
    }

    public function displayHeight(): int
    {
        return max(1, min(self::MAX_SIDE, (int) round($this->width * $this->pixel_height / $this->pixel_width)));
    }
}
