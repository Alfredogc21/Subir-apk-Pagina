<?php

namespace App\Http\Middleware;

use App\Services\AccessGate;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequirePassword
{
    public function __construct(private readonly AccessGate $gate) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->gate->isGranted($request)) {
            return redirect()->guest(route('login'));
        }

        return $next($request);
    }
}
