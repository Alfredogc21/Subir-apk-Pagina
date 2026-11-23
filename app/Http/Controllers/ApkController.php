<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreApkRequest;
use App\Services\ApkStorage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ApkController extends Controller
{
    public function __construct(private readonly ApkStorage $apks) {}

    public function index(): View
    {
        return view('apks.index', ['apks' => $this->apks->all()]);
    }

    public function store(StoreApkRequest $request): RedirectResponse
    {
        $name = $this->apks->store($request->validated('apk'));

        return to_route('apks.index')->with('status', "APK subido correctamente: {$name}");
    }

    public function download(string $apk): StreamedResponse
    {
        abort_unless($this->apks->exists($apk), 404);

        return $this->apks->download($apk);
    }
}
