<?php

namespace App\Compliance\Policies;

use App\Compliance\Queries\Coverage;
use App\Models\User;

final class IsoReferencePolicy
{
    public function view(User $user, int $edition, string $date): bool
    {
        if ($user->allows('manage', 'control', null, null, 'frameworks.view')) {
            return true;
        }

        // El corte elige la celda histórica. Los permisos se comprueban a fecha de hoy.
        $cells = Coverage::onDate($date)->where('d.edition_id', $edition)
            ->whereColumn('d.control_id', 'e.control_id')
            ->reorder()->select('d.control_id', 's.company_id')->distinct()->get();

        return $cells->contains(fn ($cell) => Coverage::visibleTo($user, $cell->control_id, $cell->company_id));
    }
}
