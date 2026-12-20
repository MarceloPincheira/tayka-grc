<?php

namespace App\Risk;

use App\Identity\Duty;
use App\Models\User;
use App\Support\Audit;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CaseReports
{
    private const EVIDENCE = ['versions' => 'array|list|max:200', 'versions.*' => 'integer|distinct'];

    private const RISKS = ['risks' => 'array|list|max:200', 'risks.*' => 'integer|distinct'];

    public function __construct(private RiskPolicy $policy) {}

    public function audit(User $user, Request $request, array $base): void
    {
        $data = $request->validate(self::EVIDENCE + [
            'starts_on' => 'required|date_format:Y-m-d', 'ends_on' => 'required|date_format:Y-m-d|after_or_equal:starts_on',
            'reader_id' => 'nullable|integer|min:1',
        ]);
        $reader = $data['reader_id'] ?? null;
        unset($data['reader_id']);
        $data['versions'] = $this->policy->attach($user, $base['company_id'], $data['versions'] ?? []);
        $id = DB::table('audits')->insertGetId($base + $data + ['created_at' => now(), 'updated_at' => now()]);
        Audit::record('auditoria.registrada', 'audits', $id, $data);
        if ($reader) {
            $this->authorizeReader($user, DB::table('audits')->find($id), $reader, false);
        }
    }

    public function authorizeReader(User $user, object $audit, int $reader, bool $revoke): void
    {
        abort_unless($user->hasRole('oficial'), 403);
        $account = User::lockForUpdate()->findOrFail($reader);
        $key = ['audit_id' => $audit->id, 'user_id' => $reader];
        if ($revoke) {
            abort_unless(DB::table('audit_readers')->where($key)->whereNull('revoked_at')->update(['revoked_at' => now()]) === 1, 409);
        } else {
            if (! $account->enabled() || $account->roles()->exists() || $audit->ends_on < today()->toDateString()
                || DB::table('document_readers')->where('user_id', $reader)->whereNull('revoked_at')->exists()
                || DB::table('evidence_requests')->where('owner_id', $reader)->exists()
                || DB::table('privilege_requests')->where('user_id', $reader)->whereIn('status', ['granted', 'pending', 'verification', 'committee'])
                    ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', today()))->exists()
                || DB::table('substitutions')->where('delegate_id', $reader)->whereNull('revoked_at')->where('ends_at', '>', now())->exists()) {
                throw ValidationException::withMessages(['reader_id' => 'Selecciona una cuenta activa sin permisos internos y una auditoría sin vencer.']);
            }
            DB::table('audit_readers')->updateOrInsert($key, ['revoked_at' => null]);
        }
        Audit::record($revoke ? 'auditoria.revocada' : 'auditoria.autorizada', 'audits', $audit->id, $key);
    }

    public function finding(Request $request, int $auditId): void
    {
        $user = $request->user();
        $audit = $this->policy->manage($user, 'audits', $auditId);
        $data = $request->validate(self::EVIDENCE + ['name' => 'required|string|max:255', 'kind' => 'required|in:hallazgo,no_conformidad']);
        $data['versions'] = $this->policy->attach($user, $audit->company_id, $data['versions'] ?? []);
        $id = DB::table('findings')->insertGetId($data + ['audit_id' => $auditId, 'company_id' => $audit->company_id, 'created_at' => now(), 'updated_at' => now()]);
        Audit::record('hallazgo.registrado', 'findings', $id, ['audit_id' => $auditId, 'kind' => $data['kind'], 'versions' => $data['versions']]);
    }

    public function incident(User $user, Request $request, array $base): void
    {
        $data = $request->validate(self::EVIDENCE + self::RISKS + [
            'severity' => 'required|in:baja,media,alta,critica', 'service_id' => 'required|integer|min:1',
            'occurred_at' => 'required|date|before_or_equal:now', 'measures' => 'required|string|max:10000',
        ]);
        $company = (int) $base['company_id'];
        $this->policy->inventory($user, 'services', $data['service_id'], $company);
        $data['occurred_at'] = CarbonImmutable::parse($data['occurred_at'])->setTimezone(config('app.timezone'));
        $duty = Duty::at($data['service_id'], $data['severity'], $data['occurred_at']);
        $contacts = [];
        if ($duty) {
            foreach (['primary_id', 'substitute_id', 'escalation_id'] as $role) {
                $contacts[$role] = ['id' => $duty->$role, 'name' => User::whereKey($duty->$role)->value('name')];
            }
        }
        $risks = $data['risks'] ?? [];
        unset($data['risks']);
        $data['versions'] = $this->policy->attach($user, $company, $data['versions'] ?? []);
        $id = DB::table('incidents')->insertGetId($base + $data + [
            'duty_id' => $duty?->id, 'contacts' => json_encode($contacts, JSON_THROW_ON_ERROR),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->linkRisks($user, $id, $company, $risks);
        Audit::record('incidente.registrado', 'incidents', $id, ['risks' => $risks, 'duty_id' => $duty?->id, 'versions' => $data['versions']]);
    }

    private function linkRisks(User $user, int $id, int $company, array $risks): void
    {
        foreach ($risks as $risk) {
            abort_unless($this->policy->origin($user, 'risk', $risk, $company) !== null, 403);
            DB::table('incident_risks')->insertOrIgnore(['incident_id' => $id, 'risk_id' => $risk]);
        }
    }

    public function followUp(Request $request, string $resource, int $id): void
    {
        $user = $request->user();
        $incident = $resource === 'incidents';
        if ($incident) {
            $record = $this->policy->manage($user, $resource, $id);
        } else {
            $record = DB::table('findings')->lockForUpdate()->find($id);
            abort_unless(is_object($record), 403);
            $this->policy->manage($user, 'audits', $record->audit_id);
        }
        $data = $request->validate(self::EVIDENCE + ['status' => 'required|in:abierto,en_proceso,cerrado'] + ($incident ? self::RISKS + ['measures' => 'required|string|max:10000'] : []));
        $risks = $data['risks'] ?? [];
        unset($data['risks']);
        $data['versions'] = $this->policy->attach($user, $record->company_id, $data['versions'] ?? [], $record->versions);
        if ($incident) {
            $this->linkRisks($user, $id, $record->company_id, $risks);
        }
        DB::table($resource)->where('id', $id)->update($data + ['updated_at' => now()]);
        Audit::record('registro.seguimiento', $resource, $id, ['status' => $data['status'], 'versions' => $data['versions'], 'risks' => $risks]);
    }
}
