<?php

namespace App\Review\Queries;

use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Queries\Coverage;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class DocumentImpact
{
    /** @return array<string,array{label:string,url:string,version:int}> */
    public static function references(User $actor, object $v): array
    {
        $links = [];
        $versions = DocumentPolicy::versions()->where('v.document_id', $v->document_id)->where('v.number', '<=', $v->number)->get()
            ->filter(fn ($item) => DocumentPolicy::download($actor, $item))->pluck('id');
        $uses = DB::table('control_assessments')->whereIn('document_version_id', $versions)->select('decision_id', 'document_version_id as source')
            ->union(DB::table('legal_obligations')->whereIn('version_id', $versions)->select('decision_id', 'version_id as source'))->get();
        foreach ($uses as $use) {
            $control = Coverage::decisions()->where('d.id', $use->decision_id)->first();
            if (! $control || ! Coverage::visibleTo($actor, $control->control_id, $control->company_id)) {
                continue;
            }
            $version = $use->source;
            $links["control.$control->id.$version"] = ['label' => "Control $control->code · $control->service", 'url' => "/controles?scope_id=$control->scope_id&control_id=$control->control_id", 'version' => $version];
            foreach (DB::table('risk_controls as c')->join('risks as r', 'c.risk_id', 'r.id')->where('c.control_id', $control->control_id)->where('r.company_id', $control->company_id)->get(['r.id', 'r.name']) as $risk) {
                if ($actor->allows('view', 'risks', $risk->id, $control->company_id)) {
                    $links["risk.$risk->id.$version"] = ['label' => "Riesgo · $risk->name", 'url' => "/riesgos?id=$risk->id", 'version' => $version];
                }
            }
            foreach (DB::table('legal_obligations')->where('decision_id', $control->id)->get() as $law) {
                if ($actor->hasRole('oficial')) {
                    $links["legal.$law->id.$version"] = ['label' => "$law->regulation · $law->article", 'url' => "/controles?tab=legal&scope_id=$control->scope_id&control_id=$control->control_id&item=$law->id", 'version' => $version];
                }
            }
        }

        return $links;
    }
}
