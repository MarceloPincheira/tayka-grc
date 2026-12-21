<?php

namespace App\Diligence\Http\Controllers;

use App\Diligence\Data\DeliveryData;
use App\Diligence\Models\Questionnaire;
use App\Diligence\Services\PackageArchive;
use App\Models\User;
use App\Support\Services\Audit;
use App\Support\Services\Inbox;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

final class PackageController
{
    public function __construct(private PackageArchive $archive) {}

    public function profile(Request $request, int $id): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->hasRole('oficial'), 403);
        $item = Questionnaire::findOrFail($id);
        $data = $request->validate([
            'name' => 'required|string|max:255', 'fields' => 'required|array|list|min:1', 'fields.*' => 'distinct|in:question,answer,controls,files',
            'exclude_codes' => 'array|list|max:500', 'exclude_codes.*' => 'string|distinct|max:80',
            'exclude_versions' => 'array|list|max:500', 'exclude_versions.*' => 'integer|distinct',
            'redactions' => 'nullable|string|max:3000',
        ]);
        $terms = array_values(array_filter(array_map('trim', preg_split('/\R/u', $data['redactions'] ?? '') ?: []), fn ($term) => $term !== ''));
        $profileId = DB::transaction(function () use ($item, $data, $actor, $terms) {
            $profile = DB::table('diligence_profiles')->insertGetId([
                'company_id' => $item->company_id, 'recipient' => $item->recipient, 'author_id' => $actor->id, 'name' => $data['name'], 'created_at' => now(),
                'fields' => json_encode($data['fields']), 'exclude_codes' => json_encode($data['exclude_codes'] ?? []),
                'exclude_versions' => json_encode(array_map('intval', $data['exclude_versions'] ?? [])),
                'redactions' => Crypt::encryptString(json_encode($terms, JSON_THROW_ON_ERROR)),
            ]);
            Audit::record('entrega.perfil', 'diligence_profiles', $profile, ['fields' => $data['fields'], 'redactions' => count($terms)]);

            return $profile;
        });
        Inertia::flash('created_delivery_profile_id', $profileId);

        return back();
    }

    public function generate(Request $request, int $id): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->hasRole('oficial'), 403);
        $item = Questionnaire::findOrFail($id);
        abort_unless($item->reviewed_at !== null, 409);
        $data = $request->validate(['profile_id' => 'required|integer', 'sender_id' => 'required|integer']);
        $profile = DB::table('diligence_profiles')->where(['id' => $data['profile_id'], 'company_id' => $item->company_id, 'recipient' => $item->recipient])->first();
        abort_unless($profile !== null, 403);
        $sender = User::findOrFail($data['sender_id']);
        abort_unless($item->accessible($sender) && $item->accessible($sender, 'update'), 403);
        $key = 'diligence/'.Str::uuid();
        try {
            [$bytes,$versions,$answers] = $this->archive->make($item, $profile, $actor, $sender);
            if (! Storage::disk('private')->put($key, Crypt::encryptString(base64_encode($bytes)), ['visibility' => 'private'])) {
                throw new \RuntimeException('Fallo de escritura.');
            }
            $record = ['object_key' => $key, 'sha256' => hash('sha256', $bytes)];
            unset($bytes);
            $this->archive->bytes((object) $record);
            DB::transaction(function () use ($item, $sender, $actor, $profile, $record, $versions, $answers) {
                $package = DB::table('diligence_packages')->insertGetId($record + [
                    'questionnaire_id' => $item->id, 'authorized_by' => $actor->id, 'sender_id' => $sender->id, 'profile_id' => $profile->id,
                    'recipient' => $item->recipient, 'versions' => json_encode($versions), 'answer_ids' => json_encode($answers), 'created_at' => now(),
                ]);
                Audit::record('entrega.generada', 'diligence_packages', $package, ['versions' => $versions, 'profile_id' => $profile->id, 'sender_id' => $sender->id]);
                Inbox::send($sender->id, "paquete.$package", "El paquete #$package está listo. Confirma el envío solo después de entregarlo.", "/terceros?id=$item->id");
            });
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);
            Storage::disk('private')->delete($key);
            throw ValidationException::withMessages(['profile_id' => 'No se pudo verificar el paquete. Revisa las versiones y vuelve a intentarlo.']);
        }

        return back();
    }

    public function download(Request $request, int $id): Response
    {
        $actor = $request->user();
        $package = DB::table('diligence_packages')->where('id', $id)->firstOrFail();
        try {
            $this->archive->authorized($actor, $package);
        } catch (HttpExceptionInterface $e) {
            Audit::record('entrega.descarga.denied', 'diligence_packages', $id);
            throw $e;
        }
        try {
            $bytes = $this->archive->bytes($package);
        } catch (Throwable $e) {
            report($e);
            Audit::record('entrega.descarga.damaged', 'diligence_packages', $id);
            abort(409, 'No se pudo verificar la integridad del paquete.');
        }
        DB::transaction(function () use ($package, $actor, $id) {
            if ($package->sender_id === $actor->id) {
                DB::table('diligence_packages')->where('id', $id)->whereNull('downloaded_at')->update(['downloaded_at' => now()]);
            }
            Audit::record('entrega.descarga', 'diligence_packages', $id);
        });

        return response($bytes, 200, ['Content-Type' => 'application/zip', 'Content-Disposition' => "attachment; filename=entrega-$id.zip",
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function confirm(Request $request, int $id): RedirectResponse
    {
        $actor = $request->user();
        $confirmed = DB::transaction(function () use ($actor, $id, $request) {
            $package = DB::table('diligence_packages')->lockForUpdate()->where('id', $id)->firstOrFail();
            abort_unless($actor->id === $package->sender_id, 403);
            abort_if($package->sent_at !== null || ! $package->downloaded_at, 409);
            $this->archive->authorized($actor, $package);
            $data = DeliveryData::validateAndCreate($request->all());
            $sent = CarbonImmutable::parse($data->sent_at)->utc();
            if ($sent->lt(CarbonImmutable::parse($package->downloaded_at))) {
                throw ValidationException::withMessages(['sent_at' => 'Indica la fecha de envío posterior a la descarga del paquete.']);
            }
            try {
                $this->archive->bytes($package);
            } catch (Throwable $e) {
                report($e);
                Audit::record('entrega.confirmacion.damaged', 'diligence_packages', $id);

                return false;
            }
            DB::table('diligence_packages')->where('id', $id)->update(['sent_at' => $sent, 'confirmed_by' => $actor->id, 'updated_at' => now()]);
            Audit::record('entrega.confirmada', 'diligence_packages', $id, ['sent_at' => $sent->toDateTimeString(), 'versions' => json_decode($package->versions, true)]);

            return true;
        });
        abort_unless($confirmed, 409, 'No se pudo verificar la integridad del paquete.');

        return back();
    }
}
