<?php

namespace App\Compliance\Actions;

use App\Compliance\Data\ControlMeasureData;
use App\Compliance\Data\MeasureLinkData;
use App\Compliance\Data\MeasureReviewData;
use App\Compliance\Data\MeasureRunData;
use App\Compliance\Models\ControlMeasure;
use App\Compliance\Models\ControlMeasureRun;
use App\Compliance\Queries\ControlMeasureQuery;
use App\Compliance\Queries\Coverage;
use App\Identity\Models\Position;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ManageControlMeasures
{
    public function create(User $user, ControlMeasureData $data): void
    {
        DB::transaction(function () use ($user, $data) {
            $decisions = $this->decisions($user, $data);
            $measure = ControlMeasure::query()->create($data->except('decision_ids')->toArray() + ['created_at' => now()]);
            DB::table('control_measure_decisions')->insert($decisions->map(fn ($decision) => [
                'measure_id' => $measure->id, 'decision_id' => $decision->id,
            ])->all());
            Audit::record('measure.created', 'control_measure', $measure->id, [
                'decision_ids' => $decisions->pluck('id')->all(), 'owner_position_id' => $measure->owner_position_id,
                'interval_days' => $measure->interval_days, 'first_due_on' => $measure->first_due_on,
            ]);
        });
    }

    /** @return Collection<int, \stdClass> */
    private function decisions(User $user, ControlMeasureData $data): Collection
    {
        abort_unless($user->allows('manage', 'control', null, null, 'frameworks.measure'), 403);
        Position::require($data->owner_position_id);
        $decisions = Coverage::onDate(today()->toDateString())->where('d.applicable', true)
            ->whereIn('d.id', $data->decision_ids)->lock('for share of d, s')->get();
        if ($decisions->count() !== count($data->decision_ids)) {
            throw ValidationException::withMessages(['decision_ids' => 'Elige decisiones aplicables y vigentes.']);
        }
        foreach ($decisions as $decision) {
            abort_unless($user->allows('manage', 'control', $decision->control_id, $decision->company_id), 403);
        }

        return $decisions;
    }

    public function update(User $user, int $id, ControlMeasureData $data): void
    {
        DB::transaction(function () use ($user, $id, $data) {
            $decisions = $this->decisions($user, $data);
            $measure = ControlMeasure::query()->lockForUpdate()->findOrFail($id);
            $linked = DB::table('control_measure_decisions')->where('measure_id', $id)->orderBy('decision_id')->pluck('decision_id');
            if ($linked->all() !== $decisions->pluck('id')->sort()->values()->all()) {
                throw ValidationException::withMessages(['decision_ids' => 'La medida debe conservar todas sus aplicaciones originales.']);
            }
            if ($measure->runs()->exists()) {
                throw ValidationException::withMessages(['name' => 'La medida ya tiene pruebas registradas. Crea otra medida para cambiar el procedimiento.']);
            }
            $measure->update($data->except('decision_ids')->toArray());
            Audit::record('measure.updated', 'control_measure', $id, [
                'decision_ids' => $linked->all(), 'fields' => array_keys($measure->getChanges()),
                'owner_position_id' => $measure->owner_position_id, 'interval_days' => $measure->interval_days,
            ]);
        });
    }

    public function link(User $user, int $id, MeasureLinkData $data): void
    {
        abort_unless($user->allows('manage', 'control', null, null, 'frameworks.measure'), 403);
        DB::transaction(function () use ($user, $id, $data) {
            // Compartir el bloqueo con la edición y las pruebas evita reemplazar una aplicación concurrente.
            $today = today()->toDateString();
            ControlMeasure::query()->whereDate('created_at', '<=', $today)->lockForUpdate()->findOrFail($id);
            abort_unless($user->refresh()->allows('manage', 'control', null, null, 'frameworks.measure'), 403);
            $sources = ControlMeasureQuery::activeApplications($today)
                ->where('link.measure_id', $id)->lock('for share of d, s')->get();
            $target = Coverage::onDate($today)->where('d.applicable', true)
                ->where('d.id', $data->decision_id)->lock('for share of d, s')->first();
            if ($sources->isEmpty() || ! $target) {
                throw ValidationException::withMessages(['decision_id' => 'La medida y el control deben tener un alcance aplicable y vigente.']);
            }
            foreach ($sources->push($target) as $decision) {
                abort_unless($user->allows('manage', 'control', $decision->control_id, $decision->company_id), 403);
            }
            $linkedAt = now();
            $created = DB::table('control_measure_decisions')->insertOrIgnore([
                'measure_id' => $id, 'decision_id' => $target->id, 'linked_at' => $linkedAt,
            ]);
            if (! $created) {
                throw ValidationException::withMessages(['decision_id' => 'Esta medida ya está vinculada al alcance.']);
            }
            Audit::record('measure.linked', 'control_measure', $id, [
                'decision_id' => $target->id, 'linked_at' => $linkedAt->toIso8601String(),
            ]);
        });
    }

    public function run(User $user, int $id, MeasureRunData $data): void
    {
        DB::transaction(function () use ($user, $id, $data) {
            $decision = $this->application($user, $id, $data->decision_id, 'update');
            $measure = ControlMeasure::query()->lockForUpdate()->findOrFail($id);
            if (count($data->results) !== count($measure->steps)) {
                throw ValidationException::withMessages(['results' => 'Registra el resultado de cada paso.']);
            }
            if ($data->performed_on < $decision->period_from || $data->performed_on > $decision->period_until) {
                throw ValidationException::withMessages(['performed_on' => 'La prueba debe pertenecer al período del control.']);
            }
            if ($decision->linked_on && $data->performed_on < $decision->linked_on) {
                throw ValidationException::withMessages(['performed_on' => 'La prueba debe realizarse a partir de la vinculación de la medida.']);
            }
            $this->requireEvidence($user, $decision, $data->version_id, $data->performed_on);
            $run = $measure->runs()->create($data->toArray() + ['author_id' => $user->id, 'created_at' => now()]);
            Audit::record('measure.executed', 'control_measure_run', $run->id, [
                'measure_id' => $id, 'decision_id' => $decision->id, 'version_id' => $run->version_id,
                'performed_on' => $run->performed_on, 'results' => $run->results,
            ]);
        });
    }

    public function review(User $user, int $id, MeasureReviewData $data): void
    {
        DB::transaction(function () use ($user, $id, $data) {
            $run = ControlMeasureRun::query()->lockForUpdate()->findOrFail($id);
            $decision = $this->application($user, $run->measure_id, $run->decision_id, 'manage');
            abort_if($user->id === $run->author_id, 403);
            abort_if($run->reviewed_at !== null, 409);
            if ($data->approved) {
                $this->requireEvidence($user, $decision, $run->version_id, $run->performed_on);
            }
            $run->approved = $data->approved;
            $run->comment = $data->comment;
            $run->reviewed_at = now()->toImmutable();
            $run->reviewer_id = $user->id;
            $run->save();
            Audit::record('measure.reviewed', 'control_measure_run', $id, ['approved' => $data->approved]);
        });
    }

    private function application(User $user, int $measure, int $decision, string $action): object
    {
        $cell = Coverage::onDate(today()->toDateString())->where('d.id', $decision)
            ->where('d.applicable', true)->lock('for share of d, s')->first();
        if (! $cell) {
            throw ValidationException::withMessages(['decision_id' => 'Selecciona una decisión aplicable y vigente.']);
        }
        abort_unless($user->allows($action, 'control', $cell->control_id, $cell->company_id, $action === 'update' ? 'control.test' : 'control.review'), 403);
        $link = DB::table('control_measure_decisions')->where('measure_id', $measure)->where('decision_id', $decision)
            ->first([DB::raw('date(linked_at) as linked_on')]);
        if (! $link) {
            throw ValidationException::withMessages(['decision_id' => 'Esta decisión no está vinculada a la medida.']);
        }
        $cell->linked_on = $link->linked_on;

        return $cell;
    }

    private function requireEvidence(User $user, object $decision, int $version, string $date): void
    {
        Coverage::requireSupport($user, $decision->id, $version);
        $file = Coverage::valid(today()->toDateString())->where('v.id', $version)
            ->where('v.company_id', $decision->company_id)->where('r.company_id', $decision->company_id)
            ->where('r.period_from', '<=', $date)->where('r.period_until', '>=', $date)
            ->sharedLock()->first(['v.id']);
        if (! $file) {
            throw ValidationException::withMessages(['version_id' => 'La evidencia debe cubrir la fecha de la prueba en esta empresa.']);
        }
    }
}
