<?php

namespace App\Compliance\Actions;

use App\Compliance\Data\ControlEditionData;
use App\Compliance\Data\ControlEquivalenceData;
use App\Compliance\Models\Control;
use App\Compliance\Models\ControlEdition;
use App\Compliance\Models\ControlEquivalent;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ManageControlCatalog
{
    public function addEdition(User $actor, ControlEditionData $data): int
    {
        return $this->saveEdition($actor, $data, 'frameworks.catalog');
    }

    public function importEdition(User $actor, ControlEditionData $data): int
    {
        return $this->saveEdition($actor, $data, 'frameworks.import');
    }

    private function saveEdition(User $actor, ControlEditionData $data, string $permission): int
    {
        return DB::transaction(function () use ($actor, $data, $permission) {
            abort_unless($actor->allows('manage', 'control', null, null, $permission), 403);

            $control = Control::query()->firstOrCreate(['code' => $data->code], ['name' => $data->name]);
            $this->checkEdition($control, $data);
            $edition = $control->editions()->create([
                'framework' => $data->framework,
                'edition' => $data->edition,
                'guidance' => $data->guidance,
            ]);

            Audit::record('control.edition', 'control', $control->id, ['edition_id' => $edition->id]);

            return $control->id;
        });
    }

    private function checkEdition(Control $control, ControlEditionData $data): void
    {
        $differentFramework = $control->editions()->where('framework', '<>', $data->framework)->exists();
        if ($control->name !== $data->name || $differentFramework) {
            throw ValidationException::withMessages(['code' => 'El código corporativo ya identifica otro control.']);
        }

        if ($control->editions()->where('edition', $data->edition)->exists()) {
            throw ValidationException::withMessages(['edition' => 'Esta edición ya existe.']);
        }
    }

    public function linkEquivalent(User $actor, ControlEquivalenceData $data): void
    {
        DB::transaction(function () use ($actor, $data) {
            abort_unless($actor->allows('manage', 'control', null, null, 'frameworks.map'), 403);

            $pair = ControlEquivalent::orderedPair($data->control_id, $data->equivalent_id);
            $frameworks = ControlEdition::query()
                ->whereIn('control_id', array_values($pair))
                ->distinct()
                ->pluck('framework');

            if (! $frameworks->contains('cis') || $frameworks->count() !== 2) {
                throw ValidationException::withMessages([
                    'equivalent_id' => 'Selecciona controles de marcos distintos.',
                ]);
            }

            ControlEquivalent::query()->insertOrIgnore($pair);
            Audit::record('control.equivalent', 'control', $pair['control_id'], [
                'equivalent_id' => $pair['equivalent_id'],
            ]);
        });
    }
}
