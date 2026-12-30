<?php

namespace Tests\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;

final class RiskEvidence
{
    /**
     * Datos de integración que también consumen la matriz de cobertura y las solicitudes.
     *
     * @return array{int, int} Identificadores de control y versión documental.
     */
    public static function create(int $company, User $officer, string $code = 'TEST', string $service = 'Pagos'): array
    {
        $period = ['period_from' => today(), 'period_until' => today()->addMonth()];
        $control = DB::table('controls')->insertGetId(['code' => $code, 'name' => 'Verificar accesos']);
        $edition = DB::table('control_editions')->insertGetId(['control_id' => $control, 'framework' => 'iso', 'edition' => '2022']);
        $scope = DB::table('control_scopes')->insertGetId($period + ['company_id' => $company, 'service' => $service, 'processes' => 'Nómina', 'stakeholders' => 'RRHH', 'needs' => 'Confidencialidad']);
        $decision = DB::table('control_decisions')->insertGetId(['scope_id' => $scope, 'control_id' => $control, 'edition_id' => $edition, 'applicable' => true, 'justification' => 'Nómina', 'author_id' => $officer->id, 'created_at' => now()]);
        $position = DB::table('positions')->where('name', 'OSI')->sole()->id;
        $base = $period + ['owner_position_id' => $position, 'title' => 'Registro de accesos', 'due_on' => today()];
        $schedule = DB::table('evidence_schedules')->insertGetId($base + ['decision_ids' => json_encode([$decision]), 'interval_days' => 30]);
        $request = DB::table('evidence_requests')->insertGetId($base + ['schedule_id' => $schedule, 'decision_id' => $decision, 'company_id' => $company, 'original_due_on' => today()]);
        $doc = DB::table('documents')->insertGetId(['company_id' => $company, 'title' => 'Registro', 'kind' => 'evidence', 'request_id' => $request]);
        $version = DB::table('document_versions')->insertGetId(['company_id' => $company, 'document_id' => $doc, 'number' => 1, 'title' => 'Registro', 'author_id' => $officer->id, 'object_key' => 'prueba-'.$code, 'mime' => 'text/plain', 'bytes' => 1, 'sha256' => hash('sha256', 'x'), 'created_at' => now(), 'confirmed_at' => now(), 'reviewed_at' => now(), 'valid_from' => today(), 'valid_until' => today()->addDay(), 'status' => 'approved']);
        DB::table('control_support')->insert(['decision_id' => $decision, 'version_id' => $version, 'created_at' => now()]);
        DB::table('control_assessments')->insert(['decision_id' => $decision, 'version_id' => $version, 'author_id' => $officer->id, 'owner_position_id' => $position, 'implemented' => true, 'measure' => 'Revisión', 'justification' => 'Registro', 'created_at' => now()]);

        return [$control, $version];
    }
}
