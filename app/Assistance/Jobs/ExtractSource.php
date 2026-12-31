<?php

namespace App\Assistance\Jobs;

use App\Assistance\Policies\IntakePolicy;
use App\Assistance\Services\DocumentReader;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Auth;
use Throwable;

final class ExtractSource implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 75;

    public function __construct(public int $actorId, public int $sourceId) {}

    public function handle(DocumentReader $reader): void
    {
        $actor = User::findOrFail($this->actorId);
        $source = IntakePolicy::source($actor, $this->sourceId, 'upload');
        if ($source->status !== 'queued') {
            return;
        }
        try {
            $source->details = $reader->read($source->format, $source->bytes());
            $source->status = $source->details['status'];
        } catch (Throwable) {
            $source->status = 'unreadable';
        }
        IntakePolicy::source($actor->refresh(), $source->id, 'upload');
        $source->save();
        $previous = Auth::user();
        Auth::setUser($actor);
        try {
            Audit::record('intake.extract', 'intake_source', $source->id, ['status' => $source->status]);
        } finally {
            $previous ? Auth::setUser($previous) : Auth::forgetGuards();
        }
    }
}
