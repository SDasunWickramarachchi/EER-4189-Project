<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class FirebaseTokenVerifier
{
    private const CERT_URL = 'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com';
    private const LEEWAY = 60;

    public function verify(string $idToken): array
    {
        $projectId = config('services.firebase.project_id');
        if (! $projectId) {
            throw new RuntimeException('FIREBASE_PROJECT_ID is not set.');
        }

        $parts = explode('.', $idToken);
        if (count($parts) !== 3) {
            throw new RuntimeException('Malformed token.');
        }
        [$h64, $p64, $s64] = $parts;

        $header = json_decode($this->b64d($h64), true);
        $claims = json_decode($this->b64d($p64), true);
        $signature = $this->b64d($s64);

        if (! is_array($header) || ! is_array($claims)) {
            throw new RuntimeException('Malformed token.');
        }
        if (($header['alg'] ?? null) !== 'RS256' || empty($header['kid'])) {
            throw new RuntimeException('Unexpected algorithm.');
        }

        $certs = $this->certificates();
        if (! isset($certs[$header['kid']])) {
            $certs = $this->certificates(true);
        }
        $cert = $certs[$header['kid']] ?? null;
        if (! $cert) {
            throw new RuntimeException('Unknown signing key.');
        }

        if (openssl_verify("$h64.$p64", $signature, $cert, OPENSSL_ALGO_SHA256) !== 1) {
            throw new RuntimeException('Bad signature.');
        }

        $now = time();
        if (($claims['aud'] ?? null) !== $projectId) {
            throw new RuntimeException('Wrong audience.');
        }
        if (($claims['iss'] ?? null) !== "https://securetoken.google.com/{$projectId}") {
            throw new RuntimeException('Wrong issuer.');
        }
        if (($claims['exp'] ?? 0) < $now - self::LEEWAY) {
            throw new RuntimeException('Token expired.');
        }
        if (($claims['iat'] ?? PHP_INT_MAX) > $now + self::LEEWAY) {
            throw new RuntimeException('Token issued in the future.');
        }
        if (empty($claims['sub']) || ! is_string($claims['sub'])) {
            throw new RuntimeException('Missing subject.');
        }

        return $claims;
    }

    private function certificates(bool $forceRefresh = false): array
    {
        $cache = Cache::store('file');

        if (! $forceRefresh && ($cached = $cache->get('firebase.certs'))) {
            return $cached;
        }

        $response = Http::timeout(10)->get(self::CERT_URL);
        if (! $response->ok() || ! is_array($response->json())) {
            throw new RuntimeException('Could not fetch Google certificates.');
        }

        $ttl = 3600;
        if (preg_match('/max-age=(\d+)/', (string) $response->header('Cache-Control'), $m)) {
            $ttl = max(60, (int) $m[1]);
        }

        $certs = $response->json();
        $cache->put('firebase.certs', $certs, $ttl);

        return $certs;
    }

    private function b64d(string $value): string
    {
        $value = strtr($value, '-_', '+/');
        $value .= str_repeat('=', (4 - strlen($value) % 4) % 4);

        return (string) base64_decode($value, true);
    }
}