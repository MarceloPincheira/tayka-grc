<?php

namespace App\Workspace\Actions;

use App\Compliance\Queries\Coverage;
use App\Models\User;
use App\Risk\Actions\Committee;
use App\Workspace\Queries\ReviewScheduleQuery;

final class ReviewReminders
{
    public function __construct(private ReviewScheduleQuery $schedule) {}

    public function run(): void
    {
        $actor = User::role('oficial')->where('active', true)->get()->first(fn (User $user) => $user->enabled());
        if (! $actor) {
            return;
        }
        $cells = Coverage::visibleCells(Coverage::matrix($actor));
        foreach ($this->schedule->exceptions($cells) as $row) {
            if ($row['review']) {
                $reason = $row['unverified'] ? 'respaldo' : 'plazo';
                $message = $row['unverified']
                    ? 'Verifica el respaldo del control compensatorio de una excepción.'
                    : 'Revisa la vigencia de una excepción.';
                Committee::informOfficers('operacion.excepcion.'.$row['id'].'.'.$row['review_on'].'.'.$reason,
                    $message, '/operaciones?tab=revisiones');
            }
        }
        foreach ($this->schedule->services($actor) as $row) {
            if ($row['active'] && $row['next'] <= today()->addDays(7)->toDateString()) {
                Committee::informOfficers('operacion.proveedor.'.$row['id'].'.'.$row['next'], 'Reevaluación de servicio próxima o pendiente.', '/operaciones?tab=revisiones');
            }
        }
        foreach ($this->schedule->campaigns() as $campaign) {
            if ($campaign->next_on <= today()->toDateString()) {
                Committee::informOfficers("operacion.accesos.$campaign->id", 'Corresponde iniciar una nueva revisión de permisos.', '/operaciones?tab=revisiones');
            }
        }
    }
}
