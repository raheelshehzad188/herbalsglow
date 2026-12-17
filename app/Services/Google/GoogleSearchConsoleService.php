<?php

namespace App\Services\Google;

use App\Models\Admins\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class GoogleSearchConsoleService
{
    protected GoogleSearchConsoleSettings $settings;

    public function __construct(GoogleSearchConsoleSettings $settings)
    {
        $this->settings = $settings;
    }

    /**
     * Test credentials + OAuth + property access.
     *
     * @return array{ok:bool,status:string,message:string,sites?:array}
     */
    public function testConnection(): array
    {
        if (!$this->settings->isConfigured()) {
            return [
                'ok' => false,
                'status' => 'not_connected',
                'message' => 'Google Client ID and Client Secret are required.',
            ];
        }
        if ($this->settings->refreshToken() === '') {
            return [
                'ok' => false,
                'status' => 'not_connected',
                'message' => 'Google account is not connected. Click Connect Google Search Console.',
            ];
        }

        try {
            $sites = $this->listSites();
            $property = $this->settings->property();
            if ($property === '') {
                $this->settings->setError('Search Console property is not set.');
                return [
                    'ok' => false,
                    'status' => 'error',
                    'message' => 'Set a Search Console Property (for example https://example.com/ or sc-domain:example.com).',
                    'sites' => $sites,
                ];
            }
            if (!$this->propertyIsAccessible($property, $sites)) {
                $this->settings->setError('Authenticated account cannot access the selected property.');
                return [
                    'ok' => false,
                    'status' => 'error',
                    'message' => 'The connected Google account does not have access to the selected property.',
                    'sites' => $sites,
                ];
            }

            // Light analytics ping for the property (site totals, 1 day)
            $this->queryAnalytics($property, [
                'startDate' => now()->subDays(3)->toDateString(),
                'endDate' => now()->subDay()->toDateString(),
                'rowLimit' => 1,
            ]);

            // Mark healthy
            \App\Models\SaasSetting::put(GoogleSearchConsoleSettings::KEY_STATUS, 'connected');
            \App\Models\SaasSetting::put(GoogleSearchConsoleSettings::KEY_LAST_ERROR, '');

            return [
                'ok' => true,
                'status' => 'connected',
                'message' => 'Connected. Property access verified.',
                'sites' => $sites,
            ];
        } catch (RuntimeException $e) {
            $this->settings->setError($e->getMessage());
            return [
                'ok' => false,
                'status' => 'error',
                'message' => $e->getMessage(),
            ];
        } catch (\Throwable $e) {
            Log::warning('GSC testConnection failed', ['error' => $e->getMessage()]);
            $this->settings->setError('Google API request failed.');
            return [
                'ok' => false,
                'status' => 'error',
                'message' => 'Could not reach Google Search Console. Try again later.',
            ];
        }
    }

    /**
     * Fetch CTR metrics for a product's public URL.
     *
     * @return array{ok:bool,message?:string,code?:string,data?:array}
     */
    public function productCtr(Product $product, bool $forceRefresh = false): array
    {
        if (!$this->settings->isConfigured()) {
            return $this->fail('credentials_missing', 'Google Search Console is not configured yet.');
        }
        if ($this->settings->refreshToken() === '') {
            return $this->fail('not_connected', 'Google Search Console is not connected.');
        }
        $property = $this->settings->property();
        if ($property === '') {
            return $this->fail('property_missing', 'Search Console property is not configured.');
        }

        $pageUrl = product_url($product);
        if ($pageUrl === '' || $pageUrl === url('/')) {
            return $this->fail('url_missing', 'This product does not have a public URL yet.');
        }

        $cacheKey = 'gsc_ctr_v1_' . md5($property . '|' . $pageUrl . '|' . $this->settings->dateRangeDays());
        if (!$forceRefresh && Cache::has($cacheKey)) {
            $cached = Cache::get($cacheKey);
            if (is_array($cached)) {
                $cached['cached'] = true;
                return $cached;
            }
        }

        try {
            $days = $this->settings->dateRangeDays();
            // Search Console data lags ~2–3 days; endDate = yesterday
            $end = now()->subDay()->startOfDay();
            $start = (clone $end)->subDays($days - 1);

            $rows = $this->queryPageMetrics($property, $pageUrl, $start->toDateString(), $end->toDateString());

            if (empty($rows)) {
                $payload = [
                    'ok' => true,
                    'code' => 'no_data',
                    'message' => 'No Search Console data available for this URL yet.',
                    'data' => [
                        'page_url' => $pageUrl,
                        'ctr' => null,
                        'ctr_percent' => null,
                        'clicks' => 0,
                        'impressions' => 0,
                        'position' => null,
                        'start_date' => $start->toDateString(),
                        'end_date' => $end->toDateString(),
                        'fetched_at' => now()->toDateTimeString(),
                        'has_data' => false,
                    ],
                    'cached' => false,
                ];
                Cache::put($cacheKey, $payload, (int) config('gsc.cache_ttl_seconds', 1800));
                return $payload;
            }

            $row = $rows[0];
            $ctr = isset($row['ctr']) ? (float) $row['ctr'] : 0.0;
            $payload = [
                'ok' => true,
                'code' => 'ok',
                'message' => null,
                'data' => [
                    'page_url' => $pageUrl,
                    'ctr' => $ctr,
                    'ctr_percent' => round($ctr * 100, 2),
                    'clicks' => (int) ($row['clicks'] ?? 0),
                    'impressions' => (int) ($row['impressions'] ?? 0),
                    'position' => isset($row['position']) ? round((float) $row['position'], 1) : null,
                    'start_date' => $start->toDateString(),
                    'end_date' => $end->toDateString(),
                    'fetched_at' => now()->toDateTimeString(),
                    'has_data' => true,
                ],
                'cached' => false,
            ];
            Cache::put($cacheKey, $payload, (int) config('gsc.cache_ttl_seconds', 1800));
            return $payload;
        } catch (RuntimeException $e) {
            return $this->fail($this->mapErrorCode($e->getMessage()), $e->getMessage());
        } catch (\Throwable $e) {
            Log::warning('GSC productCtr failed', ['product_id' => $product->id, 'error' => $e->getMessage()]);
            return $this->fail('api_error', 'Could not load Search Console data right now.');
        }
    }

    /**
     * @return list<array{siteUrl:string,permissionLevel?:string}>
     */
    public function listSites(): array
    {
        $token = $this->validAccessToken();
        $res = Http::withToken($token)
            ->timeout((int) config('gsc.http_timeout', 20))
            ->get(rtrim((string) config('gsc.api_base'), '/') . '/sites');

        if ($res->status() === 401 || $res->status() === 403) {
            throw new RuntimeException('Google authorization expired or access was denied. Reconnect in Super Admin.');
        }
        if (!$res->successful()) {
            throw new RuntimeException($this->friendlyHttpError($res->status(), $res->body()));
        }

        $sites = $res->json('siteEntry') ?? [];
        return is_array($sites) ? $sites : [];
    }

    protected function propertyIsAccessible(string $property, array $sites): bool
    {
        $property = $this->normalizeProperty($property);
        foreach ($sites as $site) {
            $url = $this->normalizeProperty((string) ($site['siteUrl'] ?? ''));
            if ($url !== '' && strcasecmp($url, $property) === 0) {
                return true;
            }
        }
        return false;
    }

    /**
     * Query metrics for a specific page URL (equals, then contains fallback).
     */
    protected function queryPageMetrics(string $property, string $pageUrl, string $startDate, string $endDate): array
    {
        $candidates = $this->pageUrlCandidates($pageUrl);
        foreach ($candidates as $candidate) {
            $body = [
                'startDate' => $startDate,
                'endDate' => $endDate,
                'dimensions' => ['page'],
                'rowLimit' => 5,
                'dimensionFilterGroups' => [[
                    'filters' => [[
                        'dimension' => 'page',
                        'operator' => 'equals',
                        'expression' => $candidate,
                    ]],
                ]],
            ];
            $rows = $this->queryAnalytics($property, $body);
            if (!empty($rows)) {
                return $rows;
            }
        }

        // Fallback: contains path
        $path = parse_url($pageUrl, PHP_URL_PATH) ?: '';
        if ($path !== '' && $path !== '/') {
            $body = [
                'startDate' => $startDate,
                'endDate' => $endDate,
                'dimensions' => ['page'],
                'rowLimit' => 10,
                'dimensionFilterGroups' => [[
                    'filters' => [[
                        'dimension' => 'page',
                        'operator' => 'contains',
                        'expression' => $path,
                    ]],
                ]],
            ];
            $rows = $this->queryAnalytics($property, $body);
            // Prefer exact match among contains results
            foreach ($rows as $row) {
                $keys = $row['keys'] ?? [];
                $page = is_array($keys) ? (string) ($keys[0] ?? '') : '';
                foreach ($candidates as $candidate) {
                    if ($page !== '' && rtrim($page, '/') === rtrim($candidate, '/')) {
                        return [$row];
                    }
                }
            }
            return $rows;
        }

        return [];
    }

    protected function queryAnalytics(string $property, array $body): array
    {
        $token = $this->validAccessToken();
        $siteUrl = rawurlencode($this->normalizeProperty($property));
        $url = rtrim((string) config('gsc.api_base'), '/') . '/sites/' . $siteUrl . '/searchAnalytics/query';

        $res = Http::withToken($token)
            ->timeout((int) config('gsc.http_timeout', 20))
            ->acceptJson()
            ->post($url, $body);

        if ($res->status() === 401) {
            throw new RuntimeException('Google authorization expired. Reconnect in Super Admin.');
        }
        if ($res->status() === 403) {
            throw new RuntimeException('No access to this Search Console property.');
        }
        if ($res->status() === 404) {
            throw new RuntimeException('Search Console property not found.');
        }
        if ($res->status() === 429) {
            throw new RuntimeException('Google API quota exceeded. Try again later.');
        }
        if (!$res->successful()) {
            throw new RuntimeException($this->friendlyHttpError($res->status(), $res->body()));
        }

        $rows = $res->json('rows') ?? [];
        return is_array($rows) ? $rows : [];
    }

    protected function validAccessToken(): string
    {
        $token = $this->settings->accessToken();
        $expires = $this->settings->accessTokenExpiresAt();
        if ($token !== '' && $expires && $expires > time() + 30) {
            return $token;
        }
        return $this->refreshAccessToken();
    }

    protected function refreshAccessToken(): string
    {
        $refresh = $this->settings->refreshToken();
        if ($refresh === '') {
            throw new RuntimeException('Google account is not connected.');
        }

        $res = Http::asForm()
            ->timeout((int) config('gsc.http_timeout', 20))
            ->post((string) config('gsc.token_url'), [
                'client_id' => $this->settings->clientId(),
                'client_secret' => $this->settings->clientSecret(),
                'refresh_token' => $refresh,
                'grant_type' => 'refresh_token',
            ]);

        if (!$res->successful()) {
            $this->settings->setError('Failed to refresh Google access token.');
            throw new RuntimeException('Google authorization expired. Reconnect in Super Admin.');
        }

        $data = $res->json() ?: [];
        $access = (string) ($data['access_token'] ?? '');
        $expiresIn = (int) ($data['expires_in'] ?? 3600);
        if ($access === '') {
            throw new RuntimeException('Google authorization expired. Reconnect in Super Admin.');
        }

        $this->settings->storeTokens($access, null, $expiresIn, $this->settings->connectedEmail() ?: null);
        return $access;
    }

    protected function pageUrlCandidates(string $pageUrl): array
    {
        $out = [];
        $pageUrl = trim($pageUrl);
        if ($pageUrl === '') {
            return [];
        }
        $out[] = $pageUrl;
        $out[] = rtrim($pageUrl, '/') . '/';
        $out[] = rtrim($pageUrl, '/');
        // http/https swap
        if (stripos($pageUrl, 'https://') === 0) {
            $out[] = 'http://' . substr($pageUrl, 8);
        } elseif (stripos($pageUrl, 'http://') === 0) {
            $out[] = 'https://' . substr($pageUrl, 7);
        }
        return array_values(array_unique(array_filter($out)));
    }

    protected function normalizeProperty(string $property): string
    {
        $property = trim($property);
        if ($property === '') {
            return '';
        }
        if (stripos($property, 'sc-domain:') === 0) {
            return $property;
        }
        // Ensure trailing slash for URL-prefix properties (GSC convention)
        if (preg_match('#^https?://#i', $property) && substr($property, -1) !== '/') {
            $property .= '/';
        }
        return $property;
    }

    protected function friendlyHttpError(int $status, string $body): string
    {
        $json = json_decode($body, true);
        $msg = is_array($json) ? (string) data_get($json, 'error.message', '') : '';
        if ($status >= 500) {
            return 'Google Search Console is temporarily unavailable.';
        }
        if ($msg !== '' && stripos($msg, 'quota') !== false) {
            return 'Google API quota exceeded. Try again later.';
        }
        // Never leak raw Google payloads that might include sensitive details
        return 'Google Search Console request failed. Check property and connection.';
    }

    protected function mapErrorCode(string $message): string
    {
        $m = strtolower($message);
        if (strpos($m, 'expired') !== false || strpos($m, 'reconnect') !== false) {
            return 'token_expired';
        }
        if (strpos($m, 'quota') !== false) {
            return 'quota';
        }
        if (strpos($m, 'not found') !== false) {
            return 'property_not_found';
        }
        if (strpos($m, 'no access') !== false || strpos($m, 'denied') !== false) {
            return 'access_denied';
        }
        if (strpos($m, 'not connected') !== false) {
            return 'not_connected';
        }
        return 'api_error';
    }

    protected function fail(string $code, string $message): array
    {
        return [
            'ok' => false,
            'code' => $code,
            'message' => $message,
            'data' => null,
            'cached' => false,
        ];
    }
}
