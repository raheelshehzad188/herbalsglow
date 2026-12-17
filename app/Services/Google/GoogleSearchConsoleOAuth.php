<?php

namespace App\Services\Google;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use RuntimeException;

class GoogleSearchConsoleOAuth
{
    protected GoogleSearchConsoleSettings $settings;

    public function __construct(GoogleSearchConsoleSettings $settings)
    {
        $this->settings = $settings;
    }

    public function authorizeUrl(int $adminId): string
    {
        if (!$this->settings->isConfigured()) {
            throw new RuntimeException('Add Google Client ID and Client Secret before connecting.');
        }

        $state = Str::random(40);
        Session::put('gsc_oauth', [
            'state' => $state,
            'admin_id' => $adminId,
            'exp' => time() + 900,
        ]);

        $params = http_build_query([
            'client_id' => $this->settings->clientId(),
            'redirect_uri' => $this->settings->redirectUri(),
            'response_type' => 'code',
            'scope' => config('gsc.scope'),
            'access_type' => 'offline',
            'prompt' => 'consent',
            'include_granted_scopes' => 'true',
            'state' => $state,
        ]);

        return rtrim((string) config('gsc.authorize_url'), '?') . '?' . $params;
    }

    public function handleCallback(array $query): void
    {
        if (!empty($query['error'])) {
            $msg = ($query['error'] ?? '') === 'access_denied'
                ? 'Google authorization was cancelled.'
                : 'Google authorization failed.';
            $this->settings->setError($msg);
            throw new RuntimeException($msg);
        }

        $session = Session::get('gsc_oauth');
        if (!is_array($session) || empty($session['state']) || ($query['state'] ?? '') !== $session['state']) {
            throw new RuntimeException('Google authorization expired. Please try again.');
        }
        if (!empty($session['exp']) && (int) $session['exp'] < time()) {
            throw new RuntimeException('Google authorization expired. Please try again.');
        }
        $code = (string) ($query['code'] ?? '');
        if ($code === '') {
            throw new RuntimeException('Google did not return an authorization code.');
        }

        Session::forget('gsc_oauth');

        $response = Http::asForm()
            ->timeout((int) config('gsc.http_timeout', 20))
            ->post((string) config('gsc.token_url'), [
                'code' => $code,
                'client_id' => $this->settings->clientId(),
                'client_secret' => $this->settings->clientSecret(),
                'redirect_uri' => $this->settings->redirectUri(),
                'grant_type' => 'authorization_code',
            ]);

        if (!$response->successful()) {
            $this->settings->setError('Could not exchange Google authorization code.');
            throw new RuntimeException('Could not complete Google authorization. Check Client ID/Secret and redirect URI.');
        }

        $data = $response->json() ?: [];
        $access = (string) ($data['access_token'] ?? '');
        $refresh = (string) ($data['refresh_token'] ?? '');
        $expiresIn = (int) ($data['expires_in'] ?? 3600);

        if ($access === '') {
            throw new RuntimeException('Google did not return an access token.');
        }
        if ($refresh === '' && $this->settings->refreshToken() === '') {
            throw new RuntimeException('Google did not return a refresh token. Disconnect and reconnect with consent.');
        }

        $email = $this->fetchAccountEmail($access);
        $this->settings->storeTokens($access, $refresh !== '' ? $refresh : null, $expiresIn, $email);
    }

    public function fetchAccountEmail(string $accessToken): ?string
    {
        try {
            $res = Http::withToken($accessToken)
                ->timeout(10)
                ->get('https://www.googleapis.com/oauth2/v2/userinfo');
            if ($res->successful()) {
                return (string) ($res->json('email') ?? '');
            }
        } catch (\Throwable $e) {
            // optional
        }
        return null;
    }
}
