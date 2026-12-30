<?php

namespace App\Workspace\Queries;

use App\Models\User;
use App\Workspace\Models\Indicator;

final class MeasurementSourceQuery
{
    /**
     * @return array{rows: list<array{id: int, date: string, title: string, href: ?string}>, total: int, pages: int, page: int}
     */
    public function read(User $actor, int $id, int $measurement, int $page): array
    {
        $indicator = Indicator::findOrFail($id);
        $company = $indicator->company_id;
        abort_unless($actor->allows('view', 'dashboard', null, $company, 'indicators.view'), 403);
        $entry = $indicator->history()->findOrFail($measurement);
        $metric = IndicatorMetric::tryFrom($entry->metric ?? '');
        abort_if(! $metric || $metric->value !== $indicator->metric || ! $entry->period_from, 404);
        abort_unless($metric->authorized($actor, $company), 403);

        $records = $metric->records($company, $entry->period_from, $entry->period);
        $results = match ($metric) {
            IndicatorMetric::Incidents => $records->select('id', 'name', 'occurred_at')
                ->orderByDesc('occurred_at')->orderByDesc('id'),
            IndicatorMetric::Readings => $records->join('documents as d', 'd.id', 'v.document_id')
                ->select('r.id', 'r.read_on', 'v.id as version_id', 'v.title', 'v.number', 'v.confirmed_at', 'd.request_id')
                ->orderByDesc('r.read_on')->orderByDesc('r.id'),
        };
        $current = $results->paginate(10, page: $page);
        $rows = [];
        foreach ($current->items() as $record) {
            if ($metric === IndicatorMetric::Incidents) {
                $rows[] = [
                    'id' => $record->id, 'date' => substr($record->occurred_at, 0, 10),
                    'title' => $record->name, 'href' => "/incidentes?id=$record->id",
                ];

                continue;
            }

            // La biblioteca solo muestra versiones confirmadas que no sean adjuntos de solicitudes.
            $visible = $record->confirmed_at !== null && $record->request_id === null;
            $rows[] = [
                'id' => $record->id, 'date' => $record->read_on,
                'title' => $visible ? "$record->title · versión $record->number" : 'Versión no disponible en la biblioteca',
                'href' => $visible ? "/evidencias?view=documentos&version_id=$record->version_id" : null,
            ];
        }

        return ['rows' => $rows, 'total' => $current->total(), 'pages' => $current->lastPage(), 'page' => $current->currentPage()];
    }
}
