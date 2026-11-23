<?php

namespace Tests\Unit;

use App\Services\StoredApk;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class StoredApkTest extends TestCase
{
    /**
     * @return array<string, array{int, string}>
     */
    public static function sizes(): array
    {
        return [
            'vacio' => [0, '0 B'],
            'bytes' => [512, '512 B'],
            'kilobyte exacto' => [1024, '1,0 KB'],
            'kilobytes con decimal' => [1536, '1,5 KB'],
            'megabytes' => [157_286_400, '150,0 MB'],
            'gigabytes' => [2_147_483_648, '2,0 GB'],
            'por encima de gigabytes' => [2_199_023_255_552, '2048,0 GB'],
        ];
    }

    #[DataProvider('sizes')]
    public function test_it_formats_the_size_in_a_human_readable_way(int $bytes, string $expected): void
    {
        $apk = new StoredApk('app-20261122-143005.apk', $bytes, CarbonImmutable::now());

        $this->assertSame($expected, $apk->humanSize());
    }
}
