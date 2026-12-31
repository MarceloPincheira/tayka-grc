<?php

namespace App\Compliance\Queries;

use App\Compliance\Policies\DocumentPolicy;
use App\Identity\Policies\AccessPolicy;
use App\Models\User;
use App\Risk\Policies\AuditReaderPolicy;

/** Proyección por consulta. Las acciones vuelven a verificar la autorización al ejecutarse. */
final class DocumentCapabilities
{
    private const ACTIONS = [
        'manage', 'update', 'upload', 'submit', 'review', 'approve', 'publish', 'obsolete',
        'readers', 'external_reading', 'schedule', 'file', 'download', 'export',
        'history', 'compare', 'transcribe',
    ];

    /** @var array<string, array<string, true>> */
    private array $scopes = [];

    private bool $officer = false;

    public function __construct(User $actor)
    {
        if (! $actor->enabled() || AuditReaderPolicy::active($actor->id)) {
            return;
        }
        $this->officer = $actor->hasRole('oficial');
        if ($this->officer) {
            return;
        }

        // Una sola consulta, incluso para bibliotecas con muchas versiones por documento.
        $union = null;
        foreach (self::ACTIONS as $operation) {
            $legacy = match ($operation) {
                'file', 'download', 'export' => 'view',
                'approve' => 'approve',
                default => 'manage',
            };
            $query = AccessPolicy::grantsForUsers([$actor->id], $legacy, 'document', $operation === 'manage' ? null : 'document.'.$operation)
                ->select('company_id', 'resource_id', 'resource', 'action')
                ->selectRaw('?::text as operation', [$operation]);
            $union = $union ? $union->unionAll($query) : $query;
        }
        foreach ($union->get() as $grant) {
            $scope = "$grant->company_id/$grant->resource_id";
            if ($grant->operation === 'update' && $grant->resource === 'document' && $scope !== '/') {
                continue;
            }
            $this->scopes[$scope][$grant->operation] = true;
            if ($grant->resource === 'document' && $grant->action === 'approve') {
                $this->scopes[$scope]['legacy_approve'] = true;
            }
        }
    }

    /** @return array<string, bool> */
    public function forVersion(object $v, bool $direct = false): array
    {
        $rights = ($this->scopes['/'] ?? []) + ($this->scopes["$v->company_id/"] ?? [])
            + ($this->scopes["/$v->document_id"] ?? []) + ($this->scopes["$v->company_id/$v->document_id"] ?? []);
        $has = fn (string $op): bool => $this->officer || isset($rights[$op]);
        $regulated = in_array($v->kind, DocumentPolicy::READING_KINDS, true);
        $delegable = ! $regulated || $this->officer;
        $legacy = $delegable && $v->status === 'review' && isset($rights['legacy_approve']);
        $files = ! $v->damaged_at;

        return [
            'can_manage' => $has('manage'),
            'can_update' => $delegable && $has('update'),
            'can_upload' => $delegable && $has('upload'),
            'can_submit' => $delegable && $has('submit'),
            'can_review' => $delegable && ($has('review') || $legacy),
            'can_approve' => $delegable && $has('approve'),
            'can_publish' => $delegable && $has('publish'),
            'can_obsolete' => $delegable && $has('obsolete'),
            'can_readers' => $has('readers'),
            'can_external' => $regulated && $v->published_at && $has('external_reading'),
            'can_schedule' => $files && $has('schedule'),
            'can_file' => $files && ($direct || $legacy || $has('file')),
            'can_download' => $files && ($direct || $legacy || $has('download')),
            'can_export' => $files && ($direct || $legacy || $has('export')),
            'can_history' => $has('history'),
            'can_compare' => $files && $delegable && $has('compare'),
            'can_transcribe' => $files && $delegable && $has('transcribe'),
        ];
    }

    /** @param array<string, bool> $permissions */
    public static function visible(object $v, array $permissions): bool
    {
        return $permissions['can_manage'] || $permissions['can_history']
            || $permissions['can_update'] || $permissions['can_readers'] || $permissions['can_external']
            || $permissions['can_schedule'] || $permissions['can_transcribe'] || $permissions['can_compare']
            || match ($v->status) {
                'draft' => $permissions['can_submit'],
                'review' => $permissions['can_review'] || $permissions['can_approve'],
                'approved' => $permissions['can_publish'],
                'published' => $permissions['can_obsolete'],
                default => false,
            };
    }
}
