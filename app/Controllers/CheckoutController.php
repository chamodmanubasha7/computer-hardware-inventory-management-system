<?php

namespace App\Controllers;

use App\Libraries\BankTransfer;
use App\Libraries\InvoiceMailer;
use App\Libraries\Invoices;
use App\Libraries\LegalDocuments;
use App\Libraries\StockLedger;
use App\Models\BankAccountModel;
use App\Models\CartModel;
use App\Models\OrderModel;
use App\Models\UserModel;

/**
 * Checkout for regular Users. The items, quantities, prices and totals are always worked out here
 * from the database; nothing the browser sends about products or amounts is used.
 */
class CheckoutController extends BaseController
{
    public function index()
    {
        $userId = (int) session()->get('user_id');
        [$lines, $skipped] = $this->checkoutLines($userId);
        if ($lines === []) {
            return redirect()->to('/user/cart')->with('error', $skipped > 0
                ? 'None of the items in your cart can be bought right now. Remove them and choose available hardware.'
                : 'Your cart is empty. Add hardware before checking out.');
        }

        // A fresh token per checkout page: the order can be placed with it once.
        $token = bin2hex(random_bytes(16));
        session()->set('checkout_token', $token);

        $user = (new UserModel())->find($userId);
        $lastOrder = (new OrderModel())->where('user_id', $userId)->orderBy('id', 'DESC')->first();
        $subtotal = array_sum(array_column($lines, 'line_total'));
        $deliveryFee = config('Store')->deliveryFee;

        return view('user/checkout/index', [
            'title' => 'Checkout',
            'lines' => $lines,
            'skipped' => $skipped,
            'isBuyNow' => session()->get('buy_now') !== null,
            'subtotal' => $subtotal,
            'deliveryFee' => $deliveryFee,
            'total' => $subtotal + $deliveryFee,
            'token' => $token,
            'customer' => [
                'customer_name' => $user['name'] ?? '',
                'customer_email' => $user['email'] ?? '',
                'customer_phone' => $user['phone'] ?? ($lastOrder['customer_phone'] ?? ''),
                'delivery_address' => $lastOrder['delivery_address'] ?? '',
                'delivery_city' => $lastOrder['delivery_city'] ?? '',
                'delivery_postal_code' => $lastOrder['delivery_postal_code'] ?? '',
            ],
            'store' => config('Store'),
            'bankAccounts' => (new BankAccountModel())->active(),
            'legalDocs' => $legalDocs = (new LegalDocuments())->checkoutDocuments(),
            'legalFingerprint' => LegalDocuments::fingerprint($legalDocs),
            'privacyPublished' => ($privacy = (new LegalDocuments())->bySlug('privacy-policy')) && (int) $privacy['is_published'] === 1,
        ]);
    }

    public function place()
    {
        $userId = (int) session()->get('user_id');
        $orders = new OrderModel();
        $token = (string) $this->request->getPost('checkout_token');

        // A repeated submit of the same checkout page goes to the order it already created.
        if ($token !== '' && ($existing = $orders->where('checkout_token', $token)->where('user_id', $userId)->first())) {
            return redirect()->to('/user/orders/' . $existing['order_number']);
        }
        if ($token === '' || ! hash_equals((string) session()->get('checkout_token'), $token)) {
            return redirect()->to('/user/checkout')->with('error', 'This checkout page has expired. Please review your order and place it again.');
        }

        // Bank transfer needs at least one active store bank account to pay into.
        $methods = ['cod'];
        if ((new BankAccountModel())->where('is_active', 1)->countAllResults() > 0) {
            $methods[] = 'bank_transfer';
        }
        if (config('Store')->onlinePaymentEnabled) {
            $methods[] = 'online';
        }
        $rules = [
            'customer_name' => ['label' => 'Full name', 'rules' => 'required|max_length[120]'],
            'customer_email' => ['label' => 'Email address', 'rules' => 'required|valid_email|max_length[190]'],
            'customer_phone' => ['label' => 'Phone number', 'rules' => 'required|max_length[30]|regex_match[/^[0-9+()\-\s]{7,30}$/]'],
            'delivery_address' => ['label' => 'Delivery address', 'rules' => 'required|max_length[255]'],
            'delivery_city' => ['label' => 'City', 'rules' => 'required|max_length[100]'],
            'delivery_postal_code' => ['label' => 'Postal code', 'rules' => 'required|max_length[20]|alpha_numeric_space'],
            'delivery_notes' => ['label' => 'Delivery notes', 'rules' => 'permit_empty|max_length[500]'],
            'payment_method' => ['label' => 'Payment method', 'rules' => 'required|in_list[' . implode(',', $methods) . ']'],
        ];
        if (! $this->validate($rules, ['customer_phone' => ['regex_match' => 'Enter a valid phone number (digits, spaces, +, - and brackets).'], 'payment_method' => ['in_list' => 'Choose an available payment method.']])) {
            return redirect()->to('/user/checkout')->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        // The customer accepts the published purchase terms exactly as shown on the checkout page.
        $legalDocs = (new LegalDocuments())->checkoutDocuments();
        if ($legalDocs !== []) {
            if ((string) $this->request->getPost('legal_fingerprint') !== LegalDocuments::fingerprint($legalDocs)) {
                return redirect()->to('/user/checkout')->withInput()->with('error', 'Our terms were updated while you were checking out. Please review the current versions and place your order again.');
            }
            if ($this->request->getPost('accept_terms') !== '1') {
                return redirect()->to('/user/checkout')->withInput()->with('error', 'Please confirm that you have read and accept the terms listed at checkout.');
            }
        }

        // What to buy comes from the cart (or the Buy now choice) on the server, never the form.
        [$lines] = $this->checkoutLines($userId);
        if ($lines === []) {
            return redirect()->to('/user/cart')->with('error', 'There is nothing available to order. Your cart has been updated.');
        }

        $db = db_connect();
        $ledger = new StockLedger($db);
        $orderNumber = $orders->newOrderNumber();
        $db->transStart();

        // For each product: lock it, pick the cheapest purchasable units, and reserve exactly those.
        // Two customers can never get the same unit, and no product can be oversold.
        $reserved = [];
        foreach ($lines as $line) {
            $productId = $line['product_id'];
            $wanted = $line['requested'];
            $ledger->lockProduct($productId);
            $units = $db->query(
                "SELECT id FROM assets WHERE product_id = ? AND status = 'Available' AND sale_price IS NOT NULL ORDER BY sale_price ASC, id ASC LIMIT " . (int) $wanted . ' FOR UPDATE',
                [$productId]
            )->getResultArray();
            if (count($units) < $wanted) {
                $db->transRollback();
                return redirect()->to('/user/cart')->with('error', 'Insufficient available stock: only ' . count($units) . ' of ' . $line['name'] . ' ' . (count($units) === 1 ? 'is' : 'are') . ' left. Your cart shows what is still available.');
            }
            $ids = array_map('intval', array_column($units, 'id'));
            $db->table('assets')->whereIn('id', $ids)->where('status', 'Available')->update(['status' => 'Reserved']);
            if ($db->affectedRows() !== count($ids)) {
                $db->transRollback();
                return redirect()->to('/user/cart')->with('error', 'Sorry, some items were just bought. Your cart shows what is still available.');
            }
            $ledger->record($productId, 'reserved', -count($ids), count($ids) . ' unit' . (count($ids) === 1 ? '' : 's') . ' reserved for a customer order.', null, $orderNumber);
            array_push($reserved, ...$ids);
        }

        // Prices and details read now, from the reserved units themselves.
        $assets = $db->table('assets a')
            ->select('a.id, a.product_id, a.name, a.asset_tag, a.brand, a.model, a.image, a.sale_price, c.name AS category_name')
            ->join('categories c', 'c.id = a.category_id', 'left')
            ->whereIn('a.id', $reserved)
            ->orderBy('a.product_id')->orderBy('a.sale_price')
            ->get()->getResultArray();
        $subtotal = array_sum(array_map(static fn ($a) => (float) $a['sale_price'], $assets));
        $deliveryFee = config('Store')->deliveryFee;
        $post = $this->validator->getValidated();

        $orderRow = [
            'order_number' => $orderNumber,
            'user_id' => $userId,
            'customer_name' => trim($post['customer_name']),
            'customer_email' => strtolower(trim($post['customer_email'])),
            'customer_phone' => trim($post['customer_phone']),
            'delivery_address' => trim($post['delivery_address']),
            'delivery_city' => trim($post['delivery_city']),
            'delivery_postal_code' => strtoupper(trim($post['delivery_postal_code'])),
            'delivery_notes' => trim((string) ($post['delivery_notes'] ?? '')) ?: null,
            'subtotal' => $subtotal,
            'delivery_fee' => $deliveryFee,
            'total_amount' => $subtotal + $deliveryFee,
            'currency' => config('Store')->currency,
            'payment_method' => $post['payment_method'],
            'payment_status' => 'Pending',
            'order_status' => 'Pending',
            'checkout_token' => $token,
        ];
        $orderId = (int) $orders->insert($orderRow, true);
        if ($post['payment_method'] === 'bank_transfer') {
            (new BankTransfer($db))->create($orderId, $orderRow);
        }

        $now = date('Y-m-d H:i:s');
        foreach ($assets as $asset) {
            $db->table('order_items')->insert([
                'order_id' => $orderId,
                'asset_id' => (int) $asset['id'],
                'name_snapshot' => $asset['name'],
                'asset_tag_snapshot' => $asset['asset_tag'],
                'brand_model_snapshot' => trim(($asset['brand'] ?? '') . ' ' . ($asset['model'] ?? '')) ?: null,
                'category_snapshot' => $asset['category_name'],
                'image_snapshot' => $asset['image'],
                'unit_price' => $asset['sale_price'],
                'quantity' => 1,
                'subtotal' => $asset['sale_price'],
                'created_at' => $now,
            ]);
        }
        $orders->addEvent($orderId, 'status', 'Pending', 'Order placed by the customer.');
        // The invoice is issued with the order: if it cannot be, the order is not placed either.
        try {
            $invoice = (new Invoices($db))->createForOrder($orderId);
        } catch (\Throwable $e) {
            log_message('error', 'Invoice for order {order} failed: {message}', ['order' => $orderNumber, 'message' => $e->getMessage()]);
            $db->transRollback();

            return redirect()->to('/user/checkout')->withInput()->with('error', 'Your order could not be placed. Nothing was charged or reserved; please try again.');
        }
        (new LegalDocuments($db))->recordAcceptances($userId, $orderId, $legalDocs, 'checkout');
        if (session()->get('buy_now') === null) {
            (new CartModel())->removeProducts($userId, array_column($lines, 'product_id'));
        }
        $db->transComplete();

        if (! $db->transStatus()) {
            log_message('error', 'Order placement failed for user {user}.', ['user' => $userId]);
            return redirect()->to('/user/checkout')->withInput()->with('error', 'Your order could not be placed. Nothing was charged or reserved; please try again.');
        }

        session()->remove(['checkout_token', 'buy_now']);
        write_audit('INVOICE_ISSUED', 'Invoice', (int) $invoice['id'], 'Invoice ' . $invoice['invoice_number'] . ' issued for order ' . $orderNumber . '.');
        write_audit('ORDER_PLACED', 'Order', $orderId, 'Order ' . $orderNumber . ' placed (' . count($assets) . ' unit' . (count($assets) === 1 ? '' : 's') . ', ' . money($subtotal + $deliveryFee) . ').');

        // The order and invoice are saved; emailing the invoice can fail without affecting them.
        try {
            (new InvoiceMailer($db))->sendAutomatic((int) $invoice['id']);
        } catch (\Throwable $e) {
            log_message('error', 'Invoice email for order {order} not sent: {message}', ['order' => $orderNumber, 'message' => $e->getMessage()]);
        }

        return redirect()->to('/user/orders/' . $orderNumber)->with('order_placed', true);
    }

    /**
     * The lines being checked out: the Buy now product alone, or the cart. Lines with nothing
     * purchasable are left out and counted; quantities are capped at what is in stock.
     *
     * @return array{0: list<array>, 1: int}
     */
    private function checkoutLines(int $userId): array
    {
        $cart = new CartModel();
        $buyNow = session()->get('buy_now');
        if (is_array($buyNow)) {
            $line = $cart->buildLine((int) $buyNow['product_id'], (int) $buyNow['quantity']);
            if ($line !== null && $line['purchasable'] && $line['quantity'] === $line['requested']) {
                return [[$line], 0];
            }
            session()->remove('buy_now');

            return [[], 1];
        }

        $lines = $cart->linesFor($userId);
        $ok = [];
        foreach ($lines as $line) {
            if ($line['purchasable']) {
                // Order what is in stock; the cart page already lowered the saved quantity.
                $line['requested'] = $line['quantity'];
                $ok[] = $line;
            }
        }

        return [$ok, count($lines) - count($ok)];
    }
}
