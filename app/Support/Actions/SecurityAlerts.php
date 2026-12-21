<?php

namespace App\Support\Actions;

use App\Models\User;
use App\Support\Services\Inbox;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Throwable;

final class SecurityAlerts
{
    private const GROUPS = [
        'denials' => 'Accesos denegados e intentos fallidos',
        'privileges' => 'Cambios de permisos y recuperación de acceso',
    ];

    public static function run(): bool
    {
        if (! config('security.alerts.enabled')) {
            return true;
        }

        $minutes = (int) config('security.alerts.window_minutes');
        if ($minutes < 1 || $minutes > 1440) {
            throw new \InvalidArgumentException('La ventana de alertas debe durar entre 1 y 1440 minutos.');
        }
        $now = CarbonImmutable::now('UTC');
        $seconds = 60 * $minutes;
        $current = CarbonImmutable::createFromTimestampUTC(intdiv($now->timestamp, $seconds) * $seconds);
        $complete = true;
        foreach (self::GROUPS as $group => $title) {
            $threshold = (int) config("security.alerts.$group.threshold");
            $events = config("security.alerts.$group.events");
            if ($threshold < 1 || ! is_array($events) || ! $events) {
                throw new \InvalidArgumentException('Cada grupo requiere un umbral positivo y una lista de eventos.');
            }
            // Se vuelve a comprobar el intervalo anterior para incluir confirmaciones tardías y reintentos.
            foreach ([$current->subMinutes($minutes), $current] as $start) {
                $total = DB::table('audit_events')->whereIn('event', $events)
                    ->where('created_at', '>=', $start)->where('created_at', '<', $start->addMinutes($minutes))
                    ->where('created_at', '<=', $now)->count();
                if ($total < $threshold) {
                    continue;
                }

                $key = "security.$group.$minutes.$start->timestamp";
                $date = $start->format('d/m/Y H:i');
                $message = "$title. Se alcanzó el umbral de $threshold en el intervalo de $minutes min iniciado el $date UTC. Revisa la bitácora.";
                if (! self::notify($key, $message)) {
                    $complete = false;
                }
            }
        }

        return $complete;
    }

    private static function notify(string $key, string $message): bool
    {
        $recipients = User::role('oficial')->where('active', true)
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->pluck('id');
        if ($recipients->isEmpty()) {
            return false;
        }
        $complete = true;
        $existing = DB::table('notice_outbox')->whereIn('user_id', $recipients)->where('key', $key)->pluck('user_id');
        foreach ($recipients->diff($existing) as $id) {
            try {
                DB::transaction(static function () use ($id, $key, $message) {
                    $user = User::lockForUpdate()->find($id);
                    if ($user?->enabled() && $user->hasRole('oficial')) {
                        Inbox::send($id, $key, $message, '/bitacora');
                    }
                });
            } catch (Throwable) {
                // El programador debe informar del fallo sin exponer destinatarios ni detener otros avisos.
                $complete = false;
            }
        }

        return $complete;
    }
}
