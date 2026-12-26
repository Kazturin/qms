<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class TurnstileService
{
    public function enabled(): bool
    {
        return filled(config('services.turnstile.site_key'))
            || filled(config('services.turnstile.secret_key'));
    }

    public function verify(mixed $token, string $hostname): bool
    {
        if (! $this->enabled()) {
            return true;
        }

        if (! filled(config('services.turnstile.site_key'))
            || ! filled(config('services.turnstile.secret_key'))
            || ! is_string($token) || $token === '' || strlen($token) > 2048) {
            return false;
        }

        try {
            $response = Http::asForm()
                ->connectTimeout(3)
                ->timeout(5)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => config('services.turnstile.secret_key'),
                    'response' => $token,
                ]);
        } catch (ConnectionException) {
            return false;
        }

        return $response->successful()
            && $response->json('success') === true
            && $response->json('action') === 'ticket_create'
            && $response->json('hostname') === $hostname;
    }
}
