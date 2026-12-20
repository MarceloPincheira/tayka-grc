<?php

namespace App\Diligence;

use App\Compliance\Coverage;
use App\Compliance\DocumentPolicy;
use App\Models\User;
use App\Risk\Committee;
use App\Support\Audit;
use App\Support\Inbox;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class Backing
{
    /** La elegibilidad y el permiso de descarga se evalúan en cada operación, incluso antes del próximo barrido. */
    private static function candidates(): Builder
    {
        return DocumentPolicy::versions()->where(function ($query) {
            $query->whereIn('v.id', DocumentPolicy::current()->select('v.id'))
                ->orWhereIn('v.id', Coverage::valid(today()->toDateString())->select('v.id'));
        });
    }

    public static function current(int $id): ?object
    {
        $file = self::candidates()->where('v.id', $id)->first();
        if (! $file || self::candidates()->where('v.document_id', $file->document_id)->where('v.number', '>', $file->number)->exists()) {
            return null;
        }

        return $file;
    }

    public static function versions(User $user, int $company): array
    {
        return self::candidates()->where('v.company_id', $company)->orderByDesc('v.number')->get()
            ->unique('document_id')->filter(fn ($v) => DocumentPolicy::download($user, $v))
            ->map(fn ($v) => ['id' => $v->id, 'name' => $v->title.' · v'.$v->number])->values()->all();
    }

    public static function validate(User $user, int $company, array $versions, array $controls): void
    {
        foreach ($versions as $id) {
            $file = self::current((int) $id);
            if (! $file || $file->company_id !== $company || ! DocumentPolicy::download($user, $file)) {
                throw ValidationException::withMessages(['versions' => 'Hay un respaldo sin vigencia o fuera de tu alcance. Selecciona las versiones actuales.']);
            }
        }
        foreach ($controls as $control) {
            abort_unless($user->allows('view', 'control', $control, $company) && DB::table('controls')->where('id', $control)->exists(), 403);
        }
    }

    public static function expired(array $versions): array
    {
        return array_values(array_filter($versions, fn ($id) => self::current((int) $id) === null));
    }

    public static function review(): void
    {
        DB::table('diligence_library')->whereNull('invalidated_at')->eachById(function (object $row) {
            $answer = Answer::findOrFail($row->answer_id);
            $changed = self::expired($answer->versions);
            if (! $changed) {
                return;
            }
            DB::transaction(function () use ($row, $answer, $changed) {
                if (! DB::table('diligence_library')->where('id', $row->id)->whereNull('invalidated_at')->update(['invalidated_at' => now()])) {
                    return;
                }
                Audit::record('biblioteca.revalidacion', 'diligence_library', $row->id, ['versions' => $changed]);
                Inbox::send($row->owner_id, "biblioteca.$row->id", "La respuesta #$answer->id requiere revalidación por cambios en su respaldo.", "/terceros?id=$answer->questionnaire_id");
            });
        });
        DB::table('diligence_packages')->whereNotNull('sent_at')->eachById(function (object $package) {
            foreach (self::expired(json_decode($package->versions, true)) as $version) {
                DB::transaction(function () use ($package, $version) {
                    $key = ['package_id' => $package->id, 'version_id' => $version];
                    if (! DB::table('diligence_alerts')->insertOrIgnore($key + ['created_at' => now()])) {
                        return;
                    }
                    Audit::record('entrega.respaldo_modificado', 'diligence_packages', $package->id, $key);
                    Committee::informOfficers("entrega.$package->id.$version", "Cambió la versión #$version compartida con $package->recipient. Revisa la entrega #$package->id.", "/terceros?id=$package->questionnaire_id");
                });
            }
        });
    }
}
