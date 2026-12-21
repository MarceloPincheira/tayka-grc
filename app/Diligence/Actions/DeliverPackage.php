<?php

namespace App\Diligence\Actions;

use App\Diligence\Data\DeliveryData;
use App\Diligence\Models\DeliveryPackage;
use App\Diligence\Services\PackageArchive;
use App\Models\User;
use App\Support\Services\Audit;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

final class DeliverPackage
{
    public function __construct(private PackageArchive $archive) {}

    public function download(User $actor, int $id): string
    {
        $package = DeliveryPackage::query()->findOrFail($id);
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
                DeliveryPackage::query()
                    ->whereKey($id)
                    ->whereNull('downloaded_at')
                    ->update(['downloaded_at' => now()]);
            }
            Audit::record('entrega.descarga', 'diligence_packages', $id);
        });

        return $bytes;
    }

    /** @param Closure(): DeliveryData $validate */
    public function confirm(User $actor, int $id, Closure $validate): void
    {
        $confirmed = DB::transaction(function () use ($actor, $id, $validate) {
            $package = DeliveryPackage::query()->lockForUpdate()->findOrFail($id);
            abort_unless($actor->id === $package->sender_id, 403);
            abort_if($package->sent_at !== null || ! $package->downloaded_at, 409);
            $this->archive->authorized($actor, $package);

            $sent = CarbonImmutable::parse($validate()->sent_at)->utc();
            if ($sent->lt(CarbonImmutable::parse($package->downloaded_at))) {
                throw ValidationException::withMessages([
                    'sent_at' => 'Indica la fecha de envío posterior a la descarga del paquete.',
                ]);
            }

            try {
                $this->archive->bytes($package);
            } catch (Throwable $e) {
                report($e);
                Audit::record('entrega.confirmacion.damaged', 'diligence_packages', $id);

                return false;
            }

            $package->forceFill(['sent_at' => $sent, 'confirmed_by' => $actor->id, 'updated_at' => now()])->save();
            Audit::record('entrega.confirmada', 'diligence_packages', $id, [
                'sent_at' => $sent->toDateTimeString(),
                'versions' => json_decode($package->versions, true),
            ]);

            return true;
        });

        // El rechazo ocurre tras confirmar la bitácora del intento fallido.
        abort_unless($confirmed, 409, 'No se pudo verificar la integridad del paquete.');
    }
}
