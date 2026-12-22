<?php

namespace App\Review\Services;

use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;

final class DocumentVotes
{
    /** La versión ya está bloqueada. La primera decisión fija el umbral. */
    public static function approve(User $actor, object $version, ?string $comment): bool
    {
        $votes = DB::table('review_votes')->where('version_id', $version->id);
        $first = $votes->first();
        $rule = DB::table('review_rules')->where(['company_id' => $version->company_id, 'kind' => $version->kind])->first();
        $required = $first->required ?? $rule->count ?? 1;
        $independent = $first->independent ?? $rule->independent ?? false;
        abort_if($independent && $actor->id === $version->author_id, 403);
        abort_if(($first && $first->sha256 !== $version->sha256) || (clone $votes)->where('user_id', $actor->id)->exists(), 409);
        DB::table('review_votes')->insert(['version_id' => $version->id, 'user_id' => $actor->id, 'sha256' => $version->sha256, 'required' => $required, 'independent' => $independent, 'comment' => $comment === null ? null : encrypt($comment), 'created_at' => now()]);
        Audit::record('review.vote', 'document_version', $version->id, ['required' => $required]);

        return $votes->count() >= $required;
    }
}
