<?php

namespace App\Assistance\Queries;

use App\Assistance\Actions\AuthorizeLocal;
use App\Assistance\Actions\ReviewProposals;
use App\Assistance\Models\LocalSession;
use App\Assistance\Policies\LocalPolicy;
use App\Assistance\Services\SharedContent;
use App\Extension\Policies\TrainingPolicy;
use App\Mcp\Queries\ChatGptWebQuery;
use App\Mcp\Services\Connector;
use App\Models\User;
use App\Workspace\Queries\Scope;
use Illuminate\Support\Facades\DB;

final class LocalQuery
{
    public function __construct(
        private AuthorizeLocal $local,
        private LocalPolicy $policy,
        private SharedContent $content,
        private ReviewProposals $proposals,
        private LocalSessionsQuery $sessions,
    ) {}

    /** @param array<string,mixed> $params
     * @return array<string,mixed>
     */
    public function page(User $actor, array $params): array
    {
        $admin = $this->policy->administer($actor);
        $accounts = $admin ? Scope::actors() : [];
        $rules = $admin ? DB::table('local_rules')->get()->map(fn ($row) => ['account' => $row->user_id, 'client' => $row->client, 'operations' => json_decode($row->operations, true), 'classes' => json_decode($row->classes, true)]) : [];
        $sessions = $this->sessions->forUser($actor, withPermissions: true);
        $connections = $sessions->map(function (LocalSession $session) use ($actor) {
            $classes = $this->policy->classes($actor, $session, 'content');

            return $session->only([
                'id', 'client', 'destination', 'operations', 'classes', 'expires_at', 'connected',
            ]) + [
                'content' => $classes !== [],
                'restricted_content' => in_array('restricted', $classes, true),
            ];
        });
        $pending = $preview = null;
        $campaign = ($params['type'] ?? null) === 'training' && isset($params['id']) && ! isset($params['connection'])
            ? TrainingPolicy::get($actor, (int) $params['id'], 'manage')->only(['id', 'name'])
            : null;
        if (isset($params['code'])) {
            $device = $this->local->pending($params['code']);
            $pending = $this->policy->rule($actor, $device->client) + ['code' => $device->code, 'client' => $device->client, 'destination' => $device->destination];
        }
        if (isset($params['connection'],$params['id'],$params['type'])) {
            $session = $sessions->firstWhere('id', (int) $params['connection']);
            abort_unless($session !== null, 403);
            $preview = $this->content->preview($actor, $session, $params['type'], (int) $params['id']);
        }
        $fragments = DB::table('local_fragments')->whereIn('session_id', $sessions->pluck('id'))->whereNull('cancelled_at')->whereNull('sent_at')->where('created_at', '>', now()->subMinutes(15))->get(['id', 'session_id', 'created_at']);

        return compact('campaign', 'accounts', 'rules', 'pending', 'connections', 'fragments', 'preview', 'admin') + [
            'destination' => Connector::issuer(),
            'chatgptWeb' => ChatGptWebQuery::forUser($actor),
            'proposals' => $this->proposals->visible($actor),
            'classes' => LocalPolicy::CLASSES,
            'operations' => LocalPolicy::OPERATIONS,
        ];
    }
}
