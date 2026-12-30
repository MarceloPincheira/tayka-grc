<?php

namespace App\Exchange\Queries;

use App\Exchange\Data\ExchangeFilterData;
use App\Exchange\Data\TemplateData;
use App\Exchange\Models\Batch;
use App\Exchange\Models\ExchangeTemplate;
use App\Exchange\Policies\ExchangePolicy;
use App\Exchange\Services\ImportPlan;
use App\Identity\Models\Position;
use App\Models\User;
use App\Support\Services\Audit;
use App\Workspace\Queries\Scope;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

final class ExchangeQuery
{
    public function __construct(private ExchangePolicy $policy, private ImportPlan $plan) {}

    /** @return Collection<int, stdClass> */
    public function companiesFor(User $user): Collection
    {
        $companies = Scope::companies($user, 'exchange', 'view', 'exchange.export')
            ->merge(Scope::companies($user, 'exchange', 'manage', 'exchange.preview'))
            ->merge(Scope::companies($user, 'exchange', 'manage', 'exchange.template'))->unique('id')->values();
        abort_unless($companies->isNotEmpty() || $user->allows('view', 'exchange'), 403);

        return $companies;
    }

    /**
     * @param  Collection<int, stdClass>  $companies
     * @return array<string, mixed>
     */
    public function page(User $user, Collection $companies, ExchangeFilterData $filters): array
    {
        $batch = $filters->batch ? $this->policy->batch($user, $filters->batch) : null;
        $company = $batch->company_id ?? $filters->company ?? $companies->first()?->id;
        abort_if($company !== null && ! $companies->contains('id', $company), 403);

        [$modules, $headers] = $this->availableModules($user, $company);

        $allTemplates = isset($modules['actions'])
            ? ExchangeTemplate::forCompany($company)->latest('id')->get(['id', 'name', 'columns'])
            : collect();
        $templates = $allTemplates->filter(fn (ExchangeTemplate $template) => $template->compatible())->values();
        $canImport = $company && $this->policy->permits($user, $company, 'actions', true);

        return [
            'companies' => $companies,
            'company' => $company,
            'modules' => $modules,
            'headers' => (object) $headers,
            'fields' => TemplateData::FIELDS,
            'templates' => $templates,
            'archivedTemplates' => $templates->count() !== $allTemplates->count(),
            'canImport' => $canImport,
            'canBenchmark' => $company && $this->policy->permits($user, $company, 'benchmarks', true),
            'batches' => $canImport ? $this->batches($user, $company, $templates->pluck('id')->all()) : [],
            'preview' => $batch ? $this->preview($user, $batch) : null,
            'positions' => $canImport ? Position::options() : [],
            'staffed' => $canImport ? Position::staffed([$company]) : [],
        ];
    }

    /** @return array{array<string, string>, array<string, list<string>>} */
    private function availableModules(User $user, ?int $company): array
    {
        if ($company === null) {
            return [[], []];
        }

        $modules = [];
        $headers = [];
        foreach (ExportQuery::MODULES as $key => $title) {
            if ($this->policy->permits($user, $company, $key)) {
                $modules[$key] = $title;
                $headers[$key] = array_values(ExportQuery::columns($key));
            }
        }

        return [$modules, $headers];
    }

    /**
     * @param  array<int, int>  $templates
     * @return Collection<int, Batch>
     */
    private function batches(User $user, int $company, array $templates): Collection
    {
        return Batch::where('user_id', $user->id)
            ->where('company_id', $company)
            ->whereIn('template_id', $templates)
            ->latest('id')
            ->get(['id', 'template_id', 'created_at', 'reverted_at']);
    }

    /** @return array<string, mixed> */
    private function preview(User $user, Batch $batch): array
    {
        $preview = $this->plan->build($user, $batch) + $batch->only('id', 'template_id', 'reverted_at');
        $preview['protected'] = DB::table('exchange_changes')
            ->where('batch_id', $batch->id)
            ->where('outcome', 'protected')
            ->pluck('action_id');
        Audit::record('exchange.preview', 'exchange_batches', $batch->id);

        return $preview;
    }
}
