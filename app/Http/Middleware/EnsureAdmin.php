<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * TEMPORARY admin protection for the content APIs.
 *
 * The caller must send the header:  X-Admin-Key: <value of ADMIN_API_KEY in .env>
 * When the real admin login (Firebase two-step verification) is ready,
 * replace this middleware with the real check. Routes do not need to change.
 */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('services.admin.api_key');
        $provided = (string) $request->header('X-Admin-Key', '');

        // If no key is configured, block everything (fail closed).
        if ($expected === '' || ! hash_equals($expected, $provided)) {
            return response()->json([
                'message' => 'Unauthorized. Administrator access only.',
            ], 401);
        }

        return $next($request);
    }
}
