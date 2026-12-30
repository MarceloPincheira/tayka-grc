<?php

namespace App\Workspace\Data;

use Spatie\LaravelData\Data;

final class OperationData extends Data
{
    /** @param array<string,mixed> $fields */
    public function __construct(public string $operation, public array $fields) {}

    /** @param array<string,mixed> $input */
    public static function fromOperation(string $operation, array $input): self
    {
        $id = 'required|integer|min:1';
        $text = 'required|string|max:2000';
        $proof = ['version' => $id, 'reason' => $text];
        $action = 'nullable|integer|min:1';
        $rules = match ($operation) {
            'corregir' => ['action' => $action, 'name' => 'required_without:action|nullable|string|max:255',
                'position' => 'required_without:action|nullable|integer|min:1', 'due' => 'required_without:action|nullable|date_format:Y-m-d'],
            'causa' => $proof + ['method' => 'required|in:why,fishbone', 'causes' => 'required|array|list|min:1|max:20',
                'causes.*' => 'array:question,answer', 'causes.*.question' => $text, 'causes.*.answer' => $text, 'confirmed' => 'nullable|string|max:1000'],
            'ejecutar' => $proof,
            'verificar' => $proof + ['criterion' => $text, 'effective' => 'required|boolean'],
            'proveedor' => $proof + ['action' => $action, 'result' => $text, 'next' => 'required|date_format:Y-m-d|after:today'],
            'compensar' => ['control' => $id],
            'escalar' => ['escalate' => 'required|boolean', 'recipient' => 'required_if:escalate,true|nullable|integer|min:1', 'reason' => $text],
            'leccion' => ['origin' => 'required|in:incidents,audits,actions', 'action' => $id, 'prior' => $action, 'cause' => $text, 'result' => $text, 'recommendation' => $text],
            default => abort(404),
        };
        $fields = validator($input, $rules)->validate();
        foreach (['action', 'version', 'prior', 'control', 'position', 'recipient'] as $key) {
            if (isset($fields[$key])) {
                $fields[$key] = (int) $fields[$key];
            }
        }

        return new self($operation, $fields);
    }
}
