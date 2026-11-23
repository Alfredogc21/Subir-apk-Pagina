<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Services\AccessGate;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class AccessController extends Controller
{
    public function __construct(private readonly AccessGate $gate) {}

    public function create(Request $request): View|RedirectResponse
    {
        $this->ensureConfigured();

        if ($this->gate->isGranted($request)) {
            return to_route('apks.index');
        }

        return view('access.login', [
            'blockedFor' => $this->gate->blockedFor($this->client($request)),
        ]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $this->ensureConfigured();

        $attempt = $this->gate->attempt($this->client($request), $request->validated('password'));

        if ($attempt->granted) {
            $this->gate->grant($request);

            return redirect()->intended(route('apks.index'));
        }

        if ($attempt->isBlocked()) {
            return to_route('login');
        }

        return to_route('login')->withErrors([
            'password' => $this->attemptsMessage($attempt->attemptsLeft),
        ]);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->gate->revoke($request);

        return to_route('login');
    }

    private function ensureConfigured(): void
    {
        abort_unless($this->gate->isConfigured(), 503, 'El acceso no está configurado en el servidor.');
    }

    private function client(Request $request): string
    {
        return (string) $request->ip();
    }

    private function attemptsMessage(int $attemptsLeft): string
    {
        $remaining = $attemptsLeft === 1 ? 'Te queda 1 intento.' : "Te quedan {$attemptsLeft} intentos.";

        return "Contraseña incorrecta. {$remaining}";
    }
}
