<?php

namespace App\Services;

final readonly class AccessAttempt
{
    private function __construct(
        public bool $granted,
        public int $attemptsLeft = 0,
        public int $blockedForSeconds = 0,
    ) {}

    public static function success(): self
    {
        return new self(granted: true);
    }

    public static function failure(int $attemptsLeft): self
    {
        return new self(granted: false, attemptsLeft: $attemptsLeft);
    }

    public static function blocked(int $seconds): self
    {
        return new self(granted: false, blockedForSeconds: $seconds);
    }

    public function isBlocked(): bool
    {
        return $this->blockedForSeconds > 0;
    }
}
