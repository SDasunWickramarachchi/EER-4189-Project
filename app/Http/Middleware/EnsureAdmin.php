<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use App\Services\AdminAccess;
use App\Services\FirebaseTokenVerifier;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protects Hemal's admin APIs. The caller sends ONE of these:
 *   - Authorization: Bearer <Firebase ID token>   (the real admin login; the admin pages send this)
 *   - Authorization: Bearer <ADMIN_API_KEY>       (temporary, for testing)
 *   - X-Admin-Key: <ADMIN_API_KEY>                (temporary, Thunder Client / Postman)
 * The decision itself is made by App\Services\AdminAccess.
 */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = (string) $request->header('X-Admin-Key', '');
        if ($token === '') {
            $token = (string) $request->bearerToken();
        }

        $access = new AdminAccess(
            (string) config('ashan.admin.api_key'),
            function (string $idToken): bool {
                // Dilshari's login code. If it is not in the project yet, only the key works.
                if (! class_exists(FirebaseTokenVerifier::class) || ! class_exists(Admin::class)) {
                    return false;
                }

                $claims = app(FirebaseTokenVerifier::class)->verify($idToken);
                $email  = strtolower((string) ($claims['email'] ?? ''));

                return $email !== '' && Admin::where('email', $email)->exists();
            }
        );

        if (! $access->allows($token)) {
            return response()->json(['message' => 'Unauthorized. Administrator access only.'], 401);
        }

        return $next($request);
    }
}
