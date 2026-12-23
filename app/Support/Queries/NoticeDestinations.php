<?php

namespace App\Support\Queries;

use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Policies\EvidencePolicy;
use App\Diligence\Models\DeliveryPackage;
use App\Models\User;
use App\Support\Services\Inbox;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class NoticeDestinations
{
    /**
     * Solo recibe avisos autorizados por Inbox::visible. La clave, y no la antigua URL, identifica su origen.
     *
     * @param  Collection<int, \stdClass>  $messages
     */
    public static function resolve(User $actor, Collection $messages, bool $withUrl = true): void
    {
        $groups = [];
        foreach ($messages as $index => $message) {
            $key = $message->key;
            unset($message->key);
            if (preg_match('/^(policy\.approved|annex\.approved|procedure\.approved|evidence\.expired|version\.damaged|'
                .'person\.review|person\.terminated|paquete|entrega|biblioteca|lectura|revision|training|'
                .'operacion\.(?:excepcion|proveedor|accesos|accion))\.(\d+)(?:\.|$)/', $key, $parts)) {
                $kind = match ($parts[1]) {
                    'policy.approved', 'annex.approved', 'procedure.approved' => 'approval',
                    'evidence.expired', 'version.damaged' => 'request',
                    default => $parts[1],
                };
                $groups[$kind][$index] = (int) $parts[2];

                continue;
            }

            if (preg_match('/^mfa-changed-\d+$/D', $key)) {
                $message->url = '/perfil?tab=seguridad';
                $message->action = 'Revisar seguridad';
            } else {
                $message->url = $message->url && Inbox::internal($message->url) ? $message->url : null;
                $message->action = $message->url ? 'Abrir registro' : null;
            }
        }

        foreach ($groups as $kind => $entries) {
            $ids = array_unique(array_values($entries));
            $targets = match ($kind) {
                'approval' => self::approvals($actor, $ids),
                'request' => self::requests($actor, $ids),
                'operacion.excepcion' => $actor->hasRole('oficial') ? DB::table('risk_decisions')->where('kind', 'excepcion')
                    ->whereIntegerInRaw('id', $ids)->pluck('risk_id', 'id')
                    ->map(fn ($risk, $id) => ["/riesgos?id=$risk&excepcion=$id", 'Revisar excepción', null])->all() : [],
                'operacion.proveedor' => $actor->hasRole('oficial') ? DB::table('supplier_services')->whereIntegerInRaw('id', $ids)
                    ->pluck('supplier_id', 'id')->map(fn ($supplier, $id) => ["/inventario?tab=suppliers&proveedor=$supplier&reevaluar=$id", 'Reevaluar servicio', null])->all() : [],
                'operacion.accesos' => $actor->hasAnyRole(['oficial', 'comite']) ? DB::table('access_campaigns')->whereIntegerInRaw('id', $ids)
                    ->pluck('id', 'id')->map(fn ($id) => ["/accesos?campana=$id", 'Abrir campaña', null])->all() : [],
                'paquete', 'entrega' => DB::table('diligence_packages')->whereIntegerInRaw('id', $ids)
                    ->when($kind === 'paquete', fn ($q) => $q->where('sender_id', $actor->id)->whereNull('sent_at'),
                        fn ($q) => $q->whereNotNull('sent_at'))->pluck('questionnaire_id', 'id')
                    ->map(fn ($id, $package) => [DeliveryPackage::destination($id, $package), 'Ver entrega', null])->all(),
                'biblioteca' => DB::table('diligence_library as l')->join('diligence_answers as a', 'a.id', 'l.answer_id')
                    ->whereIntegerInRaw('l.id', $ids)->get(['l.id', 'l.answer_id', 'a.questionnaire_id'])->keyBy('id')
                    ->map(fn ($row) => ["/terceros?id=$row->questionnaire_id#pregunta-$row->answer_id", 'Ver pregunta', null])->all(),
                'person.review' => User::query()->whereIntegerInRaw('person_id', $ids)->whereNotNull('review_due_since')
                    ->get(['id', 'person_id', 'active', 'expires_at'])->filter(fn ($user) => $user->enabled())->keyBy('person_id')
                    ->map(fn ($user) => ["/accesos?cuenta=$user->id", 'Revisar accesos', null])->all(),
                'person.terminated' => DB::table('people')->whereIntegerInRaw('id', $ids)->whereNotNull('terminated_at')
                    ->pluck('id', 'id')->map(fn ($id) => ["/organizacion?tab=personas&persona=$id", 'Ver persona', null])->all(),
                default => [],
            };
            foreach ($entries as $index => $id) {
                $message = $messages[$index];
                [$message->url, $message->action, $message->hint] = match ($kind) {
                    'lectura' => ["/evidencias?view=lecturas&reading_id=$id", 'Leer documento', null],
                    'revision' => ["/evidencias?view=documentos&version_id=$id&panel=aprobaciones", 'Revisar versión', null],
                    'training' => ["/capacitacion?id=$id&scope=mine", 'Abrir curso', null],
                    'operacion.accion' => ["/acciones?id=$id&panel=seguimiento", 'Revisar acción vencida', null],
                    default => $targets[$id] ?? [null, null, $kind === 'person.review'
                        ? 'Ya no hay una revisión de accesos pendiente.' : 'El registro ya no está disponible.'],
                };
            }
        }
        if (! $withUrl) {
            foreach ($messages as $message) {
                unset($message->url);
            }
        }
    }

    /**
     * @param  array<int,int>  $ids
     * @return array<int,array{?string,?string,?string}>
     */
    private static function approvals(User $actor, array $ids): array
    {
        $current = DocumentPolicy::current()->whereIntegerInRaw('v.id', $ids)->pluck('v.id', 'v.id');
        $pending = DocumentPolicy::versions()->whereIntegerInRaw('v.id', $ids)->whereNull('doc.request_id')
            ->where('v.status', 'approved')->whereNotNull('v.confirmed_at')->whereNull('v.damaged_at')
            ->selectSub(DB::table('document_versions as newer')->selectRaw('max(newer.number)')
                ->whereColumn('newer.document_id', 'v.document_id')->whereNotNull('newer.confirmed_at'), 'latest')
            ->get()->reject(fn ($v) => DocumentPolicy::superseded($v, $v->latest)
                || DocumentPolicy::expiredOn($v, today()->toDateString()))->keyBy('id');
        $managed = $pending->isEmpty() ? collect()
            : NoticeVisibility::managedVersions($actor)->whereIntegerInRaw('v.id', $pending->keys())->pluck('v.id', 'v.id');
        $targets = [];
        foreach ($ids as $id) {
            $targets[$id] = match (true) {
                $current->has($id) => ["/evidencias?view=lecturas&reading_id=$id", 'Leer documento', null],
                $managed->has($id) => ["/evidencias?view=documentos&version_id=$id", 'Publicar versión', null],
                $pending->has($id) => [null, null, 'Esta versión está pendiente de publicación.'],
                default => [null, null, 'Esta versión no está disponible para lectura.'],
            };
        }

        return $targets;
    }

    /**
     * @param  array<int,int>  $ids
     * @return array<int,array{?string,?string,?string}>
     */
    private static function requests(User $actor, array $ids): array
    {
        $requests = DocumentPolicy::versions()->whereIntegerInRaw('v.id', $ids)
            ->whereIn('doc.request_id', EvidencePolicy::visibleTo($actor)->select('r.id')->whereColumn('r.company_id', 'v.company_id'))
            ->pluck('doc.request_id', 'v.id');
        $targets = [];
        foreach ($ids as $id) {
            $targets[$id] = $requests->has($id)
                ? ["/evidencias?request_id=$requests[$id]", 'Abrir solicitud', null]
                : [null, null, 'No hay una solicitud disponible para esta versión.'];
        }

        return $targets;
    }
}
