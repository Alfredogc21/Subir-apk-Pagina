<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\InteractsWithApks;
use Tests\TestCase;

class ApkAccessTest extends TestCase
{
    use InteractsWithApks;
    use RefreshDatabase;

    /**
     * @return array<string, array{string, string}>
     */
    public static function protectedRoutes(): array
    {
        return [
            'listado' => ['GET', '/'],
            'subida' => ['POST', '/apks'],
            'descarga' => ['GET', '/apks/app-20261122-143005.apk'],
        ];
    }

    #[DataProvider('protectedRoutes')]
    public function test_guests_are_asked_for_credentials(string $method, string $uri): void
    {
        $this->call($method, $uri)
            ->assertUnauthorized()
            ->assertHeader('WWW-Authenticate');
    }

    public function test_wrong_credentials_are_rejected(): void
    {
        User::factory()->create(['email' => 'owner@example.com', 'password' => 'correct-horse-battery']);

        $this->withHeaders($this->basicAuthHeader('owner@example.com', 'wrong-password'))
            ->get('/')
            ->assertUnauthorized();
    }

    public function test_valid_credentials_grant_access(): void
    {
        User::factory()->create(['email' => 'owner@example.com', 'password' => 'correct-horse-battery']);

        $this->withHeaders($this->basicAuthHeader('owner@example.com', 'correct-horse-battery'))
            ->get('/')
            ->assertOk();
    }

    public function test_responses_include_security_headers(): void
    {
        $this->actingAs(User::factory()->make())
            ->get('/')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'no-referrer');
    }

    /**
     * @return array<string, string>
     */
    private function basicAuthHeader(string $email, string $password): array
    {
        return ['Authorization' => 'Basic '.base64_encode("{$email}:{$password}")];
    }
}
