<x-layouts.app title="Archivo demasiado grande">
    <h1 class="page__title">Archivo demasiado grande</h1>
    <p class="alert alert--error" role="alert">El archivo supera el límite de subida del servidor ({{ $limit }}).</p>
    <a class="button button--secondary" href="{{ route('apks.index') }}">Volver</a>
</x-layouts.app>
