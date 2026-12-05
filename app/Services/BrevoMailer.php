<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Sends transactional emails through the Brevo API.
 * Settings come from .env (BREVO_API_KEY, BREVO_SENDER_EMAIL, BREVO_SENDER_NAME)
 * through config/ashan.php.
 *
 * Usage anywhere in the project:
 *     app(\App\Services\BrevoMailer::class)->send($email, $name, $subject, $html);
 */
class BrevoMailer
{
    private const ENDPOINT = 'https://api.brevo.com/v3/smtp/email';

    /**
     * Send one HTML email. Returns Brevo's messageId.
     *
     * @throws RuntimeException with a plain-English message if anything goes wrong
     */
    public function send(string $toEmail, string $toName, string $subject, string $htmlContent, ?string $replyToEmail = null, ?string $replyToName = null): string
    {
        $apiKey      = (string) config('ashan.brevo.api_key');
        $senderEmail = (string) config('ashan.brevo.sender_email');
        $senderName  = (string) config('ashan.brevo.sender_name');

        if ($apiKey === '') {
            throw new RuntimeException('BREVO_API_KEY is missing. Add it to your .env file, then run: php artisan config:clear');
        }
        if ($senderEmail === '') {
            throw new RuntimeException('BREVO_SENDER_EMAIL is missing. Add the sender address you verified in Brevo to your .env file, then run: php artisan config:clear');
        }

        try {
            $payload = [
                'sender'      => ['name' => $senderName, 'email' => $senderEmail],
                'to'          => [['email' => $toEmail, 'name' => $toName]],
                'subject'     => $subject,
                'htmlContent' => $htmlContent,
            ];

            // Reply-To: when the admin presses "Reply" on an alert, the reply goes to the customer.
            if ($replyToEmail !== null && $replyToEmail !== '') {
                $payload['replyTo'] = ['email' => $replyToEmail, 'name' => (string) $replyToName];
            }

            $response = Http::withHeaders([
                'api-key' => $apiKey,
                'accept'  => 'application/json',
            ])->timeout(15)->asJson()->post(self::ENDPOINT, $payload);
        } catch (ConnectionException $e) {
            // $e->getMessage() holds the real reason (for example "cURL error 60: SSL certificate problem").
            // It never contains the API key, because the key is sent in a header, not in the URL.
            throw new RuntimeException(
                'Could not reach Brevo. Check your internet connection and try again. '
                . 'Technical detail: ' . mb_substr($e->getMessage(), 0, 300)
            );
        }

        if ($response->failed()) {
            throw new RuntimeException($this->explain($response->status(), (string) $response->json('message')));
        }

        return (string) $response->json('messageId');
    }

    /** Turn Brevo's error codes into advice a human can act on. */
    private function explain(int $status, string $brevoMessage): string
    {
        $detail = $brevoMessage !== '' ? " Brevo says: \"{$brevoMessage}\"" : '';

        return match (true) {
            $status === 401 => 'Brevo refused the request (401). Either the API key is wrong, or Brevo is blocking your IP address. '
                . 'Fix: in Brevo go to Settings > Security > Authorized IPs and authorize your IP or deactivate blocking.' . $detail,
            $status === 400 => 'Brevo rejected the email (400). The most common cause is a sender address that is not verified. '
                . 'Fix: in Brevo go to Senders, Domains & Dedicated IPs > Senders and verify BREVO_SENDER_EMAIL.' . $detail,
            $status === 429 => 'Brevo says too many requests (429), or the daily limit of the free plan (300 emails per day) was reached. Wait and try again.' . $detail,
            $status >= 500  => "Brevo has a problem on its side ({$status}). Please try again in a few minutes." . $detail,
            default         => "Brevo returned an unexpected error ({$status})." . $detail,
        };
    }
}
