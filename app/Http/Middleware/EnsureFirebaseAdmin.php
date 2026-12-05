<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use App\Services\FirebaseTokenVerifier;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class EnsureFirebaseAdmin
{
    public function __construct(private FirebaseTokenVerifier $verifier)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken() ?: $request->input('idToken');

        if (! $token || ! is_string($token)) {
            return response()->json(['message' => 'Authentication required.'], 401);
        }

        try {
            $claims = $this->verifier->verify($token);
        } catch (Throwable $e) {
            Log::notice('Firebase token rejected: '.$e->getMessage());

            return response()->json(['message' => 'Invalid or expired token.'], 401);
        }

        $email = strtolower((string) ($claims['email'] ?? ''));
        $admin = $email !== '' ? Admin::where('email', $email)->first() : null;

        if (! $admin) {
            return response()->json(['message' => 'This account is not an admin.'], 403);
        }

        $request->attributes->set('admin', $admin);
        $request->attributes->set('firebase_claims', $claims);

        return $next($request);
    }
}