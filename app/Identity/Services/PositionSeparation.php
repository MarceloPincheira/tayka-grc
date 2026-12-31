<?php

namespace App\Identity\Services;

use Illuminate\Validation\ValidationException;

final class PositionSeparation
{
    public static function ensure(?int $owner, ?int $custodian, string $field): void
    {
        if ($owner !== null && $owner === $custodian) {
            throw ValidationException::withMessages([
                $field => 'La ejecución (R) y la responsabilidad final (A) requieren cargos distintos.',
            ]);
        }
    }
}
