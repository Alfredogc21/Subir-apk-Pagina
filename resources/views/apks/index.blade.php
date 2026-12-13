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
        <p class="alert alert--error" role="alert" data-upload-error hidden></p>
        <div class="card__actions">
            <button class="button button--primary" type="submit" data-busy-label="Subiendo…">Subir</button>
            <span class="transfer" data-transfer hidden></span>
        </div>
    </form>

    <section class="apks" aria-labelledby="apks-title">
        <div class="apks__header">
            <h2 class="apks__title" id="apks-title">APK disponibles</h2>
            <form method="GET" action="{{ route('apks.index') }}" data-auto-submit>
                <select class="field__input field__input--compact" name="limit" aria-label="Cantidad de APK a mostrar">
                    @foreach ($limits as $option)
                        <option value="{{ $option->value }}" @selected($option === $limit)>{{ $option->label() }}</option>
                    @endforeach
                </select>
                <noscript><button class="button button--secondary" type="submit">Ver</button></noscript>
            </form>
        </div>

        @if ($apks->isEmpty())
            <p class="apks__empty">Todavía no hay archivos subidos.</p>
        @else
            <ul @class(['apks__list', 'apks__list--scroll' => $limit->scrolls()]) @if ($limit->scrolls()) tabindex="0" aria-labelledby="apks-title" @endif>
                @foreach ($apks as $apk)
                    <li class="apks__item">
                        <div class="apks__info">
                            <span class="apks__name">{{ $apk->name }}</span>
                            <span class="apks__meta">
                                {{ $apk->humanSize() }} ·
                                <time datetime="{{ $apk->uploadedAt->toIso8601String() }}">{{ $apk->uploadedAt->format('d/m/Y H:i') }}</time>
                            </span>
                        </div>
                        <div class="apks__actions">
                            <span class="transfer" data-transfer hidden></span>
                            <a
                                class="button button--secondary"
                                href="{{ route('apks.download', $apk->name) }}"
                                aria-label="Descargar {{ $apk->name }}"
                                data-download
                                data-filename="{{ $apk->name }}"
                                data-size="{{ $apk->size }}"
                            >Descargar</a>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-layouts.app>
