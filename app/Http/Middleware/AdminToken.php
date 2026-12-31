<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protects destructive maintenance endpoints with a shared secret.
 *
 * When no token is configured the endpoints are disabled (404) so a
 * deployment can never wipe its own catalog by accident.
 */
class AdminToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $configured = trim((string) config('admin.token'));

        if ($configured === '') {
            abort(404);
        }

        $given = (string) ($request->header('X-Admin-Token')
            ?: $request->query('token', ''));

        if ($given === '' || ! hash_equals($configured, $given)) {
            abort(403, 'A valid admin token is required for this action.');
        }

        return $next($request);
    }
}
