<?php

namespace App\Extension\Services;

use App\Extension\Models\BusinessAnalysis;
use App\Extension\Models\ChangeRequest;
use App\Extension\Models\ProcessingActivity;
use App\Extension\Models\TrainingCampaign;
use App\Identity\Models\Company;
use App\Identity\Models\Position;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Validation\ValidationException;

final class Revision
{
    public static function require(bool $valid, string $field, string $message): void
    {
        if (! $valid) {
            throw ValidationException::withMessages([$field => $message]);
        }
    }

    public static function creating(User $actor, string $resource, int $company, int $position): void
    {
        abort_unless($actor->allows('manage', $resource, null, $company, "$resource.create") && Company::query()->whereKey($company)->lockForUpdate()->exists(), 403);
        Position::require($position);
    }

    public static function current(int $actual, ?int $expected): void
    {
        self::require($expected === $actual, 'version', 'Actualiza la ficha y revisa la versión vigente.');
    }

    /** @param array<string,mixed> $metadata */
    public static function trace(User $actor, int $company, string $event, string $type, int $id, array $metadata = []): void
    {
        $positions = $actor->person_id ? Position::current()->where('a.company_id', $company)->where('a.person_id', $actor->person_id)
            ->join('positions as role', 'role.id', 'a.position_id')->distinct()->orderBy('role.id')->get(['role.id', 'role.name'])->all() : [];
        Audit::record($event, $type, $id, ['company_id' => $company, 'positions' => $positions] + $metadata);
    }

    /** @param array<string,mixed> $details */
    public static function append(User $actor, BusinessAnalysis|ProcessingActivity|ChangeRequest|TrainingCampaign $record, array $details): int
    {
        $record->version = $record->exists ? $record->version + 1 : 1;
        $record->save();
        $record->versions()->create(['version' => $record->version, 'details' => $details, 'author_id' => $actor->id]);
        self::trace($actor, $record->company_id, $record->getTable().'.version', $record->getTable(), $record->id, ['company_id' => $record->company_id, 'version' => $record->version]);

        return $record->id;
    }
}
