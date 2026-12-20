<?php

namespace App\Diligence;

use App\Compliance\DocumentPolicy;
use App\Compliance\VersionVault;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use ZipArchive;

final class PackageArchive
{
    /** El índice y cada copia se generan desde una lista de campos permitidos. Se omiten nombres de archivo de origen. */
    public function make(Questionnaire $item, object $profile, User $actor, User $sender): array
    {
        $fields = json_decode($profile->fields, true);
        $omit = json_decode($profile->exclude_versions, true);
        $excluded = json_decode($profile->exclude_codes, true);
        $terms = json_decode(Crypt::decryptString($profile->redactions), true);
        usort($terms, static fn (string $a, string $b) => strlen($b) <=> strlen($a));
        $answers = Answer::where('questionnaire_id', $item->id)->whereNotIn('code', $excluded)->orderBy('id')->get();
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
        abort_unless($item->accessible($actor) && ($actor->hasRole('oficial') ||
            ($package->sender_id === $actor->id && $item->accessible($actor, 'update'))), 403);
        $profile = DB::table('diligence_profiles')->where(['id' => $package->profile_id, 'company_id' => $item->company_id,
            'recipient' => $item->recipient])->first();
        abort_unless($profile && $package->recipient === $item->recipient && $item->reviewed_at !== null, 403);
        $fields = json_decode($profile->fields, true);
        $ids = json_decode($package->answer_ids, true);
        $answers = Answer::where('questionnaire_id', $item->id)->whereIn('id', $ids)->get();
        // Una respuesta también puede quedar obsoleta aunque el perfil excluya sus archivos.
        abort_unless($answers->isNotEmpty() && $answers->count() === count($ids)
            && Backing::expired($answers->pluck('versions')->flatten()->unique()->values()->all()) === [], 403);
        $controls = in_array('controls', $fields, true) ? $answers->pluck('controls')->flatten()->unique()->all() : [];
        foreach (json_decode($package->versions, true) as $version) {
            $file = Backing::current($version);
            abort_unless($file && $file->company_id === $item->company_id && DocumentPolicy::download($actor, $file), 403);
        }
        Backing::validate($actor, $item->company_id, [], $controls);

        return $item;
    }

    public function bytes(object $package): string
    {
        $body = Storage::disk('private')->get($package->object_key);
        $bytes = $body ? base64_decode(Crypt::decryptString($body), true) : false;
        abort_unless($bytes !== false && hash_equals($package->sha256, hash('sha256', $bytes)), 409);

        return $bytes;
    }
}
