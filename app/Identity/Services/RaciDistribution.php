<?php

namespace App\Identity\Services;

use App\Identity\Models\Position;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use stdClass;

/**
 * @phpstan-type Distribution array{consulted_position_ids:list<int>,informed_position_ids:list<int>,excluded_position_ids:list<int>}
 */
final class RaciDistribution
{
    private const ROLES = ['C' => 'consulted_position_ids', 'I' => 'informed_position_ids', 'X' => 'excluded_position_ids'];

    public const FIELDS = ['consulted_position_ids', 'informed_position_ids', 'excluded_position_ids'];

    private const PARENTS = ['assets' => 'asset_id', 'processes' => 'process_id', 'suppliers' => 'supplier_id', 'raci' => 'raci_id'];

    /** @return array<string, string> */
    public static function rules(string $prefix = ''): array
    {
        $rules = [];
        foreach (self::FIELDS as $field) {
            $rules[$prefix.$field] = 'present|array|list';
            $rules[$prefix.$field.'.*'] = 'required|integer|min:1|distinct';
        }

        return $rules;
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return Distribution
     */
    public static function normalize(array $fields): array
    {
        return [
            'consulted_position_ids' => self::sorted($fields['consulted_position_ids']),
            'informed_position_ids' => self::sorted($fields['informed_position_ids']),
            'excluded_position_ids' => self::sorted($fields['excluded_position_ids']),
        ];
    }

    /**
     * @param  array<int, int|string>  $ids
     * @return list<int>
     */
    private static function sorted(array $ids): array
    {
        $ids = array_map('intval', $ids);
        sort($ids, SORT_NUMERIC);

        return $ids;
    }

    /** @param Distribution $lists */
    public static function validate(array $lists, bool $all, ?int $r, ?int $a): void
    {
        $informed = $lists['informed_position_ids'];
        if ($all && $informed) {
            throw ValidationException::withMessages(['informed_position_ids' => 'Elige una lista específica o todos los demás cargos.']);
        }
        if (! $all && $lists['excluded_position_ids']) {
            throw ValidationException::withMessages(['excluded_position_ids' => 'Solo puedes excluir cargos de la distribución general.']);
        }
        if (array_intersect($informed, [$r, $a, ...$lists['consulted_position_ids']])) {
            throw ValidationException::withMessages(['informed_position_ids' => 'Los cargos con R, A o C ya participan en esta fila.']);
        }
        $ids = array_unique(array_merge(...array_values($lists)));
        $known = Position::query()->whereKey($ids)->orderBy('id')->sharedLock()->pluck('id')->all();
        foreach ($lists as $field => $selected) {
            if (array_diff($selected, $known)) {
                throw ValidationException::withMessages([$field => 'Selecciona cargos vigentes del catálogo de la organización.']);
            }
        }
    }

    /**
     * @param  Distribution  $lists
     * @return array{consulted_position_id:?int,informed_position_id:?int}
     */
    public static function primary(array $lists): array
    {
        return [
            'consulted_position_id' => $lists['consulted_position_ids'][0] ?? null,
            'informed_position_id' => $lists['informed_position_ids'][0] ?? null,
        ];
    }

    /** @return Distribution */
    public static function read(string $table, object $record): array
    {
        $links = DB::table('raci_position_links')->where(self::PARENTS[$table], $record->id)->get(['role', 'position_id']);

        return self::distribution($record, $links);
    }

    /**
     * Solo contrasta los cargos que cambian con las I explícitas que se conservan.
     * Las I de la regla general se recalculan y sus excepciones permanecen vigentes.
     *
     * @param  array<string, mixed>  $changes
     */
    public static function ensureReassignment(string $table, object $record, array $changes, ?string $errorField = null): void
    {
        if (! isset($record->informed_position_id)) {
            return;
        }
        foreach (['owner_position_id', 'custodian_position_id'] as $field) {
            $next = $changes[$field] ?? null;
            if ($next === null || $next === $record->{$field}) {
                continue;
            }
            $informed ??= self::read($table, $record)['informed_position_ids'];
            if (in_array($next, $informed, true)) {
                throw ValidationException::withMessages([
                    $errorField ?? $field => 'El cargo ya está en la lista de informados (I). Ajusta las responsabilidades en la matriz RACI.',
                ]);
            }
        }
    }

    /** @param Collection<int, stdClass> $rows */
    public static function attach(string $table, Collection $rows): void
    {
        if ($rows->isEmpty()) {
            return;
        }
        $parent = self::PARENTS[$table];
        $links = DB::table('raci_position_links')->whereIntegerInRaw($parent, $rows->pluck('id'))
            ->get([$parent, 'role', 'position_id'])->groupBy($parent);
        foreach ($rows as $row) {
            foreach (self::distribution($row, $links->get($row->id, [])) as $field => $ids) {
                $row->{$field} = $ids;
            }
        }
    }

    /**
     * @param  iterable<stdClass>  $links
     * @return Distribution
     */
    private static function distribution(object $record, iterable $links): array
    {
        $lists = [
            'consulted_position_ids' => $record->consulted_position_id ? [$record->consulted_position_id] : [],
            'informed_position_ids' => $record->informed_position_id ? [$record->informed_position_id] : [],
            'excluded_position_ids' => [],
        ];
        foreach ($links as $link) {
            $lists[self::ROLES[$link->role]][] = $link->position_id;
        }

        return self::normalize($lists);
    }

    /**
     * La acción bloquea la ficha y guarda la primera C e I en sus claves originales.
     * Solo se escriben diferencias para conservar la identidad y la evidencia de cada vínculo.
     *
     * @param  Distribution  $lists
     */
    public static function sync(string $table, int $id, array $lists): void
    {
        $parent = self::PARENTS[$table];
        $current = DB::table('raci_position_links')->where($parent, $id);
        $byRole = (clone $current)->get(['position_id', 'role'])->groupBy('role');
        $insert = [];
        foreach (self::ROLES as $role => $field) {
            $prior = $byRole->get($role)?->pluck('position_id')->all() ?? [];
            $next = array_slice($lists[$field], $role === 'X' ? 0 : 1);
            $removed = array_diff($prior, $next);
            if ($removed) {
                (clone $current)->where('role', $role)->whereIn('position_id', $removed)->delete();
            }
            foreach (array_diff($next, $prior) as $position) {
                $insert[] = [$parent => $id, 'role' => $role, 'position_id' => $position];
            }
        }
        if ($insert) {
            DB::table('raci_position_links')->insert($insert);
        }
    }
}
