<?php

namespace App\Risk\Actions;

use App\Identity\Models\Company;
use App\Identity\Models\Position;
use App\Models\User;
use App\Risk\Data\ActionData;
use App\Risk\Data\ActionProgressData;
use App\Risk\Policies\RiskPolicy;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class Treatment
{
    public function __construct(private RiskPolicy $policy) {}

    /** @param ActionData|array<string, int|string|null> $input */
    public function create(User $actor, ActionData|array $input): object
    {
        $data = is_array($input) ? ActionData::validateAndCreate($input) : $input;

        return DB::transaction(function () use ($actor, $data) {
            abort_unless($actor->allows('manage', 'actions', null, $data->company_id, 'actions.create'), 403);
            abort_unless(Company::whereKey($data->company_id)->exists(), 403);
            Position::require($data->owner_position_id);
            $attributes = $data->only('company_id', 'name', 'owner_position_id', 'due_on')->toArray();
            $id = DB::table('actions')->insertGetId($attributes + ['created_at' => now(), 'updated_at' => now()]);
            $action = DB::table('actions')->where('id', $id)->firstOrFail();
            Audit::record('accion.creada', 'actions', $id, $attributes);
            if ($data->origin_type !== null) {
                $this->link($actor, $action, $data->only('origin_type', 'origin_id', 'effect')->toArray());
            }

            return $action;
        });
    }

    public function progress(User $actor, int $id, ActionProgressData $data): void
    {
        DB::transaction(function () use ($actor, $id, $data) {
            $action = DB::table('actions')->lockForUpdate()->find($id);
            abort_unless(is_object($action) && $actor->allows('view', 'actions', $id, $action->company_id), 403);
            $reassigned = $action->owner_position_id !== $data->owner_position_id;
            $permissions = [];
            if ($reassigned || $data->due_on !== $action->due_on) {
                $permissions[] = 'actions.update';
            }
            if ($data->versions) {
                $permissions[] = 'actions.proof';
            }
            if ($data->progress === 100 || $action->progress === 100) {
                $permissions[] = 'actions.close';
            }
            if ($data->progress < 100 && $action->progress !== $data->progress) {
                $permissions[] = 'actions.progress';
            }
            foreach ($permissions ?: ['actions.progress'] as $permission) {
                abort_unless($actor->allows('manage', 'actions', $id, $action->company_id, $permission), 403);
            }
            if ($action->owner_position_id !== $data->previous_owner_position_id) {
                throw ValidationException::withMessages([
                    'previous_owner_position_id' => 'El cargo responsable cambió. Revisa la acción antes de guardar.',
                ]);
            }
            if ($this->requiresVerification($id, $data->progress)) {
                throw ValidationException::withMessages(['progress' => 'Una corrección requiere verificación independiente en el seguimiento de la acción.']);
            }
            Position::require($data->owner_position_id);
            $changes = $data->only('progress', 'owner_position_id', 'due_on')->toArray();
            $changes['versions'] = $this->policy->attach(
                $actor,
                $action->company_id,
                $data->versions,
                $action->versions,
            );
            if ($reassigned) {
                $changes['owner_id'] = null;
            }
            DB::table('actions')->where('id', $id)->update($changes + ['updated_at' => now()]);
            unset($changes['owner_id']);
            Audit::record('accion.avance', 'actions', $id, $changes + [
                'previous_owner_position_id' => $action->owner_position_id,
                'legacy_owner_removed' => $reassigned && $action->owner_id !== null,
            ]);
            self::checkCommitments($id);
        });
    }

    public function requiresVerification(int $id, int $progress): bool
    {
        return $progress === 100 && DB::table('corrective_runs')->where('action_id', $id)->exists();
    }

    /** @param array<string, mixed> $input */
    public function linkExisting(User $actor, int $id, array $input): void
    {
        DB::transaction(function () use ($actor, $id, $input) {
            $action = $this->policy->manage($actor, 'actions', $id, 'link');
            $link = validator($input, [
                'origin_type' => 'required|in:risk,incident,finding,topic',
                'origin_id' => 'required|integer|min:1',
                'effect' => 'nullable|string|max:5000',
            ])->validate();

            $this->link($actor, $action, $link);
        });
    }

    /** @param array{origin_type: string, origin_id: int|numeric-string, effect?: string|null} $link */
    public function link(User $actor, object $action, array $link): void
    {
        abort_unless($actor->allows('manage', 'actions', $action->id, $action->company_id, 'actions.link'), 403);
        $type = $link['origin_type'];
        $id = (int) $link['origin_id'];
        $source = $this->policy->origin($actor, $type, $id, $action->company_id);
        abort_unless($source !== null, 403);
        $key = ['action_id' => $action->id, 'origin_type' => $type, 'origin_id' => $id];
        DB::table('action_origins')->insertOrIgnore($key + ['created_at' => now()]);
        if ($type === 'risk' && isset($link['effect'])) {
            DB::table('action_origins')->where($key)->update(['effect' => $link['effect'], 'updated_at' => now()]);
        }
        Audit::record('accion.vinculada', 'actions', $action->id, $link);
        if ($type === 'topic' && in_array($source->origin_type, ['risk', 'finding', 'incident'], true)) {
            $this->link($actor, $action, ['origin_type' => $source->origin_type, 'origin_id' => $source->origin_id]);
        }
        if ($type === 'topic' && $source->origin_type === 'exception') {
            $risk = DB::table('risk_decisions')->where('id', $source->origin_id)->value('risk_id');
            $this->link($actor, $action, ['origin_type' => 'risk', 'origin_id' => $risk]);
        }
    }

    public static function checkCommitments(int $id): void
    {
        $action = DB::table('actions')->where('id', $id)->firstOrFail();
        $commitments = DB::table('action_commitments')
            ->where('action_id', $id)
            ->where('due_on', '<', $action->due_on)
            ->get();
        foreach ($commitments as $commitment) {
            Committee::informOfficers(
                "compromiso.{$commitment->id}.{$action->due_on}.{$commitment->due_on}",
                "La acción #$id se programó para $action->due_on. "
                    ."Supera el compromiso con $commitment->recipient del $commitment->due_on.",
                "/acciones?id=$id",
            );
        }
    }
}
