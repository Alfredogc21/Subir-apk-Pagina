<?php

namespace Tests\Feature;

use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\InteractsWithApks;
use Tests\TestCase;

class ApkDownloadTest extends TestCase
{
    use InteractsWithApks;

    private const STORED_NAME = 'mi-app-20261122-143005.apk';

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->make());
    }

    public function test_it_downloads_a_stored_apk_as_an_attachment(): void
    {
        $this->apkDisk()->put(self::STORED_NAME, 'binary-content');

        $response = $this->get(route('apks.download', self::STORED_NAME))
            ->assertOk()
            ->assertDownload(self::STORED_NAME)
            ->assertHeader('Content-Type', 'application/vnd.android.package-archive');

        $this->assertSame('binary-content', $response->streamedContent());
    }

    public function test_it_returns_not_found_for_a_missing_apk(): void
    {
        $this->get(route('apks.download', self::STORED_NAME))->assertNotFound();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unmanagedNames(): array
    {
        return [
            'archivo ajeno' => ['notas.txt'],
            'sin fecha' => ['app.apk'],
            'mayusculas' => ['APP-20261122-143005.apk'],
            'recorrido de carpetas' => ['..%2F..%2F.env'],
        ];
    }

    #[DataProvider('unmanagedNames')]
    public function test_it_never_serves_names_outside_the_generated_format(string $name): void
    {
        $this->apkDisk()->put('notas.txt', 'texto');
        $this->apkDisk()->put('app.apk', 'binario');
        $this->apkDisk()->put('APP-20261122-143005.apk', 'binario');

        $this->get("/apks/{$name}")->assertNotFound();
    }
}
