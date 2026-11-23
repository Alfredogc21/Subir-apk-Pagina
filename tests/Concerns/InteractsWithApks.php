<?php

namespace Tests\Concerns;

use App\Services\ApkStorage;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

trait InteractsWithApks
{
    protected function setUpInteractsWithApks(): void
    {
        $this->withoutVite();
        Storage::fake(ApkStorage::DISK);
    }

    protected function apkDisk(): FilesystemAdapter
    {
        return Storage::disk(ApkStorage::DISK);
    }

    protected function apkUpload(string $name = 'app-release.apk'): UploadedFile
    {
        return $this->zipUpload($name, ['AndroidManifest.xml' => '<manifest/>']);
    }

    /**
     * @param  array<string, string>  $entries
     */
    protected function zipUpload(string $name, array $entries): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'apk');
        $archive = new ZipArchive;
        $archive->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        foreach ($entries as $entry => $content) {
            $archive->addFromString($entry, $content);
        }

        $archive->close();
        $content = file_get_contents($path);
        unlink($path);

        return UploadedFile::fake()->createWithContent($name, $content);
    }
}
