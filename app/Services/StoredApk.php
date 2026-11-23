<?php

namespace App\Services;

use Carbon\CarbonImmutable;

final readonly class StoredApk
{
    private const SIZE_UNITS = ['B', 'KB', 'MB', 'GB'];

    private const BYTES_PER_UNIT = 1024;

    public function __construct(
        public string $name,
        public int $size,
        public CarbonImmutable $uploadedAt,
    ) {}

    public function humanSize(): string
    {
        $value = (float) $this->size;
        $unit = 0;

        while ($value >= self::BYTES_PER_UNIT && $unit < count(self::SIZE_UNITS) - 1) {
            $value /= self::BYTES_PER_UNIT;
            $unit++;
        }

        $decimals = $unit === 0 ? 0 : 1;

        return number_format($value, $decimals, ',', '').' '.self::SIZE_UNITS[$unit];
    }
}
