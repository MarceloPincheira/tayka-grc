<?php

namespace App\Exchange\Http\Controllers;

use App\Compliance\Actions\RecordBenchmark;
use App\Compliance\Data\BenchmarkData;
use App\Exchange\Actions\ApplyBatch;
use App\Exchange\Data\TemplateData;
use App\Exchange\Models\Batch;
use App\Exchange\Policies\ExchangePolicy;
use App\Exchange\Queries\ExportQuery;
use App\Exchange\Services\ImportPlan;
use App\Exchange\Services\Workbook;
use App\Identity\Models\Position;
use App\Models\User;
use App\Support\Services\Audit;
use App\Workspace\Queries\Scope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ExchangeController
{
    public function __construct(private ExchangePolicy $policy, private Workbook $workbook, private ExportQuery $exports, private ImportPlan $plan) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $companies = Scope::companies($user, 'exchange');
        abort_unless($companies->isNotEmpty() || $user->allows('view', 'exchange'), 403);
        $request->validate(['company' => 'nullable|integer|min:1', 'batch' => 'nullable|integer|min:1']);
        $batch = $request->filled('batch') ? $this->policy->batch($user, $request->integer('batch')) : null;
        $company = $batch->company_id ?? ($request->integer('company') ?: $companies->first()?->id);
        $modules = [];
        $headers = [];
        $templates = collect();
        $archivedTemplates = false;
        $batches = [];
        $canImport = false;
        $canBenchmark = false;
        if ($company) {
            abort_unless($companies->contains('id', $company), 403);
            foreach (ExportQuery::MODULES as $key => $title) {
                if ($this->policy->permits($user, $company, $key)) {
                    $modules[$key] = $title;
                    $headers[$key] = array_values(ExportQuery::columns($key));
                }
            }
            if (isset($modules['actions'])) {
                $all = DB::table('exchange_templates')->where('company_id', $company)->latest('id')->get(['id', 'name', 'columns'])
                    ->map(fn ($row) => ['id' => $row->id, 'name' => $row->name, 'columns' => json_decode($row->columns, true, 512, JSON_THROW_ON_ERROR)]);
                $templates = $all->filter(fn ($item) => TemplateData::compatible($item['columns']))->values();
                $archivedTemplates = $templates->count() !== $all->count();
            }
            $canImport = $this->policy->permits($user, $company, 'actions', true);
            $canBenchmark = $this->policy->permits($user, $company, 'benchmarks', true);
            if ($canImport) {
                $batches = Batch::where(['user_id' => $user->id, 'company_id' => $company])->whereIn('template_id', $templates->pluck('id'))
                    ->latest('id')->get(['id', 'template_id', 'created_at', 'reverted_at']);
            }
        }
        $preview = null;
        if ($batch) {
            $preview = $this->plan->build($user, $batch) + $batch->only('id', 'template_id', 'reverted_at');
            $preview['protected'] = DB::table('exchange_changes')->where(['batch_id' => $batch->id, 'outcome' => 'protected'])->pluck('action_id');
            Audit::record('exchange.preview', 'exchange_batches', $batch->id);
        }

        return Inertia::render('Exchange/Index', compact('companies', 'company', 'modules', 'templates', 'archivedTemplates', 'canImport', 'canBenchmark', 'batches', 'preview') + [
            'headers' => (object) $headers,
            'fields' => TemplateData::FIELDS, 'positions' => $canImport ? Position::options() : [],
            'staffed' => $canImport ? Position::staffed([$company]) : [],
        ]);
    }

    public function template(Request $request, int $company): RedirectResponse
    {
        $this->policy->authorize($request->user(), $company, 'actions', true);
        $data = TemplateData::validateAndCreate($request->all());
        $template = DB::transaction(function () use ($request, $company, $data) {
            DB::table('companies')->where('id', $company)->lockForUpdate()->firstOrFail();
            $data->check($company);
            $id = DB::table('exchange_templates')->insertGetId([
                'company_id' => $company, 'user_id' => $request->user()->id, 'name' => $data->name,
                'columns' => json_encode($data->columns, JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now(),
            ]);
            Audit::record('exchange.template', 'exchange_templates', $id, ['company_id' => $company, 'columns' => $data->columns]);

            return $id;
        });

        Inertia::flash('created_template_id', $template);

        return redirect('/intercambio?company='.$company)->with('success', 'Plantilla registrada.');
    }

    public function upload(Request $request, int $template): RedirectResponse
    {
        $company = DB::table('exchange_templates')->where('id', $template)->value('company_id');
        abort_unless(is_int($company), 404);
        $user = $request->user();
        $this->policy->authorize($user, $company, 'actions', true);
        $rows = $this->workbook->read($this->file($request), $this->exports->mapping($template, $company));
        $batch = DB::transaction(function () use ($user, $template, $company, $rows) {
            $batch = Batch::firstOrCreate([
                'template_id' => $template, 'user_id' => $user->id, 'checksum' => hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR)),
            ], ['company_id' => $company, 'rows' => $rows]);
            Audit::record('exchange.uploaded', 'exchange_batches', $batch->id, ['rows' => count($rows), 'reused' => ! $batch->wasRecentlyCreated]);

            return $batch;
        });

        return redirect('/intercambio?batch='.$batch->id)->with('success', $batch->wasRecentlyCreated ? 'Revisa los cambios antes de aplicar las filas.' : 'El archivo ya fue procesado. Se abrió la carga existente.');
    }

    public function correct(Request $request, int $batch, ApplyBatch $action): RedirectResponse
    {
        $fields = $request->validate([
            'fields' => 'sometimes|array:'.implode(',', array_keys(TemplateData::FIELDS)),
            'fields.*' => 'nullable|string|max:2000',
            'choice' => 'nullable|string|max:48',
        ]);
        $numbers = $this->numbers($request);
        $action->correct($request->user(), $batch, $numbers, $fields['fields'] ?? [], $fields['choice'] ?? null, $request->input('revision'));

        return redirect('/intercambio?batch='.$batch)->with('success', 'Filas actualizadas y validadas.');
    }

    public function apply(Request $request, int $batch, ApplyBatch $action): RedirectResponse
    {
        $fields = $request->validate(['changes' => 'present|array|list', 'changes.*' => ['string', 'distinct', Rule::in(ImportPlan::VALUES)]]);
        $count = $action->execute($request->user(), $batch, $this->numbers($request), $fields['changes'], $request->input('revision'));

        return redirect('/intercambio?batch='.$batch)->with('success', "Se aplicaron $count filas.");
    }

    public function reverse(Request $request, int $batch, ApplyBatch $action): RedirectResponse
    {
        $reason = $request->validate(['reason' => 'required|string|min:5|max:1000'])['reason'];
        $count = $action->reverse($request->user(), $batch, $reason);

        return redirect('/intercambio?batch='.$batch)->with('success', "Reversión registrada. Se conservaron $count acciones con cambios posteriores o dependencias.");
    }

    public function rejected(Request $request, int $batch): StreamedResponse
    {
        $user = $request->user();
        $item = $this->policy->batch($user, $batch);
        $mapping = $this->exports->mapping($item->template_id, $item->company_id);
        $rows = collect($this->plan->build($user, $item)['rows'])->filter(fn ($row) => $row['error'] !== null)
            ->map(fn ($row) => $row['fields'] + ['rejection' => $row['error']]);
        $response = $this->workbook->download("rechazos-$batch", $mapping + ['rejection' => Workbook::REJECTION], $rows);
        $this->policy->authorize($user->refresh(), $item->company_id, 'actions', true);
        Audit::record('exchange.rejections', 'exchange_batches', $batch, ['count' => $rows->count()]);

        return $response;
    }

    public function benchmarks(Request $request, int $company): RedirectResponse
    {
        $user = $request->user();
        $this->policy->authorize($user, $company, 'benchmarks', true);
        $rows = $this->workbook->read($this->file($request), ExportQuery::BENCHMARKS);
        DB::transaction(function () use ($user, $company, $rows) {
            foreach ($rows as $row) {
                try {
                    $data = BenchmarkData::validateAndCreate($row['fields']);
                    RecordBenchmark::execute($user, $data, $company, 'exchange.'.hash('sha256', json_encode($data->toArray(), JSON_THROW_ON_ERROR)));
                } catch (ValidationException $exception) {
                    throw ValidationException::withMessages(['file' => 'Fila '.$row['number'].' · '.$exception->getMessage()]);
                }
            }
            Audit::record('exchange.benchmarks', 'companies', $company, ['rows' => count($rows)]);
        });

        return redirect('/intercambio?company='.$company)->with('success', 'Resultados de Benchmarks validados.');
    }

    public function export(Request $request, int $company, string $module): RedirectResponse
    {
        $user = $request->user();
        $this->checkDownload($user, $company, $module);
        $template = $request->validate(['template' => 'nullable|integer|min:1'])['template'] ?? null;
        if ($template) {
            $this->exports->mapping((int) $template, $company);
        }
        $blank = (int) $request->boolean('blank');
        Audit::record('exchange.requested', 'companies', $company, compact('module', 'template', 'blank'));

        return redirect(URL::temporarySignedRoute('exchange.download', now()->addMinutes(10),
            compact('company', 'module', 'template', 'blank') + ['user' => $user->id]));
    }

    public function download(Request $request, int $company, string $module): StreamedResponse
    {
        $user = $request->user();
        abort_unless($request->integer('user') === $user->id, 403);
        $this->checkDownload($user, $company, $module);
        $template = $request->integer('template') ?: null;
        [$mapping,$rows] = $this->exports->export($user, $company, $module, $template);
        $response = $this->workbook->download("tayka-$module-$company", $mapping, $request->boolean('blank') ? [] : $rows);
        $this->checkDownload($user->refresh(), $company, $module);
        Audit::record('exchange.download', 'companies', $company, compact('module', 'template'));

        return $response;
    }

    private function checkDownload(User $user, int $company, string $module): void
    {
        abort_unless(isset(ExportQuery::MODULES[$module]), 404);
        $this->policy->authorize($user, $company, $module);
        abort_unless(DB::table('companies')->where('id', $company)->exists(), 404);
    }

    private function numbers(Request $request): array
    {
        $validated = $request->validate(['rows' => 'required|array|list|min:1|max:1000', 'rows.*' => 'integer|distinct|min:2|max:1001', 'revision' => 'required|string|size:64']);

        return array_map('intval', $validated['rows']);
    }

    private function file(Request $request): UploadedFile
    {
        return $request->validate(['file' => 'required|file|extensions:xlsx|max:2048'])['file'];
    }
}
