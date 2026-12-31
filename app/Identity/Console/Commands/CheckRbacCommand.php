<?php

namespace App\Identity\Console\Commands;

use App\Identity\Data\PrivilegeData;
use App\Identity\Policies\AccessPolicy;
use App\Identity\Rbac\Catalog;
use App\Identity\Services\GrantTerms;
use App\Identity\Services\ProfileDefinition;
use App\Models\User;
use App\Risk\Policies\AuditReaderPolicy;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CheckRbacCommand extends Command
{
    protected $signature = 'tayka:verificar-rbac {--lote=100 : Filas por página (1–500)}';

    protected $description = 'Compara el acceso histórico con RBAC antes de habilitar el servicio, sin alterar datos';

    private int $differences = 0;

    // Contrato histórico previo a RBAC. No derivarlo de la política bajo prueba.
    private const HISTORICAL = [
        'inventory', 'dashboard', 'diligence', 'exchange', 'communication', 'audit_events',
        'control', 'document', 'evidence', 'risks', 'actions', 'incidents', 'audits',
        'continuity', 'training', 'changes', 'privacy', 'privacy_cases',
    ];

    public function handle(): int
    {
        $size = filter_var($this->option('lote'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 500]]);
        if ($size === false) {
            $this->error('El lote debe ser un entero de 1 a 500.');

            return self::INVALID;
        }
        $start = hrtime(true);
        $this->differences = $pages = $count = $queries = 0;
        DB::listen(static function () use (&$queries) {
            $queries++;
        });
        $this->templates();
        foreach (DB::table('model_has_permissions')->select('model_id', 'permission_id')->orderBy('model_id')->orderBy('permission_id')->cursor() as $link) {
            $this->difference($link->model_id, 'permission.'.$link->permission_id, 'spatie');
        }
        foreach (DB::table('privilege_requests')->whereIn('status', ['pending', 'committee', 'verification'])->whereNull('proposal_hash')->select('id')->orderBy('id')->cursor() as $pending) {
            $this->difference($pending->id, 'access.review', 'tramite');
        }

        DB::table('privilege_requests')->where('status', 'granted')
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->where(fn ($q) => $q->whereNull('replaced_at')->orWhere('replaced_at', '>', now()))
            ->whereNotIn('resource', ['profile', 'permission', 'withdrawal', 'oficial', 'comite', 'tecnico'])
            ->select('id', 'resource', 'action', 'resource_id', 'company_id', 'inventory_type', 'user_id', 'starts_at', 'ends_at')
            ->chunkById($size, function ($page) use (&$pages, &$count) {
                $pages++;
                $count += $page->count();
                $valid = [];
                foreach ($page as $row) {
                    if ($row->resource === 'auditor') {
                        $this->auditor($row);
                    } elseif (! in_array($row->resource, self::HISTORICAL, true) || ! in_array($row->action, self::actions($row->resource), true)) {
                        $this->difference($row->id, 'unknown', 'operacion', $row->company_id, $row->resource_id);
                    } elseif (! $this->resolved($row)) {
                        $this->difference($row->id, "$row->resource.$row->action", 'referencia', $row->company_id, $row->resource_id);
                    } elseif (CarbonImmutable::parse($row->starts_at)->lte(now())) {
                        $valid[$row->id] = $row;
                    }
                }
                $this->compare($valid);
            });
        $ms = (int) ((hrtime(true) - $start) / 1000000);
        $this->line("paginas=$pages concesiones=$count discrepancias=$this->differences consultas=$queries ms=$ms");

        return $this->differences ? self::FAILURE : self::SUCCESS;
    }

    private function templates(): void
    {
        foreach (['P02', 'P03', 'P04', 'P05'] as $code) {
            $id = DB::table('permission_profile_versions as v')->join('permission_profiles as p', 'p.id', 'v.profile_id')
                ->where('p.code', $code)->whereNotNull('v.published_at')->orderByDesc('v.number')->value('v.id');
            $expected = Catalog::profiles()[$code]['permissions'];
            sort($expected);
            $actual = $id ? ProfileDefinition::codes($id) : [];
            sort($actual);
            if (! $id || $expected !== $actual) {
                $this->difference((int) $id, $code, 'plantilla');
            }
        }
    }

    private function auditor(object $row): void
    {
        $user = User::find($row->user_id);
        if ($user && $user->enabled() && DB::table('audits')->where('id', $row->resource_id)->whereNotNull('closed_at')->exists()) {
            return;
        }
        try {
            if ($user) {
                AuditReaderPolicy::validateAssignment($user, $row->company_id, $row->resource_id, CarbonImmutable::parse($row->starts_at), CarbonImmutable::parse($row->ends_at), $row->id);

                return;
            }
        } catch (ValidationException) {
            // La salida omite los datos de negocio y la identidad de la persona.
        }
        $this->difference($row->id, 'P06', 'auditoria', $row->company_id, $row->resource_id);
    }

    private function resolved(object $row): bool
    {
        if (! $row->resource_id) {
            return ! $row->inventory_type && ! ($row->resource === 'audit_events' && $row->company_id);
        }
        $root = Catalog::root($row->resource.'.'.$row->action);
        if ($root === 'inventory') {
            if ($row->action !== 'view' || ! in_array($row->inventory_type, AccessPolicy::INVENTORY_TYPES, true)) {
                return false;
            }
            $root = $row->inventory_type;
        }

        return $row->company_id && $row->action !== 'create' && GrantTerms::recordExists(new PrivilegeData(
            $row->user_id, $row->resource, $row->action, '', $row->resource_id, $row->company_id, scope_type: $root
        ));
    }

    /** @return list<string> */
    private static function actions(string $resource): array
    {
        return match ($resource) {
            'audit_events' => ['view'],
            'control','diligence' => ['view', 'manage', 'update'],
            'document','changes' => ['view', 'manage', 'approve'],
            'evidence' => ['view', 'manage', 'approve', 'create', 'upload', 'extend'],
            default => ['view', 'manage'],
        };
    }

    /** @param array<int, object> $rows */
    private function compare(array $rows): void
    {
        if (! $rows) {
            return;
        }
        $users = array_values(array_unique(array_column($rows, 'user_id')));
        foreach (self::HISTORICAL as $resource) {
            foreach (self::actions($resource) as $action) {
                $ids = AccessPolicy::grantsForUsers($users, $action, $resource)
                    ->whereIn('id', array_keys($rows))->pluck('id')->flip();
                foreach ($rows as $row) {
                    $before = $row->resource === $resource && in_array($row->action, [$action, 'manage'], true);
                    $after = $ids->has($row->id);
                    if ($resource === 'inventory' && $row->inventory_type && $row->resource === $resource) {
                        $after = AccessPolicy::inventoryGrants(User::findOrFail($row->user_id), $action, $row->inventory_type)
                            ->where('id', $row->id)->exists();
                    }
                    if ($before !== $after) {
                        $this->difference($row->id, "$resource.$action", $before ? 'perdida' : 'ampliacion', $row->company_id, $row->resource_id);
                    }
                }
            }
        }
    }

    private function difference(int $id, string $operation, string $channel, ?int $company = null, ?int $object = null): void
    {
        $this->differences++;
        $scope = $object ? 'R' : ($company ? 'E' : 'G');
        $this->line(sprintf('id=%d operacion=%s ambito=%s empresa=%d objeto=%d canal=%s', $id, $operation, $scope, $company, $object, $channel));
    }
}
