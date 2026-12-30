<?php

namespace App\Extension\Queries;

use App\Extension\Policies\ChangePolicy;
use App\Extension\Policies\ContinuityPolicy;
use App\Extension\Policies\PrivacyPolicy;
use App\Extension\Policies\TrainingPolicy;
use App\Identity\Models\PrivilegeRequest;
use App\Identity\Rbac\Permissions;
use App\Models\User;
use App\Risk\Policies\AuditReaderPolicy;
use App\Workspace\Queries\Scope;

final class ExtensionNavigation
{
    /** @return list<string> */
    public function paths(User $actor): array
    {
        if (! $actor->enabled() || AuditReaderPolicy::active($actor->id)) {
            return [];
        }
        $links = [];
        $operations = Permissions::operationsFor($actor);
        $grants = PrivilegeRequest::query()->activeFor([$actor->id])->whereIn('action', ['manage', 'view', 'approve'])
            ->whereIn('resource', ['continuity', 'training', 'changes', 'privacy'])->get(['resource', 'resource_id', 'action']);
        foreach (['continuity' => ['/continuidad', ContinuityPolicy::class], 'training' => ['/capacitacion', TrainingPolicy::class],
            'changes' => ['/cambios', ChangePolicy::class], 'privacy' => ['/privacidad', PrivacyPolicy::class]] as $resource => [$path,$policy]) {
            $canView = in_array("$resource.view", $operations, true);
            $scoped = $grants->where('resource', $resource);
            if ($actor->hasRole('oficial') || $scoped->contains('resource_id', null)
                || ($canView && Scope::hasCompanies($actor, $resource))
                || (($canView || $scoped->isNotEmpty() || ($resource === 'training' && $actor->person_id)) && $policy::visible($actor)->exists())) {
                $links[] = $path;
            }
        }

        return $links;
    }
}
