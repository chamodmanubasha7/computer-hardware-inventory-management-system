<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * A product groups identical hardware units: the same name, brand, model and category. Units stay
 * individually tracked in `assets`; a product's stock is how many of its units are in each status.
 */
class ProductModel extends Model
{
    public const STOCK_IN = 'In stock';
    public const STOCK_LOW = 'Low stock';
    public const STOCK_OUT = 'Out of stock';

    protected $table         = 'products';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['product_key', 'name', 'brand', 'model', 'category_id', 'low_stock_threshold'];
    protected $useTimestamps = true;

    /** The grouping key: case, extra spaces and empty brand/model do not make a different product. */
    public static function keyFor(?string $name, ?string $brand, ?string $model, int|string|null $categoryId): string
    {
        $norm = static fn (?string $v): string => preg_replace('/\s+/', ' ', mb_strtolower(trim((string) $v)));

        return implode('|', [$norm($name), $norm($brand), $norm($model), (int) $categoryId]);
    }

    /** The product a unit belongs to, created if it is the first unit of its kind. */
    public function idForAsset(array $asset): int
    {
        $key = self::keyFor($asset['name'] ?? '', $asset['brand'] ?? null, $asset['model'] ?? null, $asset['category_id'] ?? null);
        $existing = $this->where('product_key', $key)->first();
        if ($existing) {
            return (int) $existing['id'];
        }
        $brand = trim((string) ($asset['brand'] ?? ''));
        $model = trim((string) ($asset['model'] ?? ''));

        return (int) $this->insert([
            'product_key' => $key,
            'name' => trim((string) $asset['name']),
            'brand' => $brand !== '' ? $brand : null,
            'model' => $model !== '' ? $model : null,
            'category_id' => $asset['category_id'] ?: null,
        ], true);
    }

    /**
     * Units of a product that can be bought online right now: Available and with a selling price,
     * cheapest first. Checkout reserves units in this order.
     */
    public function purchasableUnits(int $productId): array
    {
        return $this->db->table('assets')
            ->select('id, asset_tag, sale_price')
            ->where('product_id', $productId)
            ->where('status', 'Available')
            ->where('sale_price IS NOT NULL', null, false)
            ->orderBy('sale_price', 'ASC')->orderBy('id', 'ASC')
            ->get()->getResultArray();
    }

    /** The unit shown for a product in the shop: newest Available unit, one with a photo first. */
    public function displayUnit(int $productId, bool $availableOnly = true): ?array
    {
        $builder = $this->db->table('assets a')
            ->select('a.*, c.name AS category_name')
            ->join('categories c', 'c.id = a.category_id', 'left')
            ->where('a.product_id', $productId);
        if ($availableOnly) {
            $builder->where('a.status', 'Available');
        }

        return $builder->orderBy('a.image IS NULL', 'ASC', false)->orderBy('a.id', 'DESC')->get()->getRowArray() ?: null;
    }

    public static function threshold(?array $product): int
    {
        return isset($product['low_stock_threshold']) && $product['low_stock_threshold'] !== null
            ? (int) $product['low_stock_threshold']
            : config('Inventory')->defaultLowStockThreshold;
    }

    public static function stockStatus(int $available, int $threshold): string
    {
        if ($available <= 0) {
            return self::STOCK_OUT;
        }

        return $available <= $threshold ? self::STOCK_LOW : self::STOCK_IN;
    }

    /**
     * Every product with its unit counts per status, for the Stock page. Units that were sold or
     * retired no longer count as stock on hand.
     */
    /**
     * Every product with its unit counts per status, for the Stock page and the Hardware tab.
     * Counts come from the units themselves; units that were sold or retired are not stock on hand.
     *
     * Filters: q (product name/brand/model, or any unit's tag or serial), category, status
     * (In stock / Low stock / Out of stock, or 'available' for anything with stock), unit_status
     * and assigned_user (products with at least one matching unit), sort.
     */
    public function stockRows(array $filters = []): array
    {
        $builder = $this->db->table('products p')
            ->select("p.*, c.name AS category_name,
                COUNT(a.id) AS registered,
                SUM(a.status = 'Available') AS available,
                SUM(a.status = 'Assigned') AS assigned,
                SUM(a.status = 'Reserved') AS reserved,
                SUM(a.status IN ('Under Repair', 'Under Maintenance', 'Damaged')) AS unavailable,
                SUM(a.status NOT IN ('Sold', 'Retired')) AS on_hand,
                MAX(a.created_at) AS newest_unit,
                MAX(a.id) AS template_id,
                (SELECT MAX(sm.created_at) FROM stock_movements sm WHERE sm.product_id = p.id) AS last_movement,
                (SELECT a2.image FROM assets a2 WHERE a2.product_id = p.id AND a2.image IS NOT NULL ORDER BY a2.id DESC LIMIT 1) AS image", false)
            ->join('categories c', 'c.id = p.category_id', 'left')
            ->join('assets a', 'a.product_id = p.id', 'left')
            ->groupBy('p.id')
            ->orderBy('p.name')->orderBy('p.brand')->orderBy('p.model');

        if (($filters['q'] ?? '') !== '') {
            $q = $filters['q'];
            $builder->groupStart()
                ->like('p.name', $q)->orLike('p.brand', $q)->orLike('p.model', $q)
                ->orWhereIn('p.id', static fn ($sub) => $sub->select('product_id')->from('assets')
                    ->groupStart()->like('asset_tag', $q)->orLike('serial_number', $q)->groupEnd())
                ->groupEnd();
        }
        if (($filters['category'] ?? '') !== '') {
            $builder->where('p.category_id', (int) $filters['category']);
        }
        if (($filters['unit_status'] ?? '') !== '') {
            $status = $filters['unit_status'];
            $builder->whereIn('p.id', static fn ($sub) => $sub->select('product_id')->from('assets')->where('status', $status));
        }
        if (! empty($filters['with_units'])) {
            // Skip products whose units have all been deleted: nothing left to show or restock from.
            $builder->having('COUNT(a.id) >', 0);
        }
        if (($filters['assigned_user'] ?? '') !== '') {
            $userId = (int) $filters['assigned_user'];
            $builder->whereIn('p.id', static fn ($sub) => $sub->select('a3.product_id')->from('assets a3')
                ->join('asset_assignments aa', 'aa.asset_id = a3.id')
                ->where('aa.user_id', $userId)->where('aa.assignment_status', 'Assigned'));
        }
        $rows = $builder->get()->getResultArray();

        foreach ($rows as &$row) {
            foreach (['registered', 'available', 'assigned', 'reserved', 'unavailable', 'on_hand'] as $field) {
                $row[$field] = (int) $row[$field];
            }
            $row['threshold'] = self::threshold($row);
            $row['stock_status'] = self::stockStatus($row['available'], $row['threshold']);
        }
        unset($row);

        $status = $filters['status'] ?? '';
        if ($status === 'available') {
            $rows = array_values(array_filter($rows, static fn ($row) => $row['available'] > 0));
        } elseif ($status !== '') {
            $rows = array_values(array_filter($rows, static fn ($row) => $row['stock_status'] === $status));
        }

        $sort = $filters['sort'] ?? '';
        $byName = static fn ($x, $y) => strcasecmp($x['name'] . ' ' . $x['brand'] . ' ' . $x['model'], $y['name'] . ' ' . $y['brand'] . ' ' . $y['model']);
        $sorters = [
            'available_desc' => static fn ($x, $y) => [$y['available'], $byName($x, $y)] <=> [$x['available'], 0],
            'available_asc' => static fn ($x, $y) => [$x['available'], $byName($x, $y)] <=> [$y['available'], 0],
            'total_desc' => static fn ($x, $y) => [$y['on_hand'], $byName($x, $y)] <=> [$x['on_hand'], 0],
            'newest' => static fn ($x, $y) => strcmp((string) $y['newest_unit'], (string) $x['newest_unit']),
        ];
        if (isset($sorters[$sort])) {
            usort($rows, $sorters[$sort]);
        }

        return $rows;
    }
}
