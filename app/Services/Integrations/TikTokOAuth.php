<?php

namespace App\Services\Integrations;

use App\Models\StoreIntegration;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use RuntimeException;

class TikTokOAuth
{
    protected IntegrationAppSettings $settings;

    public function __construct(?IntegrationAppSettings $settings = null)
    {
        $this->settings = $settings ?: new IntegrationAppSettings();
    }

    public function authorizeUrl(int $storeId): string
    {
        if (!$this->settings->tiktokConfigured()) {
            throw new RuntimeException('Super Admin must add TikTok App ID and Secret first.');
        }

        $state = Str::random(40);
        Session::put('tiktok_oauth', [
            'state' => $state,
            'store_id' => $storeId,
            'exp' => time() + 900,
            'return' => url('/admin/integrations'),
        ]);

        $params = http_build_query([
            'app_id' => $this->settings->tiktokAppId(),
            'state' => $state,
            'redirect_uri' => $this->settings->tiktokRedirectUri(),
        ]);

        return rtrim((string) config('integrations.tiktok.authorize_url'), '?') . '?' . $params;
    }

    public function handleCallback(array $query): string
    {
        if (!empty($query['error']) || !empty($query['error_code'])) {
            throw new RuntimeException('TikTok authorization failed or was cancelled.');
        }

        $session = Session::get('tiktok_oauth');
        if (!is_array($session) || empty($session['state']) || ($query['state'] ?? '') !== $session['state']) {
            throw new RuntimeException('TikTok authorization expired. Try Connect again.');
        }
        if (!empty($session['exp']) && (int) $session['exp'] < time()) {
            throw new RuntimeException('TikTok authorization expired. Try Connect again.');
        }

        $authCode = (string) ($query['auth_code'] ?? $query['code'] ?? '');
        if ($authCode === '') {
            throw new RuntimeException('TikTok did not return an auth code.');
        }

        $storeId = (int) ($session['store_id'] ?? 0);
        $return = (string) ($session['return'] ?? url('/admin/integrations'));
        Session::forget('tiktok_oauth');

        if ($storeId < 1) {
            throw new RuntimeException('Missing store for TikTok connection.');
        }

        $timeout = (int) config('integrations.tiktok.http_timeout', 25);
        $response = Http::timeout($timeout)
            ->asJson()
            ->post((string) config('integrations.tiktok.token_url'), [
                'app_id' => $this->settings->tiktokAppId(),
                'secret' => $this->settings->tiktokAppSecret(),
                'auth_code' => $authCode,
            ]);

        $data = $response->json('data') ?? [];
        $accessToken = (string) ($data['access_token'] ?? '');
        if (!$response->successful() || $accessToken === '') {
            $msg = $response->json('message') ?? substr($response->body(), 0, 220);
            throw new RuntimeException('TikTok token exchange failed: ' . $msg);
        }

        $advertiserId = null;
        $advertiserIds = $data['advertiser_ids'] ?? [];
        if (is_array($advertiserIds) && !empty($advertiserIds[0])) {
            $advertiserId = (string) $advertiserIds[0];
        }

        if (!$advertiserId) {
            try {
                $adv = Http::timeout($timeout)
                    ->withHeaders(['Access-Token' => $accessToken])
                    ->get((string) config('integrations.tiktok.advertiser_url'), [
                        'app_id' => $this->settings->tiktokAppId(),
                        'secret' => $this->settings->tiktokAppSecret(),
                    ]);
                $list = $adv->json('data.list') ?? $adv->json('data') ?? [];
                if (is_array($list) && !empty($list[0]['advertiser_id'])) {
                    $advertiserId = (string) $list[0]['advertiser_id'];
                }
            } catch (\Throwable $e) {
            }
        }

        $row = StoreIntegration::firstOrNew(['store_id' => $storeId, 'provider' => 'tiktok']);
        $row->is_enabled = true;
        $row->catalog_enabled = true;
        $row->events_enabled = true;
        $row->access_token = $accessToken;
        if ($advertiserId && !$row->ad_account_id) {
            $row->ad_account_id = $advertiserId;
        }
        $extra = is_array($row->extra_json) ? $row->extra_json : (json_decode((string) $row->extra_json, true) ?: []);
        $extra['oauth'] = [
            'connected_via' => 'tiktok_business',
            'connected_at' => now()->toIso8601String(),
            'advertiser_ids' => $advertiserIds,
        ];
        $row->extra_json = $extra;
        $row->connected_at = now();
        $row->save();

        return $return;
    }
}
