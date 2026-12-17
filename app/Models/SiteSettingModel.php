<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Admin-editable site settings (key/value). Cookie consent settings fall back to the defaults
 * below until Admin changes them; values are cached for the request.
 */
class SiteSettingModel extends Model
{
    protected $table         = 'site_settings';
    protected $primaryKey    = 'setting_key';
    protected $returnType    = 'array';
    protected $useAutoIncrement = false;
    protected $allowedFields = ['setting_key', 'value', 'updated_by', 'updated_at'];

    /** Longest consent lifetime Admin may set (about 13 months). */
    public const MAX_EXPIRY_DAYS = 395;

    private static ?array $cache = null;

    public static function cookieDefaults(): array
    {
        return [
            'cookie_title' => 'Your Cookie Settings',
            'cookie_description' => 'Your privacy is important to us. We use cookies to improve your browsing experience, understand how visitors use our website, and enhance our services. You can manage your cookie preferences or accept all cookies.',
            'cookie_privacy_url' => '/privacy-policy',
            'cookie_policy_url' => '/cookie-policy',
            'cookie_terms_url' => '/terms',
            'cookie_read_more_url' => '/cookie-policy',
            'cookie_expiry_days' => '180',
            'cookie_version' => '1',
            'analytics_ga_id' => '',
        ];
    }

    /** Cookie consent settings: saved values over defaults. */
    public function cookieSettings(): array
    {
        if (self::$cache === null) {
            $saved = [];
            try {
                $saved = array_column($this->findAll(), 'value', 'setting_key');
            } catch (\Throwable $e) {
                // Table not migrated yet: defaults only.
            }
            self::$cache = array_merge(self::cookieDefaults(), array_intersect_key($saved, self::cookieDefaults()));
        }

        return self::$cache;
    }

    public function saveSettings(array $values, int $userId): void
    {
        $now = date('Y-m-d H:i:s');
        foreach ($values as $key => $value) {
            $this->db->query(
                'INSERT INTO site_settings (setting_key, value, updated_by, updated_at) VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE value = VALUES(value), updated_by = VALUES(updated_by), updated_at = VALUES(updated_at)',
                [$key, (string) $value, $userId, $now]
            );
        }
        self::$cache = null;
    }

    /** A setting URL as a link: site paths become full site URLs. */
    public static function link(string $url): string
    {
        return str_starts_with($url, '/') ? site_url(ltrim($url, '/')) : $url;
    }
}
