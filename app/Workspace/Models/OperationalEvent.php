<?php

namespace App\Workspace\Models;

use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property array<string,mixed> $details
 * @property int|null $version_id
 * @property int|null $action_id
 */
final class OperationalEvent extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = ['details' => 'encrypted:array'];

    /** @return BelongsTo<User,$this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @param array<string,mixed> $data */
    public static function log(User $actor, int $company, string $source, int $id, string $kind, array $data): self
    {
        $event = self::create([
            'company_id' => $company, 'author_id' => $actor->id, 'source' => $source, 'source_id' => $id, 'kind' => $kind,
            'version_id' => $data['version'] ?? null, 'action_id' => $data['action'] ?? null, 'next_on' => $data['next'] ?? null,
            'details' => array_diff_key($data, array_flip(['version', 'action', 'next'])), 'created_at' => now(),
        ]);
        Audit::record('operations.'.$kind, $source, $id, ['event_id' => $event->id, 'company_id' => $company]);

        return $event;
    }
}
