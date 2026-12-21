<?php

namespace App\Diligence\Data;

use Spatie\LaravelData\Data;

final class DeliveryData extends Data
{
    public function __construct(public string $sent_at, public bool $confirmed) {}

    /** @return array<string, string> */
    public static function rules(): array
    {
        return ['sent_at' => 'required|string|date|before_or_equal:now', 'confirmed' => 'accepted'];
    }
}
