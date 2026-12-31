<?php

namespace App\Assistance\Actions;

use App\Assistance\Models\LocalSession;
use App\Assistance\Policies\LocalPolicy;
use App\Assistance\Queries\MetadataQuery;
use App\Assistance\Services\SharedContent;
use App\Models\User;
use App\Support\Services\Audit;
use App\Support\Services\SystemEvents;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

final class CallTool
{
    public function __construct(private LocalPolicy $policy, private MetadataQuery $query, private SharedContent $content, private ReviewProposals $proposals) {}

    /** @return array<string,array<string,mixed>> */
    private function tools(User $actor, LocalSession $session): array
    {
        $id = ['type' => 'integer', 'minimum' => 1];
        $text = ['type' => 'string', 'maxLength' => 12000];
        $sources = ['type' => 'array', 'items' => $id, 'maxItems' => 12];
        $read = $this->policy->classes($actor, $session, 'read');
        $all = in_array('restricted', $read, true);
        $tools = [];
        if ($read) {
            $tools['consultar'] = ['Consulta metadatos paginados sin texto libre ni adjuntos.', ['module' => ['type' => 'string', 'enum' => $all ? MetadataQuery::MODULES : ['documents']], 'company' => $id, 'after' => $id, 'limit' => $id + ['maximum' => 50]], ['module']];
        }
        if ($this->policy->classes($actor, $session, 'content')) {
            $tools['recibir'] = ['Recibe una vez el fragmento revisado por el titular. Indica el ID de envío.', ['id' => $id], ['id']];
        }
        if (in_array('restricted', $this->policy->classes($actor, $session, 'propose'), true)) {
            $tools['proponer'] = ['Propone un alta o modificación de proceso. Requiere revisión en Tayka GRC.', ['company' => $id, 'target' => $id, 'name' => ['type' => 'string', 'maxLength' => 180], 'owner_position_id' => $id, 'sources' => $sources], ['company', 'sources']];
            $tools['sugerir'] = ['Prepara una sugerencia para una fuente, versión, corte o respuesta. Usa IDs de envíos previos.', ['type' => ['type' => 'string', 'enum' => ['source', 'revision', 'corte', 'answer']], 'id' => $id, 'sources' => $sources, 'text' => $text], ['type', 'id', 'sources', 'text']];
        }
        $catalog = [];
        foreach ($tools as $name => [$description,$properties,$required]) {
            $catalog[$name] = compact('name', 'description') + ['inputSchema' => ['type' => 'object', 'additionalProperties' => false] + compact('properties', 'required'), 'annotations' => ['readOnlyHint' => $name === 'consultar', 'destructiveHint' => false]];
        }

        return $catalog;
    }

    /** @param array<string,mixed> $input
     * @return array<string,mixed>
     */
    public function execute(?string $token, array $input): array
    {
        $previous = Auth::user();
        $session = null;
        $log = [];
        try {
            Auth::forgetGuards();

            return DB::transaction(function () use ($token, $input, &$session, &$log) {
                $session = LocalSession::where('digest', hash('sha256', $token ?? ''))->lockForUpdate()->first();
                abort_unless($session && $session->user_id, 401);
                $actor = User::findOrFail($session->user_id);
                Auth::setUser($actor);
                $tool = $input['tool'] ?? '';
                $known = in_array($tool, ['consultar', 'recibir', 'sugerir', 'proponer'], true);
                $log = ['client' => $session->client, 'tool' => ! $input ? 'list' : ($known ? $tool : 'unknown')];
                abort_unless($this->policy->current($actor, $session), 401);
                app(SystemEvents::class)->identify($actor);
                $tools = $this->tools($actor, $session);
                if (! $input) {
                    Audit::record('local.call', 'local_session', $session->id, $log);

                    return ['tools' => array_values($tools)];
                }
                $args = $input['args'] ?? [];
                abort_unless(is_string($tool) && isset($tools[$tool]) && is_array($args) && ! array_diff(array_keys($input), ['tool', 'args']), 403);
                $schema = $tools[$tool]['inputSchema'];
                abort_if(array_diff(array_keys($args), array_keys($schema['properties'])) || array_diff($schema['required'], array_keys($args)), 403);
                foreach ($args as $key => $value) {
                    $this->validate($value, $schema['properties'][$key]);
                }
                $result = match ($tool) {
                    'consultar' => $this->query->read($actor, $args, $this->policy->classes($actor, $session, 'read')),
                    'recibir' => $this->content->fragment($actor, $session, $args['id'], true),
                    default => $this->proposals->propose($actor, $session, $args),
                };
                $log += ['module' => $args['module'] ?? $args['type'] ?? $tool, 'refs' => isset($result['items']) ? array_column($result['items'], 'id') : [$result['id'] ?? 0], 'sources' => $args['sources'] ?? []];
                Audit::record('local.call', 'local_session', $session->id, $log);

                return $result;
            });
        } catch (ValidationException|ModelNotFoundException|HttpExceptionInterface $failure) {
            Audit::record('local.call', 'local_session', $session->id ?? 0, $log, 'denied');
            abort($failure instanceof HttpExceptionInterface && $failure->getStatusCode() === 401 ? 401 : 403);
        } catch (Throwable $failure) {
            Audit::record('local.call', 'local_session', $session->id ?? 0, $log + ['failure' => $failure::class], 'failed');
            abort(503);
        } finally {
            $previous ? Auth::setUser($previous) : Auth::forgetGuards();
        }
    }

    /** @param array<string,mixed> $schema */
    private function validate(mixed $value, array $schema): void
    {
        if (isset($schema['enum'])) {
            abort_unless(in_array($value, $schema['enum'], true), 403);
        }
        if ($schema['type'] === 'integer') {
            abort_unless(is_int($value) && $value >= 1 && $value <= ($schema['maximum'] ?? PHP_INT_MAX), 403);
        }
        if ($schema['type'] === 'string') {
            abort_unless(is_string($value) && trim($value) !== '' && mb_strlen($value) <= ($schema['maxLength'] ?? 100), 403);
        }
        if ($schema['type'] === 'array') {
            abort_unless(is_array($value) && array_is_list($value) && count($value) <= $schema['maxItems'], 403);
            foreach ($value as $item) {
                $this->validate($item, $schema['items']);
            }
        }
    }
}
