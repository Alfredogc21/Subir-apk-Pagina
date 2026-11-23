<?php

namespace Tests\Feature;

use App\Services\AccessGate;
use App\Services\LoginThrottle;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\InteractsWithApks;
use Tests\TestCase;

class ApkAccessTest extends TestCase
{
    use InteractsWithApks;

    protected function setUp(): void
    {
        parent::setUp();

        config(['apk.access_password' => self::ACCESS_PASSWORD]);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function protectedRoutes(): array
    {
        return [
            'listado' => ['GET', '/'],
            'subida' => ['POST', '/apks'],
            'descarga' => ['GET', '/apks/app-20261122-143005.apk'],
            'salida' => ['POST', '/logout'],
        ];
    }

    #[DataProvider('protectedRoutes')]
    public function test_guests_are_redirected_to_the_login_page(string $method, string $uri): void
    {
        $this->call($method, $uri)->assertRedirect(route('login'));
    }

    public function test_the_login_page_asks_for_the_password(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Contraseña')
            ->assertDontSee('Demasiados intentos');
    }

    public function test_signed_in_visitors_skip_the_login_page(): void
    {
        $this->signIn();

        $this->get(route('login'))->assertRedirect(route('apks.index'));
    }

    public function test_the_correct_password_grants_access(): void
    {
        $this->post(route('login.store'), ['password' => self::ACCESS_PASSWORD])
            ->assertRedirect(route('apks.index'))
            ->assertSessionHas(AccessGate::SESSION_KEY);

        $this->get(route('apks.index'))->assertOk();
    }

    public function test_the_visitor_returns_to_the_page_they_asked_for(): void
    {
        $url = route('apks.download', 'mi-app-20261122-143005.apk');

        $this->get($url)->assertRedirect(route('login'));

        $this->post(route('login.store'), ['password' => self::ACCESS_PASSWORD])->assertRedirect($url);
    }

    public function test_changing_the_password_closes_the_open_sessions(): void
    {
        $this->signIn();
        $this->get(route('apks.index'))->assertOk();

        config(['apk.access_password' => 'another-secret-value']);

        $this->get(route('apks.index'))->assertRedirect(route('login'));
    }

    public function test_a_wrong_password_reports_the_attempts_left(): void
    {
        $this->post(route('login.store'), ['password' => 'wrong'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['password' => 'Contraseña incorrecta. Te quedan 2 intentos.'])
            ->assertSessionMissing(AccessGate::SESSION_KEY);

        $this->post(route('login.store'), ['password' => 'wrong'])
            ->assertSessionHasErrors(['password' => 'Contraseña incorrecta. Te queda 1 intento.']);
    }

    public function test_the_third_failure_blocks_the_visitor_for_ten_minutes(): void
    {
        $this->freezeTime();
        $this->failLogin(LoginThrottle::MAX_ATTEMPTS);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Demasiados intentos fallidos')
            ->assertSee('10:00');
    }

    public function test_the_correct_password_is_rejected_while_blocked(): void
    {
        $this->freezeTime();
        $this->failLogin(LoginThrottle::MAX_ATTEMPTS);

        $this->post(route('login.store'), ['password' => self::ACCESS_PASSWORD])
            ->assertRedirect(route('login'))
            ->assertSessionMissing(AccessGate::SESSION_KEY);

        $this->get(route('apks.index'))->assertRedirect(route('login'));
    }

    public function test_the_block_lasts_exactly_ten_minutes(): void
    {
        $this->freezeTime();
        $this->failLogin(LoginThrottle::MAX_ATTEMPTS);

        $this->travel(LoginThrottle::LOCKOUT_SECONDS - 1)->seconds();
        $this->post(route('login.store'), ['password' => self::ACCESS_PASSWORD])
            ->assertSessionMissing(AccessGate::SESSION_KEY);

        $this->travel(1)->seconds();
        $this->post(route('login.store'), ['password' => self::ACCESS_PASSWORD])
            ->assertRedirect(route('apks.index'))
            ->assertSessionHas(AccessGate::SESSION_KEY);
    }

    public function test_the_attempts_start_over_once_the_block_expires(): void
    {
        $this->freezeTime();
        $this->failLogin(LoginThrottle::MAX_ATTEMPTS);

        $this->travel(LoginThrottle::LOCKOUT_SECONDS)->seconds();

        $this->post(route('login.store'), ['password' => 'wrong'])
            ->assertSessionHasErrors(['password' => 'Contraseña incorrecta. Te quedan 2 intentos.']);
    }

    public function test_a_successful_login_resets_the_failed_attempts(): void
    {
        $this->failLogin(2);
        $this->post(route('login.store'), ['password' => self::ACCESS_PASSWORD]);
        $this->post(route('logout'));

        $this->post(route('login.store'), ['password' => 'wrong'])
            ->assertSessionHasErrors(['password' => 'Contraseña incorrecta. Te quedan 2 intentos.']);
    }

    public function test_blocks_are_tracked_per_client(): void
    {
        $this->failLogin(LoginThrottle::MAX_ATTEMPTS);

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])
            ->post(route('login.store'), ['password' => self::ACCESS_PASSWORD])
            ->assertRedirect(route('apks.index'));
    }

    public function test_an_empty_password_is_not_counted_as_an_attempt(): void
    {
        $this->post(route('login.store'), ['password' => ''])
            ->assertSessionHasErrors(['password' => 'Escribe la contraseña.']);

        $this->post(route('login.store'), ['password' => 'wrong'])
            ->assertSessionHasErrors(['password' => 'Contraseña incorrecta. Te quedan 2 intentos.']);
    }

    /**
     * @return array<string, array{string|null}>
     */
    public static function missingPasswords(): array
    {
        return [
            'sin definir' => [null],
            'vacia' => [''],
        ];
    }

    #[DataProvider('missingPasswords')]
    public function test_access_stays_closed_when_no_password_is_configured(?string $configured): void
    {
        config(['apk.access_password' => $configured]);

        $this->get(route('login'))->assertStatus(503);

        $this->post(route('login.store'), ['password' => 'anything'])
            ->assertStatus(503)
            ->assertSessionMissing(AccessGate::SESSION_KEY);
    }

    public function test_logging_out_closes_the_session(): void
    {
        $this->signIn();

        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->get(route('apks.index'))->assertRedirect(route('login'));
    }

    public function test_responses_include_security_headers(): void
    {
        $this->signIn();

        $this->get(route('apks.index'))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'no-referrer');
    }

    private function failLogin(int $times): void
    {
        for ($attempt = 0; $attempt < $times; $attempt++) {
            $this->post(route('login.store'), ['password' => 'wrong']);
        }
    }
}
