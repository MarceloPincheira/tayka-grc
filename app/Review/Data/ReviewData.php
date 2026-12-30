<?php

namespace App\Review\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;

final class ReviewData extends Data
{
    /** @param array<string,mixed> $fields */
    public function __construct(public string $operation, public array $fields) {}

    /** @return array<string,string> */
    public static function rules(ValidationContext $context): array
    {
        $id = 'required|integer|min:1';
        $text = 'required|string|max:4000';
        $line = ['line' => 'required|integer|min:0', 'fragment' => 'required|string|max:32768'];
        $cut = ['date' => 'required|date_format:Y-m-d|before_or_equal:today', 'framework' => 'nullable|string|max:50', 'scope_id' => 'nullable|integer|min:1'];
        $rules = match ($context->payload['operation']) {
            'adjuntar' => ['file' => 'required|file|max:10240', 'origin' => 'required|in:original,transcription,copy', 'format' => 'required|in:md,pdf,docx', 'signer' => 'nullable|required_with:fields.signed_on|string|max:200', 'signed_on' => 'nullable|required_with:fields.signer|date_format:Y-m-d|before_or_equal:today'],
            'transcribir' => ['file_id' => 'required|integer|min:0'],
            'comentar' => $line + ['text' => $text],
            'responder' => ['thread' => $id, 'text' => $text, 'resolve' => 'required|boolean'],
            'guardar' => ['revision' => 'required|integer|min:0', 'markdown' => 'required|string'],
            'proponer' => $line + ['replacement' => 'present|nullable|string|max:32768'],
            'decidir' => ['change' => $id, 'accept' => 'required|boolean'],
            'dictamen' => ['id' => $id, 'accept' => 'required|boolean', 'text' => $text],
            'regla' => ['count' => 'required|integer|between:1,10', 'independent' => 'required|boolean'],
            'distribuir' => ['recipients' => 'required|array|list|max:5000', 'recipients.*' => 'integer|min:1|distinct'],
            'programar' => ['owner_id' => $id, 'due_on' => 'required|date_format:Y-m-d', 'days' => 'required|integer|between:1,3650'],
            'ratificar' => ['text' => $text],
            'impacto' => ['ref' => 'required|string|max:80', 'owner_id' => $id, 'text' => $text, 'required' => 'required|boolean'],
            'diagnostico','cortes' => $cut,
            'expedientes' => ['reader_id' => $id, 'versions' => 'required|array|list|min:1|max:50', 'versions.*' => 'integer|min:1|distinct'],
            'plantillas' => ['name' => 'required|string|max:160', 'scope_id' => $id, 'framework' => 'required|string|max:50', 'questions' => 'required|array|list|min:1|max:150', 'questions.*' => 'array:question,criterion,expected', 'questions.*.question' => $text, 'questions.*.criterion' => $text, 'questions.*.expected' => $text],
            'listas' => ['template' => $id],
            'respuestas' => ['list' => $id, 'point' => 'required|integer|min:0', 'result' => 'required|in:cumple,parcial,no cumple,no aplica', 'text' => $text, 'version_id' => 'nullable|integer|min:1', 'finding_id' => 'nullable|integer|min:1'],
            'actas' => ['cut' => $id] + array_fill_keys(['participants', 'changes', 'risks', 'objectives', 'results', 'performance', 'opportunities', 'decisions', 'resources'], $text),
            'enmiendas' => ['minute' => $id, 'text' => $text],
            'acuerdos' => ['minute' => 'nullable|integer|min:1|required_without:fields.committee|prohibits:fields.committee', 'committee' => 'nullable|integer|min:1|required_without:fields.minute', 'action' => $id, 'text' => $text],
            'cerrar' => ['id' => $id, 'version_id' => $id],
            'indicadores' => ['metrics' => 'required|array|list|min:1|max:4', 'metrics.*' => 'array:key,goal,threshold', 'metrics.*.key' => 'required|distinct|in:coverage,verified,risks,pending', 'metrics.*.goal' => 'nullable|numeric|min:0', 'metrics.*.threshold' => 'nullable|numeric|min:0'],
            'informes' => ['cut' => $id, 'conclusions' => 'sometimes|array|list|max:10', 'conclusions.*' => 'integer|min:1|distinct', 'format' => 'required|in:docx,pdf', 'template' => 'required|in:direccion-v1,comite-v1,auditoria-v1'],
            default => abort(404)
        };
        $names = array_filter(array_keys($rules), fn ($key) => ! str_contains($key, '.'));
        $wrapped = ['fields' => 'required|array:'.implode(',', $names), 'operation' => 'required|string'];
        foreach ($rules as $field => $rule) {
            $wrapped['fields.'.$field] = $rule;
        }

        return $wrapped;
    }
}
