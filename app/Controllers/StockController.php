<?php

namespace App\Controllers;

use App\Libraries\StockLedger;
use App\Models\CategoryModel;
use App\Models\ProductModel;
use App\Models\StockMovementModel;
use RuntimeException;

/**
 * Stock management for Admin and Staff (thresholds: Admin only, enforced by the routes). Products
 * group individually tracked units; adding stock creates units, removing stock takes Available units
 * out of stock, and every change is recorded in the stock history.
 */
class StockController extends BaseController
{
    /**
     * The old Stock page. Stock is now managed on the Hardware tab, so old links and bookmarks
     * land there with the same filters.
     */
    public function index()
    {
        $status = (string) $this->request->getGet('status');
        $query = array_filter([
            'q' => trim((string) $this->request->getGet('q')),
            'category' => ctype_digit((string) $this->request->getGet('category')) ? (string) $this->request->getGet('category') : '',
            'stock' => in_array($status, [ProductModel::STOCK_IN, ProductModel::STOCK_LOW, ProductModel::STOCK_OUT], true) ? $status : '',
        ], static fn ($v) => $v !== '');

        return redirect()->to(site_url('assets') . ($query === [] ? '' : '?' . http_build_query($query)));
    }

    public function history()
    {
        $filters = [
            'q' => trim((string) $this->request->getGet('q')),
            'type' => array_key_exists((string) $this->request->getGet('type'), StockLedger::TYPES) ? (string) $this->request->getGet('type') : '',
            'product' => ctype_digit((string) $this->request->getGet('product')) ? (string) $this->request->getGet('product') : '',
            'from' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $this->request->getGet('from')) ? (string) $this->request->getGet('from') : '',
            'to' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $this->request->getGet('to')) ? (string) $this->request->getGet('to') : '',
        ];
        $model = new StockMovementModel();
        $model->select('stock_movements.*, p.name AS product_name, p.brand, p.model, u.name AS user_name, u.role AS user_role, a.asset_tag')
            ->join('products p', 'p.id = stock_movements.product_id')
            ->join('users u', 'u.id = stock_movements.user_id', 'left')
            ->join('assets a', 'a.id = stock_movements.asset_id', 'left');
        if ($filters['q'] !== '') {
            $model->groupStart()->like('p.name', $filters['q'])->orLike('p.brand', $filters['q'])->orLike('p.model', $filters['q'])
                ->orLike('stock_movements.reason', $filters['q'])->orLike('stock_movements.reference', $filters['q'])->groupEnd();
        }
        if ($filters['type'] !== '') {
            $model->where('stock_movements.movement_type', $filters['type']);
        }
        if ($filters['product'] !== '') {
            $model->where('stock_movements.product_id', (int) $filters['product']);
        }
        if ($filters['from'] !== '') {
            $model->where('stock_movements.created_at >=', $filters['from'] . ' 00:00:00');
        }
        if ($filters['to'] !== '') {
            $model->where('stock_movements.created_at <=', $filters['to'] . ' 23:59:59');
        }

        return view('stock/history', [
            'title' => 'Stock history',
            'movements' => $model->orderBy('stock_movements.id', 'DESC')->paginate(25),
            'pager' => $model->pager,
            'filters' => $filters,
            'product' => $filters['product'] !== '' ? (new ProductModel())->find((int) $filters['product']) : null,
        ]);
    }

    public function add(int $productId)
    {
        $quantity = $this->quantity('quantity', 1);
        $reason = trim((string) $this->request->getPost('reason'));
        $reference = trim((string) $this->request->getPost('supplier_reference'));
        if (is_string($quantity)) {
            return $this->back($quantity);
        }
        if ($reason === '' || mb_strlen($reason) > 200 || mb_strlen($reference) > 120) {
            return $this->back('Enter a reason for adding stock (up to 200 characters).');
        }

        return $this->operate($productId, function (array $product, StockLedger $ledger, string $token) use ($quantity, $reason, $reference) {
            $tags = $ledger->addUnits((int) $product['id'], $quantity, 'added', $reason, $reference, $token);

            return ['Stock added successfully: ' . $quantity . ' unit' . ($quantity === 1 ? '' : 's') . ' (' . $this->tagList($tags) . ').', 'added ' . $quantity];
        });
    }

    public function remove(int $productId)
    {
        $quantity = $this->quantity('quantity', 1);
        $reasonKey = (string) $this->request->getPost('reason');
        $note = trim((string) $this->request->getPost('note'));
        if (is_string($quantity)) {
            return $this->back($quantity);
        }
        if (! array_key_exists($reasonKey, StockLedger::REMOVAL_REASONS)) {
            return $this->back('Select a reason for removing stock.');
        }
        if (($reasonKey === 'Other' && $note === '') || mb_strlen($note) > 150) {
            return $this->back('Describe the reason for removing stock (up to 150 characters).');
        }
        $reason = $reasonKey . ($note !== '' ? ': ' . $note : '');

        return $this->operate($productId, function (array $product, StockLedger $ledger, string $token) use ($quantity, $reasonKey, $reason) {
            $tags = $ledger->removeUnits((int) $product['id'], $quantity, 'removed', $reasonKey, $reason, $token);

            return ['Stock removed successfully: ' . $quantity . ' unit' . ($quantity === 1 ? '' : 's') . ' (' . $this->tagList($tags) . ').', 'removed ' . $quantity];
        });
    }

    public function adjust(int $productId)
    {
        $target = $this->quantity('new_quantity', 0);
        $reason = trim((string) $this->request->getPost('reason'));
        if (is_string($target)) {
            return $this->back($target);
        }
        if ($reason === '' || mb_strlen($reason) > 200) {
            return $this->back('Enter a reason for the adjustment (up to 200 characters).');
        }

        return $this->operate($productId, function (array $product, StockLedger $ledger, string $token) use ($target, $reason) {
            // The difference is worked out here from the locked, current count, not from the form.
            $current = $ledger->available((int) $product['id']);
            $difference = $target - $current;
            if ($difference === 0) {
                throw new RuntimeException('Available stock is already ' . $current . '. Nothing was changed.');
            }
            if (abs($difference) > config('Inventory')->maxUnitsPerOperation) {
                throw new RuntimeException('One adjustment can change at most ' . config('Inventory')->maxUnitsPerOperation . ' units.');
            }
            $label = 'Adjusted from ' . $current . ' to ' . $target . ': ' . $reason;
            $difference > 0
                ? $ledger->addUnits((int) $product['id'], $difference, 'adjusted', $label, null, $token)
                : $ledger->removeUnits((int) $product['id'], -$difference, 'adjusted', 'Written off', $label, $token);

            return ['Stock updated successfully: ' . $current . ' → ' . $target . ' (' . ($difference > 0 ? '+' : '') . $difference . ').', 'adjusted ' . $current . ' to ' . $target];
        });
    }

    public function threshold(int $productId)
    {
        $products = new ProductModel();
        $product = $products->find($productId);
        if (! $product) {
            return $this->back('Hardware not found.');
        }
        $value = trim((string) $this->request->getPost('threshold'));
        if ($value !== '' && (! ctype_digit($value) || (int) $value > 1000)) {
            return $this->back('Enter a low-stock threshold between 0 and 1000, or leave it empty to use the default.');
        }
        $products->update($productId, ['low_stock_threshold' => $value === '' ? null : (int) $value]);
        write_audit('STOCK_THRESHOLD', 'Product', $productId, 'Low-stock threshold for ' . $product['name'] . ' set to ' . ($value === '' ? 'default (' . config('Inventory')->defaultLowStockThreshold . ')' : $value) . '.');

        return $this->back('Low-stock threshold for ' . $product['name'] . ' is now ' . ($value === '' ? 'the default (' . config('Inventory')->defaultLowStockThreshold . ')' : $value) . '.', 'success');
    }

    /**
     * Runs one stock operation: duplicate-submit check, product lock, transaction, history and a
     * low-stock warning in the result.
     */
    private function operate(int $productId, callable $operation)
    {
        $token = (string) $this->request->getPost('op_token');
        if (! preg_match('/^[a-f0-9]{32}$/', $token)) {
            return $this->back('This form has expired. Please try again.');
        }
        $db = db_connect();
        $ledger = new StockLedger($db);
        if ($ledger->tokenUsed($token)) {
            return $this->back('This stock change was already saved; it was not applied twice.', 'success');
        }

        $db->transStart();
        $product = $ledger->lockProduct($productId);
        if (! $product) {
            $db->transRollback();
            return $this->back('Hardware not found.');
        }
        try {
            [$message, $auditNote] = $operation($product, $ledger, $token);
        } catch (RuntimeException $e) {
            $db->transRollback();
            return $this->back($e->getMessage());
        }
        $db->transComplete();
        if (! $db->transStatus()) {
            log_message('error', 'Stock update failed for product {id}.', ['id' => $productId]);
            return $this->back('Stock update failed. Nothing was changed; please try again.');
        }

        $available = $ledger->available($productId);
        $status = ProductModel::stockStatus($available, ProductModel::threshold($product));
        write_audit('STOCK_CHANGE', 'Product', $productId, 'Stock for ' . $product['name'] . ': ' . $auditNote . ' (now ' . $available . ' available).');
        $message .= ' ' . $product['name'] . ' now has ' . $available . ' available.';
        if ($status === ProductModel::STOCK_OUT) {
            $message .= ' Product is out of stock.';
        } elseif ($status === ProductModel::STOCK_LOW) {
            $message .= ' Low-stock warning: at or below the threshold of ' . ProductModel::threshold($product) . '.';
        }

        return $this->back($message, 'success');
    }

    /** @return int|string the whole-number quantity, or an error message */
    private function quantity(string $field, int $min): int|string
    {
        $value = trim((string) $this->request->getPost($field));
        $max = config('Inventory')->maxUnitsPerOperation;
        if ($value === '' || ! ctype_digit($value)) {
            return 'Invalid quantity. Enter a whole number.';
        }
        $value = (int) $value;
        if ($value < $min) {
            return 'Invalid quantity. Enter ' . ($min === 0 ? '0 or more' : 'at least ' . $min) . '.';
        }
        if ($min > 0 && $value > $max) {
            return 'One operation can change at most ' . $max . ' units.';
        }

        return $value;
    }

    private function tagList(array $tags): string
    {
        return count($tags) > 4 ? implode(', ', array_slice($tags, 0, 3)) . ' … ' . end($tags) : implode(', ', $tags);
    }

    /** Back to the page the form came from (Stock page or Hardware tab), keeping its filters. */
    private function back(string $message, string $type = 'error')
    {
        $referer = (string) $this->request->getServer('HTTP_REFERER');
        $hardwareList = site_url('assets');
        $fromHardware = $referer === $hardwareList || str_starts_with($referer, $hardwareList . '?');
        $target = $fromHardware || str_starts_with($referer, site_url('stock/history')) ? $referer : $hardwareList;

        return redirect()->to($target)->with($type, $message);
    }
}
