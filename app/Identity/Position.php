<?php

namespace App\Identity;

use App\Compliance\Participants;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * @property int $id
 * @property string $name
 */
final class Position extends Model
{
    public $timestamps = false;

    /** @return Collection<int, self> */
    public static function options(?array $ids = null): Collection
    {
        return self::query()->when($ids !== null, fn ($query) => $query->whereKey($ids))
            ->orderBy('name')->get(['id', 'name']);
    }

    public static function require(int $id, string $field = 'owner_position_id'): void
    {
        if (! self::query()->sharedLock()->find($id, ['id'])) {
            throw ValidationException::withMessages([$field => 'Selecciona un cargo del catálogo de la organización.']);
        }
    }

    public static function current(): Builder
    {
        $at = now();

        return DB::table('assignments as a')->join('people as p', 'p.id', 'a.person_id')
            ->whereNotNull('a.company_id')->where('a.starts_at', '<=', $at)
            ->where(fn ($q) => $q->whereNull('a.ends_at')->orWhere('a.ends_at', '>', $at))
            ->where(fn ($q) => $q->whereNull('p.terminated_at')->orWhere('p.terminated_at', '>', $at));
    }

    // La cuenta de un titular de evidencias no debe poder convertirse en auditor externo
    // ni estar disponible para restablecimiento por un administrador técnico.
    public static function evidenceAssignments(): Builder
    {
        return self::current()->select('a.person_id')->where(fn ($q) => $q
            ->whereExists(DB::table('evidence_requests as er')
                ->whereColumn('er.company_id', 'a.company_id')->whereColumn('er.owner_position_id', 'a.position_id'))
            ->orWhereExists(DB::table('evidence_schedules as es')
                ->crossJoin('control_decisions as ed')->join('control_scopes as scope', 'ed.scope_id', 'scope.id')
                ->whereRaw('es.decision_ids @> jsonb_build_array(ed.id)')->whereNotNull('es.next_start')
                ->whereColumn('scope.company_id', 'a.company_id')->whereColumn('es.owner_position_id', 'a.position_id')));
    }

    /** @return list<int> */
    public static function holders(int $companyId, int $positionId): array
    {
        $people = self::current()->where('a.company_id', $companyId)
            ->where('a.position_id', $positionId)->select('a.person_id');

        return Participants::eligible()->whereDoesntHave('roles', fn ($q) => $q->where('name', 'arranque'))
            ->whereIn('person_id', $people)->orderBy('id')->pluck('id')->all();
    }

    public static function assignmentsFor(User $user): Builder
    {
        $eligible = Participants::eligible()->whereKey($user->id)
            ->whereDoesntHave('roles', fn ($q) => $q->where('name', 'arranque'))->select('person_id');

        return self::current()->whereIn('a.person_id', $eligible)->select('a.company_id', 'a.position_id');
    }

    public static function holds(User $user, int $companyId, ?int $positionId): bool
    {
        return $positionId !== null && self::assignmentsFor($user)
            ->where('a.company_id', $companyId)->where('a.position_id', $positionId)->exists();
    }

    /**
     * Cargos con al menos un titular vigente en cada empresa consultada.
     * El cargo puede tener varios titulares y no concede permisos en la aplicación.
     *
     * @return array<int, list<int>>
     */
    public static function staffed(array $companyIds): array
    {
        return self::current()->whereIn('a.company_id', $companyIds)
            ->distinct()->orderBy('a.position_id')->get(['a.company_id', 'a.position_id'])
            ->groupBy('company_id')->map(fn ($rows) => $rows->pluck('position_id')->all())->all();
    }
}
