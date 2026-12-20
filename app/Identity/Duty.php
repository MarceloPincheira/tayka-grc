<?php

namespace App\Identity;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class Duty extends Model
{
    protected $guarded = ['id'];

    public $timestamps = false;

    public static function at(int $serviceId, string $severity, CarbonInterface $time): ?self
    {
        return self::query()->where('service_id', $serviceId)->where('severity', $severity)
            ->where('starts_at', '<=', $time)->where('ends_at', '>', $time)->first();
    }

    public static function schedule(array $fields): self
    {
        DB::table('services')->where('id', $fields['service_id'])->lockForUpdate()->firstOrFail();
        $busy = self::where('service_id', $fields['service_id'])->where('severity', $fields['severity'])
            ->where('starts_at', '<', $fields['ends_at'])->where('ends_at', '>', $fields['starts_at'])->exists();
        if ($busy) {
            throw ValidationException::withMessages(['starts_at' => 'Ya hay una guardia para ese servicio y gravedad durante el turno.']);
        }

        return self::create($fields);
    }
}
