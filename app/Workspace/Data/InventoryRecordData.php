<?php

namespace App\Workspace\Data;

use App\Workspace\Models\Asset;
use App\Workspace\Policies\InventoryPolicy;
use App\Workspace\Queries\InventoryQuery;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\In;
use Illuminate\Validation\Rules\Unique;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;

/** @phpstan-type FieldRules array<string, string|list<string|Unique|Exists|In>> */
final class InventoryRecordData extends Data
{
    public function __construct(
        public string $type,
        public ?int $company_id = null,
        public ?string $name = null,
        public ?string $legal_name = null,
        public ?string $trade_name = null,
        public ?int $owner_position_id = null,
        public ?int $custodian_position_id = null,
        public ?string $kind = null,
        public ?string $sensitivity = null,
        public ?string $criticality = null,
        public ?int $supplier_id = null,
        public ?string $service = null,
        public ?int $service_id = null,
        public ?string $starts_on = null,
        public ?string $ends_on = null,
        public ?string $evaluation = null,
        public ?int $document_version_id = null,
        public ?int $client_id = null,
        public ?string $api = null,
        public ?string $environment = null,
        public ?string $permissions = null,
        public ?string $data = null,
        public ?string $operations = null,
        public ?string $tax_id = null,
        public ?string $country = null,
        public ?string $contact_name = null,
        public ?string $contact_email = null,
        public ?string $contact_phone = null,
    ) {}

    /** @return FieldRules */
    public static function rules(ValidationContext $context): array
    {
        return self::fields($context->payload['type'], (int) ($context->payload['company_id'] ?? 0));
    }

    /** @return FieldRules */
    public static function fields(string $type, int $company, ?int $exceptId = null, ?object $existing = null): array
    {
        abort_unless(in_array($type, InventoryQuery::ENTITIES, true), 404);
        $base = ['company_id' => 'required|integer|exists:companies,id'];
        foreach (InventoryPolicy::positionFields($type) as $field => $legacy) {
            $base[$field] = $type === 'processes' && $field === 'custodian_position_id'
                ? 'nullable|integer|min:1'
                : 'required|integer|min:1';
            if ($legacy !== null) {
                $base[$legacy] = 'missing';
            }
        }
        $text = 'required|string|max:255';
        $unique = Rule::unique($type, 'name');
        if ($exceptId !== null) {
            $unique->ignore($exceptId);
        }
        if (in_array($type, ['assets', 'services', 'processes'], true)) {
            $unique->where('company_id', $company);
        }
        $name = ['name' => ['required', 'string', 'max:180', $unique]];
        $service = ['service_id' => [$type === 'contracts' ? 'nullable' : 'required', 'integer',
            Rule::exists('services', 'id')->where('company_id', $company)]];

        return match ($type) {
            'assets' => $base + $name + [
                'kind' => ['required', 'string', Rule::exists('asset_codings', 'name')->where(fn ($query) => $query->where('active', true)
                    ->orWhere('name', $existing->kind ?? null))],
                'sensitivity' => ['required', 'string', Rule::in([...Asset::SENSITIVITY, $existing->sensitivity ?? ''])],
                'criticality' => ['required', 'string', Rule::in([...Asset::CRITICALITY, $existing->criticality ?? ''])],
            ],
            'services','processes' => $base + $name,
            'clients' => $name + [
                'legal_name' => 'nullable|string|max:180',
                'tax_id' => 'nullable|string|max:64',
                'country' => 'nullable|string|max:100',
                'contact_name' => 'nullable|string|max:180',
                'contact_email' => 'nullable|string|email|max:254',
                'contact_phone' => 'nullable|string|max:40',
            ],
            'suppliers' => $name + [
                'legal_name' => 'nullable|string|max:180', 'trade_name' => 'nullable|string|max:180',
                ...SupplierIdentityData::POSITION_RULES,
            ],
            'contracts' => $base + $service + ['supplier_id' => 'required|integer|min:1', 'service' => $text,
                'criticality' => $text, 'evaluation' => 'required|string|max:4000', 'starts_on' => 'required|date_format:Y-m-d',
                'ends_on' => 'nullable|date_format:Y-m-d|after_or_equal:starts_on', 'document_version_id' => 'nullable|integer|min:1'],
            'integrations' => $base + $service + ['client_id' => 'required|integer|min:1',
                'environment' => $text, 'api' => $text, 'permissions' => $text, 'data' => $text, 'operations' => $text],
        };
    }

    /** @return array<string, int|string|null> */
    public function recordFields(): array
    {
        return $this->only(...array_keys(self::fields($this->type, (int) $this->company_id)))->toArray();
    }
}
