<?php

namespace App\Services\Integrations;

use App\Models\StoreIntegration;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use RuntimeException;

class MetaOAuth
{
    protected IntegrationAppSettings $settings;

    public function __construct(?IntegrationAppSettings $settings = null)
    {
        $this->settings = $settings ?: new IntegrationAppSettings();
    }

    public function authorizeUrl(int $storeId): string
    {
        if (!$this->settings->metaConfigured()) {
            throw new RuntimeException('Super Admin must add Meta App ID and App Secret first.');
        }

        $state = Str::random(40);
        Session::put('meta_oauth', [
            'state' => $state,
            'store_id' => $storeId,
            'exp' => time() + 900,
            'return' => url('/admin/integrations'),
        ]);

        $version = trim((string) config('integrations.meta.graph_version', 'v21.0'), '/');
        $scopes = implode(',', (array) config('integrations.meta.scopes', []));
        $params = http_build_query([
            'client_id' => $this->settings->metaAppId(),
            'redirect_uri' => $this->settings->metaRedirectUri(),
            'state' => $state,
            'response_type' => 'code',
            'scope' => $scopes,
        ]);

        return rtrim((string) config('integrations.meta.authorize_base'), '/') . '/' . $version . '/dialog/oauth?' . $params;
    }

    public function handleCallback(array $query): string
    {
        if (!empty($query['error'])) {
            $msg = ($query['error'] ?? '') === 'access_denied'
                ? 'Meta authorization was cancelled.'
                : ('Meta authorization failed: ' . ($query['error_description'] ?? $query['error']));
            throw new RuntimeException($msg);
        }

        $session = Session::get('meta_oauth');
        if (!is_array($session) || empty($session['state']) || ($query['state'] ?? '') !== $session['state']) {
            throw new RuntimeException('Meta authorization expired. Try Connect again.');
        }
        if (!empty($session['exp']) && (int) $session['exp'] < time()) {
            throw new RuntimeException('Meta authorization expired. Try Connect again.');
        }

        $code = (string) ($query['code'] ?? '');
        if ($code === '') {
            throw new RuntimeException('Meta did not return an authorization code.');
        }

        $storeId = (int) ($session['store_id'] ?? 0);
        $return = (string) ($session['return'] ?? url('/admin/integrations'));
        Session::forget('meta_oauth');

        if ($storeId < 1) {
            throw new RuntimeException('Missing store for Meta connection.');
        }

        $version = trim((string) config('integrations.meta.graph_version', 'v21.0'), '/');
        $tokenBase = rtrim((string) config('integrations.meta.token_base'), '/') . '/' . $version;
        $timeout = (int) config('integrations.meta.http_timeout', 25);

        $short = Http::timeout($timeout)->get($tokenBase . '/oauth/access_token', [
            'client_id' => $this->settings->metaAppId(),
            'client_secret' => $this->settings->metaAppSecret(),
            'redirect_uri' => $this->settings->metaRedirectUri(),
            'code' => $code,
        ]);

        if (!$short->successful() || empty($short->json('access_token'))) {
            throw new RuntimeException('Meta token exchange failed: ' . substr($short->body(), 0, 220));
        }

        $shortToken = (string) $short->json('access_token');

        $long = Http::timeout($timeout)->get($tokenBase . '/oauth/access_token', [
            'grant_type' => 'fb_exchange_token',
            'client_id' => $this->settings->metaAppId(),
            'client_secret' => $this->settings->metaAppSecret(),
            'fb_exchange_token' => $shortToken,
        ]);

        $accessToken = $long->successful() && $long->json('access_token')
            ? (string) $long->json('access_token')
            : $shortToken;

        $assets = $this->discoverAssets($accessToken, $tokenBase, $timeout);

        $row = StoreIntegration::firstOrNew(['store_id' => $storeId, 'provider' => 'meta']);
        $row->is_enabled = true;
        $row->catalog_enabled = true;
        $row->events_enabled = true;
        $row->access_token = $accessToken;
        if (!empty($assets['pixel_id']) && !$row->pixel_id) {
            $row->pixel_id = $assets['pixel_id'];
        }
        if (!empty($assets['catalog_id']) && !$row->catalog_id) {
            $row->catalog_id = $assets['catalog_id'];
        }
        if (!empty($assets['ad_account_id']) && !$row->ad_account_id) {
            $row->ad_account_id = $assets['ad_account_id'];
        }
        $extra = is_array($row->extra_json) ? $row->extra_json : (json_decode((string) $row->extra_json, true) ?: []);
        $extra['oauth'] = [
            'connected_via' => 'facebook_login',
            'connected_at' => now()->toIso8601String(),
            'discovered' => $assets,
        ];
        $row->extra_json = $extra;
        $row->connected_at = now();
        $row->save();

        return $return;
    }

    /**
     * Best-effort pick of ad account / pixel / catalog after OAuth.
     */
    protected function discoverAssets(string $token, string $tokenBase, int $timeout): array
    {
        $out = [
            'ad_account_id' => null,
            'pixel_id' => null,
            'catalog_id' => null,
            'ad_accounts' => [],
            'pixels' => [],
            'catalogs' => [],
        ];

        try {
            $ads = Http::timeout($timeout)->get($tokenBase . '/me/adaccounts', [
                'access_token' => $token,
                'fields' => 'id,account_id,name',
                'limit' => 25,
            ]);
            if ($ads->successful()) {
                foreach ((array) $ads->json('data', []) as $acc) {
                    $id = (string) ($acc['account_id'] ?? preg_replace('/^act_/', '', (string) ($acc['id'] ?? '')));
                    if ($id === '') {
                        continue;
                    }
                    $out['ad_accounts'][] = ['id' => $id, 'name' => $acc['name'] ?? $id];
                    if (!$out['ad_account_id']) {
                        $out['ad_account_id'] = $id;
                    }
                }
            }
        } catch (\Throwable $e) {
            // ignore discovery errors
        }

        if ($out['ad_account_id']) {
            try {
                $pixels = Http::timeout($timeout)->get($tokenBase . '/act_' . $out['ad_account_id'] . '/adspixels', [
                    'access_token' => $token,
                    'fields' => 'id,name',
                    'limit' => 25,
                ]);
                if ($pixels->successful()) {
                    foreach ((array) $pixels->json('data', []) as $px) {
                        $pid = (string) ($px['id'] ?? '');
                        if ($pid === '') {
                            continue;
                        }
                        $out['pixels'][] = ['id' => $pid, 'name' => $px['name'] ?? $pid];
                        if (!$out['pixel_id']) {
                            $out['pixel_id'] = $pid;
                        }
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        try {
            $catalogs = Http::timeout($timeout)->get($tokenBase . '/me/owned_product_catalogs', [
                'access_token' => $token,
                'fields' => 'id,name',
                'limit' => 25,
            ]);
            if ($catalogs->successful()) {
                foreach ((array) $catalogs->json('data', []) as $cat) {
                    $cid = (string) ($cat['id'] ?? '');
                    if ($cid === '') {
                        continue;
                    }
                    $out['catalogs'][] = ['id' => $cid, 'name' => $cat['name'] ?? $cid];
                    if (!$out['catalog_id']) {
                        $out['catalog_id'] = $cid;
                    }
                }
            }
        } catch (\Throwable $e) {
        }

        return $out;
    }
}
