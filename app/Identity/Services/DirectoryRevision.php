<?php

namespace App\Identity\Services;

use stdClass;

final class DirectoryRevision
{
    /** Incluir los campos editables permite detectar dos correcciones en el mismo segundo. */
    public static function of(stdClass $entry): string
    {
        return hash('sha256', json_encode([
            $entry->id, $entry->name, $entry->country ?? null, $entry->contact ?? null, $entry->updated_at,
        ], JSON_THROW_ON_ERROR));
    }

    public static function present(stdClass $entry): stdClass
    {
        $entry->revision = self::of($entry);
        unset($entry->updated_at);

        return $entry;
    }
}
