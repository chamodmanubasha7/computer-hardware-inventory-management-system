<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Online store settings. Edit these values for your store; nothing here is filled in for you.
 */
class Store extends BaseConfig
{
    /** ISO currency code shown with every price and saved on each order. */
    public string $currency = 'LKR';

    /**
     * Shown on invoices. The name is the store's existing brand; address, email, phone and terms are
     * printed only once you fill them in. Set them in .env (store.storeAddress, store.storeEmail,
     * store.storePhone) so real contact details are never committed to version control.
     */
    public string $storeName = 'Hardware Inventory System';
    public string $storeAddress = '';
    public string $storeEmail = '';
    public string $storePhone = '';
    /** Terms and conditions printed at the foot of every invoice (blank: none printed). */
    public string $invoiceTerms = '';

    /** Flat delivery fee added to every order. 0 means free delivery. */
    public float $deliveryFee = 0.0;

    /**
     * Bank-transfer account details are managed by Admin under Bank Accounts (bank_accounts table);
     * only active accounts are shown at checkout. With none active, Bank transfer cannot be chosen.
     *
     * Whether Staff may approve or reject bank-transfer payments. Staff can always view payments and
     * receipts, add notes and mark a payment under verification; Admin can always do everything.
     */
    public bool $staffCanVerifyPayments = false;

    /**
     * Online card payments need a payment gateway account and integration. Until one is set up the
     * option is shown but cannot be chosen, and no payment is ever marked Paid automatically.
     */
    public bool $onlinePaymentEnabled = false;
}
