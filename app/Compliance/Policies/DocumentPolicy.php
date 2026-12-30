<?php

namespace App\Compliance\Policies;

use App\Compliance\Models\DocumentVersion;
use App\Compliance\Queries\DocumentCapabilities;
use App\Compliance\Queries\DocumentReadingBatch;
use App\Compliance\Services\VersionVault;
use App\Identity\Models\Position;
use App\Identity\Policies\AccessPolicy;
use App\Identity\Rbac\Permissions;
use App\Models\User;
use App\Risk\Policies\AuditReaderPolicy;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class DocumentPolicy
{
    public const READING_KINDS = ['policy', 'annex'];

    public static function versions(): Builder
    {
        return DB::table('document_versions as v')->join('documents as doc', 'doc.id', 'v.document_id')
            ->select('v.*', 'doc.kind', 'doc.request_id');
    }

    public static function current(?string $date = null): Builder
    {
        $date ??= today()->toDateString();

        return self::versions()->whereNull('doc.request_id')->whereNotNull('v.confirmed_at')
            ->whereNull('v.damaged_at')->where('v.status', 'published')
            ->whereDate('v.published_at', '<=', $date)
            ->where('v.valid_from', '<=', $date)
            ->where(fn (Builder $period) => $period->whereNull('v.valid_until')->orWhere('v.valid_until', '>=', $date))
            ->where(fn ($q) => $q->whereNull('v.obsolete_at')->orWhereDate('v.obsolete_at', '>', $date));
    }

    public static function expiredOn(object $version, string $date): bool
    {
        return $version->valid_until !== null && $version->valid_until < $date;
    }

    public static function manage(User $user, object $version, ?string $operation = null): bool
    {
        if ($operation !== null && ! in_array($operation, ['schedule', 'readers', 'external_reading', 'history'], true)
            && in_array($version->kind ?? '', self::READING_KINDS, true) && ! $user->hasRole('oficial')) {
            return false;
        }

        return $user->allows('manage', 'document', $version->document_id, $version->company_id, $operation ? 'document.'.$operation : null);
    }

    public static function draft(User $user, ?int $document, int $company): bool
    {
        // La creación de fichas y versiones exigía gestión global antes de la delegación.
        return $user->allows('manage', 'document')
            || Permissions::allows($user, $document === null ? 'document.create' : 'document.update', $document, $company);
    }

    public static function review(User $user, object $version): bool
    {
        if (self::manage($user, $version, 'review')) {
            return true;
        }

        // El permiso antiguo de aprobación también permitía devolver la versión.
        return ! in_array($version->kind, self::READING_KINDS, true)
            && AccessPolicy::grants($user, 'approve', 'document')->where('resource', 'document')
                ->where(fn ($q) => $q->whereNull('resource_id')->orWhere('resource_id', $version->document_id))
                ->where(fn ($q) => $q->whereNull('company_id')->orWhere('company_id', $version->company_id))->exists();
    }

    public static function approve(User $user, object $version): bool
    {
        return in_array($version->kind, self::READING_KINDS, true) ? $user->enabled() && $user->hasRole('oficial')
            : $user->allows('approve', 'document', $version->document_id, $version->company_id);
    }

    /** Las observaciones también registran revisor y fecha, pero no acreditan aprobación. */
    public static function wasApproved(string $status): bool
    {
        return in_array($status, ['approved', 'published', 'obsolete'], true);
    }

    public static function awaitingReview(): Builder
    {
        return self::versions()
            ->where('v.status', 'review')
            ->whereNotNull('v.confirmed_at')
            ->whereNull('v.damaged_at')
            ->whereColumn('v.company_id', 'doc.company_id')
            ->whereNotExists(fn (Builder $later) => $later->from('document_versions as newer')
                ->whereColumn('newer.document_id', 'v.document_id')
                ->whereNotNull('newer.confirmed_at')
                ->whereColumn('newer.number', '>', 'v.number'));
    }

    public static function approvalsFor(User $actor): Builder
    {
        $documents = self::awaitingReview()->whereNull('doc.request_id')
            ->whereNotExists(DB::table('review_votes')->whereColumn('version_id', 'v.id')->where('user_id', $actor->id))
            ->where(fn ($q) => $q->where('v.author_id', '!=', $actor->id)->orWhereNotExists(DB::table('review_rules')
                ->whereColumn('company_id', 'v.company_id')->whereColumn('kind', 'doc.kind')->where('independent', true)));
        if ($actor->enabled() && $actor->hasRole('oficial')) {
            return $documents;
        }

        return $documents->whereNotIn('doc.kind', self::READING_KINDS)
            ->whereExists(AccessPolicy::scopedGrants($actor, 'approve', 'document', 'v.document_id', 'v.company_id'));
    }

    public static function superseded(object $version, ?int $latestNumber = null): bool
    {
        if (! in_array($version->status, ['draft', 'review', 'approved'], true)) {
            return false;
        }
        $latestNumber ??= DocumentVersion::query()->where('document_id', $version->document_id)
            ->whereNotNull('confirmed_at')->max('number');

        return $version->number < $latestNumber;
    }

    /** El acceso ordinario depende de una concesión individual o del permiso vigente. */
    public static function granted(User $user, object $version, string $operation = 'view'): ?string
    {
        if (! $user->enabled() || AuditReaderPolicy::active($user->id)) {
            return null;
        }
        $granted = DB::table('document_readers')->where('document_id', $version->document_id)
            ->where('user_id', $user->id)->whereNull('revoked_at')->where('granted_at', '<=', now())->value('granted_at');
        $role = null;
        if ($user->hasRole('oficial')) {
            // La solicitud puede ser anterior a la concesión efectiva por el comité.
            $role = self::officerAppointments()->where('user_id', $user->id)
                ->min(DB::raw('greatest(starts_at, granted_at)'))
                ?? $user->created_at?->toDateTimeString() ?? $version->created_at;
        }
        $permission = AccessPolicy::grants($user, 'view', 'document', 'document.'.$operation)
            ->where(fn ($q) => $q->whereNull('resource_id')->orWhere('resource_id', $version->document_id))
            ->where(fn ($q) => $q->whereNull('company_id')->orWhere('company_id', $version->company_id))
            ->min(DB::raw('greatest(starts_at, granted_at)'));

        $organization = ($version->organization_wide ?? false) && in_array($version->kind, self::READING_KINDS, true)
            ? self::memberSince($user) : null;

        $dates = array_filter([$granted, $permission, $role, $organization]);

        return $dates ? min($dates) : null;
    }

    /** La pertenencia al grupo se acredita por contratación o asignación interna vigente. */
    private static function memberSince(User $user): ?string
    {
        if (! $user->person_id || ! Position::eligibleUsers()->whereKey($user->id)->exists()) {
            return null;
        }
        $employment = self::currentEmployments()->where('e.person_id', $user->person_id)
            ->min('e.starts_at');
        $assignment = Position::current()->where('a.person_id', $user->person_id)->min('a.starts_at');
        $since = collect([$employment, $assignment])->filter()->min();

        return $since ? max($since, $user->created_at?->toDateTimeString() ?? $since) : null;
    }

    public static function officerAppointments(): Builder
    {
        return DB::table('privilege_requests')->where([
            'resource' => 'oficial', 'action' => 'grant', 'status' => 'granted',
        ])->where('starts_at', '<=', now())->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }

    public static function currentEmployments(): Builder
    {
        return DB::table('employments as e')->join('people as p', 'p.id', 'e.person_id')
            ->where('e.starts_at', '<=', now())->where(fn ($q) => $q->whereNull('e.ends_at')->orWhere('e.ends_at', '>', now()))
            ->where(fn ($q) => $q->whereNull('p.terminated_at')->orWhere('p.terminated_at', '>', now()));
    }

    public static function targetMemberships(bool $assignment): Builder
    {
        return DB::table($assignment ? 'assignments' : 'employments')
            ->where('starts_at', '<=', now())->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }

    public static function download(User $user, object $version, string $operation = 'file'): bool
    {
        if (! $user->enabled() || AuditReaderPolicy::active($user->id) || ! $version->confirmed_at || $version->damaged_at) {
            return false;
        }
        if ($version->request_id) {
            $item = DB::table('evidence_requests')->find($version->request_id);

            return $item && EvidencePolicy::file($user, $item);
        }

        if (self::manage($user, $version)) {
            return true;
        }
        if ($version->status === 'review' && self::approve($user, $version)
            && $user->allows('approve', 'document', $version->document_id, $version->company_id, 'document.'.$operation)) {
            return true;
        }
        if (self::granted($user, $version, $operation) === null) {
            return false;
        }
        if (self::current()->where('v.id', $version->id)->exists()) {
            return true;
        }

        // El acceso directo de un lector solo cubre publicaciones vigentes.
        if (! $user->allows('view', 'document', $version->document_id, $version->company_id, 'document.'.$operation)) {
            return false;
        }
        $rights = (new DocumentCapabilities($user))->forVersion($version);

        return DocumentCapabilities::visible($version, $rights);
    }

    /** Solo metadatos de versiones ya autorizadas. La codificación se comprueba al abrir el original. */
    public static function previewable(object $version): bool
    {
        return $version->request_id === null && $version->confirmed_at && ! $version->damaged_at
            && in_array($version->mime, [VersionVault::MARKDOWN, 'text/plain'], true)
            && $version->bytes <= VersionVault::MAX_TEXT_BYTES;
    }

    /**
     * @param  Collection<int, covariant int|null>  $ids
     * @return array<int, array{previewable: bool}>
     */
    public static function permitted(User $user, Collection $ids): array
    {
        $versions = $ids->filter()->unique();
        if ($versions->isEmpty()) {
            return [];
        }

        return self::versions()->whereIn('v.id', $versions)->get()
            ->filter(fn ($version) => self::download($user, $version))
            ->mapWithKeys(fn ($version) => [$version->id => ['previewable' => self::previewable($version)]])->all();
    }

    /** @return array<string, string|int|bool|null> */
    public static function summary(object $version): array
    {
        return array_intersect_key((array) $version, array_flip([
            'id', 'document_id', 'request_id', 'company_id', 'sgsi_group_name', 'title', 'kind', 'number', 'author_id', 'status', 'comment',
            'valid_from', 'valid_until', 'published_at', 'reviewed_at', 'reviewer_id', 'created_at', 'obsolete_at', 'damaged_at',
            'target_company_id', 'area_id', 'position_id', 'confirmation', 'reading_days', 'bytes', 'mime',
        ]));
    }

    /** El inicio individual es el último de publicación, vigencia, acceso y pertenencia al grupo obligado. */
    public static function deadline(User $user, object $version, string $granted, ?DocumentReadingBatch $batch = null): ?string
    {
        if (! $version->confirmation || ! in_array($version->kind, self::READING_KINDS, true)) {
            return null;
        }
        $start = max($version->published_at, $version->valid_from, $granted);
        $area = $version->area_id;
        $position = $version->position_id;
        $company = $version->target_company_id;
        if ($company || $area || $position) {
            $membership = $batch ? $batch->membership($user, $version) : self::targetMemberships($area || $position)
                ->where('person_id', $user->person_id)
                ->when($area, fn ($q) => $q->where('area_id', $area))
                ->when($position, fn ($q) => $q->where('position_id', $position))
                ->when($company, fn ($q) => $q->where('company_id', $company))
                ->min('starts_at');
            if (! $membership) {
                return null;
            }
            $start = max($start, $membership);
        }

        return CarbonImmutable::parse($start)->addDays($version->reading_days)->toDateString();
    }
}
