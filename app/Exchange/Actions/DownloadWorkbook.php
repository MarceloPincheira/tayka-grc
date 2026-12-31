<?php

namespace App\Exchange\Actions;

use App\Exchange\Policies\ExchangePolicy;
use App\Exchange\Queries\ExportQuery;
use App\Exchange\Services\ImportPlan;
use App\Exchange\Services\Workbook;
use App\Models\User;
use App\Support\Services\Audit;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class DownloadWorkbook
{
    public function __construct(
        private ExchangePolicy $policy,
        private ExportQuery $exports,
        private ImportPlan $plan,
        private Workbook $workbook,
    ) {}

    public function rejectedRows(User $user, int $batch): StreamedResponse
    {
        $item = $this->policy->batch($user, $batch, false, 'rejects');
        $mapping = $this->exports->mapping($item->template_id, $item->company_id);
        $rows = collect($this->plan->build($user, $item)['rows'])
            ->filter(fn ($row) => $row['error'] !== null)
            ->map(fn ($row) => $row['fields'] + ['rejection' => $row['error']]);

        $columns = $mapping + ['rejection' => Workbook::REJECTION];
        $response = $this->workbook->download("rechazos-$batch", $columns, $rows);
        $this->policy->authorize($user->refresh(), $item->company_id, 'actions', true, 'rejects');
        Audit::record('exchange.rejections', 'exchange_batches', $batch, ['count' => $rows->count()]);

        return $response;
    }

    public function export(User $user, int $company, string $module, ?int $template, bool $blank): StreamedResponse
    {
        $this->policy->authorizeDownload($user, $company, $module, 'download');
        [$mapping, $rows] = $this->exports->export($user, $company, $module, $template);
        $response = $this->workbook->download("tayka-$module-$company", $mapping, $blank ? [] : $rows);

        // Un permiso puede expirar mientras se genera el archivo.
        $this->policy->authorizeDownload($user->refresh(), $company, $module, 'download');
        Audit::record('exchange.download', 'companies', $company, compact('module', 'template'));

        return $response;
    }
}
