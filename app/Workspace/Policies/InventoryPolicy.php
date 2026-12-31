<?php

namespace App\Workspace\Policies;

use App\Compliance\Policies\DocumentPolicy;
use App\Models\User;
use App\Workspace\Queries\InventoryQuery;
use App\Workspace\Queries\Scope;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class InventoryPolicy
{
    public const OWNED = ['assets', 'services', 'processes', 'contracts'];

    public const CLIENT_PROFILE_FIELDS = ['legal_name', 'tax_id', 'country', 'contact_name', 'contact_email', 'contact_phone'];

    public const CORRECTIONS = [
        'assets' => ['name', 'kind', 'sensitivity', 'criticality'],
        'services' => ['name'],
        'processes' => ['name'],
        'clients' => ['name', ...self::CLIENT_PROFILE_FIELDS],
        'contracts' => ['service', 'criticality', 'evaluation'],
        'integrations' => ['api', 'environment', 'data', 'operations', 'permissions'],
        'dependencias' => ['reason'],
    ];

    public static function revision(string $type, object $row): string
    {
        $values = array_map(fn ($key) => $row->{$key}, self::CORRECTIONS[$type]);

        return hash('sha256', json_encode([$type, $row->id, $row->company_id ?? null, $values], JSON_THROW_ON_ERROR));
    }

    public static function requireEndpoints(User $actor, string $source, string $target): void
    {
        $manageable = Scope::companies($actor, 'inventory', 'manage', 'inventory.link')->pluck('id');
        $nodes = InventoryQuery::nodes(InventoryQuery::rows($actor, $manageable));
        foreach ([$source, $target] as $key) {
            $node = $nodes[$key] ?? null;
            abort_unless($node && $actor->allows('manage', 'inventory', null, $node['company_id'], 'inventory.link'), 403);
        }
    }

    public static function correction(User $actor, string $type, int $id, bool $lock = false): object
    {
        abort_unless(isset(self::CORRECTIONS[$type]), 404);
        $query = match ($type) {
            'clients' => DB::table('clients'),
            'dependencias' => DB::table('dependencies'),
            default => InventoryQuery::visible($actor, $type),
        };
        $row = $query->where('id', $id)->when($lock, fn ($q) => $q->lockForUpdate())->first();
        abort_unless($row !== null, 403);
        if ($type === 'dependencias') {
            self::requireEndpoints($actor, $row->source, $row->target);
        } else {
            abort_unless($actor->allows('manage', 'inventory', null, $row->company_id ?? null, $type.'.update'), 403);
            self::requireOpen($type, $row);
        }

        return $row;
    }

    /**
     * Campos del cargo y su referencia personal anterior, que se retira al reasignar.
     *
     * @return array<string, string|null>
     */
    public static function positionFields(string $type): array
    {
        if (! in_array($type, self::OWNED, true)) {
            return [];
        }

        return ['owner_position_id' => 'owner_id'] + match ($type) {
            'assets' => ['custodian_position_id' => 'custodian_id'],
            'processes' => ['custodian_position_id' => null],
            default => [],
        };
    }

    public static function editable(User $actor, string $type, int $id, string $operation = 'reassign'): object
    {
        abort_unless(in_array($type, self::OWNED, true), 404);
        $row = InventoryQuery::visible($actor, $type)->where('id', $id)->lockForUpdate()->firstOrFail();
        abort_unless($actor->allows('manage', 'inventory', null, $row->company_id, $type.'.'.$operation), 403);
        self::requireOpen($type, $row);

        return $row;
    }

    private static function requireOpen(string $type, object $row): void
    {
        if ($type === 'contracts' && $row->ends_on && $row->ends_on < today()->toDateString()) {
            throw ValidationException::withMessages(['contract' => 'El contrato ya terminó. Se conserva su historial.']);
        }
    }

    public static function versions(): Builder
    {
        $day = today()->toDateString();

        return DocumentPolicy::versions()->whereColumn('v.company_id', 'doc.company_id')
            ->whereNotNull('v.confirmed_at')->whereNull('v.damaged_at')
            ->where('v.valid_from', '<=', $day)
            ->where(fn ($q) => $q->where('v.valid_until', '>=', $day)
                ->orWhere(fn ($document) => $document->whereNull('doc.request_id')->whereNull('v.valid_until')))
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
