<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\Concerns\InteractsWithApks;
use Tests\TestCase;

class ApkListingTest extends TestCase
{
    use InteractsWithApks;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->make());
    }

    public function test_it_shows_an_empty_state_when_there_are_no_apks(): void
    {
        $this->get(route('apks.index'))
            ->assertOk()
            ->assertSee('Todavía no hay archivos subidos.');
    }

    public function test_it_lists_apks_newest_first_with_size_date_and_download_link(): void
    {
        $this->storeApkAt('viejo-20260101-080000.apk', 'old', '2026-01-01 08:00:00');
        $this->storeApkAt('nuevo-20261122-143005.apk', 'new content', '2026-11-22 14:30:05');

        $this->get(route('apks.index'))
            ->assertOk()
            ->assertSeeInOrder(['nuevo-20261122-143005.apk', 'viejo-20260101-080000.apk'])
            ->assertSee('11 B')
            ->assertSee('22/11/2026 14:30')
            ->assertSee(route('apks.download', 'nuevo-20261122-143005.apk'), false);
    }

    public function test_it_ignores_files_that_are_not_managed_apks(): void
    {
        $this->apkDisk()->put('notas.txt', 'texto');
        $this->apkDisk()->put('sin-fecha.apk', 'binario');

        $this->get(route('apks.index'))
            ->assertOk()
            ->assertDontSee('notas.txt')
            ->assertDontSee('sin-fecha.apk')
            ->assertSee('Todavía no hay archivos subidos.');
    }

    private function storeApkAt(string $name, string $content, string $modifiedAt): void
    {
        $this->apkDisk()->put($name, $content);
        touch($this->apkDisk()->path($name), strtotime($modifiedAt));
    }
}
