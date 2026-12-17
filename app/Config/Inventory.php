<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Stock management settings.
 */
class Inventory extends BaseConfig
{
    /**
     * A product is "Low stock" when its available units are at or below this number (and above 0).
     * Admins can override it per product on the Stock page.
     */
    public int $defaultLowStockThreshold = 2;

    /** Largest number of units one Add, Remove or Update operation may change. */
    public int $maxUnitsPerOperation = 100;
}
