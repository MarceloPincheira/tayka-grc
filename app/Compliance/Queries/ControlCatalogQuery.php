<?php

namespace App\Compliance\Queries;

use App\Compliance\Models\ControlEdition;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

final class ControlCatalogQuery
{
    /** @return Collection<int, stdClass> */
    public static function editions(): Collection
    {
        return ControlEdition::query()
            ->join('controls', 'controls.id', 'control_editions.control_id')
            ->leftJoin('iso_references as iso', 'iso.edition_id', 'control_editions.id')
            ->orderBy('control_editions.id')
            ->toBase()
            ->get([
                'control_editions.id',
                'control_editions.control_id',
                'control_editions.framework',
                'control_editions.edition',
                'control_editions.guidance',
                'controls.name',
                'controls.code',
                'iso.section',
                DB::raw('iso.edition_id IS NOT NULL AS iso'),
            ]);
    }

    public static function reference(int $edition): stdClass
    {
        return ControlEdition::query()
            ->join('iso_references as iso', 'iso.edition_id', 'control_editions.id')
            ->join('controls', 'controls.id', 'control_editions.control_id')
            ->whereKey($edition)
            ->toBase()
            ->firstOrFail([
                'controls.code', 'controls.name', 'control_editions.framework', 'control_editions.edition',
                'iso.section', 'iso.statement', 'iso.page', 'iso.end_page', 'iso.guide_title', 'iso.purpose',
                'iso.guidance', 'iso.additional', 'iso.guide_page', 'iso.guide_end_page',
            ]);
    }
}
