<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Customer orders and the rules for moving them along. Order lines live in order_items and the
 * tracking timeline in order_events.
 */
class OrderModel extends Model
{
    public const ORDER_STATUSES = ['Pending', 'Confirmed', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];
    public const PAYMENT_STATUSES = ['Pending', 'Paid', 'Failed', 'Refunded'];
    public const PAYMENT_METHODS = [
        'cod' => 'Cash on delivery',
        'bank_transfer' => 'Bank transfer',
        'online' => 'Online card payment',
    ];
    /** Statuses in which the ordered hardware is held for the customer. */
    public const OPEN_STATUSES = ['Pending', 'Confirmed', 'Processing', 'Shipped'];

    /**
     * Next order status each role may set from a given status. Staff move orders through fulfilment;
     * confirming and cancelling are Admin decisions. (Customers may cancel their own Pending orders.)
     */
    private const TRANSITIONS = [
        'admin' => [
            'Pending' => ['Confirmed', 'Cancelled'],
            'Confirmed' => ['Processing', 'Cancelled'],
            'Processing' => ['Shipped', 'Cancelled'],
            'Shipped' => ['Delivered'],
        ],
        'staff' => [
            'Confirmed' => ['Processing'],
            'Processing' => ['Shipped'],
            'Shipped' => ['Delivered'],
        ],
    ];

    protected $table         = 'orders';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'order_number', 'user_id', 'customer_name', 'customer_email', 'customer_phone',
        'delivery_address', 'delivery_city', 'delivery_postal_code', 'delivery_notes',
        'subtotal', 'delivery_fee', 'total_amount', 'currency', 'payment_method',
        'payment_status', 'payment_reference', 'order_status', 'checkout_token',
    ];
    protected $useTimestamps = true;
    protected $afterUpdate   = ['syncInvoices'];

    /** Keeps each updated order's invoice payment status and status in step with the order. */
    protected function syncInvoices(array $data): array
    {
        $invoices = new \App\Libraries\Invoices($this->db);
        foreach ((array) ($data['id'] ?? []) as $id) {
            $invoices->sync((int) $id);
        }

        return $data;
    }

    public static function allowedNextStatuses(string $role, string $current): array
    {
        return self::TRANSITIONS[$role][$current] ?? [];
    }

    public function newOrderNumber(): string
    {
        do {
            $number = 'ORD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        } while ($this->where('order_number', $number)->countAllResults() > 0);

        return $number;
    }

    public function items(int $orderId): array
    {
        return $this->db->table('order_items')->where('order_id', $orderId)->orderBy('id')->get()->getResultArray();
    }

    public function events(int $orderId): array
    {
        return $this->db->table('order_events e')
            ->select('e.*, u.name AS user_name, u.role AS user_role')
            ->join('users u', 'u.id = e.user_id', 'left')
            ->where('e.order_id', $orderId)
            ->orderBy('e.id', 'ASC')
            ->get()->getResultArray();
    }

    public function addEvent(int $orderId, string $type, string $value, ?string $note = null): void
    {
        $this->db->table('order_events')->insert([
            'order_id' => $orderId,
            'user_id' => session()->get('user_id') ? (int) session()->get('user_id') : null,
            'type' => $type,
            'value' => $value,
            'note' => $note,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Applies an order status change and its effect on the hardware: delivered items become Sold,
     * cancelled items go back to Available (only if they are still Reserved for this order).
     * Call inside a transaction.
     */
    public function applyStatus(array $order, string $status, ?string $note = null): void
    {
        $this->update((int) $order['id'], ['order_status' => $status]);
        $assetIds = array_map('intval', array_column($this->items((int) $order['id']), 'asset_id'));
        if ($assetIds !== [] && in_array($status, ['Delivered', 'Cancelled'], true)) {
            // Units still reserved for this order, per product, before they change.
            $held = $this->db->table('assets')->select('product_id, COUNT(*) AS units')
                ->whereIn('id', $assetIds)->where('status', 'Reserved')->where('product_id IS NOT NULL', null, false)
                ->groupBy('product_id')->get()->getResultArray();
            $newStatus = $status === 'Delivered' ? 'Sold' : 'Available';
            $this->db->table('assets')->whereIn('id', $assetIds)->where('status', 'Reserved')
                ->update(['status' => $newStatus, 'updated_by' => session()->get('user_id')]);

            $ledger = new \App\Libraries\StockLedger($this->db);
            foreach ($held as $row) {
                $units = (int) $row['units'];
                if ($status === 'Cancelled') {
                    $ledger->record((int) $row['product_id'], 'released', $units, $units . ' reserved unit' . ($units === 1 ? '' : 's') . ' returned to stock: order cancelled.', null, $order['order_number']);
                } else {
                    $ledger->record((int) $row['product_id'], 'sold', 0, $units . ' reserved unit' . ($units === 1 ? '' : 's') . ' delivered and sold.', null, $order['order_number']);
                }
            }
        }
        $this->addEvent((int) $order['id'], 'status', $status, $note);
    }
}
