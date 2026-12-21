<?php

namespace App\Compliance\Policies;

use App\Compliance\Models\DocumentVersion;
use App\Compliance\Queries\DocumentReadingBatch;
use App\Compliance\Services\VersionVault;
use App\Identity\Models\Position;
use App\Identity\Policies\AccessPolicy;
use App\Models\User;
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
            ->whereDate('v.published_at', '<=', $date)->where('v.valid_from', '<=', $date)->where('v.valid_until', '>=', $date)
            ->where(fn ($q) => $q->whereNull('v.obsolete_at')->orWhereDate('v.obsolete_at', '>', $date));
    }

    public static function manage(User $user, object $version): bool
    {
        return $user->allows('manage', 'document', $version->document_id, $version->company_id);
    }

    public static function approve(User $user, object $version): bool
    {
        return in_array($version->kind, self::READING_KINDS, true) ? $user->enabled() && $user->hasRole('oficial')
            : $user->allows('approve', 'document', $version->document_id, $version->company_id);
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
    public static function granted(User $user, object $version): ?string
    {
        if (! $user->enabled()) {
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
        $permission = AccessPolicy::grants($user, 'view', 'document')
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

    public static function download(User $user, object $version): bool
    {
        if (! $user->enabled() || ! $version->confirmed_at || $version->damaged_at) {
            return false;
        }
        if ($version->request_id) {
            $item = DB::table('evidence_requests')->find($version->request_id);

            return $item && EvidencePolicy::file($user, $item);
        }

        return self::manage($user, $version) || ($version->status === 'review' && self::approve($user, $version))
            || (self::granted($user, $version) !== null && self::current()->where('v.id', $version->id)->exists());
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
            'id', 'document_id', 'request_id', 'company_id', 'title', 'kind', 'number', 'author_id', 'status', 'comment',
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
