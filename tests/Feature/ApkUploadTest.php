<?php

namespace Tests\Feature;

use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\InteractsWithApks;
use Tests\TestCase;

class ApkUploadTest extends TestCase
{
    use InteractsWithApks;

    protected function setUp(): void
    {
        parent::setUp();

        $this->signIn();
    }

    public function test_it_stores_a_valid_apk_with_a_sanitized_unique_name(): void
    {
        $this->travelTo(Carbon::create(2026, 11, 22, 14, 30, 5));

        $this->post(route('apks.store'), ['apk' => $this->apkUpload('Mi App_v1.2.apk')])
            ->assertRedirect(route('apks.index'))
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        $this->apkDisk()->assertExists('mi-app-v12-20261122-143005.apk');
    }

    public function test_it_uses_a_fallback_name_when_the_original_has_no_usable_characters(): void
    {
        $this->travelTo(Carbon::create(2026, 11, 22, 14, 30, 5));

        $this->post(route('apks.store'), ['apk' => $this->apkUpload('%%%.apk')])
            ->assertSessionHasNoErrors();

        $this->apkDisk()->assertExists('app-20261122-143005.apk');
    }

    public function test_it_requires_a_file(): void
    {
        $this->post(route('apks.store'))
            ->assertSessionHasErrors(['apk' => 'Selecciona un archivo APK.']);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function nonApkNames(): array
    {
        return [
            'imagen' => ['photo.png'],
            'script' => ['script.php'],
            'zip' => ['archive.zip'],
            'sin extension' => ['apk'],
        ];
    }

    #[DataProvider('nonApkNames')]
    public function test_it_rejects_files_without_the_apk_extension(string $name): void
    {
        $upload = $this->zipUpload($name, ['AndroidManifest.xml' => '<manifest/>']);

        $this->post(route('apks.store'), ['apk' => $upload])
            ->assertSessionHasErrors(['apk' => 'El archivo debe tener la extensión .apk.']);

        $this->assertSame([], $this->apkDisk()->allFiles());
    }

    public function test_it_rejects_a_file_that_is_not_a_zip_archive(): void
    {
        $upload = UploadedFile::fake()->create('fake.apk', 10);

        $this->post(route('apks.store'), ['apk' => $upload])
            ->assertSessionHasErrors(['apk' => 'El archivo no es un APK válido.']);

        $this->assertSame([], $this->apkDisk()->allFiles());
    }

    public function test_it_rejects_a_zip_archive_without_android_manifest(): void
    {
        $upload = $this->zipUpload('app.apk', ['classes.dex' => 'dex']);

        $this->post(route('apks.store'), ['apk' => $upload])
            ->assertSessionHasErrors(['apk' => 'El archivo no es un APK válido.']);

        $this->assertSame([], $this->apkDisk()->allFiles());
    }

    public function test_it_rejects_apks_above_the_configured_limit(): void
    {
        config(['apk.max_size_kb' => 512]);

        $upload = $this->zipUpload('big.apk', [
            'AndroidManifest.xml' => '<manifest/>',
            'assets/blob.bin' => random_bytes(600 * 1024),
        ]);

        $this->post(route('apks.store'), ['apk' => $upload])
            ->assertSessionHasErrors(['apk' => 'El archivo no puede superar los 0.5 MB.']);

        $this->assertSame([], $this->apkDisk()->allFiles());
    }

    public function test_it_answers_json_uploads_with_the_redirect_target_and_keeps_the_status_message(): void
    {
        $this->postJson(route('apks.store'), ['apk' => $this->apkUpload('app.apk')])
            ->assertOk()
            ->assertExactJson(['redirect' => route('apks.index')])
            ->assertSessionHas('status');

        $this->assertCount(1, $this->apkDisk()->allFiles());
    }

    public function test_it_answers_json_uploads_with_validation_errors(): void
    {
        $this->postJson(route('apks.store'))
            ->assertUnprocessable()
            ->assertJsonPath('errors.apk.0', 'Selecciona un archivo APK.');
    }

    public function test_it_explains_when_the_request_exceeds_the_server_limit(): void
    {
        $postMaxSize = ini_parse_quantity(ini_get('post_max_size'));

        if ($postMaxSize <= 0) {
            $this->markTestSkipped('post_max_size no tiene límite en este entorno.');
        }

        $this->withServerVariables(['CONTENT_LENGTH' => $postMaxSize + 1])
            ->post(route('apks.store'))
            ->assertStatus(413)
            ->assertSee('El archivo supera el límite de subida del servidor');
    }

    public function test_it_answers_json_with_the_server_limit_when_the_request_is_too_large(): void
    {
        $postMaxSize = ini_parse_quantity(ini_get('post_max_size'));

        if ($postMaxSize <= 0) {
            $this->markTestSkipped('post_max_size no tiene límite en este entorno.');
        }

        $this->withServerVariables(['CONTENT_LENGTH' => $postMaxSize + 1])
            ->postJson(route('apks.store'))
            ->assertStatus(413)
            ->assertJsonPath('message', 'El archivo supera el límite de subida del servidor ('.ini_get('post_max_size').').');
    }
}
