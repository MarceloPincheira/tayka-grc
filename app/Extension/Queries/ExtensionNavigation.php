<?php

namespace App\Extension\Queries;

use App\Extension\Policies\ChangePolicy;
use App\Extension\Policies\ContinuityPolicy;
use App\Extension\Policies\PrivacyPolicy;
use App\Extension\Policies\TrainingPolicy;
use App\Identity\Models\PrivilegeRequest;
use App\Models\User;

final class ExtensionNavigation
{
    /** @return list<string> */
    public function paths(User $actor): array
    {
        if (! $actor->enabled()) {
            return [];
        }
        $links = [];
        $grants = PrivilegeRequest::query()->activeFor([$actor->id])->whereIn('action', ['manage', 'view', 'approve'])
            ->whereIn('resource', ['continuity', 'training', 'changes', 'privacy'])->get(['resource', 'resource_id', 'action']);
        foreach (['continuity' => ['/continuidad', ContinuityPolicy::class], 'training' => ['/capacitacion', TrainingPolicy::class],
            'changes' => ['/cambios', ChangePolicy::class], 'privacy' => ['/privacidad', PrivacyPolicy::class]] as $resource => [$path,$policy]) {
            $scoped = $grants->where('resource', $resource);
            if ($actor->hasRole('oficial') || $scoped->contains('resource_id', null)
                || (($scoped->isNotEmpty() || ($resource === 'training' && $actor->person_id)) && $policy::visible($actor)->exists())) {
                $links[] = $path;
            }
        }

        return $links;
    }
}
