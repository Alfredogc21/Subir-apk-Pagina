<x-layouts.app>
    <header class="page__header">
        <h1 class="page__title">{{ config('app.name') }}</h1>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="button button--secondary" type="submit">Salir</button>
        </form>
    </header>

    @if (session('status'))
        <p class="alert alert--success" role="status">{{ session('status') }}</p>
    @endif

    <form class="card" method="POST" action="{{ route('apks.store') }}" enctype="multipart/form-data" data-upload-form>
        @csrf
        <label class="field__label" for="apk">Subir un archivo APK</label>
        <input
            class="field__input field__input--file"
            id="apk"
            name="apk"
            type="file"
            accept=".apk,application/vnd.android.package-archive"
            required
            @error('apk') aria-invalid="true" aria-describedby="apk-error" @enderror
        >
        @error('apk')
            <p class="alert alert--error" id="apk-error" role="alert">{{ $message }}</p>
        @enderror
        <button class="button button--primary" type="submit" data-busy-label="Subiendo…">Subir</button>
    </form>

    <section class="apks" aria-labelledby="apks-title">
        <h2 class="apks__title" id="apks-title">APK disponibles</h2>

        @if ($apks->isEmpty())
            <p class="apks__empty">Todavía no hay archivos subidos.</p>
        @else
            <ul class="apks__list">
                @foreach ($apks as $apk)
                    <li class="apks__item">
                        <div class="apks__info">
                            <span class="apks__name">{{ $apk->name }}</span>
                            <span class="apks__meta">
                                {{ $apk->humanSize() }} ·
                                <time datetime="{{ $apk->uploadedAt->toIso8601String() }}">{{ $apk->uploadedAt->format('d/m/Y H:i') }}</time>
                            </span>
                        </div>
                        <a
                            class="button button--secondary"
                            href="{{ route('apks.download', $apk->name) }}"
                            aria-label="Descargar {{ $apk->name }}"
                        >Descargar</a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-layouts.app>
