<?php

namespace Database\Seeders\Review;

use App\Compliance\Models\EvidenceSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class ComplianceDocuments
{
    public function __construct(
        private ReviewContext $context,
        private CarbonImmutable $today,
        private int $company,
        private string $name,
    ) {}

    /** @return array{previous:int, current:int} */
    public function policy(): array
    {
        $title = '[Ejemplo] Política de acceso al portal · '.$this->name;
        $document = $this->document($title, 'policy');
        $policy = [
            'confirmation' => true, 'reading_days' => 30, 'target_company_id' => $this->company,
            'area_id' => $this->context->area,
        ];
        $initial = 'Cada responsable revisa trimestralmente las cuentas de su equipo. Debe retirar los privilegios que ya no correspondan y conservar la justificación de cada cambio.';
        $previous = $this->version($document, $title, 1, $initial, 'published', 30, $policy + [
            'obsolete_at' => $this->today->subDays(20),
        ]);
        $current = $this->version($document, $title, 2, $initial."\n\n".
            'El equipo suspende las cuentas tras 45 días sin actividad. Para reactivarlas debe comprobar la vigencia de la asignación y registrar la autorización.',
            'published', 22, $policy);
        $read = $this->today->subDays(15);
        DB::table('document_readings')->insert([
            'version_id' => $current, 'user_id' => $this->context->author, 'person_id' => $this->context->person,
            'author_id' => $this->context->author, 'read_on' => $read, 'created_at' => $read,
        ]);

        return compact('previous', 'current');
    }

    public function procedure(): int
    {
        $title = '[Ejemplo] Recuperación del portal · '.$this->name;
        $document = $this->document($title, 'procedure');
        $steps = "1. Seleccionar una copia del entorno de práctica y anotar la hora de inicio.\n".
            "2. Restaurar la copia en un entorno aislado y cotejar una muestra con el origen.\n".
            '3. Medir el tiempo total y registrar cualquier diferencia antes de cerrar la prueba.';
        $published = $this->version($document, $title, 1, $steps, 'published', 25);
        $this->version($document, $title, 2, $steps."\n4. Conservar el resultado del cotejo automático de todos los registros.", 'draft', 1);

        return $published;
    }

    public function accessReview(int $decision): int
    {
        $title = '[Ejemplo] Revisión de accesos al portal · '.$this->name;
        $request = $this->request($title, $decision, $this->context->osi, 'approved', true);
        $document = $this->document($title, 'evidence', $request);
        $sample = $this->company === $this->context->companies[0]
            ? "Referencia interna REV-042\nSe revisaron 24 cuentas. Se suspendieron las cuentas de prueba NX-017 y NX-021."
            : "Referencia interna REV-043\nSe revisaron 18 cuentas de servicio. Se suspendió la cuenta de prueba NX-034.";
        $report = $sample."\n\n".
            "Las cuentas suspendidas superaban los 45 días sin actividad. Se contrastaron los permisos restantes con las asignaciones vigentes.\n".
            'Todos los perfiles administrativos vigentes tienen una justificación registrada. El siguiente ciclo revisará la automatización de las bajas.';

        return $this->version($document, $title, 1, $report, 'approved', 19);
    }

    /** El segundo informe conserva la observación y la corrección, pendiente de aprobación. */
    public function recoveryTest(int $decision, bool $approved): ?int
    {
        $title = '[Ejemplo] Prueba de restauración · '.$this->name;
        $extension = $approved ? null : $this->today->addDays(70);
        $request = $this->request($title, $decision, $this->context->cto, $approved ? 'approved' : 'review', extension: $extension);
        $document = $this->document($title, 'evidence', $request);
        $submitter = ['author_id' => $this->context->reviewer];
        if ($approved) {
            return $this->version($document, $title, 1,
                'El equipo restauró la copia de práctica en 74 minutos. Comparó 50 registros con el origen y los 50 coincidieron. El objetivo es recuperar el servicio en menos de 120 minutos.',
                'approved', 8, $submitter);
        }
        $report = 'El equipo recuperó el portal de práctica en 96 minutos, dentro del objetivo de dos horas.';
        $this->version($document, $title, 1, $report, 'observed', 9, $submitter + [
            'comment' => 'Indica cuántos registros se cotejaron y si hubo diferencias con el origen.',
        ]);
        DB::table('evidence_events')->insert([
            'request_id' => $request, 'author_id' => $this->context->reviewer, 'kind' => 'extension',
            'note' => 'Se requiere otra ventana de prueba para comprobar la integridad de la copia.',
            'date' => $extension, 'created_at' => $this->today->subDays(7), 'approved' => true,
            'reviewer_id' => $this->context->author, 'reviewed_at' => $this->today->subDays(6),
            'comment' => 'Se amplía el plazo cinco días para documentar la comparación.',
        ]);
        $this->version($document, $title, 2, $report."\n".
            'La segunda prueba comparó 20 registros con el origen. Los 20 coincidieron. Queda pendiente el cotejo de la totalidad de los registros.',
            'review', 3, $submitter);

        return null;
    }

    public function gapReview(int $decision, string $code, string $observations): int
    {
        $title = '[Prueba] Respaldo de madurez · '.$code;
        $request = $this->request($title, $decision, $this->context->osi, 'approved');
        $document = $this->document($title, 'evidence', $request);

        return $this->version($document, $title, 1, "Ejercicio simulado en laboratorio.\n".$observations, 'approved', 2);
    }

    private function request(string $title, int $decision, int $position, string $status, bool $periodic = false, ?CarbonImmutable $extension = null): int
    {
        $fields = [
            'title' => $title, 'owner_position_id' => $position,
            'period_from' => $this->today->subDays(30), 'period_until' => $this->today->addDays(59),
        ];
        $due = $this->today->addDays(65);
        // Una serie pausada permite recorrer la programación sin generar nuevas tareas.
        $schedule = EvidenceSchedule::query()->insertGetId($fields + [
            'requested_by' => $this->context->author, 'decision_ids' => json_encode([$decision], JSON_THROW_ON_ERROR),
            'due_on' => $due, 'interval_days' => $periodic ? 90 : 0,
            'next_start' => $periodic ? $this->today->addDays(60) : null, 'paused_reason' => $periodic ? 'manual' : null,
        ]);

        return DB::table('evidence_requests')->insertGetId($fields + [
            'company_id' => $this->company, 'decision_id' => $decision, 'schedule_id' => $schedule, 'status' => $status,
            'original_due_on' => $due, 'due_on' => $extension ?? $due,
        ]);
    }

    private function document(string $title, string $kind, ?int $request = null): int
    {
        $id = DB::table('documents')->insertGetId([
            'title' => $title, 'kind' => $kind, 'company_id' => $this->company, 'request_id' => $request,
        ]);
        if ($request === null) {
            // El oficial ya accede por su rol. Las concesiones de lectura se limitan a las cuentas ficticias.
            foreach ([$this->context->author, $this->context->reviewer, $this->context->staff] as $reader) {
                DB::table('document_readers')->insert([
                    'document_id' => $id, 'user_id' => $reader, 'granted_at' => $this->today->subDays($kind === 'policy' ? 30 : 25),
                ]);
            }
        }

        return $id;
    }

    /** @param array<string, int|string|bool|CarbonImmutable> $attributes */
    private function version(int $document, string $title, int $number, string $text, string $status, int $daysAgo, array $attributes = []): int
    {
        $created = $this->today->subDays($daysAgo);
        $bytes = "$title\nVersión $number · ".$created->toDateString()."\nDatos ficticios para revisión local.\n\n$text\n";
        $key = 'compliance/'.Str::uuid();
        $this->context->store($key, Crypt::encryptString(base64_encode($bytes)));

        $author = $attributes['author_id'] ?? $this->context->author;
        if (in_array($status, ['published', 'approved', 'observed'], true)) {
            $attributes += [
                'reviewer_id' => $author === $this->context->author ? $this->context->reviewer : $this->context->author,
                'reviewed_at' => $created->addDay(), 'comment' => 'Revisión de ejemplo completada.',
            ];
        }

        return DB::table('document_versions')->insertGetId($attributes + [
            'document_id' => $document, 'company_id' => $this->company, 'title' => $title, 'number' => $number,
            'status' => $status, 'author_id' => $author, 'created_at' => $created, 'confirmed_at' => $created,
            'object_key' => $key, 'mime' => 'text/plain', 'bytes' => strlen($bytes), 'sha256' => hash('sha256', $bytes),
            'valid_from' => $created, 'valid_until' => $this->today->addYear(), 'confirmation' => false,
            'published_at' => $status === 'published' ? $created->addDays(2) : null,
        ]);
    }
}
