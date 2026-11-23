<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

use function Laravel\Prompts\password;

final class CreateAccessUser extends Command
{
    private const MIN_PASSWORD_LENGTH = 12;

    protected $signature = 'apk:user {email : Correo con el que se inicia sesión}';

    protected $description = 'Crea o actualiza el usuario con acceso al gestor de APK';

    public function handle(): int
    {
        $email = (string) $this->argument('email');

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->components->error('El correo no es válido.');

            return self::FAILURE;
        }

        $secret = password(
            label: 'Contraseña',
            required: true,
            validate: fn (string $value): ?string => mb_strlen($value) < self::MIN_PASSWORD_LENGTH
                ? 'La contraseña debe tener al menos '.self::MIN_PASSWORD_LENGTH.' caracteres.'
                : null,
        );

        User::updateOrCreate(
            ['email' => $email],
            ['name' => Str::before($email, '@'), 'password' => $secret],
        );

        $this->components->info("Acceso configurado para {$email}.");

        return self::SUCCESS;
    }
}
