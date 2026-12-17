<?php

namespace App\Libraries;

use App\Models\ProductModel;
use CodeIgniter\Database\BaseConnection;
use RuntimeException;

/**
 * The one place that changes stock and records it. Stock is counted from individually tracked
 * units, so "adding stock" creates new units and "removing stock" takes Available units out of
 * stock (Damaged or Retired) without deleting them. Every change is written to stock_movements.
 *
 * Call the operations inside a transaction; each one locks the product row first, so two people
 * changing the same product's stock at the same time are applied one after the other.
 */
class StockLedger
{
    public const TYPES = [
        'opening' => 'Opening stock',
        'added' => 'Stock added',
        'removed' => 'Stock removed',
        'adjusted' => 'Stock adjusted',
        'reserved' => 'Stock reserved',
        'released' => 'Stock returned',
        'sold' => 'Sold',
        'assigned' => 'Assigned',
        'returned' => 'Assignment returned',
        'created' => 'Unit created',
        'status_changed' => 'Status changed',
        'moved' => 'Moved between products',
        'deleted' => 'Unit deleted',
    ];

    /** Reasons offered when removing stock, and the status removed units get. */
    public const REMOVAL_REASONS = [
        'Damaged' => 'Damaged',
        'Lost or stolen' => 'Retired',
        'Returned to supplier' => 'Retired',
        'Written off' => 'Retired',
        'Other' => 'Retired',
    ];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /** Locks the product row until the surrounding transaction ends. */
    public function lockProduct(int $productId): ?array
    {
        return $this->db->query('SELECT * FROM products WHERE id = ? FOR UPDATE', [$productId])->getRowArray();
    }

    public function available(int $productId): int
    {
        return $this->db->table('assets')->where('product_id', $productId)->where('status', 'Available')->countAllResults();
    }

    /**
     * Records a change that has already been applied to the units. $delta is the change in the
     * product's available units; the new quantity is read back from the units themselves.
     */
    public function record(int $productId, string $type, int $delta, string $reason, ?int $assetId = null, ?string $reference = null, ?string $token = null): void
    {
        $new = $this->available($productId);
        $this->db->table('stock_movements')->insert([
            'product_id' => $productId,
            'asset_id' => $assetId,
            'movement_type' => $type,
            'previous_quantity' => $new - $delta,
            'quantity_changed' => $delta,
            'new_quantity' => $new,
            'reason' => mb_substr($reason, 0, 255),
            'reference' => $reference !== null && $reference !== '' ? mb_substr($reference, 0, 120) : null,
            'request_token' => $token,
            'user_id' => session()->get('user_id') ? (int) session()->get('user_id') : null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function tokenUsed(string $token): bool
    {
        return $token !== '' && $this->db->table('stock_movements')->where('request_token', $token)->countAllResults() > 0;
    }

    /**
     * Adds $quantity new Available units, copied from the product's most recent unit (specs, price,
     * photos). Asset tags are generated; serial numbers are left for staff to fill in.
     *
     * @return list<string> the new asset tags
     */
    public function addUnits(int $productId, int $quantity, string $type, string $reason, ?string $reference, ?string $token): array
    {
        $template = $this->db->table('assets')->where('product_id', $productId)->orderBy('id', 'DESC')->get()->getRowArray();
        if (! $template) {
            throw new RuntimeException('This product has no unit to copy. Add the first unit from Add Hardware.');
        }
        $images = $this->db->table('asset_images')->where('asset_id', $template['id'])->orderBy('is_primary', 'DESC')->orderBy('sort_order')->get()->getResultArray();
        $userId = session()->get('user_id') ? (int) session()->get('user_id') : null;
        $now = date('Y-m-d H:i:s');
        $tags = [];

        foreach ($this->nextTags($template['asset_tag'], $quantity) as $tag) {
            $this->db->table('assets')->insert([
                'asset_tag' => $tag,
                'name' => $template['name'],
                'category_id' => $template['category_id'],
                'product_id' => $productId,
                'brand' => $template['brand'],
                'model' => $template['model'],
                'processor' => $template['processor'],
                'ram' => $template['ram'],
                'storage' => $template['storage'],
                'operating_system' => $template['operating_system'],
                'sale_price' => $template['sale_price'],
                'supplier' => $reference !== null && $reference !== '' ? mb_substr($reference, 0, 150) : $template['supplier'],
                'status' => 'Available',
                'condition' => $template['condition'],
                'location' => $template['location'],
                'description' => $template['description'],
                'image' => $template['image'],
                'notes' => 'Added through stock management: ' . mb_substr($reason, 0, 200),
                'created_by' => $userId,
                'updated_by' => $userId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $assetId = (int) $this->db->insertID();
            // Same photos; the files are shared and only deleted once no unit uses them.
            foreach ($images as $image) {
                $this->db->table('asset_images')->insert([
                    'asset_id' => $assetId,
                    'path' => $image['path'],
                    'is_primary' => $image['is_primary'],
                    'sort_order' => $image['sort_order'],
                    'created_by' => $userId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            $tags[] = $tag;
        }
        $this->record($productId, $type, $quantity, $reason . ' (units ' . implode(', ', $tags) . ')', null, $reference, $token);

        return $tags;
    }

    /**
     * Takes $quantity Available units out of stock, newest first: Damaged for that reason, otherwise
     * Retired. Units that are assigned, reserved or under service are never touched.
     *
     * @return list<string> the affected asset tags
     */
    public function removeUnits(int $productId, int $quantity, string $type, string $reasonKey, string $reason, ?string $token): array
    {
        $status = self::REMOVAL_REASONS[$reasonKey] ?? 'Retired';
        $units = $this->db->query(
            "SELECT id, asset_tag FROM assets WHERE product_id = ? AND status = 'Available' ORDER BY id DESC LIMIT " . (int) $quantity . ' FOR UPDATE',
            [$productId]
        )->getResultArray();
        if (count($units) < $quantity) {
            throw new RuntimeException('Insufficient available stock: only ' . count($units) . ' unit' . (count($units) === 1 ? ' is' : 's are') . ' available.');
        }
        $ids = array_map('intval', array_column($units, 'id'));
        $this->db->table('assets')->whereIn('id', $ids)->where('status', 'Available')->update([
            'status' => $status,
            'updated_by' => session()->get('user_id'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        if ($this->db->affectedRows() !== $quantity) {
            throw new RuntimeException('The stock changed while saving. Nothing was removed; please try again.');
        }
        $tags = array_column($units, 'asset_tag');
        $this->record($productId, $type, -$quantity, $reason . ' (units ' . implode(', ', $tags) . ' → ' . $status . ')', null, null, $token);

        return $tags;
    }

    /** $count unused asset tags based on the template's tag, e.g. IT-LAP-001-U02, -U03 … */
    private function nextTags(string $templateTag, int $count): array
    {
        $base = preg_replace('/-U\d+$/', '', $templateTag);
        $existing = array_column($this->db->table('assets')->select('asset_tag')->like('asset_tag', $base . '-U', 'after')->get()->getResultArray(), 'asset_tag');
        $taken = array_flip(array_map('strtoupper', $existing));
        $tags = [];
        for ($n = 2; count($tags) < $count; $n++) {
            $tag = sprintf('%s-U%02d', $base, $n);
            if (! isset($taken[strtoupper($tag)]) && mb_strlen($tag) <= 50) {
                $tags[] = $tag;
            }
        }

        return $tags;
    }
}
