<?php

namespace App\Workspace\Http\Controllers;

use App\Support\Services\Audit;
use App\Workspace\Actions\SaveIndicator;
use App\Workspace\Data\IndicatorData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class IndicatorController
{
    public function store(Request $request, SaveIndicator $action): RedirectResponse
    {
        $action->execute($request->user(), IndicatorData::validateAndCreate($request->all()));

        return back()->with('success', 'Indicador registrado.');
    }

    public function update(Request $request, int $id, SaveIndicator $action): RedirectResponse
    {
        $action->execute($request->user(), IndicatorData::validateAndCreate($request->all()), $id);

        return back()->with('success', 'Indicador actualizado.');
    }

    public function measure(Request $request, int $id)
    {
        DB::transaction(function () use ($id, $request) {
            $indicator = DB::table('indicators')->where('id', $id)->lockForUpdate()->firstOrFail();
            abort_unless($request->user()->allows('manage', 'dashboard', null, $indicator->company_id), 403);
            $data = $request->validate([
                'period' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', Rule::unique('measurements')->where('indicator_id', $id)],
                'value' => 'required|numeric|decimal:0,4|between:-99999999999,99999999999',
            ]);
            DB::table('measurements')->insert($data + ['user_id' => $request->user()->id, 'indicator_id' => $id, 'created_at' => now(), 'updated_at' => now()]);
            Audit::record('indicator.measured', 'indicators', $id, $data);
        });

        return back();
    }
}
