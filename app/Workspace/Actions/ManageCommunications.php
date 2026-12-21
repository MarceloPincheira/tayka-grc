<?php

namespace App\Workspace\Actions;

use App\Identity\Models\Company;
use App\Models\User;
use App\Support\Services\Audit;
use App\Support\Services\Inbox;
use App\Workspace\Data\DiscussionData;
use App\Workspace\Queries\CommunicationQuery;
use Illuminate\Support\Facades\DB;

final class ManageCommunications
{
    /** @param array<string, mixed> $input */
    public function configure(int $company, array $input): void
    {
        abort_unless(Company::whereKey($company)->exists(), 404);
        $channels = validator($input, [
            'chat' => 'required|boolean',
            'slack' => 'required|boolean',
        ])->validate();

        DB::transaction(function () use ($company, $channels) {
            DB::table('channels')->upsert(
                [['company_id' => $company] + $channels],
                ['company_id'],
                ['chat', 'slack'],
            );
            Audit::record('channels.updated', 'company', $company, $channels);
        });
    }

    public function post(User $actor, int $company, DiscussionData $data): void
    {
        abort_unless(CommunicationQuery::hasTopic($actor, $company, $data->resource, $data->object_id), 403);

        DB::transaction(function () use ($data, $company, $actor) {
            $channel = DB::table('channels')->where('company_id', $company)->lockForUpdate()->first();
            $kind = $data->kind;
            $canPost = $kind === 'private' ? $actor->hasRole('oficial') : ($channel->{$kind} ?? false);
            abort_unless($canPost, 403);

            $fields = $data->only('resource', 'object_id', 'body', 'kind')->toArray();
            if ($kind === 'slack') {
                $fields['slack_url'] = $data->slack_url;
                $fields['remind_on'] = $data->remind_on;
            }
            $id = DB::table('discussion_entries')->insertGetId($fields + [
                'company_id' => $company,
                'user_id' => $actor->id,
            ]);

            Audit::record('discussion.'.$kind, 'discussion_entries', $id, [
                'resource' => $data->resource,
                'company_id' => $company,
            ]);
        });
    }

    public static function remind(): void
    {
        DB::table('discussion_entries')
            ->where('kind', 'slack')
            ->where('remind_on', '<=', today()->toDateString())
            ->chunkById(100, function ($items) {
                foreach ($items as $entry) {
                    $actor = User::find($entry->user_id);
                    if (! $actor?->allows('view', 'communication', null, $entry->company_id)) {
                        continue;
                    }
                    $company = $entry->company_id;
                    if (! CommunicationQuery::hasTopic($actor, $company, $entry->resource, $entry->object_id)) {
                        continue;
                    }

                    Inbox::send(
                        $actor->id,
                        'slack.'.$entry->id,
                        'Revisar compromiso de Slack del '.$entry->remind_on,
                        '/comunicaciones?company='.$company.'&entry='.$entry->id,
                    );
                }
            });
    }
}
