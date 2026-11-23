<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAccessUserTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'correct-horse-battery';

    public function test_it_creates_a_user_with_a_hashed_password(): void
    {
        $this->artisan('apk:user', ['email' => 'owner@example.com'])
            ->expectsQuestion('Contraseña', self::PASSWORD)
            ->expectsOutputToContain('Acceso configurado para owner@example.com.')
            ->assertSuccessful();

        $user = User::where('email', 'owner@example.com')->firstOrFail();

        $this->assertNotSame(self::PASSWORD, $user->password);
        $this->assertTrue(Hash::check(self::PASSWORD, $user->password));
    }

    public function test_it_updates_the_password_of_an_existing_user(): void
    {
        User::factory()->create(['email' => 'owner@example.com', 'password' => 'old-password-value']);

        $this->artisan('apk:user', ['email' => 'owner@example.com'])
            ->expectsQuestion('Contraseña', self::PASSWORD)
            ->assertSuccessful();

        $this->assertSame(1, User::count());
        $this->assertTrue(Hash::check(self::PASSWORD, User::firstOrFail()->password));
    }

    public function test_it_rejects_an_invalid_email(): void
    {
        $this->artisan('apk:user', ['email' => 'not-an-email'])
            ->expectsOutputToContain('El correo no es válido.')
            ->assertFailed();

        $this->assertSame(0, User::count());
    }

    public function test_it_rejects_a_password_that_is_too_short(): void
    {
        $this->artisan('apk:user', ['email' => 'owner@example.com'])
            ->expectsQuestion('Contraseña', 'corta')
            ->expectsOutputToContain('La contraseña debe tener al menos 12 caracteres.')
            ->assertFailed();

        $this->assertSame(0, User::count());
    }
}
