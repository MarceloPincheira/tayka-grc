<?php

namespace App\Workspace;

use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class IndicatorController
{
    public function store(Request $request)
    {
        $company = $request->integer('company_id');
        abort_unless($request->user()->allows('manage', 'dashboard', null, $company), 403);
        $data = $request->validate([
            'company_id' => 'required|integer|exists:companies,id',
            'name' => ['required', 'string', 'max:140', Rule::unique('indicators')->where('company_id', $company)],
            'kind' => 'required|in:KPI,KRI,OKR', 'unit' => 'required|string|max:40',
            'objective' => 'required_if:kind,OKR|nullable|string|max:255', 'direction' => 'required_with:threshold|nullable|in:min,max',
            'threshold' => 'nullable|numeric|decimal:0,4|between:-99999999999,99999999999',
        ]);
        DB::transaction(function () use ($data) {
            $id = DB::table('indicators')->insertGetId($data + ['created_at' => now(), 'updated_at' => now()]);
            Audit::record('indicator.created', 'indicators', $id, $data);
        });

        return back()->with('success', 'Indicador registrado.');
    }

    public function measure(Request $request, int $id)
    {
        $indicator = DB::table('indicators')->where('id', $id)->firstOrFail();
        abort_unless($request->user()->allows('manage', 'dashboard', null, $indicator->company_id), 403);
        $data = $request->validate([
            'period' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', Rule::unique('measurements')->where('indicator_id', $id)],
            'value' => 'required|numeric|decimal:0,4|between:-99999999999,99999999999',
        ]);
        DB::transaction(function () use ($data, $id, $request) {
            DB::table('measurements')->insert($data + ['user_id' => $request->user()->id, 'indicator_id' => $id, 'created_at' => now(), 'updated_at' => now()]);
            Audit::record('indicator.measured', 'indicators', $id, $data);
        });

        return back()->with('success', 'Medición registrada.');
    }
}
