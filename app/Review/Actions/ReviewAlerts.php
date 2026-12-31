<?php

namespace App\Review\Actions;

use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Services\Participants;
use App\Review\Models\ReviewNote;
use App\Review\Queries\DocumentReview;
use App\Support\Services\Inbox;
use Illuminate\Support\Facades\DB;

final class ReviewAlerts
{
    public static function send(): void
    {
        foreach (DB::table('review_schedules')->where('due_on', '<=', today()->addDays(7))->orderBy('version_id')->lazy() as $item) {
            $actor = Participants::eligible()->find($item->owner_id);
            $v = DocumentPolicy::versions()->where('v.id', $item->version_id)->first();
            if (! $actor || ! $v || ! $v->confirmed_at || $v->damaged_at || ! DocumentPolicy::manage($actor, $v, 'schedule')) {
                continue;
            }
            $state = $item->due_on < today()->toDateString() ? 'atrasada' : 'próxima';
            Inbox::send($actor->id, "revision.$v->id.$item->due_on.$state", "Revisión $state de $v->title · $item->due_on",
                "/evidencias?view=documentos&version_id=$v->id&panel=aprobaciones");
        }
        foreach (DocumentPolicy::current()->where('v.confirmation', true)->whereIn('doc.kind', DocumentPolicy::READING_KINDS)
            ->where(fn ($q) => $q->whereNotNull('v.target_company_id')->orWhereNotNull('v.area_id')->orWhereNotNull('v.position_id'))->get() as $v) {
            $last = ReviewNote::where(['version_id' => $v->id, 'kind' => 'distribuir'])->latest('id')->first();
            if (! $last) {
                continue;
            }
            foreach (DocumentReview::recipients($v) as $reader) {
                if ($reader['due'] && in_array($reader['id'], $last->details['recipients'], true)
                    && ! DB::table('document_readings')->where(['version_id' => $v->id, 'user_id' => $reader['id']])->exists()) {
                    Inbox::send($reader['id'], "lectura.$v->id", "Confirma la lectura de $v->title antes del ".$reader['due'], "/evidencias?view=lecturas&reading_id=$v->id");
                }
            }
        }
    }
}
