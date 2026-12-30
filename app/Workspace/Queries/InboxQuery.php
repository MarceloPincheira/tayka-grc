<?php

namespace App\Workspace\Queries;

use App\Models\User;
use App\Support\Queries\NoticeDestinations;
use App\Support\Services\Inbox;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Support\Collection;

final class InboxQuery
{
    /** @return Collection<int, \stdClass> */
    public function recent(User $actor): Collection
    {
        $messages = Inbox::visible($actor, true)
            ->latest('id')
            ->limit(5)
            ->get(['id', 'key', 'message', 'url', 'created_at']);
        NoticeDestinations::resolve($actor, $messages);

        return $messages;
    }

    /** @return Paginator<int, \stdClass> */
    public function page(User $actor, bool $unread): Paginator
    {
        $page = Inbox::visible($actor, $unread)
            ->latest('id')
            ->select('id', 'key', 'message', 'url', 'created_at', 'read_at')
            ->simplePaginate(30)
            ->withQueryString();
        NoticeDestinations::resolve($actor, collect($page->items()));

        return $page;
    }

    /** @return array{messages: Collection<int, \stdClass>, unread: int} */
    public function notifications(User $actor): array
    {
        $visible = Inbox::visible($actor);
        $messages = (clone $visible)->latest('id')->limit(3)->get(['id', 'key', 'message', 'url', 'created_at', 'read_at']);
        NoticeDestinations::resolve($actor, $messages, withUrl: false);

        return [
            'messages' => $messages,
            'unread' => $visible->whereNull('read_at')->count(),
        ];
    }
}
