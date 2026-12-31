<?php

namespace App\Support\Services;

use Illuminate\Support\Facades\DB;

final class SystemEventCoverage
{
    // Datos operativos efímeros. Los accesos y resultados de tareas se registran en Laravel.
    private const EXCLUDED = ['system_events', 'migrations', 'cache', 'cache_locks', 'sessions',
        'jobs', 'failed_jobs', 'job_batches', 'password_reset_tokens'];

    /** @return list<string> */
    public static function tables(): array
    {
        return DB::table('pg_catalog.pg_tables')->where('schemaname', 'public')
            ->whereNotIn('tablename', self::EXCLUDED)->orderBy('tablename')->pluck('tablename')->values()->all();
    }
}
