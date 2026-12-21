<?php

namespace App\Compliance\Models;

use Illuminate\Database\Eloquent\Model;

final class ControlSupport extends Model
{
    protected $table = 'control_support';

    public $timestamps = false;

    public static function link(int $decision, int $version): void
    {
        self::query()->insertOrIgnore([
            'decision_id' => $decision,
            'version_id' => $version,
            'created_at' => now(),
        ]);
    }
}
