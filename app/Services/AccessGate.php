<?php

namespace App\Services;

use Illuminate\Http\Request;

final class AccessGate
{
    public const SESSION_KEY = 'apk.access';

    public function __construct(private readonly LoginThrottle $throttle) {}

    public function isConfigured(): bool
    {
        return $this->configuredPassword() !== '';
    }

    public function blockedFor(string $client): int
    {
        return $this->throttle->blockedFor($client);
    }

    public function attempt(string $client, string $password): AccessAttempt
    {
        return $this->throttle->exclusive(
            $client,
            fn (): AccessAttempt => $this->verify($client, $password),
        );
    }

    public function grant(Request $request): void
    {
        $request->session()->regenerate();
        $request->session()->put(self::SESSION_KEY, $this->sessionToken());
    }

    public function revoke(Request $request): void
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    public function isGranted(Request $request): bool
    {
        $token = $request->session()->get(self::SESSION_KEY);

        return $this->isConfigured() && is_string($token) && hash_equals($this->sessionToken(), $token);
    }

    private function verify(string $client, string $password): AccessAttempt
    {
        $blockedFor = $this->throttle->blockedFor($client);

        if ($blockedFor > 0) {
            return AccessAttempt::blocked($blockedFor);
        }

        if ($this->passwordMatches($password)) {
            $this->throttle->reset($client);

            return AccessAttempt::success();
        }

        $attemptsLeft = $this->throttle->registerFailure($client);

        return $attemptsLeft > 0
            ? AccessAttempt::failure($attemptsLeft)
            : AccessAttempt::blocked(LoginThrottle::LOCKOUT_SECONDS);
    }

    private function passwordMatches(string $candidate): bool
    {
        $expected = $this->configuredPassword();

        return $expected !== '' && hash_equals(hash('sha256', $expected), hash('sha256', $candidate));
    }

    private function configuredPassword(): string
    {
        return (string) config('apk.access_password');
    }

    private function sessionToken(): string
    {
        return hash_hmac('sha256', $this->configuredPassword(), (string) config('app.key'));
    }
}
