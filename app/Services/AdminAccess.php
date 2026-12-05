<?php

namespace App\Services;

/**
 * Decides whether a token is allowed into Hemal's admin APIs. Plain PHP, easy to test.
 *
 * Two ways in:
 *   1. The real admin login (Firebase). The admin pages hold a Firebase ID token.
 *      It is checked by $firebaseCheck, which uses Dilshari's FirebaseTokenVerifier
 *      and her "admins" list, so only registered admins get in.
 *   2. The temporary admin key (ADMIN_API_KEY in .env), for Thunder Client and testing.
 *      Leave ADMIN_API_KEY empty in .env to switch this way off completely.
 */
final class AdminAccess
{
    /** @var callable|null function (string $token): bool */
    private $firebaseCheck;

    public function __construct(private string $devKey, ?callable $firebaseCheck = null)
    {
        $this->firebaseCheck = $firebaseCheck;
    }

    public function allows(string $token): bool
    {
        $token = trim($token);
        if ($token === '') {
            return false;
        }

        if ($this->devKey !== '' && hash_equals($this->devKey, $token)) {
            return true;
        }

        // A Firebase ID token is a JWT: three parts separated by dots.
        if ($this->firebaseCheck !== null && substr_count($token, '.') === 2) {
            try {
                return (bool) ($this->firebaseCheck)($token);
            } catch (\Throwable) {
                return false; // expired, forged, Google unreachable ... = not allowed
            }
        }

        return false;
    }
}
