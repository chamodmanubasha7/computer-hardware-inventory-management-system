<?php

namespace App\Libraries;

/**
 * Business information shown on the Contact page, legal documents and invoices. Stored in
 * site_settings and edited by Admin. Empty fields stay empty ("Not provided"); nothing is
 * invented. Name, address, email and phone default to the values in Config\Store until set, and
 * once set they also update Config\Store for the request, so invoices and emails use them.
 */
final class BusinessInfo
{
    public const FIELDS = [
        'business_legal_name' => 'Legal business name',
        'business_trading_name' => 'Trading name',
        'business_registration_no' => 'Business registration number',
        'business_address' => 'Business address',
        'business_email' => 'Contact email',
        'business_phone' => 'Telephone number',
        'business_support_hours' => 'Customer support hours',
        'business_tax_registration' => 'Tax registration details',
        'complaint_contact_info' => 'Complaint contact details',
    ];

    private static ?array $cache = null;

    public static function get(): array
    {
        if (self::$cache === null) {
            $store = config('Store');
            $defaults = array_fill_keys(array_keys(self::FIELDS), '');
            $defaults['business_trading_name'] = (string) $store->storeName;
            $defaults['business_address'] = (string) $store->storeAddress;
            $defaults['business_email'] = (string) $store->storeEmail;
            $defaults['business_phone'] = (string) $store->storePhone;
            $saved = [];
            try {
                $saved = array_column(
                    db_connect()->table('site_settings')->whereIn('setting_key', array_keys(self::FIELDS))->get()->getResultArray(),
                    'value', 'setting_key'
                );
            } catch (\Throwable $e) {
                // Not migrated yet: defaults only.
            }
            self::$cache = array_merge($defaults, array_map('strval', $saved));
        }

        return self::$cache;
    }

    /** Copies saved business details into Config\Store (used by invoices, emails and pages). */
    public static function applyToStoreConfig(): void
    {
        $info = self::get();
        $store = config('Store');
        $name = $info['business_trading_name'] ?: $info['business_legal_name'];
        if ($name !== '') {
            $store->storeName = $name;
        }
        $store->storeAddress = $info['business_address'];
        $store->storeEmail = $info['business_email'];
        $store->storePhone = $info['business_phone'];
    }

    public static function forget(): void
    {
        self::$cache = null;
    }
}
