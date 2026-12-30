<?php

namespace App\Risk\Actions;

use App\Identity\Models\Company;
use App\Models\User;
use App\Risk\Data\CaseReportData;
use App\Risk\Policies\AuditReaderPolicy;
use App\Risk\Policies\RiskPolicy;
use App\Support\Services\Audit;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CaseReports
{
    private const EVIDENCE = ['versions' => 'array|list|max:200', 'versions.*' => 'integer|distinct'];

    private const RISKS = ['risks' => 'array|list|max:200', 'risks.*' => 'integer|distinct'];

    public function __construct(private RiskPolicy $policy) {}

    /** @param array<string, mixed> $input */
    public function register(User $actor, string $resource, CaseReportData $report, array $input): void
    {
        abort_unless($actor->allows('manage', $resource, null, $report->company_id, "$resource.create"), 403);
        abort_unless(Company::whereKey($report->company_id)->exists(), 403);

        DB::transaction(function () use ($actor, $resource, $report, $input) {
            match ($resource) {
                'audits' => $this->audit($actor, $report, $input),
                'incidents' => $this->incident($actor, $report, $input),
                default => abort(404),
            };
        });
    }

    /** @param array<string, mixed> $input */
    private function audit(User $actor, CaseReportData $report, array $input): void
    {
        $data = validator($input, self::EVIDENCE + [
            'starts_on' => 'required|date_format:Y-m-d',
            'ends_on' => 'required|date_format:Y-m-d|after_or_equal:starts_on',
            'reader_id' => 'nullable|integer|min:1',
        ])->validate();
        $reader = $data['reader_id'] ?? null;
        unset($data['reader_id']);
        $data['versions'] = $this->policy->attach($actor, $report->company_id, $data['versions'] ?? []);
        $id = DB::table('audits')->insertGetId($report->toArray() + $data + [
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Audit::record('auditoria.registrada', 'audits', $id, $data);

        if ($reader) {
            $this->authorizeReader($actor, DB::table('audits')->find($id), $reader, false);
        }
    }

    public function closeAudit(User $actor, int $id): void
    {
        DB::transaction(function () use ($actor, $id) {
            $audit = $this->policy->manage($actor, 'audits', $id, 'close');
            abort_unless($actor->allows('view', 'audits', $id, $audit->company_id), 403);
            $now = now();
            abort_unless($audit->starts_on <= $now->toDateString() && $audit->ends_on >= $now->toDateString(), 409);

            DB::table('audits')->where('id', $id)->update(['closed_at' => $now, 'closed_by' => $actor->id, 'updated_at' => $now]);
            $external = DB::table('audit_readers')->where('audit_id', $id)->whereNull('revoked_at')->update(['revoked_at' => $now]);
            $readers = DB::table('privilege_requests')->where(['resource' => 'auditor', 'resource_id' => $id, 'company_id' => $audit->company_id])
                ->whereIn('status', ['granted', 'pending', 'verification', 'committee'])->where('ends_at', '>', $now)
                ->where(fn ($q) => $q->whereNull('replaced_at')->orWhere('replaced_at', '>', $now))
                ->lockForUpdate()->pluck('id');
            DB::table('privilege_requests')->whereIn('id', $readers)->update(['status' => 'revoked', 'updated_at' => $now]);
            Audit::record('auditoria.cerrada', 'audits', $id, ['closed_at' => $now, 'reader_grants' => $readers->all(), 'external_readers' => $external]);
        });
    }

    /** @param array<string, mixed> $input */
    public function changeReader(User $actor, int $auditId, array $input): void
    {
        DB::transaction(function () use ($actor, $auditId, $input) {
            $audit = $this->policy->manage($actor, 'audits', $auditId);
            $data = validator($input, [
                'reader_id' => 'required|integer|min:1',
                'revoke' => 'required|boolean',
            ])->validate();

            $this->authorizeReader($actor, $audit, $data['reader_id'], (bool) $data['revoke']);
        });
    }

    private function authorizeReader(User $actor, object $audit, int $reader, bool $revoke): void
    {
        abort_unless($actor->hasRole('oficial'), 403);
        $account = User::lockForUpdate()->findOrFail($reader);
        $key = ['audit_id' => $audit->id, 'user_id' => $reader];
        if ($revoke) {
            $revoked = DB::table('audit_readers')
                ->where($key)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);
            abort_unless($revoked === 1, 409);
        } else {
            $expired = $audit->ends_on < today()->toDateString();
            if ($expired || ! RiskPolicy::readers()->whereKey($account->id)->exists()) {
                throw ValidationException::withMessages([
                    'reader_id' => 'Selecciona una cuenta activa sin permisos internos y una auditoría sin vencer.',
                ]);
            }
            DB::table('audit_readers')->updateOrInsert($key, ['revoked_at' => null]);
        }
        AuditReaderPolicy::forget($reader);
        Audit::record($revoke ? 'auditoria.revocada' : 'auditoria.autorizada', 'audits', $audit->id, $key);
    }

    /** @param array<string, mixed> $input */
    public function finding(User $actor, int $auditId, array $input): void
    {
        DB::transaction(function () use ($actor, $auditId, $input) {
            $audit = $this->policy->manage($actor, 'audits', $auditId, 'finding');
            $data = validator($input, self::EVIDENCE + [
                'name' => 'required|string|max:255',
                'kind' => 'required|in:hallazgo,no_conformidad',
                'source' => 'nullable|string|max:255',
                'released' => 'sometimes|boolean',
            ])->validate();
            $data['released'] = (bool) ($data['released'] ?? false);
            abort_if($data['released'] && ! $actor->hasRole('oficial'), 403);
            $data['versions'] = $this->policy->attach($actor, $audit->company_id, $data['versions'] ?? []);
            $id = DB::table('findings')->insertGetId($data + [
                'audit_id' => $auditId,
                'company_id' => $audit->company_id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            Audit::record('hallazgo.registrado', 'findings', $id, [
                'audit_id' => $auditId,
                'kind' => $data['kind'],
                'released' => $data['released'],
                'versions' => $data['versions'],
            ]);
        });
    }

    public function release(User $actor, int $id, bool $released): void
    {
        DB::transaction(function () use ($actor, $id, $released) {
            abort_unless($actor->hasRole('oficial'), 403);
            $finding = $this->findingForUpdate($actor, $id);
            DB::table('findings')->where('id', $id)->update(['released' => $released, 'updated_at' => now()]);
            Audit::record('hallazgo.publicacion', 'findings', $id, ['audit_id' => $finding->audit_id, 'released' => $released]);
        });
    }

    /** @param array<string, mixed> $input */
    private function incident(User $actor, CaseReportData $report, array $input): void
    {
        $data = validator($input, self::EVIDENCE + self::RISKS + [
            'severity' => 'required|in:baja,media,alta,critica',
            'service_id' => 'required|integer|min:1',
            'occurred_at' => 'required|date|before_or_equal:now',
            'measures' => 'required|string|max:10000',
        ])->validate();

        $company = $report->company_id;
        $this->policy->inventory($actor, 'services', $data['service_id'], $company);
        $data['occurred_at'] = CarbonImmutable::parse($data['occurred_at'])->setTimezone(config('app.timezone'));
        $risks = $data['risks'] ?? [];
        unset($data['risks']);
        $data['versions'] = $this->policy->attach($actor, $company, $data['versions'] ?? []);
        $id = DB::table('incidents')->insertGetId($report->toArray() + $data + [
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->linkRisks($actor, $id, $company, $risks);
        Audit::record('incidente.registrado', 'incidents', $id, ['risks' => $risks, 'versions' => $data['versions']]);
    }

    /** @param list<int|numeric-string> $risks */
    private function linkRisks(User $actor, int $id, int $company, array $risks): void
    {
        abort_if($risks && ! $actor->allows('manage', 'incidents', $id, $company, 'incidents.link'), 403);
        foreach ($risks as $risk) {
            abort_unless($this->policy->origin($actor, 'risk', $risk, $company) !== null, 403);
            DB::table('incident_risks')->insertOrIgnore(['incident_id' => $id, 'risk_id' => $risk]);
        }
    }

    /** @param array<string, mixed> $input */
    public function followUp(User $actor, string $resource, int $id, array $input): void
    {
        DB::transaction(function () use ($actor, $resource, $id, $input) {
            $incident = $resource === 'incidents';
            $record = $incident
                ? $this->policy->manage($actor, 'incidents', $id)
                : $this->findingForUpdate($actor, $id);

            $rules = self::EVIDENCE + ['status' => 'required|in:abierto,en_proceso,cerrado'];
            if ($incident) {
                $rules += self::RISKS + ['measures' => 'required|string|max:10000'];
            }
            $data = validator($input, $rules)->validate();
            if ($incident && ($record->status === 'cerrado' || $data['status'] === 'cerrado')) {
                abort_unless($actor->allows('manage', 'incidents', $id, $record->company_id, 'incidents.close'), 403);
            }
            $risks = $data['risks'] ?? [];
            unset($data['risks']);
            $data['versions'] = $this->policy->attach(
                $actor,
                $record->company_id,
                $data['versions'] ?? [],
                $record->versions,
            );
            if ($incident) {
                $this->linkRisks($actor, $id, $record->company_id, $risks);
            }
            DB::table($resource)->where('id', $id)->update($data + ['updated_at' => now()]);
            Audit::record('registro.seguimiento', $resource, $id, [
                'status' => $data['status'],
                'versions' => $data['versions'],
                'risks' => $risks,
            ]);
        });
    }

    private function findingForUpdate(User $actor, int $id): object
    {
        $record = DB::table('findings')->lockForUpdate()->find($id);
        abort_unless(is_object($record), 403);
        $audit = $this->policy->manage($actor, 'audits', $record->audit_id, 'finding');
        abort_unless($record->company_id === $audit->company_id, 403);

        return $record;
    }
}
