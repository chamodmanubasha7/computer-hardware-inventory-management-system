<?php

namespace App\Controllers;

use App\Models\AssetModel;
use App\Models\CartModel;
use App\Models\ProductModel;

/**
 * The customer's shopping cart (regular Users only). Lines hold a product and a quantity, never
 * more than the units currently in stock; prices and stock are always read from the database.
 */
class CartController extends BaseController
{
    public function index()
    {
        // Leaving a Buy Now checkout returns to the normal cart.
        session()->remove('buy_now');
        $cart = new CartModel();
        $userId = $this->userId();
        $lines = $cart->linesFor($userId);

        // Keep stored quantities in line with stock, and say so.
        $notices = [];
        foreach ($lines as $line) {
            if ($line['purchasable'] && $line['requested'] > $line['quantity']) {
                $cart->setQuantity($userId, $line['line_id'], $line['quantity']);
                $notices[] = 'Only ' . $line['quantity'] . ' of ' . $line['name'] . ' ' . ($line['quantity'] === 1 ? 'is' : 'are') . ' in stock, so its quantity was reduced.';
            }
        }

        $purchasable = array_values(array_filter($lines, static fn ($line) => $line['purchasable']));
        $subtotal = array_sum(array_column($purchasable, 'line_total'));
        $deliveryFee = $purchasable === [] ? 0.0 : config('Store')->deliveryFee;

        return view('user/cart/index', [
            'title' => 'Shopping cart',
            'lines' => $lines,
            'notices' => $notices,
            'unitCount' => array_sum(array_column($purchasable, 'quantity')),
            'purchasableCount' => count($purchasable),
            'subtotal' => $subtotal,
            'deliveryFee' => $deliveryFee,
            'total' => $subtotal + $deliveryFee,
        ]);
    }

    public function add(int $assetId)
    {
        $check = $this->checkRequest($assetId);
        if (is_string($check)) {
            return redirect()->to('/user/shop/' . $assetId)->with('error', $check);
        }
        [$asset, $quantity, $inStock] = $check;
        $before = (new CartModel())->quantityFor($this->userId(), (int) $asset['product_id']);
        $after = (new CartModel())->addProduct($this->userId(), (int) $asset['product_id'], $quantity, $inStock);
        $added = $after - $before;

        if ($added <= 0) {
            return redirect()->to('/user/shop/' . $assetId)->with('error', 'Your cart already has all ' . $inStock . ' available unit' . ($inStock === 1 ? '' : 's') . ' of ' . $asset['name'] . '.');
        }

        return redirect()->to('/user/shop/' . $assetId)->with('success', $added === $quantity
            ? $added . ' × ' . $asset['name'] . ' added to your cart.'
            : 'Only ' . $inStock . ' of ' . $asset['name'] . ' ' . ($inStock === 1 ? 'is' : 'are') . ' in stock, so ' . $added . ' were added (' . $after . ' in your cart).');
    }

    public function buyNow(int $assetId)
    {
        $check = $this->checkRequest($assetId);
        if (is_string($check)) {
            return redirect()->to('/user/shop/' . $assetId)->with('error', $check);
        }
        [$asset, $quantity, $inStock] = $check;
        if ($quantity > $inStock) {
            return redirect()->to('/user/shop/' . $assetId)->with('error', 'Only ' . $inStock . ' of ' . $asset['name'] . ' ' . ($inStock === 1 ? 'is' : 'are') . ' in stock.');
        }
        // Checkout then shows only this product; the rest of the cart is left as it is.
        session()->set('buy_now', ['product_id' => (int) $asset['product_id'], 'quantity' => $quantity]);

        return redirect()->to('/user/checkout');
    }

    public function update(int $lineId)
    {
        $cart = new CartModel();
        $line = $cart->lineFor($this->userId(), $lineId);
        if (! $line) {
            return redirect()->to('/user/cart')->with('error', 'That item is not in your cart.');
        }
        $quantity = $this->request->getPost('quantity');
        if (! is_numeric($quantity) || (int) $quantity != $quantity || (int) $quantity < 1) {
            return redirect()->to('/user/cart')->with('error', 'Invalid quantity. Enter a whole number of 1 or more.');
        }
        $inStock = count((new ProductModel())->purchasableUnits((int) $line['product_id']));
        if ($inStock === 0) {
            return redirect()->to('/user/cart')->with('error', 'This product is out of stock. Please remove it from your cart.');
        }
        $quantity = (int) $quantity;
        if ($quantity > $inStock) {
            $cart->setQuantity($this->userId(), $lineId, $inStock);
            return redirect()->to('/user/cart')->with('error', 'Insufficient available stock: only ' . $inStock . ' in stock, so the quantity was set to ' . $inStock . '.');
        }
        $cart->setQuantity($this->userId(), $lineId, $quantity);

        return redirect()->to('/user/cart')->with('success', 'Quantity updated.');
    }

    public function remove(int $lineId)
    {
        $removed = (new CartModel())->removeLine($this->userId(), $lineId);

        return redirect()->to('/user/cart')->with($removed ? 'success' : 'error', $removed ? 'Item removed from your cart.' : 'That item is not in your cart.');
    }

    public function clear()
    {
        (new CartModel())->clear($this->userId());

        return redirect()->to('/user/cart')->with('success', 'Your cart is now empty.');
    }

    /**
     * Validates an add/buy request: the unit must exist and belong to a product with purchasable
     * stock, and the quantity must be a whole number of at least 1.
     *
     * @return array{0: array, 1: int, 2: int}|string [unit, quantity, units in stock] or why not
     */
    private function checkRequest(int $assetId): array|string
    {
        $asset = (new AssetModel())->find($assetId);
        if (! $asset || empty($asset['product_id'])) {
            return 'Hardware not found.';
        }
        $quantity = $this->request->getPost('quantity') ?? 1;
        if (! is_numeric($quantity) || (int) $quantity != $quantity || (int) $quantity < 1) {
            return 'Invalid quantity. Enter a whole number of 1 or more.';
        }
        $inStock = count((new ProductModel())->purchasableUnits((int) $asset['product_id']));
        if ($inStock === 0) {
            return $asset['sale_price'] === null && $asset['status'] === 'Available'
                ? $asset['name'] . ' is not available for online purchase.'
                : 'Product is out of stock.';
        }

        return [$asset, (int) $quantity, $inStock];
    }

    private function userId(): int
    {
        return (int) session()->get('user_id');
    }
}
