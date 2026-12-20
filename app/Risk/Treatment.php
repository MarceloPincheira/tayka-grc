<?php

namespace App\Risk;

use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final class Treatment
{
    public function __construct(private RiskPolicy $policy) {}

    public function create(User $actor, array $data): object
    {
        return DB::transaction(function () use ($actor, $data) {
            $attributes = Validator::make($data, [
                'company_id' => 'required|integer|min:1', 'owner_id' => 'required|integer|min:1',
                'name' => 'required|string|max:255', 'due_on' => 'required|date_format:Y-m-d',
            ])->validate();
            abort_unless($actor->allows('manage', 'actions', null, $attributes['company_id']), 403);
            $this->policy->ensureOwner($attributes['owner_id']);
            $id = DB::table('actions')->insertGetId($attributes + ['created_at' => now(), 'updated_at' => now()]);
            $action = DB::table('actions')->where('id', $id)->firstOrFail();
            Audit::record('accion.creada', 'actions', $id, $attributes);
            if (isset($data['origin_type'])) {
                $this->link($actor, $action, array_intersect_key($data, array_flip(['origin_type', 'origin_id', 'effect'])));
            }

            return $action;
        });
    }

    public function link(User $actor, object $action, array $link): void
    {
        abort_unless($actor->allows('manage', 'actions', $action->id, $action->company_id), 403);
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
        foreach (DB::table('action_commitments')->where('action_id', $id)->where('due_on', '<', $action->due_on)->get() as $commitment) {
            Committee::informOfficers("compromiso.{$commitment->id}.{$action->due_on}.{$commitment->due_on}",
                "La acción #$id se programó para $action->due_on. Supera el compromiso con $commitment->recipient del $commitment->due_on.",
                "/acciones?id=$id");
        }
    }
}
