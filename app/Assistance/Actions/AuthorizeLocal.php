<?php

namespace App\Assistance\Actions;

use App\Assistance\Models\LocalSession;
use App\Assistance\Policies\LocalPolicy;
use App\Mcp\Services\Connector;
use App\Models\User;
use App\Support\Services\Audit;
use App\Support\Services\SystemEvents;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class AuthorizeLocal
{
    public function __construct(private LocalPolicy $policy) {}

    /** @return array<string,string> */
    public function start(string $client): array
    {
        abort_if(app()->isProduction() && ! str_starts_with(Connector::issuer(), 'https://'), 403);
        $secret = bin2hex(random_bytes(32));
        $session = new LocalSession;
        $session->client = $client;
        $session->code = bin2hex(random_bytes(16));
        $session->verifier = hash('sha256', $secret);
        $session->destination = Connector::issuer();
        $session->expires_at = now()->addMinutes(5);
        $session->save();

        return ['code' => $session->code, 'secret' => $secret];
    }

    /** @param array<string,mixed> $values */
    public function configure(User $actor, array $values): void
    {
        abort_unless($this->policy->administer($actor), 403);
        DB::transaction(function () use ($values) {
            $id = $values['account'];
            abort_unless(User::whereKey($id)->exists(), 404);
            $client = $values['client'];
            DB::table('local_rules')->upsert([['user_id' => $id, 'client' => $client, 'operations' => json_encode($values['operations']), 'classes' => json_encode($values['classes'])]], ['user_id', 'client']);
            Audit::record('local.policy', 'user', $id, $values);
        });
    }

    public function pending(string $code): LocalSession
    {
        return LocalSession::where('code', $code)->whereNull('revoked_at')->whereNull('user_id')
            ->where('destination', Connector::issuer())->where('expires_at', '>', now())->lockForUpdate()->firstOrFail();
    }

    /** @param array<string,mixed> $values */
    public function consent(User $actor, array $values): void
    {
        DB::transaction(function () use ($actor, $values) {
            $session = $this->pending($values['code']);
            $rule = $this->policy->rule($actor, $session->client);
            if ($values['accept']) {
                abort_unless($actor->enabled() && $actor->hasEnabledTwoFactorAuthentication() && $values['operations'] && $values['classes']
                    && ! array_diff($values['operations'], $rule['operations']) && ! array_diff($values['classes'], $rule['classes']), 403);
                $session->user_id = $actor->id;
                $session->session_version = $actor->session_version;
                $session->operations = $values['operations'];
                $session->classes = $values['classes'];
            } else {
                $session->revoked_at = now();
            }
            $session->save();
            Audit::record('local.consent', 'local_session', $session->id, ['client' => $session->client, 'permissions' => $session->operations, 'classes' => $session->classes], $values['accept'] ? 'ok' : 'denied');
        });
    }

    /** @return array<string,mixed> */
    public function exchange(string $secret): array
    {
        $previous = Auth::user();
        $session = null;
        try {
            Auth::forgetGuards();

            return DB::transaction(function () use ($secret, &$session) {
                $session = LocalSession::where('verifier', hash('sha256', $secret))->lockForUpdate()->first();
                $actor = $session?->user_id ? User::find($session->user_id) : null;
                if ($actor) {
                    Auth::setUser($actor);
                }
                abort_unless($session && ! $session->revoked_at && $session->expires_at->isFuture(), 401);
                if (! $session->user_id) {
                    return [];
                }
                abort_unless($actor && $this->policy->current($actor, $session), 401);
                $rule = $this->policy->rule($actor, $session->client);
                abort_unless(array_intersect($rule['operations'], $session->operations)
                    && array_intersect($rule['classes'], $session->classes), 401);

                app(SystemEvents::class)->identify($actor);
                $token = bin2hex(random_bytes(32));
                $session->digest = hash('sha256', $token);
                $session->verifier = null;
                $session->expires_at = now()->addDays(30);
                $session->save();
                Audit::record('local.exchange', 'local_session', $session->id, ['client' => $session->client]);

                return ['id' => $session->id, 'access_token' => $token];
            });
        } catch (HttpExceptionInterface $failure) {
            Audit::record('local.exchange', 'local_session', $session->id ?? 0, ['client' => $session?->client], 'denied');
            throw $failure;
        } finally {
            $previous ? Auth::setUser($previous) : Auth::forgetGuards();
        }
    }

    public function revoke(User $actor, int $id): void
    {
        DB::transaction(function () use ($actor, $id) {
            $session = LocalSession::where('user_id', $actor->id)->lockForUpdate()->findOrFail($id);
            $session->revoked_at = now();
            $session->save();
            Audit::record('local.revoked', 'local_session', $id, ['client' => $session->client], 'ok');
        });
    }
}
