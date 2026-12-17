<?php

namespace Config;

use App\Filters\AuthFilter;
use App\Filters\RoleFilter;
use CodeIgniter\Config\Filters as BaseFilters;
use CodeIgniter\Filters\CSRF;
use CodeIgniter\Filters\DebugToolbar;
use CodeIgniter\Filters\ForceHTTPS;
use CodeIgniter\Filters\Honeypot;
use CodeIgniter\Filters\PageCache;
use CodeIgniter\Filters\PerformanceMetrics;

class Filters extends BaseFilters
{
    public array $aliases = [
        'csrf'       => CSRF::class,
        'toolbar'    => DebugToolbar::class,
        'honeypot'   => Honeypot::class,
        'forcehttps' => ForceHTTPS::class,
        'pagecache'  => PageCache::class,
        'performance' => PerformanceMetrics::class,
        'auth'       => AuthFilter::class,
        'role'       => RoleFilter::class,
    ];

    public array $globals = [
        // cookie-consent only logs a visitor's cookie choice; see CookieConsentController::record().
        'before' => ['csrf' => ['except' => ['cookie-consent']]],
        'after'  => [],
    ];

    public array $methods = [];
    public array $filters = [];
}
