<?php

namespace App\Workspace\Queries;

use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Support\Facades\DB;

final class AuditEventsQuery
{
    /**
     * @param  array{event?: ?string, actor?: int|string|null, object?: ?string, type?: ?string}  $filters
     * @return Paginator<int, \stdClass>
     */
    public function page(array $filters): Paginator
    {
        $events = DB::table('audit_events as events')
            ->leftJoin('users', 'events.user_id', 'users.id')
            ->select('events.*', 'users.name as actor');
        if (! empty($filters['event'])) {
            $events->where('events.event', 'ilike', '%'.$filters['event'].'%');
        }
        if (! empty($filters['actor'])) {
            $events->where('events.user_id', $filters['actor']);
        }
        if (filled($filters['object'] ?? null)) {
            $events->where('events.object_id', $filters['object']);
        }
        if (filled($filters['type'] ?? null)) {
            $events->where('events.object_type', $filters['type']);
        }

        return $events->orderByDesc('events.id')->simplePaginate(40)->withQueryString();
    }
}
