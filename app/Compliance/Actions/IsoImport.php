<?php

namespace App\Compliance\Actions;

use App\Compliance\Data\IsoBatchData;
use App\Compliance\Models\Control;
use App\Compliance\Services\IsoCatalog;
use App\Models\User;
use App\Support\Services\Audit;
use DomainException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use JsonException;

/**
 * @phpstan-import-type Entry from IsoCatalog
 *
 * @phpstan-type Controls list<array{code: string, name: string}>
 * @phpstan-type Editions array<string, array{framework: string, edition: string, guidance: ?string}>
 * @phpstan-type References array<string, array<string, string|int|null>>
 */
final class IsoImport
{
    public function __construct(private readonly IsoCatalog $catalog) {}

    public function install(User $actor, IsoBatchData $input): void
    {
        try {
            $this->run($input->file->get(), true, $actor);
        } catch (DomainException|JsonException) {
            throw ValidationException::withMessages(['file' => 'El catálogo no coincide con la edición esperada o entra en conflicto con un registro existente.']);
        }
    }

    /** @return array{controls:int, editions:int, references:int} */
    public function run(string $json, bool $apply, ?User $actor = null): array
    {
        $verified = $this->catalog->verify($json);

        return DB::transaction(function () use ($verified, $apply, $actor) {
            if ($apply) {
                // Serializa con altas manuales y otras cargas sin bloquear las lecturas.
                DB::statement('LOCK TABLE controls, control_editions, iso_references IN SHARE ROW EXCLUSIVE MODE');
            }
            if ($actor !== null) {
                abort_unless($actor->refresh()->allows('manage', 'control', null, null, 'frameworks.import'), 403);
            }
            [$controls, $editions, $references] = $this->plan($verified['entries']);
            $counts = ['controls' => count($controls), 'editions' => count($editions), 'references' => count($references)];
            if ($apply && $references) {
                $this->insert($controls, $editions, $references);
                Audit::record('iso.imported', 'iso_catalog', IsoCatalog::EDITION, $counts + [
                    'sha27001' => IsoCatalog::SHA27001, 'sha27002' => IsoCatalog::SHA27002,
                    'catalog_sha256' => $verified['digest'],
                ]);
            }

            return $counts;
        });
    }

    /**
     * @param  list<Entry>  $entries
     * @return array{Controls, Editions, References}
     */
    private function plan(array $entries): array
    {
        $existing = Control::query()->toBase()
            ->leftJoin('control_editions as e', 'e.control_id', 'controls.id')
            ->leftJoin('iso_references as r', 'r.edition_id', 'e.id')
            ->whereIn('controls.code', array_column($entries, 'code'))
            ->get(['controls.code', 'controls.name', 'e.framework', 'e.edition', 'e.guidance as summary', 'r.*'])
            ->groupBy('code');
        $controls = $editions = $references = [];
        foreach ($entries as $entry) {
            $code = $entry['code'];
            $rows = $existing->get($code, collect());
            if ($rows->isEmpty()) {
                $controls[] = ['code' => $code, 'name' => $entry['name']];
            } elseif ($rows->first()->name !== $entry['name']
                || $rows->contains(fn ($row) => $row->framework !== null && $row->framework !== $entry['framework'])) {
                throw new DomainException("El código $code ya identifica otro control o marco.");
            }

            $current = $rows->firstWhere('edition', IsoCatalog::EDITION);
            if (! $current) {
                $editions[$code] = ['framework' => $entry['framework'], 'edition' => IsoCatalog::EDITION, 'guidance' => $entry['purpose']];
            } elseif ($current->summary !== $entry['purpose']) {
                throw new DomainException("El propósito de la edición existente difiere en $code.");
            }

            $reference = Arr::except($entry, ['code', 'name', 'framework']) + [
                'sha27001' => IsoCatalog::SHA27001, 'sha27002' => IsoCatalog::SHA27002,
            ];
            if (! $current?->edition_id) {
                $references[$code] = $reference;
            } else {
                foreach ($reference as $field => $value) {
                    if ($current->{$field} !== $value) {
                        throw new DomainException("La referencia existente difiere en $code.");
                    }
                }
            }
        }

        return [$controls, $editions, $references];
    }

    /**
     * @param  Controls  $controls
     * @param  Editions  $editions
     * @param  References  $references
     */
    private function insert(array $controls, array $editions, array $references): void
    {
        if ($controls) {
            Control::query()->insert($controls);
        }
        if ($editions) {
            $controlIds = Control::query()->whereIn('code', array_keys($editions))->pluck('id', 'code');
            foreach ($editions as $code => $row) {
                $editions[$code]['control_id'] = $controlIds[$code];
            }
            DB::table('control_editions')->insert(array_values($editions));
        }
        $editionIds = DB::table('control_editions as e')->join('controls as c', 'c.id', 'e.control_id')
            ->where('e.edition', IsoCatalog::EDITION)->whereIn('c.code', array_keys($references))->pluck('e.id', 'c.code');
        foreach ($references as $code => $row) {
            $references[$code]['edition_id'] = $editionIds[$code];
        }
        DB::table('iso_references')->insert(array_values($references));
    }
}
