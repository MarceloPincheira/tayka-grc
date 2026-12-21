<?php

namespace Database\Seeders\Review;

use App\Diligence\Models\Questionnaire;
use App\Diligence\Services\PackageArchive;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class DiligenceSeeder extends Seeder
{
    private const RECIPIENT = '[Ejemplo] Entidad evaluadora';

    public function run(ReviewContext $c): void
    {
        $this->supplierRequest($c);

        $received = [
            'company_id' => $c->companies[0], 'recipient' => self::RECIPIENT, 'author_id' => $c->author,
            'direction' => 'recibido', 'scope' => 'Portal de operaciones [Ejemplo]',
        ];
        $reviewed = DB::table('diligence_questionnaires')->insertGetId($received + [
            'title' => '[Ejemplo] Revisión de privilegios del portal',
            'period_from' => today()->subDays(30), 'period_until' => today()->subDays(15),
            'reviewer_id' => $c->reviewer, 'reviewed_at' => now()->subDays(11),
            'created_at' => now()->subDays(14), 'updated_at' => now()->subDays(11),
        ]);
        $this->questionAccess($c, $reviewed, $c->companies[0], false);
        $confirmed = [
            'questionnaire_id' => $reviewed, 'comparison' => 'nueva', 'author_id' => $c->author,
            'area_id' => $c->area, 'owner_position_id' => $c->osi, 'due_on' => today()->subDays(11),
            'answered_at' => now()->subDays(12), 'created_at' => now()->subDays(14), 'updated_at' => now()->subDays(12),
        ];
        $review = [
            'code' => 'ACC-01', 'question' => '¿Cómo se revisan los permisos de las cuentas del portal?',
            'answer' => 'Cada trimestre, el equipo de seguridad coteja los permisos con el cargo vigente y solicita retirar los accesos innecesarios.',
            'versions' => json_encode([$c->version], JSON_THROW_ON_ERROR),
            'controls' => json_encode([$c->controls[0], $c->controls[1]], JSON_THROW_ON_ERROR),
        ];
        $answer = DB::table('diligence_answers')->insertGetId($confirmed + $review);
        $evidence = DB::table('diligence_answers')->insertGetId($confirmed + [
            'code' => 'ACC-02', 'question' => '¿Qué documento respalda la revisión?',
            'answer' => '[Ejemplo] Se adjunta el informe de revisión de accesos del portal. Referencia interna REV-042.',
            'versions' => json_encode([$c->version], JSON_THROW_ON_ERROR),
        ]);
        DB::table('diligence_library')->insert([
            'answer_id' => $answer, 'scope' => 'empresa', 'owner_position_id' => $c->osi,
            'approved_by' => $c->reviewer, 'created_at' => now()->subDays(10),
        ]);

        $action = DB::table('actions')->where(['id' => $c->action, 'company_id' => $c->companies[0]])->firstOrFail();
        DB::table('action_origins')->insert([
            'action_id' => $c->action, 'origin_type' => 'answer', 'origin_id' => $answer, 'created_at' => now(),
        ]);
        DB::table('action_commitments')->insert([
            'action_id' => $c->action, 'recipient' => self::RECIPIENT,
            'due_on' => CarbonImmutable::parse($action->due_on)->addWeek(), 'created_at' => now(),
        ]);
        $this->package($c, $reviewed);

        $draft = DB::table('diligence_questionnaires')->insertGetId($received + [
            'title' => '[Ejemplo] Seguimiento de privilegios y cuentas inactivas', 'previous_id' => $reviewed,
            'period_from' => today()->subDays(14), 'period_until' => today(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->questionAccess($c, $draft, $c->companies[0], true);
        $pending = ['questionnaire_id' => $draft, 'created_at' => now(), 'updated_at' => now()];
        DB::table('diligence_answers')->insert($pending + $review + ['comparison' => 'igual', 'previous_id' => $answer]);
        DB::table('diligence_answers')->insert($pending + [
            'code' => 'ACC-02', 'comparison' => 'modificada', 'previous_id' => $evidence,
            'question' => '¿Qué informe documenta la revisión y la retirada de privilegios?',
            'answer' => 'El informe detalla las 24 cuentas revisadas. Dos se suspendieron tras superar los 45 días sin actividad.',
            'metric' => 'Cuentas suspendidas', 'value' => '2',
            'versions' => json_encode([$c->version], JSON_THROW_ON_ERROR), 'controls' => json_encode([$c->controls[0]], JSON_THROW_ON_ERROR),
            'author_id' => $c->author, 'answered_at' => now(),
        ]);
        DB::table('diligence_answers')->insert($pending + [
            'code' => 'ACC-03', 'comparison' => 'nueva', 'question' => '¿Cómo se detectan y suspenden las cuentas inactivas?',
        ]);
    }

    private function supplierRequest(ReviewContext $c): void
    {
        $id = DB::table('diligence_questionnaires')->insertGetId([
            'title' => '[Ejemplo] Acceso de soporte externo', 'direction' => 'solicitado',
            'company_id' => $c->companies[1], 'recipient' => '[Ejemplo] Proveedor de soporte',
            'scope' => '[Ejemplo] Asistencia remota', 'period_from' => today()->subMonth(), 'period_until' => today(),
            'author_id' => $c->staff, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->questionAccess($c, $id, $c->companies[1], true);
        $fields = ['questionnaire_id' => $id, 'comparison' => 'nueva', 'created_at' => now(), 'updated_at' => now()];
        DB::table('diligence_answers')->insert([
            $fields + ['code' => 'SOP-01', 'question' => '¿Quién autoriza cada acceso remoto de soporte?'],
            $fields + ['code' => 'SOP-02', 'question' => '¿Cómo se comprueba el cierre del acceso al resolver el caso?'],
        ]);
    }

    // El selector de cargos requiere un titular autorizado para ese cuestionario concreto.
    private function questionAccess(ReviewContext $c, int $questionnaire, int $company, bool $open): void
    {
        foreach ($open ? ['view', 'update'] : ['view'] as $action) {
            DB::table('privilege_requests')->insert([
                'user_id' => $c->author, 'requested_by' => $c->reviewer, 'decided_by' => $c->staff,
                'resource' => 'diligence', 'resource_id' => $questionnaire, 'company_id' => $company,
                'action' => $action, 'status' => 'granted', 'reason' => '[Ejemplo] Revisión del cuestionario por el OSI.',
                'starts_at' => now(), 'ends_at' => now()->addDays(90), 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    private function package(ReviewContext $c, int $reviewed): void
    {
        $profile = [
            'company_id' => $c->companies[0], 'recipient' => self::RECIPIENT, 'author_id' => $c->author,
            'redactions' => Crypt::encryptString('["REV-042","NX-017","NX-021"]'), 'exclude_versions' => '[]', 'created_at' => now(),
        ];
        DB::table('diligence_profiles')->insert($profile + [
            'name' => '[Ejemplo] Resumen sin adjuntos', 'fields' => '["question","answer"]', 'exclude_codes' => '["ACC-02"]',
        ]);
        $details = $profile + [
            'name' => '[Ejemplo] Informe con referencia interna oculta',
            'fields' => '["question","answer","files"]', 'exclude_codes' => '["ACC-01"]',
        ];
        $profileId = DB::table('diligence_profiles')->insertGetId($details);
        $holder = User::findOrFail($c->author);
        $archive = new PackageArchive;
        [$bytes, $versions, $answers] = $archive->make(Questionnaire::findOrFail($reviewed), (object) $details, $holder, $holder);
        $key = 'diligence/'.Str::uuid();
        $c->store($key, Crypt::encryptString(base64_encode($bytes)));
        DB::table('diligence_packages')->insert([
            'questionnaire_id' => $reviewed, 'profile_id' => $profileId, 'recipient' => self::RECIPIENT,
            'authorized_by' => $c->author, 'sender_id' => $c->author, 'created_at' => now(),
            'versions' => json_encode($versions, JSON_THROW_ON_ERROR), 'answer_ids' => json_encode($answers, JSON_THROW_ON_ERROR),
            'object_key' => $key, 'sha256' => hash('sha256', $bytes),
        ]);
    }
}
