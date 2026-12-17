<?php

namespace App\Services\Integrations;

use App\Models\SaasSetting;
use Illuminate\Support\Facades\Crypt;

/**
 * Platform-wide Meta / TikTok developer app credentials (Super Admin).
 */
class IntegrationAppSettings
{
    public const META_APP_ID = 'meta_oauth_app_id';
    public const META_APP_SECRET = 'meta_oauth_app_secret_encrypted';
    public const TIKTOK_APP_ID = 'tiktok_oauth_app_id';
    public const TIKTOK_APP_SECRET = 'tiktok_oauth_app_secret_encrypted';

    public function metaAppId(): string
    {
        $id = trim((string) SaasSetting::get(self::META_APP_ID, ''));
        return $id !== '' ? $id : trim((string) config('integrations.meta.app_id', ''));
    }

    public function metaAppSecret(): string
    {
        $enc = (string) SaasSetting::get(self::META_APP_SECRET, '');
        if ($enc !== '') {
            return $this->decrypt($enc);
        }
        return trim((string) config('integrations.meta.app_secret', ''));
    }

    public function tiktokAppId(): string
    {
        $id = trim((string) SaasSetting::get(self::TIKTOK_APP_ID, ''));
        return $id !== '' ? $id : trim((string) config('integrations.tiktok.app_id', ''));
    }

    public function tiktokAppSecret(): string
    {
        $enc = (string) SaasSetting::get(self::TIKTOK_APP_SECRET, '');
        if ($enc !== '') {
            return $this->decrypt($enc);
        }
        return trim((string) config('integrations.tiktok.app_secret', ''));
    }

    public function metaConfigured(): bool
    {
        return $this->metaAppId() !== '' && $this->metaAppSecret() !== '';
    }

    public function tiktokConfigured(): bool
    {
        return $this->tiktokAppId() !== '' && $this->tiktokAppSecret() !== '';
    }

    public function metaRedirectUri(): string
    {
        return url((string) config('integrations.meta.redirect_path'));
    }

    public function tiktokRedirectUri(): string
    {
        return url((string) config('integrations.tiktok.redirect_path'));
    }

    public function saveMeta(?string $appId, ?string $appSecret): void
    {
        if ($appId !== null) {
            SaasSetting::put(self::META_APP_ID, trim($appId));
        }
        if ($appSecret !== null && trim($appSecret) !== '') {
            SaasSetting::put(self::META_APP_SECRET, Crypt::encryptString(trim($appSecret)));
        }
    }

    public function saveTikTok(?string $appId, ?string $appSecret): void
    {
        if ($appId !== null) {
            SaasSetting::put(self::TIKTOK_APP_ID, trim($appId));
        }
        if ($appSecret !== null && trim($appSecret) !== '') {
            SaasSetting::put(self::TIKTOK_APP_SECRET, Crypt::encryptString(trim($appSecret)));
        }
    }

    public function toAdminView(): array
    {
        return [
            'meta' => [
                'app_id' => $this->metaAppId(),
                'has_secret' => $this->metaAppSecret() !== '',
                'is_configured' => $this->metaConfigured(),
                'redirect_uri' => $this->metaRedirectUri(),
                'scopes' => config('integrations.meta.scopes', []),
            ],
            'tiktok' => [
                'app_id' => $this->tiktokAppId(),
                'has_secret' => $this->tiktokAppSecret() !== '',
                'is_configured' => $this->tiktokConfigured(),
                'redirect_uri' => $this->tiktokRedirectUri(),
            ],
        ];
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
