<?php

namespace App\Assistance\Actions;

use App\Assistance\Models\LocalSession;
use App\Assistance\Policies\IntakePolicy;
use App\Assistance\Policies\LocalPolicy;
use App\Assistance\Services\IntakePlan;
use App\Assistance\Services\SharedContent;
use App\Diligence\Services\QuestionnaireAssistant;
use App\Identity\Models\Position;
use App\Models\User;
use App\Review\Services\ReviewAssistant;
use App\Support\Services\Audit;
use App\Workspace\Actions\InventoryRegistration;
use App\Workspace\Data\InventoryEditData;
use App\Workspace\Data\InventoryReassignmentData;
use App\Workspace\Data\InventoryRecordData;
use App\Workspace\Policies\InventoryPolicy;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class ReviewProposals
{
    public function __construct(private LocalPolicy $policy, private SharedContent $content, private InventoryRegistration $inventory) {}

    /** @param list<int> $ids
     * @return list<array<string,mixed>>
     */
    private function sources(User $actor, LocalSession $session, array $ids): array
    {
        return array_map(fn ($id) => $this->content->fragment($actor, $session, $id), $ids);
    }

    /** @param array<string,mixed> $input
     * @return array{id:int}
     */
    public function propose(User $actor, LocalSession $session, array $input): array
    {
        $this->policy->require($actor, $session, 'propose');
        $type = $input['type'] ?? 'process';
        $sources = $this->sources($actor, $session, $input['sources']);
        $target = $input['id'] ?? $input['target'] ?? null;
        if (in_array($type, ['revision', 'corte'], true)) {
            return app(ReviewAssistant::class)->propose($actor, $type, $target, $sources, $input['text']);
        }
        if ($type === 'answer') {
            return app(QuestionnaireAssistant::class)->propose($actor, $target, $sources, $input['text']);
        }
        if ($type === 'source') {
            $source = IntakePolicy::source($actor, $target);
            $company = IntakePolicy::batch($actor, $source->batch_id)->company_id;
            abort_unless($sources && collect($sources)->every(fn ($s) => $s['type'] === 'source' && $s['id'] === $target), 403);
        } else {
            $company = $input['company'];
            $this->process($actor, $company, $target);
        }
        foreach ($sources as $source) {
            abort_unless($source['company_id'] === $company, 403);
        }
        $id = DB::table('local_proposals')->insertGetId([
            'type' => $type, 'session_id' => $session->id, 'target_id' => $target, 'company_id' => $company, 'sources' => json_encode($input['sources']),
            'suggestion' => Crypt::encrypt(Arr::only($input, ['name', 'owner_position_id', 'text'])), 'created_at' => now(), 'updated_at' => now(),
        ]);

        return compact('id');
    }

    private function process(User $actor, int $company, ?int $target): ?object
    {
        abort_unless($actor->allows('manage', 'inventory', null, $company) && DB::table('companies')->where('id', $company)->exists(), 403);
        if (! $target) {
            return null;
        }
        $record = InventoryPolicy::correction($actor, 'processes', $target, true);
        abort_unless($record->company_id === $company, 403);

        return $record;
    }

    /** @param list<array<string,mixed>> $sources */
    private function supported(array $sources, string $value): bool
    {
        $pattern = '/(?<![\pL\pN])'.preg_quote(trim($value), '/').'(?![\pL\pN])/iu';

        return collect($sources)->contains(fn ($source) => preg_match($pattern, $source['fragment']) === 1);
    }

    /** @return array<string,mixed> */
    private function preview(User $actor, LocalSession $session, object $item): array
    {
        $this->policy->require($actor, $session, 'propose');
        $record = $this->process($actor, $item->company_id, $item->target_id);
        $before = Arr::only((array) $record, ['name', 'owner_position_id']);
        $sources = $this->sources($actor, $session, json_decode($item->sources, true));
        $suggestion = Crypt::decrypt($item->suggestion);
        $position = isset($suggestion['owner_position_id'])
            ? Position::query()->sharedLock()->find($suggestion['owner_position_id'], ['id', 'name', 'revision'])
            : null;
        $owner = $position?->name;
        $revision = IntakePlan::hash([$item->id, $item->revision, $record, $suggestion, $sources, $position]);
        $pending = [];
        if (! $sources) {
            $pending[] = 'Falta una fuente autorizada.';
        }
        if (! isset($suggestion['name'])) {
            $pending[] = 'Falta el nombre del proceso.';
        } elseif (! $this->supported($sources, $suggestion['name'])) {
            $pending[] = 'El nombre propuesto no figura en una fuente autorizada.';
        }
        if (! $owner) {
            $pending[] = 'Falta un cargo válido.';
        } elseif (! $this->supported($sources, $owner)) {
            $pending[] = 'El cargo propuesto no figura en una fuente autorizada.';
        }
        $writable = in_array('restricted', $this->policy->classes($actor, $session, 'write'), true);

        return compact('before', 'suggestion', 'owner', 'sources', 'revision', 'pending', 'writable') + [
            'id' => $item->id, 'company' => $item->company_id, 'target' => $item->target_id, 'client' => $session->client,
        ];
    }

    /** @return list<array<string,mixed>> */
    public function visible(User $actor): array
    {
        $sessions = LocalSession::where('user_id', $actor->id)->whereNull('revoked_at')->get()->keyBy('id');
        $items = DB::table('local_proposals')->whereIn('session_id', $sessions->keys())->where('type', 'process')->where('state', 'pending')->latest('id')->get();
        $visible = [];
        foreach ($items as $item) {
            try {
                $visible[] = $this->preview($actor, $sessions->get($item->session_id), $item);
            } catch (HttpExceptionInterface|ModelNotFoundException) {
                continue;
            }
        }

        return $visible;
    }

    /** @param array<string,mixed> $input */
    public function decide(User $actor, int $id, array $input): void
    {
        DB::transaction(function () use ($actor, $id, $input) {
            $item = DB::table('local_proposals')->whereIn('session_id', LocalSession::where('user_id', $actor->id)->select('id'))->lockForUpdate()->find($id);
            abort_unless(is_object($item), 404);
            abort_unless(in_array($item->state, ['pending', 'reviewed'], true), 409);
            $session = LocalSession::lockForUpdate()->findOrFail($item->session_id);
            $action = $input['action'];
            $update = ['revision' => $item->revision + 1, 'updated_at' => now()];
            $target = $item->target_id;
            if ($action === 'discard') {
                $update['state'] = 'discarded';
            } elseif ($item->type === 'source') {
                IntakePolicy::source($actor, $item->target_id);
                abort_unless($action === 'edit' && ($input['text'] ?? null) && (string) $item->revision === $input['revision'], 409);
                $update += ['state' => 'reviewed', 'suggestion' => Crypt::encrypt(['text' => $input['text']])];
            } else {
                $view = $this->preview($actor, $session, $item);
                abort_unless(hash_equals($view['revision'], $input['revision']), 409);
                if ($action === 'edit') {
                    $update['suggestion'] = Crypt::encrypt(Arr::only($input, ['name', 'owner_position_id']));
                } else {
                    $this->policy->require($actor, $session, 'write');
                    abort_if($view['pending'] || array_diff(array_keys($input), ['revision', 'action']), 403);
                    $values = $view['suggestion'];
                    $company = $item->company_id;
                    $record = $this->process($actor, $company, $target);
                    $valid = validator($values + ['company_id' => $company], InventoryRecordData::fields('processes', $company, $target));
                    if ($valid->fails()) {
                        throw ValidationException::withMessages(['name' => 'Revisa el nombre y el cargo del proceso.']);
                    }
                    if ($record) {
                        $this->inventory->update($actor, new InventoryEditData('processes', $target, $company, InventoryPolicy::revision('processes', $record), ['name' => $values['name']]));
                        if ($record->owner_position_id !== $values['owner_position_id']) {
                            $this->inventory->reassign($actor, 'processes', $target, new InventoryReassignmentData('owner_position_id', $record->owner_position_id, $values['owner_position_id']));
                        }
                    } else {
                        $target = $this->inventory->store($actor, InventoryRecordData::validateAndCreate(['type' => 'processes', 'company_id' => $company] + $values));
                    }
                    $update += ['state' => 'applied', 'target_id' => $target];
                }
            }
            DB::table('local_proposals')->where('id', $id)->update($update);
            Audit::record('local.'.$action, 'local_proposal', $id, ['client' => $session->client, 'session' => $session->id, 'type' => $item->type, 'target' => $target]);
        });
    }
}
