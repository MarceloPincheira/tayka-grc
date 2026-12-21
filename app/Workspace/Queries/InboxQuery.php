<?php

namespace App\Workspace\Queries;

use App\Models\User;
use App\Support\Services\Inbox;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Support\Collection;

final class InboxQuery
{
    /** @return Collection<int, \stdClass> */
    public function recent(User $actor): Collection
    {
        return Inbox::visible($actor, true)
            ->latest('id')
            ->limit(5)
            ->get(['id', 'message', 'url', 'created_at']);
    }

    /** @return Paginator<int, \stdClass> */
    public function page(User $actor, bool $unread): Paginator
    {
        return Inbox::visible($actor, $unread)
            ->latest('id')
            ->select('id', 'message', 'url', 'created_at', 'read_at')
            ->simplePaginate(30)
            ->withQueryString();
    }

    /** @return array{messages: Collection<int, \stdClass>, unread: int} */
    public function notifications(User $actor): array
    {
        $visible = Inbox::visible($actor);

        return [
            'messages' => (clone $visible)->latest('id')->limit(3)->get(['id', 'message', 'created_at', 'read_at']),
            'unread' => $visible->whereNull('read_at')->count(),
        ];
    }
}
