<?php

namespace Database\Seeders\Review;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class RiskSeeder extends Seeder
{
    public function run(ReviewContext $c): void
    {
        $c->risk = $this->risk($c, 0, $c->osi, 'Privilegios excesivos en el portal de operaciones',
            'Una persona conserva atribuciones de aprobación después de un traslado.',
            'La revisión de permisos no siempre coincide con la fecha de cambio de cargo.', [$c->controls[0]]);
        $inactive = $this->risk($c, 0, $c->cto, 'Reactivación de cuentas en desuso',
            'Una cuenta inactiva recupera sus permisos anteriores al volver a operar.',
            'El directorio conserva las membresías de grupos durante la suspensión.', [$c->controls[0], $c->controls[1]]);
        $orphan = $this->risk($c, 1, $c->cto, 'Cuentas de servicio sin responsable',
            'Una integración sigue accediendo al portal después de su retiro.',
            'El inventario de cuentas técnicas y el registro de bajas se concilian manualmente.', [$c->controls[1]]);

        $this->assessment($c, $c->risk, 'inherente', 55, 4, 5, 'Los cambios de equipo son frecuentes y el perfil permite aprobar operaciones.');
        $this->assessment($c, $c->risk, 'residual', 40, 3, 5, 'La revisión manual detecta permisos sobrantes al cierre de cada mes.');
        $this->assessment($c, $inactive, 'inherente', 36, 4, 4, 'Se conservan accesos sin una nueva aprobación del responsable.');
        $this->assessment($c, $orphan, 'inherente', 32, 3, 4, 'Las bajas de integraciones pueden dejar cuentas operativas durante un mes.');
        $this->assessment($c, $orphan, 'residual', 14, 2, 4, 'La conciliación semanal reduce la ventana de exposición.');
        DB::table('risk_decisions')->insert([
            'risk_id' => $orphan, 'user_id' => $c->author, 'kind' => 'aceptacion', 'status' => 'vigente',
            'conditions' => 'El responsable del directorio revisa las cuentas técnicas cada semana.',
            'limits' => 'Solo para integraciones internas con acceso de lectura. Revisar ante cualquier ampliación.',
            'created_at' => now()->subDays(13), 'updated_at' => now()->subDays(13),
        ]);

        // El acuerdo conserva el residual de 15 previo a la nueva revisión de permisos.
        $committee = new RiskCommittee;
        $topic = $committee->record($c);
        $support = [$c->controls[0] => [$c->version]];
        $this->assessment($c, $c->risk, 'residual', 10, 2, 5, 'La revisión de la muestra confirmó que los cuatro perfiles administrativos vigentes estaban justificados.', $support);
        $support[$c->controls[1]] = [$c->version];
        $this->assessment($c, $inactive, 'residual', 8, 3, 4, 'Se suspendieron dos cuentas tras 45 días sin actividad. Falta comprobar las reactivaciones.', $support);
        $this->assessment($c, $inactive, 'simulacion', 0, 1, 4, 'Proyección si toda reactivación requiriese aprobar el perfil desde cero.', $support);

        $versions = json_encode([$c->version], JSON_THROW_ON_ERROR);
        $c->action = $this->action($c->companies[0], $c->osi, 'Revisar los permisos del portal de operaciones', 65, 12);
        $this->link($c->action, 'topic', $topic);
        $this->link($c->action, 'risk', $c->risk, 'Retirar grupos de aprobación ajenos al cargo vigente.');
        $this->link($c->action, 'risk', $inactive, 'Solicitar una nueva autorización antes de reactivar cada cuenta.');
        $closed = $this->action($c->companies[0], $c->cto, 'Documentar la revisión de perfiles de aprobación', 100, 1, $versions);
        $this->link($closed, 'risk', $c->risk, 'Dejar constancia de los permisos revisados y retirados.');
        $pending = $this->action($c->companies[1], $c->cto, 'Asignar responsables a las cuentas técnicas', 20, 24);
        $this->link($pending, 'risk', $orphan, 'Detectar cuentas sin una integración activa y gestionar su baja.');
        foreach ([$c->action => 20, $pending => 30] as $action => $days) {
            DB::table('action_commitments')->insert([
                'action_id' => $action, 'recipient' => '[Ejemplo] Contraparte de operaciones',
                'due_on' => today()->addDays($days), 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $this->audits($c, $closed, $pending, $versions);
        $this->incidents($c, $orphan, $pending, $versions);
        $committee->schedule($c);
    }

    private function risk(ReviewContext $c, int $index, int $owner, string $name, string $threat, string $vulnerability, array $controls): int
    {
        $id = DB::table('risks')->insertGetId([
            'company_id' => $c->companies[$index], 'asset_id' => $c->assets[$index], 'owner_position_id' => $owner,
            'name' => '[Ejemplo] '.$name, 'threat' => $threat, 'vulnerability' => $vulnerability,
            'created_at' => now()->subDays(60), 'updated_at' => now()->subDays(60),
        ]);
        foreach ($controls as $control) {
            DB::table('risk_controls')->insert(['risk_id' => $id, 'control_id' => $control]);
        }

        return $id;
    }

    private function assessment(ReviewContext $c, int $risk, string $kind, int $daysAgo, int $likelihood, int $impact, string $why, array $support = []): void
    {
        $date = now()->subDays($daysAgo);
        DB::table('risk_assessments')->insert([
            'risk_id' => $risk, 'user_id' => $c->author, 'kind' => $kind, 'scale' => 5,
            'likelihood' => $likelihood, 'impact' => $impact, 'score' => $likelihood * $impact,
            'assessed_on' => $date->toDateString(), 'justification' => $why,
            'support' => json_encode($support, JSON_THROW_ON_ERROR), 'created_at' => $date, 'updated_at' => $date,
        ]);
    }

    private function action(int $company, int $owner, string $name, int $progress, int $days, string $versions = '[]'): int
    {
        return DB::table('actions')->insertGetId([
            'company_id' => $company, 'owner_position_id' => $owner, 'name' => '[Ejemplo] '.$name,
            'progress' => $progress, 'due_on' => today()->addDays($days), 'versions' => $versions,
            'created_at' => now()->subDays(11), 'updated_at' => now(),
        ]);
    }

    private function link(int $action, string $type, int $origin, ?string $effect = null): void
    {
        DB::table('action_origins')->insert([
            'action_id' => $action, 'origin_type' => $type, 'origin_id' => $origin,
            'effect' => $effect, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function audits(ReviewContext $c, int $closed, int $pending, string $versions): void
    {
        foreach (['Revisión de accesos al portal', 'Inventario de cuentas de servicio'] as $index => $name) {
            $company = $c->companies[$index];
            $audit = DB::table('audits')->insertGetId([
                'company_id' => $company, 'name' => '[Ejemplo] '.$name, 'versions' => $index === 0 ? $versions : '[]',
                'starts_on' => today()->subDays(16), 'ends_on' => today()->addDays(8),
                'created_at' => now()->subDays(17), 'updated_at' => now(),
            ]);
            $findings = $index === 0 ? [
                ['Permisos pendientes de retirar tras un traslado', 'no_conformidad', 'en_proceso', $c->action],
                ['Faltaba la constancia de revisión de perfiles', 'hallazgo', 'cerrado', $closed],
            ] : [['Cuenta de servicio sin titular documentado', 'hallazgo', 'abierto', $pending]];
            foreach ($findings as [$title, $kind, $status, $action]) {
                $finding = DB::table('findings')->insertGetId([
                    'audit_id' => $audit, 'company_id' => $company, 'name' => '[Ejemplo] '.$title,
                    'kind' => $kind, 'status' => $status, 'versions' => $index === 0 ? $versions : '[]',
                    'created_at' => now()->subDays(12), 'updated_at' => now(),
                ]);
                if ($action === $c->action) {
                    $c->finding = $finding;
                }
                $this->link($action, 'finding', $finding);
            }
        }
    }

    private function incidents(ReviewContext $c, int $orphan, int $pending, string $versions): void
    {
        $duty = DB::table('duties')->where('id', $c->duty)->firstOrFail();
        $roles = ['primary_id' => $c->author, 'substitute_id' => $c->reviewer, 'escalation_id' => $c->staff];
        $names = DB::table('users')->whereIn('id', $roles)->pluck('name', 'id');
        $contacts = array_map(fn ($id) => ['id' => $id, 'name' => $names[$id]], $roles);
        $incident = DB::table('incidents')->insertGetId([
            'company_id' => $c->companies[0], 'service_id' => $c->services[0], 'duty_id' => $c->duty,
            'severity' => $duty->severity, 'contacts' => json_encode($contacts, JSON_THROW_ON_ERROR),
            'name' => '[Ejemplo] Perfil de aprobación activo después de un traslado',
            'measures' => 'Se retiró el permiso y se inició la revisión de las operaciones del turno.',
            'occurred_at' => now(), 'status' => 'en_proceso', 'versions' => $versions,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('incident_risks')->insert(['incident_id' => $incident, 'risk_id' => $c->risk]);
        $this->link($c->action, 'incident', $incident);

        $incident = DB::table('incidents')->insertGetId([
            'company_id' => $c->companies[1], 'service_id' => $c->services[1], 'severity' => 'media',
            'name' => '[Ejemplo] Actividad de una integración retirada',
            'measures' => 'Se suspendió la cuenta técnica y se está identificando al responsable del proceso.',
            'occurred_at' => now()->subDays(2), 'status' => 'abierto', 'versions' => '[]', 'contacts' => '[]',
            'created_at' => now()->subDays(2), 'updated_at' => now(),
        ]);
        DB::table('incident_risks')->insert(['incident_id' => $incident, 'risk_id' => $orphan]);
        $this->link($pending, 'incident', $incident);
    }
}
