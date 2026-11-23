<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\Cache;

final class LoginThrottle
{
    public const MAX_ATTEMPTS = 3;

    public const LOCKOUT_SECONDS = 600;

    private const MUTEX_SECONDS = 10;

    private const MUTEX_WAIT_SECONDS = 2;

    /**
     * Serializa los intentos de un mismo cliente para que las peticiones en paralelo no evadan el contador.
     */
    public function exclusive(string $client, Closure $callback): mixed
    {
        return Cache::lock($this->key($client, 'mutex'), self::MUTEX_SECONDS)
            ->block(self::MUTEX_WAIT_SECONDS, $callback);
    }

    public function blockedFor(string $client): int
    {
        $until = (int) Cache::get($this->key($client, 'blocked-until'), 0);

        return max(0, $until - now()->getTimestamp());
    }

    /**
     * Devuelve los intentos que le quedan al cliente; 0 si quedó bloqueado.
     */
    public function registerFailure(string $client): int
    {
        $failures = (int) Cache::get($this->key($client, 'failures'), 0) + 1;

        if ($failures >= self::MAX_ATTEMPTS) {
            $this->reset($client);
            $this->block($client);

            return 0;
        }

        Cache::put($this->key($client, 'failures'), $failures, self::LOCKOUT_SECONDS);

        return self::MAX_ATTEMPTS - $failures;
    }

    public function reset(string $client): void
    {
        Cache::forget($this->key($client, 'failures'));
    }

    private function block(string $client): void
    {
        $until = now()->addSeconds(self::LOCKOUT_SECONDS)->getTimestamp();

        Cache::put($this->key($client, 'blocked-until'), $until, self::LOCKOUT_SECONDS);
    }

    private function key(string $client, string $name): string
    {
        return 'login:'.sha1($client).':'.$name;
    }
}
