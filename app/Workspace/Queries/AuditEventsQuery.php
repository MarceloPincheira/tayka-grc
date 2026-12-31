<?php

namespace App\Workspace\Queries;

use App\Models\User;
use App\Workspace\Data\AuditFiltersData;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Support\Facades\DB;

final class AuditEventsQuery
{
    /** @return Paginator<int, \stdClass> */
    public function page(User $actor, AuditFiltersData $filters): Paginator
    {
        $events = DB::table('audit_events as events')
            ->leftJoin('users', 'events.user_id', 'users.id')
            ->select('events.id', 'events.event', 'events.user_id', 'events.created_at', 'events.object_id', 'events.object_type', 'events.result', 'users.name as actor');
        if ($actor->hasRole('oficial')) {
            $events->addSelect('events.changes');
        }
        if (! empty($filters->event)) {
            $events->where('events.event', 'ilike', '%'.$filters->event.'%');
        }
        if (! empty($filters->actor)) {
            $events->where('events.user_id', $filters->actor);
        }
        if (filled($filters->object)) {
            $events->where('events.object_id', $filters->object);
        }
        if (filled($filters->type)) {
            $events->where('events.object_type', $filters->type);
        }

        // Cada lectura añade un evento. Los enlaces conservan el último ID de la consulta filtrada.
        $snapshot = $filters->snapshot ?? (int) (clone $events)->max('events.id');
        $events->where('events.id', '<=', $snapshot);

        $direction = $filters->direction === 'desc' ? 'desc' : 'asc';
        match ($filters->sort) {
            'created_at' => $events->orderBy('events.created_at', $direction),
            'actor' => $events->orderBy(DB::raw("lower(coalesce(users.name, 'Sistema'))"), $direction),
            'event' => $events->orderBy('events.event', $direction),
            'object' => $events->orderBy('events.object_type', $direction)
                ->orderBy(DB::raw("case when events.object_id ~ '^[0-9]+$' then events.object_id::numeric end"), $direction)
                ->orderBy('events.object_id', $direction),
            'result' => $events->orderBy(DB::raw("case when events.result = 'ok' then 0 else 1 end"), $direction),
            default => null,
        };

        return $events->orderByDesc('events.id')->simplePaginate(40)
            ->withQueryString()->appends($snapshot > 0 ? ['snapshot' => $snapshot] : []);
    }
}
