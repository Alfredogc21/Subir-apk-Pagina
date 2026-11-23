<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ApkStorage
{
    public const DISK = 'apks';

    public const FILENAME_PATTERN = '[a-z0-9-]+-\d{8}-\d{6}\.apk';

    private const MIME_TYPE = 'application/vnd.android.package-archive';

    private const MAX_SLUG_LENGTH = 80;

    private const FALLBACK_SLUG = 'app';

    public function store(UploadedFile $file): string
    {
        $name = $this->buildName($file->getClientOriginalName());

        $this->disk()->putFileAs('', $file, $name);

        return $name;
    }

    /**
     * @return Collection<int, StoredApk>
     */
    public function latest(?int $limit = null): Collection
    {
        $disk = $this->disk();

        return collect($disk->files())
            ->filter(fn (string $name): bool => $this->isValidName($name))
            ->map(fn (string $name): StoredApk => new StoredApk(
                name: $name,
                size: $disk->size($name),
                uploadedAt: CarbonImmutable::createFromTimestamp(
                    $disk->lastModified($name),
                    config('app.timezone'),
                ),
            ))
            ->sortByDesc(fn (StoredApk $apk): int => $apk->uploadedAt->getTimestamp())
            ->values()
            ->when($limit !== null, fn (Collection $apks): Collection => $apks->take($limit));
    }

    public function exists(string $name): bool
    {
        return $this->isValidName($name) && $this->disk()->exists($name);
    }

    public function download(string $name): StreamedResponse
    {
        return $this->disk()->download($name, $name, ['Content-Type' => self::MIME_TYPE]);
    }

    private function isValidName(string $name): bool
    {
        return preg_match('/^'.self::FILENAME_PATTERN.'$/D', $name) === 1;
    }

    private function buildName(string $originalName): string
    {
        $slug = Str::slug(pathinfo($originalName, PATHINFO_FILENAME));
        $slug = rtrim(Str::limit($slug, self::MAX_SLUG_LENGTH, ''), '-');

        return sprintf('%s-%s.apk', $slug ?: self::FALLBACK_SLUG, now()->format('Ymd-His'));
    }

    private function disk(): FilesystemAdapter
    {
        return Storage::disk(self::DISK);
    }
}
