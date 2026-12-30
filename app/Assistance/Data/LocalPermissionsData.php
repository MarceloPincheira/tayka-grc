<?php

namespace App\Assistance\Data;

use App\Assistance\Policies\LocalPolicy;
use App\Assistance\Services\ConnectorBundle;
use Spatie\LaravelData\Data;

final class LocalPermissionsData extends Data
{
    /**
     * @param  list<string>  $operations
     * @param  list<string>  $classes
     */
    public function __construct(public array $operations, public array $classes, public ?int $account = null, public ?string $client = null, public ?string $code = null, public ?bool $accept = null) {}

    /** @return array<string,string> */
    public static function rules(): array
    {
        return [
            'operations' => 'present|array|list',
            'operations.*' => 'distinct|in:'.implode(',', LocalPolicy::OPERATIONS),
            'classes' => 'present|array|list',
            'classes.*' => 'distinct|in:'.implode(',', LocalPolicy::CLASSES),
            'account' => 'nullable|integer|min:1',
            'client' => 'nullable|string|in:'.implode(',', ConnectorBundle::clients()),
            'code' => 'nullable|string|size:32',
            'accept' => 'nullable|boolean',
            'actor_id' => 'missing',
            'user_id' => 'missing',
        ];
    }
}
