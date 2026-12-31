<?php

namespace App\Support\Services;

use Illuminate\Console\Events\CommandFinished;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Console\Events\ScheduledTaskStarting;
use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Queue\Events\JobAttempted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class SystemEvents
{
    /** @var list<array{request:string, source:string, actor:?int}> */
    private array $contexts = [];

    private bool $failedLogin = false;

    public function begin(string $source): void
    {
        $this->contexts[] = ['request' => Str::uuid()->toString(), 'source' => $source, 'actor' => null];
        $this->apply();
    }

    public function end(): void
    {
        array_pop($this->contexts);
        if (! $this->contexts) {
            $this->failedLogin = false;
        }
        $this->apply();
    }

    private function apply(): void
    {
        $context = $this->contexts[array_key_last($this->contexts)] ?? null;
        // Una conexión de escritura puede atender más de una solicitud o tarea.
        DB::selectOne("select set_config('tayka.actor_id', ?, false), set_config('tayka.request_id', ?, false), set_config('tayka.source', ?, false)",
            [(string) ($context['actor'] ?? ''), $context['request'] ?? '', $context['source'] ?? ''], false);
    }

    public function identify(?Authenticatable $user): void
    {
        $index = array_key_last($this->contexts);
        if (! $user || $index === null || $this->contexts[$index]['source'] !== 'web') {
            return;
        }
        $this->contexts[$index]['actor'] = (int) $user->getAuthIdentifier();
        $this->apply();
    }

    public function session(string $event, ?Authenticatable $user): void
    {
        $index = array_key_last($this->contexts);
        if ($index === null || $this->contexts[$index]['source'] !== 'web') {
            return;
        }
        if (! $user) {
            // Fortify puede lanzar el evento dentro de la transacción de MFA que luego revierte.
            $this->failedLogin = true;

            return;
        }
        $this->identify($user);
        $this->record($event, 'session', 'web', 'ok');
    }

    public function request(string $route, string $method, int $status, bool $denied, bool $failed, bool $actorSupplied): void
    {
        // La identidad local puede haberse establecido dentro de una transacción ya revertida.
        $this->apply();
        if ($actorSupplied) {
            $this->record('request.identity_ignored', 'route', $route, 'denied', 'untrusted_actor', compact('method'));
        }
        if ($this->failedLogin) {
            $this->record('session.failed', 'session', 'web', 'denied', 'authentication_failed');
            $denied = true;
        }
        $result = $denied ? 'denied' : ($failed ? 'failed' : 'ok');
        $reason = $denied ? 'access_denied' : ($failed ? 'request_failed' : null);
        $this->record('request.completed', 'route', $route, $result, $reason, compact('status', 'method'));
    }

    public function scheduled(CommandStarting|CommandFinished|ScheduledTaskStarting|ScheduledTaskFinished|ScheduledTaskFailed $event): void
    {
        // Los comandos se ejecutan en un proceso hijo. Las devoluciones de llamada usan el del planificador.
        if ($event instanceof CommandStarting || $event instanceof CommandFinished) {
            $name = $event->command;
            if (! in_array($name, ['revision:avisar', 'cumplimiento:procesar', 'cumplimiento:conciliar', 'grc:revisar-entregas',
                'grc:revisar-riesgos', 'tayka:alertas-seguridad', 'tayka:avisos', 'tayka:revisiones'], true)) {
                return;
            }
            $start = $event instanceof CommandStarting;
            $failed = $event instanceof CommandFinished && $event->exitCode !== 0;
        } else {
            if (! $event->task instanceof CallbackEvent) {
                return;
            }
            $name = $event->task->description === 'tayka:recordatorios' ? 'tayka:recordatorios' : 'callback';
            $start = $event instanceof ScheduledTaskStarting;
            $failed = $event instanceof ScheduledTaskFailed || ($event->task->exitCode ?? 0) !== 0;
        }
        if ($start) {
            $this->begin('scheduler');
        } elseif (($this->contexts[array_key_last($this->contexts)]['source'] ?? null) === 'scheduler') {
            try {
                $this->record('job.completed', 'job', $name, $failed ? 'failed' : 'ok', $failed ? 'job_failed' : null);
            } finally {
                $this->end();
            }
        }
    }

    public function job(JobAttempted $event): void
    {
        $index = array_key_last($this->contexts);
        if ($index === null || $this->contexts[$index]['source'] !== 'queue') {
            return;
        }
        try {
            $name = $event->job->resolveQueuedJobClass();
            $job = preg_match('/^App\\\\[a-zA-Z0-9_\\\\]+$/D', $name) ? $name : 'queue';
            $id = $event->job->uuid();
            $details = Str::isUuid($id) ? ['job_id' => $id] : [];
            $success = $event->successful();
            $this->record('job.completed', 'job', $job, $success ? 'ok' : 'failed', $success ? null : 'job_failed', $details);
        } finally {
            $this->end();
        }
    }

    /** @param array<string,int|string> $details */
    private function record(string $event, string $type, string $object, string $result, ?string $reason = null, array $details = []): void
    {
        DB::selectOne('select tayka_append_event(?,?,?,?,?,?::jsonb)', [
            $event, $type, $object, $result, $reason, json_encode((object) $details, JSON_THROW_ON_ERROR),
        ], false);
    }
}
