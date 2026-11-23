<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use ZipArchive;

final class ValidApk implements ValidationRule
{
    private const MANIFEST_ENTRY = 'AndroidManifest.xml';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $this->containsManifest($value->getRealPath())) {
            $fail('El archivo no es un APK válido.');
        }
    }

    private function containsManifest(string|false $path): bool
    {
        if ($path === false) {
            return false;
        }

        $archive = new ZipArchive;

        if ($archive->open($path, ZipArchive::RDONLY) !== true) {
            return false;
        }

        $found = $archive->locateName(self::MANIFEST_ENTRY) !== false;
        $archive->close();

        return $found;
    }
}
