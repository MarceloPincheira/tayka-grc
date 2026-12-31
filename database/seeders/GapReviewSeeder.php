<?php

namespace Database\Seeders;

use App\Compliance\Actions\AssessControl;
use App\Compliance\Data\AssessmentData as ControlAssessment;
use App\Models\User;
use App\Risk\Actions\AssessRisk;
use App\Risk\Actions\RiskRegistration;
use App\Risk\Data\AssessmentData as RiskAssessment;
use App\Risk\Data\RiskData;
use App\Support\Services\Audit;
use Carbon\CarbonImmutable;
use Database\Seeders\Review\ComplianceDocuments;
use Database\Seeders\Review\ReviewContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

final class GapReviewSeeder extends Seeder
{
    private const COMPANY = '[Prueba] Laboratorio GAP';

    private const SCENARIOS = [
        'A.5' => [
            'method' => 'process', 'name' => 'Gobierno y revisión de excepciones',
            'threat' => 'Una excepción permanece abierta después de perder la aprobación.',
            'weakness' => 'Las aprobaciones se comprueban al cierre mensual con una lista manual.',
            'observation' => 'El equipo probó el procedimiento común y cotejó tres solicitudes simuladas. Una excepción sin aprobación quedó pendiente hasta la siguiente revisión.',
            'improvement' => 'Alertar al propietario cuando la autorización vence y medir mensualmente las excepciones fuera de plazo.',
            'levels' => [3, 4, 4], 'factors' => ['exposure' => 1, 'frequent' => 1, 'participation' => 1, 'incidents' => 0, 'severity' => 4],
        ],
        'A.6' => [
            'method' => 'process', 'name' => 'Ingreso, cambios de cargo y salida',
            'threat' => 'Los accesos de una cuenta de práctica siguen activos al finalizar su asignación.',
            'weakness' => 'La nómina y el cierre de accesos se concilian por separado.',
            'observation' => 'Hubo un responsable y un registro de seguimiento en la simulación. Uno de los traslados carecía de un plazo para retirar permisos.',
            'improvement' => 'Aplicar una lista común de altas y bajas y revisar las excepciones antes del cierre del día.',
            'levels' => [2, 3, 4], 'factors' => ['exposure' => 0, 'frequent' => 1, 'participation' => 1, 'incidents' => 1, 'severity' => 3],
        ],
        'A.7' => [
            'method' => 'asset', 'name' => 'Sala y soportes de laboratorio',
            'threat' => 'Una visita simulada accede a un soporte fuera de la zona autorizada.',
            'weakness' => 'La bitácora de visitas se revisa manualmente y tiene controles de conciliación incompletos.',
            'observation' => 'En la inspección ficticia se registraron el custodio y los accesos. Dos entregas de soportes quedaron sin confirmación de devolución.',
            'improvement' => 'Definir zonas y un procedimiento uniforme de entrega, devolución e inspección de soportes.',
            'levels' => [2, 3, 3], 'factors' => ['confidentiality' => 3, 'integrity' => 4, 'availability' => 4, 'threat' => 2, 'vulnerability' => 3],
        ],
        'A.8' => [
            'method' => 'asset', 'name' => 'Plataforma y registros de laboratorio',
            'threat' => 'Una cuenta técnica de la simulación modifica datos y dificulta la recuperación del servicio.',
            'weakness' => 'Los controles de acceso, trazas y restauración siguen una guía compartida con comprobaciones manuales.',
            'observation' => 'La prueba sintética reconstruyó el cambio con los registros y recuperó una copia. La revisión de alertas sigue dependiendo de una comprobación manual.',
            'improvement' => 'Medir tiempos de detección y restauración, revisar alertas y realizar pruebas periódicas ante cambios.',
            'levels' => [3, 4, 5], 'factors' => ['confidentiality' => 5, 'integrity' => 5, 'availability' => 4, 'threat' => 3, 'vulnerability' => 3],
        ],
    ];

    public function run(AssessControl $assessControl, RiskRegistration $registerRisk, AssessRisk $assessRisk): void
    {
        $connection = DB::connection();
        if (! app()->environment('local', 'testing') || config('filesystems.disks.private.driver') !== 'local'
            || ! in_array($connection->getConfig('host'), ['postgres', 'test-postgres', '127.0.0.1', 'localhost'], true)
            || (app()->environment('testing') && ! str_starts_with($connection->getDatabaseName(), 'tayka_test'))) {
            throw new RuntimeException('La carga GAP requiere una base de desarrollo local o de prueba y almacenamiento privado local.');
        }

        $context = null;
        try {
            DB::transaction(function () use (&$context, $assessControl, $registerRisk, $assessRisk): void {
                DB::select("SELECT pg_advisory_xact_lock(hashtext('tayka.gap.review'))");
                if (DB::table('audit_events')->where('event', 'review.gap_seeded')->exists()) {
                    $this->command?->info('El laboratorio GAP ya está cargado.');

                    return;
                }
                $actor = User::role('oficial')->where('active', true)
                    ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))->sole();
                $controls = DB::table('controls as c')->join('control_editions as e', 'e.control_id', 'c.id')
                    ->where('e.framework', 'annex')->whereRaw("c.code ~ '^A[.][5-8][.][0-9]+$'")
                    ->orderBy('c.code')->orderByDesc('e.id')->get(['c.id', 'c.code', 'e.id as edition_id'])
                    ->unique('id');
                if ($controls->isEmpty()) {
                    throw new RuntimeException('Se necesita un catálogo cargado del Anexo A para crear el laboratorio GAP.');
                }

                $context = new ReviewContext($actor->id);
                $context->author = $actor->id;
                $context->reviewer = User::create([
                    'name' => '[Prueba] Revisor del laboratorio GAP', 'email' => 'revision-gap@example.test',
                    'password' => Str::random(48), 'active' => false,
                ])->id;
                $context->osi = DB::table('positions')->insertGetId(['name' => '[Prueba] Responsable del laboratorio GAP']);
                $custodian = DB::table('positions')->insertGetId(['name' => '[Prueba] Custodia del laboratorio GAP']);
                $company = DB::table('companies')->insertGetId(['name' => self::COMPANY, 'country' => 'CL']);
                $today = CarbonImmutable::today();
                $scope = DB::table('control_scopes')->insertGetId([
                    'company_id' => $company, 'service' => '[Prueba] Ejercicio Anexo A',
                    'period_from' => $today->subDays(30), 'period_until' => $today->addDays(59),
                    'processes' => 'Gobierno, gestión de personas y operación del laboratorio.',
                    'stakeholders' => 'Equipo de revisión ficticio.',
                    'needs' => 'Practicar la evaluación de controles y riesgos.',
                ]);
                $documents = new ComplianceDocuments($context, $today, $company, self::COMPANY);
                $subjects = [];
                foreach ($controls as $control) {
                    $group = substr($control->code, 0, 3);
                    $scenario = self::SCENARIOS[$group];
                    $asset = $scenario['method'] === 'asset';
                    $subjects[$group] ??= DB::table($asset ? 'assets' : 'processes')->insertGetId([
                        'company_id' => $company, 'name' => '[Prueba] '.$scenario['name'], 'owner_position_id' => $context->osi,
                        'custodian_position_id' => $custodian,
                    ] + ($asset ? ['kind' => 'Sistema', 'criticality' => 'Alta', 'sensitivity' => 'Interna'] : []));

                    $decision = DB::table('control_decisions')->insertGetId([
                        'scope_id' => $scope, 'control_id' => $control->id, 'edition_id' => $control->edition_id,
                        'applicable' => true, 'justification' => '[Prueba] Incluido en el alcance simulado para ejercitar el análisis.',
                        'owner_position_id' => $context->osi, 'review_on' => $today->addDays(30),
                        'author_id' => $actor->id, 'created_at' => $today,
                    ]);
                    $reason = '[Prueba] '.$scenario['observation'];
                    $version = $documents->gapReview($decision, $control->code, $reason."\n".$scenario['improvement']);
                    DB::table('control_support')->insert(['decision_id' => $decision, 'version_id' => $version, 'created_at' => now()]);
                    [$current, $projected, $target] = $scenario['levels'];
                    $assessControl->execute($actor, $decision, new ControlAssessment(
                        owner_position_id: $context->osi, implemented: true, justification: $reason,
                        measure: '[Prueba] '.$scenario['name'], current_level: $current, target_level: $target,
                        version_id: $version, projected_level: $projected, projected_reason: $scenario['improvement'],
                        target_reason: 'El objetivo considera el nivel de seguimiento requerido para detectar desviaciones en este escenario de práctica.',
                    ));

                    $risk = $registerRisk->register($actor, new RiskData(
                        name: '[Prueba] '.$control->code.' · '.$scenario['name'], company_id: $company,
                        owner_position_id: $context->osi, threat: $scenario['threat'], vulnerability: $scenario['weakness'],
                        method: $scenario['method'], asset_id: $asset ? $subjects[$group] : null,
                        process_id: $asset ? null : $subjects[$group], controls: [$control->id],
                    ));
                    $date = $today->toDateString();
                    $assessRisk->execute($actor, $risk, new RiskAssessment(
                        'inherente', $date, '[Prueba] '.$scenario['threat'].' '.$scenario['weakness'], factors: $scenario['factors'],
                    ));
                    $inherent = DB::table('risk_assessments')->where(['risk_id' => $risk, 'kind' => 'inherente'])->sole()->id;
                    $residual = $asset ? ['threat' => $scenario['factors']['threat'], 'vulnerability' => 2]
                        : ['control_type' => 'specific', 'application' => 3, 'monitoring' => 2,
                            'responsibility' => 3, 'prevention' => 3, 'documentation' => 3];
                    $assessRisk->execute($actor, $risk, new RiskAssessment(
                        'residual', $date, $reason, controls: [$control->id], factors: $residual, baseline_id: $inherent,
                    ));
                }

                Audit::record('review.gap_seeded', 'review', $company, ['scope_id' => $scope, 'controls' => $controls->count()]);
                $this->command?->info("Laboratorio GAP. Empresa #$company · {$controls->count()} controles y riesgos de prueba.");
            });
        } catch (Throwable $error) {
            $context?->discardFiles();
            throw $error;
        }
    }
}
