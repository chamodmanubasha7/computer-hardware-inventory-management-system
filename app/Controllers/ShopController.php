<?php

namespace App\Controllers;

use App\Models\AssetImageModel;
use App\Models\AssetModel;
use App\Models\CartModel;
use App\Models\ProductModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class ShopController extends BaseController
{
    /** Regular users may only ever see hardware in this status, on every Shop page. */
    private const VISIBLE_STATUS = 'Available';

    public function index()
    {
        $q = trim((string) $this->request->getGet('q'));
        $category = (string) $this->request->getGet('category');
        $brand = trim((string) $this->request->getGet('brand'));
        $sort = (string) $this->request->getGet('sort');

        // One card per product: identical units are grouped, and the card shows how many are in
        // stock, the lowest price and a representative unit (newest, one with a photo first).
        $model = (new AssetModel())
            ->select("assets.product_id,
                COUNT(*) AS available_count,
                SUM(assets.sale_price IS NOT NULL) AS purchasable_count,
                MIN(assets.sale_price) AS min_price,
                MAX(assets.sale_price) AS max_price,
                MAX(assets.created_at) AS newest,
                MIN(assets.name) AS sort_name,
                MIN(categories.name) AS sort_category,
                SUBSTRING_INDEX(GROUP_CONCAT(assets.id ORDER BY (assets.image IS NULL), assets.id DESC), ',', 1) AS display_id", false)
            ->join('categories', 'categories.id = assets.category_id', 'left')
            ->where('assets.status', self::VISIBLE_STATUS)
            ->where('assets.product_id IS NOT NULL', null, false)
            ->groupBy('assets.product_id');

        if ($q !== '') {
            $model->groupStart()
                ->like('assets.asset_tag', $q)
                ->orLike('assets.name', $q)
                ->orLike('assets.brand', $q)
                ->orLike('assets.model', $q)
                ->orLike('categories.name', $q)
                ->groupEnd();
        }

        if (ctype_digit($category)) {
            $model->where('assets.category_id', (int) $category);
        }

        // The column's collation is case-insensitive, so "Apple" also matches "APPLE".
        if ($brand !== '') {
            $model->where('assets.brand', $brand);
        }

        if ($sort === 'name_desc') {
            $model->orderBy('sort_name', 'DESC');
        } elseif ($sort === 'category') {
            $model->orderBy('sort_category', 'ASC')->orderBy('sort_name', 'ASC');
        } elseif ($sort === 'recent') {
            $model->orderBy('newest', 'DESC');
        } else {
            $model->orderBy('sort_name', 'ASC');
        }

        $groups = $model->paginate(12);
        $assets = [];
        if ($groups !== []) {
            $units = (new AssetModel())
                ->select('assets.*, categories.name AS category_name')
                ->join('categories', 'categories.id = assets.category_id', 'left')
                ->whereIn('assets.id', array_map('intval', array_column($groups, 'display_id')))
                ->findAll();
            $byId = array_column($units, null, 'id');
            foreach ($groups as $group) {
                $unit = $byId[$group['display_id']] ?? null;
                if ($unit !== null) {
                    $assets[] = $unit + [
                        'available_count' => (int) $group['available_count'],
                        'purchasable_count' => (int) $group['purchasable_count'],
                        'min_price' => $group['min_price'],
                        'max_price' => $group['max_price'],
                    ];
                }
            }
        }

        // Second gallery image per card, shown on hover. One query for the whole page.
        $hoverImages = [];
        if ($assets !== []) {
            $rows = (new AssetImageModel())
                ->whereIn('asset_id', array_column($assets, 'id'))
                ->where('is_primary', 0)
                ->orderBy('sort_order')->orderBy('id')
                ->findAll();
            foreach ($rows as $row) {
                $hoverImages[$row['asset_id']] ??= $row['path'];
            }
        }

        $db = db_connect();
        // Filters only offer categories and brands that have Available hardware right now.
        $categories = $db->table('categories c')
            ->select('c.id, c.name, COUNT(DISTINCT a.product_id) AS available_count')
            ->join('assets a', 'a.category_id = c.id AND a.status = ' . $db->escape(self::VISIBLE_STATUS), 'inner', false)
            ->groupBy('c.id')
            ->orderBy('c.name')
            ->get()->getResultArray();
        $brands = array_column($db->table('assets')
            ->select('MIN(TRIM(brand)) AS brand', false)
            ->where('status', self::VISIBLE_STATUS)
            ->where("TRIM(COALESCE(brand, '')) !=", '')
            ->groupBy('LOWER(TRIM(brand))', false)
            ->orderBy('brand')
            ->get()->getResultArray(), 'brand');

        return view('user/shop/index', [
            'title' => 'Shop',
            'assets' => $assets,
            'pager' => $model->pager,
            'categories' => $categories,
            'brands' => $brands,
            'q' => $q,
            'selectedCategory' => $category,
            'selectedBrand' => $brand,
            'hoverImages' => $hoverImages,
            'availableCount' => (new AssetModel())->where('status', self::VISIBLE_STATUS)->countAllResults(),
            'productCount' => (int) db_connect()->table('assets')->select('COUNT(DISTINCT product_id) AS n', false)->where('status', self::VISIBLE_STATUS)->get()->getRow()->n,
            'selectedSort' => $sort,
        ]);
    }

    public function categories()
    {
        $categories = db_connect()->table('categories c')
            ->select('c.*, COUNT(a.id) AS asset_count')
            ->join('assets a', 'a.category_id = c.id AND a.status = ' . db_connect()->escape(self::VISIBLE_STATUS), 'left', false)
            ->groupBy('c.id')
            ->orderBy('c.name')
            ->get()->getResultArray();

        return view('user/shop/categories', [
            'title' => 'Shop categories',
            'categories' => $categories,
        ]);
    }

    public function show(int $id)
    {
        $asset = (new AssetModel())
            ->select('assets.*, categories.name AS category_name')
            ->join('categories', 'categories.id = assets.category_id', 'left')
            ->where('assets.id', $id)
            ->first();
        $products = new ProductModel();

        if (! $asset || $asset['status'] !== self::VISIBLE_STATUS) {
            // That unit was sold or reserved; if another unit of the product is available, show it.
            $other = $asset && $asset['product_id'] ? $products->displayUnit((int) $asset['product_id']) : null;
            if ($other !== null) {
                return redirect()->to('/user/shop/' . $other['id']);
            }
            throw PageNotFoundException::forPageNotFound('This hardware item is not available.');
        }

        $productId = (int) $asset['product_id'];
        $purchasable = $productId ? $products->purchasableUnits($productId) : [];
        $prices = array_map('floatval', array_column($purchasable, 'sale_price'));

        return view('user/shop/show', [
            'title' => $asset['name'],
            'asset' => $asset,
            'images' => (new AssetImageModel())->forAsset($id),
            'inStock' => $productId ? db_connect()->table('assets')->where('product_id', $productId)->where('status', self::VISIBLE_STATUS)->countAllResults() : 1,
            'purchasableCount' => count($purchasable),
            'lowStockAt' => ProductModel::threshold($productId ? $products->find($productId) : null),
            'minPrice' => $prices !== [] ? min($prices) : null,
            'maxPrice' => $prices !== [] ? max($prices) : null,
            'cartQuantity' => $productId ? (new CartModel())->quantityFor((int) session()->get('user_id'), $productId) : 0,
        ]);
    }
}
