<?php

namespace App\Workspace\Queries;

use App\Workspace\Data\SystemEventFiltersData;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

final class SystemEventsQuery
{
    /** @return Paginator<int, stdClass> */
    public function page(SystemEventFiltersData $filters, bool $canInspect): Paginator
    {
        $events = DB::table('system_events as e')
            ->leftJoin('users as u', 'u.id', 'e.actor_id')
            ->select('e.id', 'e.occurred_at', 'e.actor_id', 'u.name as actor', 'e.source', 'e.request_id',
                'e.event', 'e.object_type', 'e.object_id', 'e.result', 'e.reason');
        if ($canInspect) {
            $events->addSelect('e.details', 'e.db_role');
        }
        foreach (['actor_id' => $filters->actor, 'event' => $filters->event, 'object_type' => $filters->type,
            'object_id' => $filters->object, 'request_id' => $filters->request_id, 'result' => $filters->result] as $column => $value) {
            if (filled($value)) {
                $events->where('e.'.$column, $value);
            }
        }
        if ($filters->reason === 'review') {
            $events->whereNotNull('e.reason');
        } elseif ($filters->reason) {
            $events->where('e.reason', $filters->reason);
        }

        // Las propias consultas generan actividad. Fijar el corte antes de ordenar y paginar.
        $snapshot = $filters->snapshot ?? (int) (clone $events)->max('e.id');
        $events->where('e.id', '<=', $snapshot);
        $direction = $filters->direction === 'desc' ? 'desc' : 'asc';
        match ($filters->sort) {
            'occurred_at' => $events->orderBy('e.occurred_at', $direction),
            'actor' => $events->orderBy(DB::raw('lower(u.name)'), $direction)->orderBy('e.actor_id', $direction),
            'event' => $events->orderBy('e.event', $direction),
            'object' => $events->orderBy('e.object_type', $direction)
                ->orderBy(DB::raw("case when length(e.object_id) <= 512 and e.object_id ~ '^[0-9]+$' then e.object_id::numeric end"), $direction)
                ->orderBy('e.object_id', $direction),
            'result' => $events->orderBy('e.result', $direction),
            'reason' => $events->orderBy('e.reason', $direction),
            default => null,
        };

        $rows = $events->orderByDesc('e.id')->simplePaginate(40)
            ->appends(array_filter([...$filters->toArray(), 'snapshot' => $snapshot ?: null], filled(...)));
        if ($canInspect) {
            foreach ($rows->items() as $row) {
                $row->details = $this->details($row->details);
            }
        }

        return $rows;
    }

    /** @return array<string, mixed> */
    private function details(?string $raw): array
    {
        $details = json_decode($raw ?? '{}', true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($details)) {
            return [];
        }
        $visible = [];
        if (in_array($details['method'] ?? null, ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD', 'OPTIONS', 'OTHER'], true)) {
            $visible['method'] = $details['method'];
        }
        if (is_int($details['status'] ?? null) && $details['status'] >= 100 && $details['status'] <= 599) {
            $visible['status'] = $details['status'];
        }
        if (is_string($details['operation'] ?? null) && preg_match('/^[a-zA-Z][a-zA-Z0-9._-]{0,100}$/D', $details['operation'])) {
            $visible['operation'] = $details['operation'];
        }
        if (is_string($details['job_id'] ?? null) && Str::isUuid($details['job_id'])) {
            $visible['job_id'] = $details['job_id'];
        }
        if (is_array($details['changes'] ?? null)) {
            foreach ($details['changes'] as $column => $change) {
                $visible['changes'][$column] = ! is_array($change) || ($change['redacted'] ?? false)
                    || is_array($change['before'] ?? null) || is_array($change['after'] ?? null)
                    ? ['redacted' => true]
                    : ['before' => $change['before'] ?? null, 'after' => $change['after'] ?? null];
            }
        }

        return $visible;
    }
}
