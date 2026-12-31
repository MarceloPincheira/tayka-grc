<?php

namespace App\Compliance\Services;

use App\Identity\Models\GroupLogo;
use Illuminate\Contracts\Encryption\DecryptException;
use UnexpectedValueException;

/** Instantánea de presentación compartida entre la emisión Word y la copia Markdown. */
final readonly class DocumentLogo
{
    public const ALT = 'Logo de la organización';

    public string $fingerprint;

    private function __construct(
        public string $png,
        public string $alignment,
        public int $width,
        public int $height,
    ) {
        $this->fingerprint = hash('sha256', "$alignment:$width:$height:".$png);
    }

    public static function current(bool $lock = false): ?self
    {
        $logo = GroupLogo::current($lock);
        if (! $logo) {
            return null;
        }

        try {
            $png = $logo->png();
        } catch (DecryptException|UnexpectedValueException) {
            abort(409, 'No se pudo comprobar el logo de la organización.');
        }
        abort_unless(str_starts_with($png, "\x89PNG\r\n\x1a\n") && in_array($logo->alignment, ['left', 'center', 'right'], true),
            409, 'El logo de la organización no es válido.');

        return new self($png, $logo->alignment, $logo->displayWidth(), $logo->displayHeight());
    }

    public function markdown(string $source): string
    {
        $image = base64_encode($this->png);

        return '<p align="'.$this->alignment.'"><img alt="'.self::ALT.'" width="'.$this->width.'" height="'.$this->height
            .'" src="data:image/png;base64,'.$image.'"></p>'."\n\n".$source;
    }
}
