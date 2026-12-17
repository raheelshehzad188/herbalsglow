<?php

namespace App\Services\Google;

use App\Models\SaasSetting;
use Illuminate\Support\Facades\Crypt;

/**
 * Platform-wide Google Search Console credentials (Super Admin only).
 * Secrets are stored encrypted in saas_settings — never exposed to store admins or JS.
 */
class GoogleSearchConsoleSettings
{
    public const KEY_CLIENT_ID = 'gsc_client_id';
    public const KEY_CLIENT_SECRET = 'gsc_client_secret_encrypted';
    public const KEY_API_KEY = 'gsc_api_key_encrypted';
    public const KEY_PROPERTY = 'gsc_property';
    public const KEY_REFRESH_TOKEN = 'gsc_refresh_token_encrypted';
    public const KEY_ACCESS_TOKEN = 'gsc_access_token_encrypted';
    public const KEY_ACCESS_EXPIRES = 'gsc_access_token_expires_at';
    public const KEY_CONNECTED_EMAIL = 'gsc_connected_email';
    public const KEY_CONNECTED_AT = 'gsc_connected_at';
    public const KEY_LAST_ERROR = 'gsc_last_error';
    public const KEY_DATE_RANGE_DAYS = 'gsc_date_range_days';
    public const KEY_STATUS = 'gsc_status'; // connected|not_connected|error

    public function clientId(): string
    {
        $id = trim((string) SaasSetting::get(self::KEY_CLIENT_ID, ''));
        return $id !== '' ? $id : trim((string) config('gsc.client_id', ''));
    }

    public function clientSecret(): string
    {
        $enc = (string) SaasSetting::get(self::KEY_CLIENT_SECRET, '');
        if ($enc !== '') {
            return $this->decrypt($enc);
        }
        return trim((string) config('gsc.client_secret', ''));
    }

    public function apiKey(): string
    {
        $enc = (string) SaasSetting::get(self::KEY_API_KEY, '');
        if ($enc !== '') {
            return $this->decrypt($enc);
        }
        return trim((string) config('gsc.api_key', ''));
    }

    public function property(): string
    {
        return trim((string) SaasSetting::get(self::KEY_PROPERTY, ''));
    }

    public function dateRangeDays(): int
    {
        $days = (int) SaasSetting::get(self::KEY_DATE_RANGE_DAYS, config('gsc.default_date_range_days', 28));
        return max(1, min(90, $days ?: 28));
    }

    public function refreshToken(): string
    {
        return $this->decrypt((string) SaasSetting::get(self::KEY_REFRESH_TOKEN, ''));
    }

    public function accessToken(): string
    {
        return $this->decrypt((string) SaasSetting::get(self::KEY_ACCESS_TOKEN, ''));
    }

    public function accessTokenExpiresAt(): ?int
    {
        $v = SaasSetting::get(self::KEY_ACCESS_EXPIRES, '');
        return $v !== '' && $v !== null ? (int) $v : null;
    }

    public function connectedEmail(): string
    {
        return (string) SaasSetting::get(self::KEY_CONNECTED_EMAIL, '');
    }

    public function connectedAt(): string
    {
        return (string) SaasSetting::get(self::KEY_CONNECTED_AT, '');
    }

    public function lastError(): string
    {
        return (string) SaasSetting::get(self::KEY_LAST_ERROR, '');
    }

    public function status(): string
    {
        $status = (string) SaasSetting::get(self::KEY_STATUS, '');
        if ($status !== '') {
            return $status;
        }
        return $this->refreshToken() !== '' ? 'connected' : 'not_connected';
    }

    public function isConfigured(): bool
    {
        return $this->clientId() !== '' && $this->clientSecret() !== '';
    }

    public function isConnected(): bool
    {
        return $this->isConfigured() && $this->refreshToken() !== '' && $this->status() === 'connected';
    }

    public function redirectUri(): string
    {
        $base = rtrim((string) config('app.url'), '/');
        return $base . config('gsc.redirect_path', '/superadmin/google-search-console/callback');
    }

    /**
     * Safe public snapshot for Super Admin UI (no secrets).
     */
    public function publicSnapshot(): array
    {
        return [
            'client_id' => $this->clientId(),
            'has_client_secret' => $this->clientSecret() !== '',
            'has_api_key' => $this->apiKey() !== '',
            'property' => $this->property(),
            'date_range_days' => $this->dateRangeDays(),
            'status' => $this->status(),
            'connected_email' => $this->connectedEmail(),
            'connected_at' => $this->connectedAt(),
            'last_error' => $this->lastError(),
            'redirect_uri' => $this->redirectUri(),
            'scope' => (string) config('gsc.scope'),
            'is_configured' => $this->isConfigured(),
            'is_connected' => $this->isConnected(),
        ];
    }

    public function saveCredentials(array $input): void
    {
        $clientId = trim((string) ($input['client_id'] ?? ''));
        SaasSetting::put(self::KEY_CLIENT_ID, $clientId);

        $secret = trim((string) ($input['client_secret'] ?? ''));
        if ($secret !== '') {
            SaasSetting::put(self::KEY_CLIENT_SECRET, Crypt::encryptString($secret));
        }

        $apiKey = trim((string) ($input['api_key'] ?? ''));
        if ($apiKey !== '') {
            SaasSetting::put(self::KEY_API_KEY, Crypt::encryptString($apiKey));
        }

        $property = trim((string) ($input['property'] ?? ''));
        SaasSetting::put(self::KEY_PROPERTY, $property);

        $days = (int) ($input['date_range_days'] ?? $this->dateRangeDays());
        SaasSetting::put(self::KEY_DATE_RANGE_DAYS, (string) max(1, min(90, $days)));

        if (!$this->isConfigured()) {
            SaasSetting::put(self::KEY_STATUS, 'not_connected');
        } elseif ($this->refreshToken() === '') {
            SaasSetting::put(self::KEY_STATUS, 'not_connected');
        }
    }

    public function storeTokens(string $accessToken, ?string $refreshToken, int $expiresIn, ?string $email = null): void
    {
        SaasSetting::put(self::KEY_ACCESS_TOKEN, Crypt::encryptString($accessToken));
        SaasSetting::put(self::KEY_ACCESS_EXPIRES, (string) (time() + max(60, $expiresIn - 60)));
        if ($refreshToken) {
            SaasSetting::put(self::KEY_REFRESH_TOKEN, Crypt::encryptString($refreshToken));
        }
        if ($email) {
            SaasSetting::put(self::KEY_CONNECTED_EMAIL, $email);
        }
        SaasSetting::put(self::KEY_CONNECTED_AT, now()->toDateTimeString());
        SaasSetting::put(self::KEY_STATUS, 'connected');
        SaasSetting::put(self::KEY_LAST_ERROR, '');
    }

    public function setError(string $message): void
    {
        SaasSetting::put(self::KEY_LAST_ERROR, $message);
        SaasSetting::put(self::KEY_STATUS, 'error');
    }

    public function disconnect(): void
    {
        SaasSetting::put(self::KEY_REFRESH_TOKEN, '');
        SaasSetting::put(self::KEY_ACCESS_TOKEN, '');
        SaasSetting::put(self::KEY_ACCESS_EXPIRES, '');
        SaasSetting::put(self::KEY_CONNECTED_EMAIL, '');
        SaasSetting::put(self::KEY_CONNECTED_AT, '');
        SaasSetting::put(self::KEY_STATUS, 'not_connected');
        SaasSetting::put(self::KEY_LAST_ERROR, '');
    }

    protected function decrypt(string $value): string
    {
        if ($value === '') {
            return '';
        }
        try {
            return Crypt::decryptString($value);
        } catch (\Throwable $e) {
            return '';
        }
    }
}
