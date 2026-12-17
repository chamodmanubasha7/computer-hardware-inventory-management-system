<?php

namespace Config;

use CodeIgniter\Debug\Toolbar\Collectors\Database;
use CodeIgniter\Events\Events;
use CodeIgniter\Exceptions\FrameworkException;

Events::on('pre_system', static function (): void {
    if (ENVIRONMENT !== 'testing') {
        $value = ini_get('zlib.output_compression');

        if (filter_var($value, FILTER_VALIDATE_BOOLEAN) || (int) $value > 0) {
            throw FrameworkException::forEnabledZlibOutputCompression();
        }

        while (ob_get_level() > 0) {
            ob_end_flush();
        }

        ob_start(static fn ($buffer) => $buffer);
    }

    /*
     * Debug Toolbar (development only). respond() answers the toolbar's own "?debugbar" and
     * "?debugbar_time" requests. Without it those requests fell through to the home page, which
     * the session then recorded as the "previous page" (so redirect()->back() went to the home
     * page) and the browser reported "Unexpected token '<'".
     */
    if (CI_DEBUG && ! is_cli()) {
        Events::on('DBQuery', Database::class . '::collect');
        service('toolbar')->respond();
    }
});
