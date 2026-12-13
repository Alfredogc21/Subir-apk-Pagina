<?php

namespace App\Http\Controllers;

use App\Enums\ApkListLimit;
use App\Http\Requests\StoreApkRequest;
use App\Services\ApkStorage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ApkController extends Controller
{
    public function __construct(private readonly ApkStorage $apks) {}

    public function index(Request $request): View
    {
        $limit = ApkListLimit::fromQuery($request->query('limit'));

        return view('apks.index', [
            'apks' => $this->apks->latest($limit->maxItems()),
            'limit' => $limit,
            'limits' => ApkListLimit::cases(),
        ]);
    }

    public function store(StoreApkRequest $request): RedirectResponse|JsonResponse
    {
        $name = $this->apks->store($request->validated('apk'));
        $status = "APK subido correctamente: {$name}";

        // upload-form.js sube con XHR para mostrar el avance y navega él mismo al listado.
        if ($request->expectsJson()) {
            $request->session()->flash('status', $status);

            return response()->json(['redirect' => route('apks.index')]);
        }

        return to_route('apks.index')->with('status', $status);
    }

    public function download(string $apk): StreamedResponse
    {
        abort_unless($this->apks->exists($apk), 404);

        return $this->apks->download($apk);
    }
}
