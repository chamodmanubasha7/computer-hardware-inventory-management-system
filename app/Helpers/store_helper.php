<?php

if (! function_exists('money')) {
    /** Formats an amount in the store currency, e.g. "LKR 125,000.00". */
    function money(float|int|string|null $amount, ?string $currency = null): string
    {
        $currency ??= config('Store')->currency;

        return $currency . ' ' . number_format((float) $amount, 2);
    }
}

if (! function_exists('order_badge_class')) {
    /** CSS modifier for an order or payment status badge. */
    function order_badge_class(string $status): string
    {
        return match ($status) {
            'Delivered', 'Paid' => 'order-badge--success',
            'Confirmed', 'Processing', 'Shipped' => 'order-badge--info',
            'Cancelled', 'Failed' => 'order-badge--danger',
            'Refunded' => 'order-badge--muted',
            default => 'order-badge--pending',
        };
    }
}

// Admin-edited business details (Compliance > Business Information) override Config\Store.
\App\Libraries\BusinessInfo::applyToStoreConfig();
