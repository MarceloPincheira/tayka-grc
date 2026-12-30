<?php

namespace App\Diligence\Services;

use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Services\VersionVault;
use App\Diligence\Models\Answer;
use App\Diligence\Models\DeliveryPackage;
use App\Diligence\Models\DeliveryProfile;
use App\Diligence\Models\Questionnaire;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;
use ZipArchive;

final class PackageArchive
{
    /**
     * El índice y cada copia se generan desde una lista de campos permitidos. Se omiten nombres de archivo de origen.
     *
     * @return array{string, list<int>, list<int>}
     */
    public function make(Questionnaire $item, object $profile, User $actor, User $sender): array
    {
        $fields = json_decode($profile->fields, true);
        $omit = json_decode($profile->exclude_versions, true);
        $excluded = json_decode($profile->exclude_codes, true);
        $terms = json_decode(Crypt::decryptString($profile->redactions), true);
        usort($terms, static fn (string $a, string $b) => strlen($b) <=> strlen($a));
        $answers = $item->answers()->whereNotIn('code', $excluded)->orderBy('id')->get();
        if ($answers->isEmpty()) {
            throw ValidationException::withMessages(['profile_id' => 'El perfil excluye todas las preguntas.']);
        }
        $versions = [];
        $manifest = [];
        $total = 0;
        $path = tempnam(sys_get_temp_dir(), 'grc-');
        if ($path === false) {
            throw new RuntimeException('No se pudo preparar el archivo.');
        }
        $zip = new ZipArchive;
        try {
            if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('No se pudo iniciar el ZIP.');
            }
            foreach ($answers as $answer) {
                $ids = in_array('files', $fields, true) ? array_values(array_diff($answer->versions, $omit)) : [];
                $controls = in_array('controls', $fields, true) ? $answer->controls : [];
                Backing::validate($actor, $item->company_id, $answer->versions, $answer->controls);
                Backing::validate($sender, $item->company_id, $ids, $controls);
                $line = ['requisito' => $this->mask($terms, $answer->code)];
                if (in_array('question', $fields, true)) {
                    $line['pregunta'] = $this->mask($terms, $answer->question);
                }
                if (in_array('answer', $fields, true)) {
                    $line['respuesta'] = $this->mask($terms, $answer->answer);
                }
                if ($controls) {
                    $names = DB::table('controls')->whereIn('id', $controls)->pluck('name');
                    $line['controles'] = $names->map(fn ($label) => $this->mask($terms, $label))->all();
                }
                foreach ($ids as $id) {
                    $file = Backing::current($id);
                    abort_unless($file !== null, 409);
                    $name = 'respaldos/version-'.$id.'.'.$this->extension($file->mime);
                    $line['archivos'][] = $name;
                    if (in_array($id, $versions, true)) {
                        continue;
                    }
                    $total += $file->bytes;
                    if ($total > 25 * 1024 * 1024) {
                        throw ValidationException::withMessages(['profile_id' => 'El paquete supera 25 MiB. Divide los requisitos en varios perfiles.']);
                    }
                    $bytes = VersionVault::verifiedBytes($file);
                    if ($terms) {
                        if (! in_array($file->mime, ['text/plain', 'text/csv'], true) || ! mb_check_encoding($bytes, 'UTF-8')) {
                            throw ValidationException::withMessages(['profile_id' => "Excluye la versión #$id o adjunta una copia revisada. Solo se ocultan términos en archivos de texto UTF-8."]);
                        }
                        $bytes = $this->mask($terms, $bytes);
                    }
                    if (! $zip->addFromString($name, $bytes)) {
                        throw new RuntimeException('Falló la copia de un respaldo.');
                    }
                    $versions[] = $id;
                }
                $manifest[] = $line;
            }
            if (! $zip->addFromString('indice.json', json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)) || ! $zip->close()) {
                throw new RuntimeException('No se pudo cerrar el ZIP.');
            }
            $bytes = file_get_contents($path);
            if ($bytes === false) {
                throw new RuntimeException('No se pudo obtener el ZIP.');
            }

            return [$bytes, $versions, $answers->modelKeys()];
        } finally {
            unset($zip);
            unlink($path);
        }
    }

    /** @param list<string> $terms */
    private function mask(array $terms, string $text): string
    {
        if (! $terms) {
            return $text;
        }
        // Detectar también coincidencias que empiezan dentro de otra. Se unen los
        // intervalos sobre el original para no exponer el final de un término.
        $pattern = '/(?=('.implode('|', array_map(fn ($term) => preg_quote($term, '/'), $terms)).'))/iu';
        $copy = '';
        $end = 0;
        $merge = static function (array $match) use ($text, &$copy, &$end) {
            [$value, $start] = $match[1];
            if ($start >= $end) {
                $copy .= substr($text, $end, $start - $end).'[oculto]';
            }
            $end = max($end, $start + strlen($value));

            return '';
        };
        $result = preg_replace_callback($pattern, $merge, $text, -1, $count, PREG_OFFSET_CAPTURE);
        if ($result === null) {
            throw new RuntimeException('No se pudo ocultar el texto.');
        }

        return $copy.substr($text, $end);
    }

    private function extension(string $mime): string
    {
        return match ($mime) {
            'text/plain' => 'txt','text/csv' => 'csv','application/pdf' => 'pdf','image/png' => 'png','image/jpeg' => 'jpg',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
            default => 'bin',
        };
    }

    public function authorized(User $actor, object $package): Questionnaire
    {
        $item = Questionnaire::findOrFail($package->questionnaire_id);
        [$available] = $this->access($actor, $item, $package);
        abort_unless($available, 403);

        return $item;
    }

    /** @return array{bool, bool} Permisos de descarga y preparación de un nuevo borrador. */
    public function access(User $actor, Questionnaire $item, object $package): array
    {
        [$answers] = $this->source($actor, $item, $package);

        return [
            // Una respuesta puede caducar aunque el perfil excluya sus archivos.
            Backing::expired($answers->pluck('versions')->flatten()->unique()->values()->all()) === [],
            $this->repeatable($actor, $item, $package),
        ];
    }

    private function repeatable(User $actor, Questionnaire $item, object $package): bool
    {
        return $package->sent_at && $package->confirmed_by === $package->sender_id
            && $actor->allows('manage', 'diligence', null, $item->company_id);
    }

    /**
     * La copia conserva referencias históricas autorizadas sin habilitar la descarga de un ZIP obsoleto.
     *
     * @return array{Collection<int, Answer>, list<int>, array<int, int>}
     */
    private function source(User $actor, Questionnaire $item, object $package): array
    {
        abort_unless($item->id === $package->questionnaire_id, 403);
        abort_unless($item->accessible($actor), 403);
        if (! $actor->hasRole('oficial')) {
            abort_unless($package->sender_id === $actor->id && $item->accessible($actor, 'update', 'diligence.answer'), 403);
        }

        $profile = DeliveryProfile::forQuestionnaire($item)->find($package->profile_id);
        abort_unless($profile && $package->recipient === $item->recipient && $item->reviewed_at !== null, 403);
        $fields = json_decode($profile->fields, true);
        $ids = json_decode($package->answer_ids, true);
        $answers = $item->answers()->whereIn('id', $ids)->orderBy('id')->get();
        abort_unless($answers->isNotEmpty() && $answers->modelKeys() === $ids, 403);
        $controls = in_array('controls', $fields, true) ? $answers->pluck('controls')->flatten()->unique()->all() : [];
        $versions = json_decode($package->versions, true);
        $expected = [];
        if (in_array('files', $fields, true)) {
            $expected = $answers->pluck('versions')
                ->flatten()
                ->diff(json_decode($profile->exclude_versions, true))
                ->unique()
                ->values()
                ->all();
        }
        abort_unless($versions === $expected, 403);
        if ($versions) {
            $files = DocumentPolicy::versions()
                ->whereIn('v.id', $versions)
                ->where('v.company_id', $item->company_id)
                ->get();
            abort_unless($files->count() === count($versions), 403);
            abort_unless($files->every(fn ($version) => DocumentPolicy::download($actor, $version)), 403);
        }
        Backing::validate($actor, $item->company_id, [], $controls);

        return [$answers, $versions, $controls];
    }

    /** @return Collection<array-key, Answer> */
    public function draftAnswers(User $actor, Questionnaire $item, int $id): Collection
    {
        $package = DeliveryPackage::query()
            ->where('questionnaire_id', $item->id)
            ->lockForUpdate()
            ->find($id);
        abort_unless($package && $this->repeatable($actor, $item, $package), 403);
        [$answers, $versions, $controls] = $this->source($actor, $item, $package);
        // Solo se lee el índice verificado. La respuesta entregada puede estar oculta
        // en parte o haberse excluido por completo, a diferencia del original interno.
        $path = tempnam(sys_get_temp_dir(), 'grc-');
        abort_unless($path, 503);
        $zip = new ZipArchive;
        try {
            $bytes = $this->bytes($package);
            if (file_put_contents($path, $bytes) !== strlen($bytes) || $zip->open($path, ZipArchive::RDONLY) !== true) {
                throw new RuntimeException('No se pudo leer el paquete.');
            }
            $manifest = json_decode((string) $zip->getFromName('indice.json'), true, 512, JSON_THROW_ON_ERROR);
            if (! is_array($manifest) || count($manifest) !== $answers->count()) {
                throw new RuntimeException('El índice no coincide con la entrega.');
            }
            foreach ($answers as $index => $answer) {
                $answer->answer = $manifest[$index]['respuesta'] ?? null;
                $answer->versions = array_values(array_intersect($answer->versions, $versions));
                $answer->controls = array_values(array_intersect($answer->controls, $controls));
                $answer->metric = $answer->value = null;
            }

            return $answers->keyBy('code');
        } catch (Throwable $error) {
            report($error);
            throw ValidationException::withMessages(['package_id' => 'No se pudo verificar el paquete confirmado. Revisa su integridad antes de repetir la entrega.']);
        } finally {
            unset($zip);
            unlink($path);
        }
    }

    public function bytes(object $package): string
    {
        $body = Storage::disk('private')->get($package->object_key);
        $bytes = $body ? base64_decode(Crypt::decryptString($body), true) : false;
        abort_unless($bytes !== false && hash_equals($package->sha256, hash('sha256', $bytes)), 409);

        return $bytes;
    }
}
