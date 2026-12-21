<?php

namespace App\Workspace\Policies;

use App\Compliance\Policies\DocumentPolicy;
use App\Models\User;
use App\Workspace\Queries\InventoryQuery;
use Illuminate\Database\Query\Builder;
use Illuminate\Validation\ValidationException;

final class InventoryPolicy
{
    public const OWNED = ['assets', 'services', 'processes', 'contracts'];

    /** Campos del cargo y su referencia personal anterior, que se retira al reasignar. */
    public static function positionFields(string $type): array
    {
        if (! in_array($type, self::OWNED, true)) {
            return [];
        }

        return ['owner_position_id' => 'owner_id'] + ($type === 'assets' ? ['custodian_position_id' => 'custodian_id'] : []);
    }

    public static function editable(User $actor, string $type, int $id): object
    {
        abort_unless(in_array($type, self::OWNED, true), 404);
        $row = InventoryQuery::visible($actor, $type)->where('id', $id)->lockForUpdate()->firstOrFail();
        abort_unless($actor->allows('manage', 'inventory', null, $row->company_id), 403);
        if ($type === 'contracts' && $row->ends_on && $row->ends_on < today()->toDateString()) {
            throw ValidationException::withMessages(['contract' => 'El contrato ya terminó. Se conserva su historial.']);
        }

        return $row;
    }

    public static function versions(): Builder
    {
        $day = today()->toDateString();

        return DocumentPolicy::versions()->whereColumn('v.company_id', 'doc.company_id')
            ->whereNotNull('v.confirmed_at')->whereNull('v.damaged_at')
            ->where('v.valid_from', '<=', $day)->where('v.valid_until', '>=', $day)
            ->where(fn ($q) => $q->whereNull('v.obsolete_at')->orWhereDate('v.obsolete_at', '>', $day))
            ->where(fn ($q) => $q
                ->where(fn ($doc) => $doc->whereNull('doc.request_id')->where('v.status', 'published')->where('v.published_at', '<=', now()))
                ->orWhere(fn ($file) => $file->whereNotNull('doc.request_id')->where('v.status', 'approved')->where('v.reviewed_at', '<=', now())));
    }

    public static function requireVersion(User $actor, int $company, int $version): void
    {
        $row = self::versions()->where('v.company_id', $company)->where('v.id', $version)->sharedLock()->first();
        abort_unless($row && DocumentPolicy::download($actor, $row), 403);
    }
}
