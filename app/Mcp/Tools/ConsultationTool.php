<?php

namespace App\Mcp\Tools;

use App\Mcp\Data\ConsultationData;
use App\Mcp\Models\Connection;
use App\Mcp\Queries\ConsultationQuery;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[IsDestructive(false)]
#[IsOpenWorld(false)]
final class ConsultationTool extends Tool
{
    public function __construct(
        private readonly Connection $connection,
        private readonly string $category,
        string $name,
        string $description,
    ) {
        $this->name = $name;
        $this->description = $description;
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'empresa_id' => $schema->integer()->min(1)->description('ID de empresa. Omitir para consultar todas las empresas permitidas.'),
            'despues' => $schema->integer()->min(1)->description('Valor next_after devuelto en la consulta anterior.'),
            'limite' => $schema->integer()->min(1)->max(50)->default(20)->description('Registros por página.'),
        ];
    }

    public function handle(Request $request, ConsultationQuery $query): Response|ResponseFactory
    {
        $actor = $request->user();
        $context = ['client' => $this->connection->client, 'tool' => $this->name];
        try {
            if (! $actor instanceof User || $actor->id !== $this->connection->user_id
                || array_diff_key($request->all(), ConsultationData::rules())) {
                throw ValidationException::withMessages(['arguments' => 'Argumentos no admitidos.']);
            }
            $data = ConsultationData::validateAndCreate($request->all());
        } catch (ValidationException) {
            Audit::record('mcp.query.denied', 'mcp_connection', $this->connection->id, $context);

            return Response::error('Usa únicamente empresa_id, despues y limite como enteros positivos. El máximo es 50 registros.');
        }

        $result = $query->read($actor, $this->category, $data->empresa_id, $data->despues, $data->limite);
        $this->connection->last_used_at = now();
        $this->connection->save();
        Audit::record('mcp.query', 'mcp_connection', $this->connection->id, $context + [
            'company_id' => $data->empresa_id, 'count' => count($result['items']),
        ]);

        return Response::structured($result);
    }
}
