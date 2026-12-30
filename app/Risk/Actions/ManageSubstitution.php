<?php

namespace App\Risk\Actions;

use App\Models\User;
use App\Risk\Data\SubstitutionData;
use App\Risk\Policies\AuditReaderPolicy;
use App\Risk\Policies\RiskPolicy;
use App\Support\Services\Audit;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class ManageSubstitution
{
    public function revoke(User $actor, int $id): void
    {
        DB::transaction(function () use ($actor, $id) {
            $updated = DB::table('substitutions')
                ->where(['id' => $id, 'holder_id' => $actor->id])
                ->whereNull('revoked_at')
                ->where('ends_at', '>', now())
                ->update(['revoked_at' => now()]);
            abort_unless($updated === 1, 403);
            Audit::record('suplencia.revocada', 'substitutions', $id);
        });
    }

    public function register(User $actor, SubstitutionData $data): void
    {
        DB::transaction(function () use ($actor, $data) {
            $holder = User::role('oficial')->findOrFail($data->holder_id);
            $delegate = User::lockForUpdate()->findOrFail($data->delegate_id);
            abort_unless($holder->enabled() && RiskPolicy::eligibleDelegate($delegate), 403);
            abort_if(AuditReaderPolicy::conflicts($delegate->id, CarbonImmutable::parse($data->starts_at), CarbonImmutable::parse($data->ends_at)), 403);

            if ($data->emergency) {
                abort_if($actor->is($holder), 403);
            } else {
                abort_unless($actor->is($holder), 403);
            }

            $id = DB::table('substitutions')->insertGetId([
                'holder_id' => $holder->id,
                'delegate_id' => $delegate->id,
                'permissions' => json_encode($data->permissions),
                'starts_at' => $data->starts_at,
                'ends_at' => $data->ends_at,
                'approved_at' => $data->emergency ? null : now(),
                'created_at' => now(),
            ]);
            if ($data->emergency) {
                $this->openVote($id, $holder, $delegate, $data);
            }

            Audit::record('suplencia.registrada', 'substitutions', $id, $data->toArray());
        });
    }

    private function openVote(int $id, User $holder, User $delegate, SubstitutionData $data): void
    {
        $title = "Suplencia de {$holder->name} por {$delegate->name}";
        $details = implode(', ', $data->permissions)." · {$data->starts_at} – {$data->ends_at}";
        $topic = Committee::propose('substitution', $id, $title, $details);
        DB::table('substitutions')->where('id', $id)->update(['topic_id' => $topic->id]);

        Committee::open($topic, ['deadline' => (string) $data->deadline], DB::table('substitutions')->find($id));
    }
}
