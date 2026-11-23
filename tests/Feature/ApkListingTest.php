<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\InteractsWithApks;
use Tests\TestCase;

class ApkListingTest extends TestCase
{
    use InteractsWithApks;

    protected function setUp(): void
    {
        parent::setUp();

        $this->signIn();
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

    public function test_it_shows_the_upload_time_in_the_configured_timezone(): void
    {
        config(['app.timezone' => 'America/Bogota']);
        $this->storeApkAt('app-20261123-063934.apk', 'x', '2026-11-23 06:39:34 UTC');

        $this->get(route('apks.index'))->assertSee('23/11/2026 01:39');
    }

    public function test_it_shows_only_the_five_newest_apks_by_default(): void
    {
        $this->storeNumberedApks(12);

        $this->get(route('apks.index'))
            ->assertOk()
            ->assertSeeInOrder(['app12-', 'app11-', 'app10-', 'app09-', 'app08-'])
            ->assertDontSee('app07-')
            ->assertDontSee('apks__list--scroll', false);
    }

    public function test_it_shows_ten_apks_in_a_scrollable_list(): void
    {
        $this->storeNumberedApks(12);

        $this->get(route('apks.index', ['limit' => '10']))
            ->assertOk()
            ->assertSee('app03-')
            ->assertDontSee('app02-')
            ->assertSee('apks__list--scroll', false);
    }

    public function test_it_shows_every_apk_in_a_scrollable_list(): void
    {
        $this->storeNumberedApks(12);

        $this->get(route('apks.index', ['limit' => 'all']))
            ->assertOk()
            ->assertSee('app01-')
            ->assertSee('apks__list--scroll', false);
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function invalidLimits(): array
    {
        return [
            'numero no permitido' => [['limit' => '7']],
            'texto' => [['limit' => 'todos']],
            'vacio' => [['limit' => '']],
            'arreglo' => [['limit' => ['10']]],
        ];
    }

    /**
     * @param  array<string, mixed>  $query
     */
    #[DataProvider('invalidLimits')]
    public function test_it_falls_back_to_five_when_the_limit_is_not_valid(array $query): void
    {
        $this->storeNumberedApks(12);

        $this->get(route('apks.index', $query))
            ->assertOk()
            ->assertSee('app08-')
            ->assertDontSee('app07-');
    }

    public function test_the_selector_offers_the_three_options_and_marks_the_current_one(): void
    {
        $this->get(route('apks.index'))
            ->assertSeeInOrder(['Últimos 5', 'Últimos 10', 'Todos'])
            ->assertSee('value="5" selected', false)
            ->assertDontSee('value="10" selected', false);

        $this->get(route('apks.index', ['limit' => 'all']))
            ->assertSee('value="all" selected', false)
            ->assertDontSee('value="5" selected', false);
    }

    private function storeNumberedApks(int $count): void
    {
        foreach (range(1, $count) as $number) {
            $name = sprintf('app%02d-20260101-%06d.apk', $number, $number);

            $this->storeApkAt($name, 'x', sprintf('2026-01-01 00:00:%02d UTC', $number));
        }
    }

    private function storeApkAt(string $name, string $content, string $modifiedAt): void
    {
        $this->apkDisk()->put($name, $content);
        touch($this->apkDisk()->path($name), strtotime($modifiedAt));
    }
}
