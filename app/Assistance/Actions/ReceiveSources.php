<?php

namespace App\Assistance\Actions;

use App\Assistance\Data\UploadData;
use App\Assistance\Jobs\ExtractSource;
use App\Assistance\Models\IntakeBatch;
use App\Assistance\Models\IntakeSource;
use App\Assistance\Services\SourceArchive;
use App\Identity\Models\Company;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

final class ReceiveSources
{
    public function execute(User $actor, UploadData $upload): int
    {
        abort_unless($actor->allows('manage', 'exchange', null, $upload->company, 'intake.upload') && Company::whereKey($upload->company)->exists(), 403);
        $files = [];
        $size = 0;
        $add = function (string $path, string $bytes, bool $nested = false) use (&$files, &$size) {
            $format = SourceArchive::detect($bytes);
            $size += strlen($bytes);
            if (($nested && $format === 'zip') || $size > 30000000 || count($files) >= 100 || isset($files[$path])) {
                SourceArchive::unsafe();
            }
            $files[$path] = compact('format', 'bytes');
        };
        foreach ($upload->files as $i => $file) {
            $path = SourceArchive::path($upload->paths[$i] ?? $file->getClientOriginalName());
            $bytes = $file->get();
            $add($path, $bytes);
            if ($files[$path]['format'] === 'zip') {
                foreach (SourceArchive::entries($bytes) as $name => $data) {
                    $add(SourceArchive::path("$path/$name"), $data, true);
                }
            }
        }
        $keys = [];
        try {
            $batch = DB::transaction(function () use ($actor, $upload, $files, &$keys) {
                $batch = new IntakeBatch;
                $batch->company_id = $upload->company;
                $batch->user_id = $actor->id;
                $batch->save();
                foreach ($files as $path => $entry) {
                    $source = new IntakeSource;
                    $source->path = (string) $path;
                    $source->object_key = $keys[] = 'intake/'.$batch->id.'/'.Str::uuid();
                    $source->sha256 = hash('sha256', $entry['bytes']);
                    $source->format = $entry['format'];
                    Storage::disk('private')->put($source->object_key, Crypt::encryptString(base64_encode($entry['bytes'])));
                    $batch->sources()->save($source);
                }
                Audit::record('intake.received', 'intake_batch', $batch->id, ['company_id' => $upload->company, 'count' => count($files)]);

                return $batch;
            });
        } catch (Throwable $error) {
            Storage::disk('private')->delete($keys);
            throw $error;
        }
        foreach ($batch->sources()->pluck('id') as $id) {
            ExtractSource::dispatch($actor->id, $id)->afterCommit();
        }

        return $batch->id;
    }
}
