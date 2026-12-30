<?php

namespace App\Exchange\Http\Controllers;

use App\Exchange\Actions\ApplyBatch;
use App\Exchange\Actions\DownloadWorkbook;
use App\Exchange\Actions\ImportWorkbook;
use App\Exchange\Actions\RegisterTemplate;
use App\Exchange\Data\BatchCorrectionData;
use App\Exchange\Data\BatchSelectionData;
use App\Exchange\Data\ExchangeFilterData;
use App\Exchange\Data\TemplateData;
use App\Exchange\Policies\ExchangePolicy;
use App\Exchange\Queries\ExchangeQuery;
use App\Exchange\Queries\ExportQuery;
use App\Exchange\Services\ImportPlan;
use App\Support\Services\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ExchangeController
{
    public function __construct(private ExchangePolicy $policy) {}

    public function index(Request $request, ExchangeQuery $query): Response
    {
        $user = $request->user();
        $companies = $query->companiesFor($user);
        $filters = ExchangeFilterData::validateAndCreate($request->only('company', 'batch'));

        return Inertia::render('Exchange/Index', $query->page($user, $companies, $filters));
    }

    public function template(Request $request, int $company, RegisterTemplate $action): RedirectResponse
    {
        $user = $request->user();
        $this->policy->authorize($user, $company, 'actions', true, 'template');
        $data = TemplateData::validateAndCreate($request->all());
        $template = $action->execute($user, $company, $data);

        Inertia::flash('created_template_id', $template);

        return redirect('/intercambio?company='.$company)->with('success', 'Plantilla registrada.');
    }

    public function upload(Request $request, int $template, ImportWorkbook $action): RedirectResponse
    {
        $user = $request->user();
        $company = $this->policy->companyForUpload($user, $template);
        $batch = $action->stageBatch($user, $company, $template, $this->file($request));
        $message = $batch->wasRecentlyCreated
            ? 'Revisa los cambios antes de aplicar las filas.'
            : 'El archivo ya fue procesado. Se abrió la carga existente.';

        return redirect('/intercambio?batch='.$batch->id)->with('success', $message);
    }

    public function correct(Request $request, int $batch, ApplyBatch $action): RedirectResponse
    {
        $correction = BatchCorrectionData::validateAndCreate($request->only('fields', 'choice'));
        $selection = BatchSelectionData::validateAndCreate($request->only('rows', 'revision'));
        $action->correct(
            $request->user(),
            $batch,
            $selection->numbers(),
            $correction->fields,
            $correction->choice,
            $selection->revision,
        );

        return redirect('/intercambio?batch='.$batch)->with('success', 'Filas actualizadas y validadas.');
    }

    public function apply(Request $request, int $batch, ApplyBatch $action): RedirectResponse
    {
        $fields = $request->validate([
            'changes' => 'present|array|list',
            'changes.*' => ['string', 'distinct', Rule::in(ImportPlan::VALUES)],
        ]);
        $selection = BatchSelectionData::validateAndCreate($request->only('rows', 'revision'));
        $count = $action->execute(
            $request->user(),
            $batch,
            $selection->numbers(),
            $fields['changes'],
            $selection->revision,
        );

        return redirect('/intercambio?batch='.$batch)->with('success', "Se aplicaron $count filas.");
    }

    public function reverse(Request $request, int $batch, ApplyBatch $action): RedirectResponse
    {
        $reason = $request->validate(['reason' => 'required|string|min:5|max:1000'])['reason'];
        $count = $action->reverse($request->user(), $batch, $reason);
        $message = "Reversión registrada. Se conservaron $count acciones con cambios posteriores o dependencias.";

        return redirect('/intercambio?batch='.$batch)->with('success', $message);
    }

    public function rejected(Request $request, int $batch, DownloadWorkbook $download): StreamedResponse
    {
        return $download->rejectedRows($request->user(), $batch);
    }

    public function benchmarks(Request $request, int $company, ImportWorkbook $action): RedirectResponse
    {
        $user = $request->user();
        $this->policy->authorize($user, $company, 'benchmarks', true);
        $action->benchmarks($user, $company, $this->file($request));

        return redirect('/intercambio?company='.$company)->with('success', 'Resultados de Benchmarks validados.');
    }

    public function export(Request $request, int $company, string $module, ExportQuery $exports): RedirectResponse
    {
        $user = $request->user();
        $this->policy->authorizeDownload($user, $company, $module);
        $template = $request->validate(['template' => 'nullable|integer|min:1'])['template'] ?? null;
        if ($template) {
            $exports->mapping((int) $template, $company);
        }

        $blank = (int) $request->boolean('blank');
        Audit::record('exchange.requested', 'companies', $company, compact('module', 'template', 'blank'));
        $parameters = compact('company', 'module', 'template', 'blank') + ['user' => $user->id];

        return redirect(URL::temporarySignedRoute('exchange.download', now()->addMinutes(10), $parameters));
    }

    public function download(
        Request $request,
        int $company,
        string $module,
        DownloadWorkbook $download,
    ): StreamedResponse {
        $user = $request->user();
        abort_unless($request->integer('user') === $user->id, 403);

        return $download->export(
            $user,
            $company,
            $module,
            $request->integer('template') ?: null,
            $request->boolean('blank'),
        );
    }

    private function file(Request $request): UploadedFile
    {
        return $request->validate(['file' => 'required|file|extensions:xlsx|max:2048'])['file'];
    }
}
