<?php

namespace App\Enums;

enum ApkListLimit: string
{
    case Five = '5';
    case Ten = '10';
    case All = 'all';

    public static function fromQuery(mixed $value): self
    {
        return is_string($value) ? (self::tryFrom($value) ?? self::Five) : self::Five;
    }

    public function maxItems(): ?int
    {
        return match ($this) {
            self::Five => 5,
            self::Ten => 10,
            self::All => null,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Five => 'Últimos 5',
            self::Ten => 'Últimos 10',
            self::All => 'Todos',
        };
    }

    public function scrolls(): bool
    {
        return $this !== self::Five;
    }
}
