<?php

namespace App\Modules\Wallet\Payments\Kora;

use App\Models\IntegrationProvider;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class KoraClient
{
    public const BASE_URL = 'https://api.korapay.com';

    public const CHECKOUT_HOST = 'checkout.korapay.com';

    public function provider(): IntegrationProvider
    {
        return IntegrationProvider::forProvider(IntegrationProvider::KORAPAY);
    }

    public function isConfigured(): bool
    {
        $provider = $this->provider();

        return $provider->enabled && filled($provider->credential('secret_key'));
    }

    public function secretKey(): string
    {
        return (string) $this->provider()->credential('secret_key', '');
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function initializeCharge(array $payload): array
    {
        return $this->request('post', '/merchant/api/v1/charges/initialize', $payload);
    }

    /**
     * @return array<string, mixed>
     */
    public function verifyCharge(string $reference): array
    {
        return $this->request('get', '/merchant/api/v1/charges/'.rawurlencode($reference));
    }

    /**
     * Read-only key check. Does not create a charge.
     */
    public function testConnection(): void
    {
        if ($this->secretKey() === '') {
            throw new RuntimeException('Kora Pay secret key is not saved.');
        }

        try {
            $this->verifyCharge('KORA-CONNECTION-TEST');
        } catch (KoraApiException $e) {
            if ($e->unauthorized()) {
                throw new RuntimeException('Kora Pay rejected the secret key.');
            }
            if ($e->notFound() || $e->status === 400 || $e->status === 422) {
                return;
            }

            throw $e;
        }
    }

    public function signatureIsValid(string $rawBody, ?string $signature): bool
    {
        if (! is_string($signature) || $signature === '' || $this->secretKey() === '') {
            return false;
        }

        $payload = json_decode($rawBody, true);
        if (! is_array($payload) || ! isset($payload['data']) || ! is_array($payload['data'])) {
            return false;
        }

        $previous = ini_get('serialize_precision');
        ini_set('serialize_precision', '-1');
        $encoded = json_encode($payload['data']);
        if (is_string($previous)) {
            ini_set('serialize_precision', $previous);
        }

        if (! is_string($encoded)) {
            return false;
        }

        $expected = hash_hmac('sha256', $encoded, $this->secretKey());

        return hash_equals($expected, $signature);
    }

    public static function checkoutUrlIsSafe(string $url): bool
    {
        $parts = parse_url($url);

        return is_array($parts)
            && ($parts['scheme'] ?? '') === 'https'
            && strtolower((string) ($parts['host'] ?? '')) === self::CHECKOUT_HOST
            && empty($parts['user'])
            && empty($parts['pass']);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function request(string $method, string $path, array $payload = []): array
    {
        if ($this->secretKey() === '') {
            throw new RuntimeException('Kora Pay is not configured.');
        }

        $pending = Http::withToken($this->secretKey())
            ->acceptJson()
            ->timeout(20)
            ->connectTimeout(10);

        $response = $method === 'get'
            ? $pending->get(self::BASE_URL.$path)
            : $pending->post(self::BASE_URL.$path, $payload);

        $json = $response->json();
        if (! $response->successful() || ! is_array($json) || ($json['status'] ?? false) !== true) {
            $message = is_array($json) ? (string) ($json['message'] ?? 'Kora Pay request failed.') : 'Kora Pay request failed.';

            throw new KoraApiException($message, $response->status());
        }

        $data = $json['data'] ?? null;
        if (! is_array($data)) {
            throw new KoraApiException('Kora Pay returned an unexpected response.', $response->status());
        }

        return $data;
    }
}
