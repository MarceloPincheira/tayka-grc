<?php

namespace Database\Seeders\Review;

use App\Compliance\Models\Control;
use App\Compliance\Models\GroupDeclaration;
use App\Identity\Models\CorporateGroup;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class ComplianceSeeder extends Seeder
{
    private const EDITION = '[Ejemplo] Nexo 2.0';

    private const CONTROLS = [
        'access' => ['NX-ACC', 'Revisión de privilegios', 'annex', 'Los permisos del portal deben corresponder al puesto vigente.'],
        'inactive' => ['NX-CIS-01', 'Suspensión de cuentas inactivas', 'cis', 'Una cuenta sin actividad puede conservar permisos de administración.'],
        'recovery' => ['NX-REC', 'Continuidad del portal', 'requirement', 'Operaciones necesita recuperar el portal en menos de dos horas.'],
        'restore' => ['NX-CIS-02', 'Pruebas de restauración', 'cis', 'El equipo debe poder recuperar una copia y comprobar su contenido.'],
        'tapes' => ['NX-CIS-03', 'Transporte de cintas', 'cis', 'Las copias se almacenan en línea. El servicio no utiliza cintas.'],
    ];

    public function run(ReviewContext $c): void
    {
        $today = CarbonImmutable::today();
        $declaration = $this->declaration($c, $today);
        $controls = $editions = [];
        foreach (self::CONTROLS as $key => [$code, $name, $framework]) {
            $id = Control::query()->insertGetId(['code' => $code, 'name' => '[Ejemplo] '.$name]);
            $controls[$key] = $id;
            $editions[$key] = DB::table('control_editions')->insertGetId([
                'control_id' => $id, 'framework' => $framework, 'edition' => self::EDITION,
                'guidance' => $framework === 'annex' ? 'Compara los perfiles con las asignaciones vigentes y documenta cada baja.' : null,
            ]);
        }
        $c->controls = array_values($controls);
        foreach (['access' => 'inactive', 'recovery' => 'restore'] as $base => $equivalent) {
            DB::table('control_equivalents')->insert(['control_id' => $controls[$base], 'equivalent_id' => $controls[$equivalent]]);
        }

        foreach ($c->companies as $index => $company) {
            $north = $index === 0;
            $scope = DB::table('control_scopes')->insertGetId([
                'company_id' => $company, 'declaration_id' => $declaration, 'service' => 'Portal de operaciones [Ejemplo]',
                'period_from' => $today->subDays(30), 'period_until' => $today->addDays(334),
                'processes' => 'Alta y baja de cuentas, revisión de privilegios y recuperación de datos.',
                'stakeholders' => 'Operaciones, seguridad y responsables del portal.',
                'needs' => 'Accesos justificados y continuidad de la operación ante fallos del servicio.',
                'cis_group' => 2, 'cis_edition' => self::EDITION,
            ]);
            $decisions = [];
            foreach (self::CONTROLS as $key => [, , , $reason]) {
                $decisions[$key] = DB::table('control_decisions')->insertGetId([
                    'scope_id' => $scope, 'control_id' => $controls[$key], 'edition_id' => $editions[$key],
                    'applicable' => $key !== 'tapes', 'justification' => $reason,
                    'owner_position_id' => in_array($key, ['access', 'inactive'], true) ? $c->osi : $c->cto,
                    'review_on' => $today->addDays(60), 'author_id' => $c->author, 'created_at' => $today->subDays(30),
                ]);
            }

            DB::table('evidence_rules')->insert(['company_id' => $company, 'segregation' => true, 'extension_role' => 'oficial']);
            $documents = new ComplianceDocuments($c, $today, $company, $north ? 'Nexo Norte' : 'Nexo Sur');
            $policy = $documents->policy();
            $access = $documents->accessReview($decisions['access']);
            $procedure = $documents->procedure();
            $recovery = $documents->recoveryTest($decisions['recovery'], $north);
            if ($north) {
                $c->version = $access;
            }

            // Solo se comparte evidencia entre controles equivalentes de la misma sociedad y período.
            foreach (['access' => $access, 'inactive' => $access, 'recovery' => $recovery, 'restore' => $recovery] as $key => $version) {
                if ($version !== null) {
                    DB::table('control_support')->insert([
                        'decision_id' => $decisions[$key], 'version_id' => $version,
                        'created_at' => $today->subDays($version === $access ? 18 : 7),
                    ]);
                }
            }
            $this->assessments($c, $today, $decisions, $policy, $access, $procedure, $recovery);
            $this->obligations($c, $today, $decisions, $access, $recovery);
            $this->benchmarks($c, $today, $index);
        }
    }

    private function declaration(ReviewContext $c, CarbonImmutable $today): ?int
    {
        // Solo una instalación vacía recibe la identidad y la declaración del ejemplo.
        DB::statement('LOCK TABLE sgsi_declarations IN SHARE ROW EXCLUSIVE MODE');
        if (GroupDeclaration::query()->exists() || CorporateGroup::query()->exists()
            || DB::table('companies')->whereNotIn('id', $c->companies)->exists()) {
            return null;
        }
        $name = '[Ejemplo] Grupo Nexo';
        CorporateGroup::query()->forceCreate(['id' => CorporateGroup::GROUP, 'name' => $name, 'revision' => 1]);
        $id = GroupDeclaration::query()->insertGetId([
            'version' => 1, 'group_name' => $name,
            'statement' => '[Ejemplo] Gestión de accesos y continuidad del portal de operaciones en las dos sociedades de práctica.',
            'created_by' => $c->author, 'created_at' => $today->subDays(31),
        ]);
        DB::table('sgsi_declaration_companies')->insertUsing(
            ['declaration_id', 'company_id', 'name', 'country'],
            DB::table('companies')->whereIn('id', $c->companies)->selectRaw('?::bigint, id, name, country', [$id])
        );

        return (int) $id;
    }

    /**
     * @param  array<string, int>  $decisions
     * @param  array{previous:int, current:int}  $policy
     */
    private function assessments(ReviewContext $c, CarbonImmutable $today, array $decisions, array $policy, int $access, int $procedure, ?int $recovery): void
    {
        $base = ['author_id' => $c->author];
        DB::table('control_assessments')->insert($base + [
            'decision_id' => $decisions['access'], 'owner_position_id' => $c->osi, 'implemented' => false,
            'measure' => 'Comparar las cuentas administrativas con la nómina de titulares.',
            'justification' => 'Falta completar la primera revisión y registrar las bajas.',
            'document_version_id' => $policy['previous'], 'created_at' => $today->subDays(25),
        ]);
        $checks = [
            'access' => ['Revisión trimestral de privilegios', 'Cada permiso elevado cuenta con una justificación vigente.', 4, 5],
            'inactive' => ['Suspensión tras 45 días sin uso', 'La revisión detectó y suspendió cuentas inactivas. Falta automatizar el cierre.', 3, 4],
            'recovery' => ['Recuperación del portal en un entorno aislado', $recovery
                ? 'La recuperación demoró 74 minutos, dentro del objetivo de dos horas.'
                : 'El equipo completó la recuperación y la entrega corregida espera revisión.', 4, 4],
            'restore' => ['Comparación de los registros restaurados', $recovery
                ? 'La muestra coincide con el origen. Falta ampliar la prueba a todos los registros.'
                : 'El cotejo completo sigue pendiente. La prueba solo incluye una muestra.', 3, 5],
        ];
        foreach ($checks as $key => [$measure, $reason, $level, $target]) {
            $accounts = in_array($key, ['access', 'inactive'], true);
            $version = $accounts ? $access : $recovery;
            DB::table('control_assessments')->insert($base + [
                'decision_id' => $decisions[$key], 'owner_position_id' => $accounts ? $c->osi : $c->cto,
                'implemented' => $key !== 'restore' || $recovery !== null, 'measure' => $measure, 'justification' => $reason,
                'current_level' => $version ? $level : null, 'target_level' => $version ? $target : null,
                'document_version_id' => $accounts ? $policy['current'] : $procedure, 'version_id' => $version,
                'created_at' => $today->subDays($accounts ? 12 : 1),
            ]);
        }
    }

    /** @param array<string, int> $decisions */
    private function obligations(ReviewContext $c, CarbonImmutable $today, array $decisions, int $access, ?int $recovery): void
    {
        $base = [
            'regulation' => '[Ejemplo] Reglamento ficticio de operaciones digitales',
            'author_id' => $c->author, 'valid_from' => $today->subDays(30), 'valid_until' => $today->addDays(334),
            'created_at' => $today->subDays(1), 'updated_at' => $today->subDays(1),
        ];
        DB::table('legal_obligations')->insert([
            $base + [
                'article' => 'Art. 4', 'duty' => 'Revisar cada trimestre los permisos elevados y conservar el resultado.',
                'decision_id' => $decisions['access'], 'owner_position_id' => $c->osi, 'version_id' => $access, 'status' => 'compliant',
            ],
            $base + [
                'article' => 'Art. 7', 'duty' => 'Documentar el tiempo de recuperación y el cotejo de una copia restaurada.',
                'decision_id' => $decisions['recovery'], 'owner_position_id' => $c->cto, 'version_id' => $recovery,
                'status' => $recovery ? 'compliant' : 'partial',
            ],
        ]);
    }

    private function benchmarks(ReviewContext $c, CarbonImmutable $today, int $index): void
    {
        $base = [
            'asset_id' => $c->assets[$index], 'technology' => '[Ejemplo] Servidor del portal', 'version' => '2.0',
            'source' => '[Ejemplo] Inspección manual en laboratorio', 'author_id' => $c->reviewer,
        ];
        DB::table('benchmarks')->insert([
            $base + ['tested_on' => $today->subDays(24), 'profile' => 'Caducidad de sesiones', 'result' => 'fail'],
            $base + ['tested_on' => $today->subDays(13), 'profile' => 'Caducidad de sesiones', 'result' => 'pass'],
            $base + ['tested_on' => $today->subDays(4), 'profile' => 'Integridad de copias', 'result' => $index === 0 ? 'pass' : 'untested'],
        ]);
    }
}
