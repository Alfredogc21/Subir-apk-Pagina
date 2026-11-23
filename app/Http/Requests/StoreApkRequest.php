<?php

namespace App\Http\Requests;

use App\Rules\ValidApk;
use Illuminate\Foundation\Http\FormRequest;

final class StoreApkRequest extends FormRequest
{
    private const KB_PER_MB = 1024;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'apk' => [
                'bail',
                'required',
                'file',
                'extensions:apk',
                'max:'.config('apk.max_size_kb'),
                new ValidApk,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $maxSizeMb = round((int) config('apk.max_size_kb') / self::KB_PER_MB, 1);

        return [
            'apk.required' => 'Selecciona un archivo APK.',
            'apk.uploaded' => 'No se pudo subir el archivo. Puede superar el límite del servidor ('.ini_get('upload_max_filesize').').',
            'apk.file' => 'El archivo seleccionado no es válido.',
            'apk.extensions' => 'El archivo debe tener la extensión .apk.',
            'apk.max' => "El archivo no puede superar los {$maxSizeMb} MB.",
        ];
    }
}
