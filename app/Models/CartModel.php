<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * One saved cart per customer, so it survives refreshes and logging out. Each line is a product
 * and a quantity; the specific units are only chosen (and reserved) when the order is placed.
 */
class CartModel extends Model
{
    protected $table         = 'carts';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['user_id'];
    protected $useTimestamps = true;

    public function cartIdFor(int $userId): int
    {
        $cart = $this->where('user_id', $userId)->first();

        return $cart ? (int) $cart['id'] : (int) $this->insert(['user_id' => $userId], true);
    }

    /**
     * The customer's cart lines, priced from the database. For each line the units that would be
     * reserved are the cheapest purchasable ones, so the line total is exactly what checkout charges.
     * A line asking for more than is in stock is flagged and counted at what is available.
     */
    public function linesFor(int $userId): array
    {
        $rows = $this->db->table('cart_items ci')
            ->select('ci.id AS line_id, ci.product_id, ci.quantity')
            ->join('carts', 'carts.id = ci.cart_id')
            ->where('carts.user_id', $userId)
            ->orderBy('ci.created_at', 'ASC')
            ->get()->getResultArray();

        $lines = [];
        foreach ($rows as $row) {
            $line = $this->buildLine((int) $row['product_id'], (int) $row['quantity'], (int) $row['line_id']);
            if ($line !== null) {
                $lines[] = $line;
            }
        }

        return $lines;
    }

    /**
     * A priced line for $requested units of a product (also used for Buy now). The units counted are
     * the cheapest purchasable ones, exactly those checkout would reserve.
     */
    public function buildLine(int $productId, int $requested, int $lineId = 0): ?array
    {
        $products = new ProductModel();
        $units = $products->purchasableUnits($productId);
        $display = $products->displayUnit($productId) ?? $products->displayUnit($productId, false);
        if ($display === null) {
            return null;
        }
        $quantity = min($requested, count($units));
        $prices = array_map('floatval', array_column(array_slice($units, 0, $quantity), 'sale_price'));

        return [
            'line_id' => $lineId,
            'product_id' => $productId,
            'asset_id' => (int) $display['id'],
            'name' => $display['name'],
            'asset_tag' => $display['asset_tag'],
            'brand' => $display['brand'],
            'model' => $display['model'],
            'image' => $display['image'],
            'category_name' => $display['category_name'],
            'requested' => $requested,
            'quantity' => $quantity,
            'in_stock' => count($units),
            'unit_price' => $prices !== [] ? min($prices) : null,
            'mixed_prices' => $prices !== [] && min($prices) !== max($prices),
            'line_total' => array_sum($prices),
            'purchasable' => $quantity > 0,
        ];
    }

    /** Units in the cart, for the header count. */
    public function countFor(int $userId): int
    {
        $row = $this->db->table('cart_items ci')
            ->select('COALESCE(SUM(ci.quantity), 0) AS units', false)
            ->join('carts', 'carts.id = ci.cart_id')
            ->where('carts.user_id', $userId)
            ->get()->getRowArray();

        return (int) ($row['units'] ?? 0);
    }

    public function quantityFor(int $userId, int $productId): int
    {
        $row = $this->db->table('cart_items ci')->select('ci.quantity')
            ->join('carts', 'carts.id = ci.cart_id')
            ->where('carts.user_id', $userId)->where('ci.product_id', $productId)
            ->get()->getRowArray();

        return (int) ($row['quantity'] ?? 0);
    }

    /**
     * Adds units of a product, never beyond what is in stock. Adding a product already in the cart
     * raises that line's quantity instead of creating a second line.
     *
     * @return int the line's quantity afterwards
     */
    public function addProduct(int $userId, int $productId, int $quantity, int $inStock): int
    {
        $cartId = $this->cartIdFor($userId);
        $line = $this->db->table('cart_items')->where('cart_id', $cartId)->where('product_id', $productId)->get()->getRowArray();
        $now = date('Y-m-d H:i:s');
        $newQuantity = min(($line ? (int) $line['quantity'] : 0) + $quantity, $inStock);
        if ($line) {
            $this->db->table('cart_items')->where('id', $line['id'])->update(['quantity' => $newQuantity, 'updated_at' => $now]);
        } else {
            $this->db->table('cart_items')->insert(['cart_id' => $cartId, 'product_id' => $productId, 'quantity' => $newQuantity, 'created_at' => $now, 'updated_at' => $now]);
        }
        $this->update($cartId, ['user_id' => $userId]);

        return $newQuantity;
    }

    /** Sets a line's quantity, only on this customer's own cart. */
    public function setQuantity(int $userId, int $lineId, int $quantity): bool
    {
        $this->db->table('cart_items')
            ->where('id', $lineId)->where('cart_id', $this->cartIdFor($userId))
            ->update(['quantity' => $quantity, 'updated_at' => date('Y-m-d H:i:s')]);

        return $this->db->affectedRows() > 0;
    }

    public function lineFor(int $userId, int $lineId): ?array
    {
        return $this->db->table('cart_items')->where('id', $lineId)->where('cart_id', $this->cartIdFor($userId))->get()->getRowArray() ?: null;
    }

    /** Removes a line only if it belongs to this customer's cart. */
    public function removeLine(int $userId, int $lineId): bool
    {
        $this->db->table('cart_items')->where('id', $lineId)->where('cart_id', $this->cartIdFor($userId))->delete();

        return $this->db->affectedRows() > 0;
    }

    public function removeProducts(int $userId, array $productIds): void
    {
        if ($productIds === []) {
            return;
        }
        $this->db->table('cart_items')->where('cart_id', $this->cartIdFor($userId))->whereIn('product_id', $productIds)->delete();
    }

    public function clear(int $userId): void
    {
        $this->db->table('cart_items')->where('cart_id', $this->cartIdFor($userId))->delete();
    }
}
