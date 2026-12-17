<?php

namespace App\Controllers;

use App\Models\AssetImageModel;
use App\Models\AssetModel;
use App\Models\CategoryModel;
use App\Models\ProductModel;
use App\Libraries\StockLedger;

class AssetController extends BaseController
{
    // Applied when files are chosen, to every file in images[]: real image content, MIME type, extension, size.
    private const IMAGE_RULES = [
        'label' => 'Product images',
        'rules' => 'max_size[images,' . AssetImageModel::MAX_SIZE_KB . ']|is_image[images]|mime_in[images,image/jpeg,image/png,image/webp]|ext_in[images,jpg,jpeg,jfif,png,webp]',
        'errors' => [
            'max_size' => 'Each image must be ' . AssetImageModel::MAX_SIZE_KB / 1024 . ' MB or smaller.',
            'is_image' => 'Every file must be a real JPG, PNG or WebP image.',
            'mime_in'  => 'Only JPG, PNG and WebP images can be uploaded.',
            'ext_in'   => 'Only .jpg, .jpeg, .png and .webp files can be uploaded.',
        ],
    ];

    /**
     * The Hardware tab: one row per product with its stock counts, and each product's individual
     * units underneath. Unit filters (search by tag/serial, unit status, assigned user) show the
     * products that have a matching unit, and list just those units.
     */
    public function index()
    {
        $get = fn (string $key) => trim((string) $this->request->getGet($key));
        $stockStatuses = ['available', ProductModel::STOCK_IN, ProductModel::STOCK_LOW, ProductModel::STOCK_OUT];
        $filters = [
            'q' => $get('q'),
            'category' => ctype_digit($get('category')) ? $get('category') : '',
            'status' => in_array($get('stock'), $stockStatuses, true) ? $get('stock') : '',
            'unit_status' => in_array($get('status'), AssetModel::STATUSES, true) ? $get('status') : '',
            'assigned_user' => ctype_digit($get('assigned_user')) ? $get('assigned_user') : '',
            'sort' => in_array($get('sort'), ['name', 'available_desc', 'available_asc', 'total_desc', 'newest'], true) ? $get('sort') : 'name',
        ];
        $products = new ProductModel();
        $rows = $products->stockRows($filters + ['with_units' => true]);
        $all = $products->stockRows(['with_units' => true]);
        $summary = [
            'products' => count($all),
            'units' => array_sum(array_column($all, 'on_hand')),
            'available' => array_sum(array_column($all, 'available')),
            'assigned' => array_sum(array_column($all, 'assigned')),
            'low' => count(array_filter($all, static fn ($r) => $r['stock_status'] === ProductModel::STOCK_LOW)),
            'out' => count(array_filter($all, static fn ($r) => $r['stock_status'] === ProductModel::STOCK_OUT)),
        ];

        $perPage = 12;
        $total = count($rows);
        $page = min(max(1, (int) $get('page')), max(1, (int) ceil($total / $perPage)));
        $rows = array_slice($rows, ($page - 1) * $perPage, $perPage);

        // The units of the products on this page, narrowed by any unit-level filter.
        $unitsByProduct = [];
        if ($rows !== []) {
            $units = (new AssetModel())
                ->select('assets.*, categories.name AS category_name')
                ->join('categories', 'categories.id = assets.category_id', 'left')
                ->whereIn('assets.product_id', array_column($rows, 'id'));
            if ($filters['q'] !== '' && ! $this->productNameMatches($rows, $filters['q'])) {
                $units->groupStart()->like('assets.asset_tag', $filters['q'])->orLike('assets.serial_number', $filters['q'])->groupEnd();
            }
            if ($filters['unit_status'] !== '') {
                $units->where('assets.status', $filters['unit_status']);
            }
            if ($filters['assigned_user'] !== '') {
                $units->whereIn('assets.id', static fn ($sub) => $sub->select('asset_id')->from('asset_assignments')
                    ->where('user_id', (int) $filters['assigned_user'])->where('assignment_status', 'Assigned'));
            }
            foreach ($units->orderBy("FIELD(assets.status, 'Available', 'Assigned', 'Reserved', 'Under Repair', 'Under Maintenance', 'Damaged', 'Sold', 'Retired')", '', false)->orderBy('assets.asset_tag')->findAll() as $unit) {
                $unitsByProduct[$unit['product_id']][] = $unit;
            }
        }

        return view('assets/index', [
            'title'      => 'Hardware inventory',
            'rows'       => $rows,
            'unitsByProduct' => $unitsByProduct,
            'total'      => $total,
            'pagerLinks' => $total > $perPage ? service('pager')->makeLinks($page, $perPage, $total) : '',
            'filters'    => $filters,
            'unitFilterActive' => $filters['unit_status'] !== '' || $filters['assigned_user'] !== '' || ($filters['q'] !== '' && $rows !== [] && ! $this->productNameMatches($rows, $filters['q'])),
            'categories' => (new CategoryModel())->orderBy('name')->findAll(),
            'assignedUsers' => db_connect()->table('users u')
                ->select('u.id, u.name')
                ->join('asset_assignments aa', "aa.user_id = u.id AND aa.assignment_status = 'Assigned'", 'inner', false)
                ->groupBy('u.id')->orderBy('u.name')
                ->get()->getResultArray(),
            'isAdmin' => session()->get('role') === 'admin',
            'summary' => $summary,
        ]);
    }

    /** True when the search text matches a product's own name, brand or model (not just a unit tag). */
    private function productNameMatches(array $rows, string $q): bool
    {
        foreach ($rows as $row) {
            if (mb_stripos($row['name'] . ' ' . $row['brand'] . ' ' . $row['model'], $q) !== false) {
                return true;
            }
        }

        return false;
    }

    public function show(int $id)
    {
        $asset = (new AssetModel())
            ->select('assets.*, categories.name AS category_name')
            ->join('categories', 'categories.id = assets.category_id', 'left')
            ->where('assets.id', $id)
            ->first();

        if (! $asset) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Hardware record not found.');
        }

        return view('assets/show', [
            'title' => 'Hardware details',
            'asset' => $asset,
            'images' => (new AssetImageModel())->forAsset($id),
        ]);
    }

    public function create()
    {
        return view('assets/form', [
            'title' => 'Add hardware',
            'asset' => [],
            'categories' => (new CategoryModel())->orderBy('name')->findAll(),
            'isEdit' => false,
        ]);
    }

    public function store()
    {
        $rules = [
            'asset_tag'    => 'required|max_length[50]|is_unique[assets.asset_tag]',
            'name'         => 'required|max_length[150]',
            'category_id'  => 'required|is_natural_no_zero',
            'brand'        => 'permit_empty|max_length[100]',
            'model'        => 'permit_empty|max_length[100]',
            'serial_number'=> 'permit_empty|max_length[120]',
            'processor'    => 'permit_empty|max_length[120]',
            'ram'          => 'permit_empty|max_length[60]',
            'storage'      => 'permit_empty|max_length[60]',
            'operating_system' => 'permit_empty|max_length[120]',
            'purchase_date'=> 'permit_empty|valid_date[Y-m-d]',
            'purchase_cost'=> 'permit_empty|decimal',
            'sale_price'   => ['label' => 'Selling price', 'rules' => 'permit_empty|decimal|greater_than_equal_to[0]'],
            'supplier'     => 'permit_empty|max_length[150]',
            'warranty_expiry' => 'permit_empty|valid_date[Y-m-d]',
            'status'       => 'required|in_list[' . implode(',', AssetModel::STATUSES) . ']',
            'condition'    => 'required|in_list[Excellent,Good,Fair,Damaged]',
            'sale_condition' => ['label' => 'Condition sold as', 'rules' => 'permit_empty|in_list[New,Used,Refurbished]'],
            'warranty_terms' => ['label' => 'Warranty', 'rules' => 'permit_empty|max_length[255]'],
            'safety_notes' => ['label' => 'Safety information', 'rules' => 'permit_empty|max_length[2000]'],
            'assigned_to'  => 'permit_empty|max_length[150]',
            'location'     => 'permit_empty|max_length[150]',
            'notes'        => 'permit_empty|max_length[2000]',
        ];

        $newImages = $this->uploadedImages();
        if ($newImages !== []) {
            $rules['images'] = self::IMAGE_RULES;
        }
        if (! $this->validate($rules) || ! $this->checkImageCount(count($newImages))) {
            return view('assets/form', [
                'title' => 'Add hardware', 'asset' => [], 'images' => [],
                'categories' => (new CategoryModel())->orderBy('name')->findAll(),
                'isEdit' => false, 'validation' => $this->validator,
            ]);
        }

        $data = $this->assetInput();
        $data['created_by'] = (int) session()->get('user_id');
        $data['updated_by'] = (int) session()->get('user_id');
        $data['product_id'] = (new ProductModel())->idForAsset($data);
        $id = (int) (new AssetModel())->insert($data, true);
        $gallery = $this->saveImages($id, [], [], $newImages);
        (new StockLedger())->record($data['product_id'], 'created', $data['status'] === 'Available' ? 1 : 0, 'New unit ' . $data['asset_tag'] . ' added from Add Hardware (' . $data['status'] . ').', $id);
        write_audit('CREATE', 'Asset', $id, 'Created hardware asset ' . $data['asset_tag'] . $gallery['summary'] . '.', null, $data + ['image' => $gallery['primary']]);

        return redirect()->to('/assets/' . $id)->with('success', 'Hardware record created successfully' . $gallery['summary'] . '.');
    }

    public function edit(int $id)
    {
        $asset = (new AssetModel())->find($id);
        if (! $asset) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Hardware record not found.');
        }

        return view('assets/form', [
            'title' => 'Edit hardware', 'asset' => $asset,
            'images' => (new AssetImageModel())->forAsset($id),
            'categories' => (new CategoryModel())->orderBy('name')->findAll(),
            'isEdit' => true,
        ]);
    }

    public function update(int $id)
    {
        $model = new AssetModel();
        $old = $model->find($id);
        if (! $old) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Hardware record not found.');
        }

        $rules = [
            'asset_tag'    => "required|max_length[50]|is_unique[assets.asset_tag,id,{$id}]",
            'name'         => 'required|max_length[150]',
            'category_id'  => 'required|is_natural_no_zero',
            'brand'        => 'permit_empty|max_length[100]',
            'model'        => 'permit_empty|max_length[100]',
            'serial_number'=> 'permit_empty|max_length[120]',
            'processor'    => 'permit_empty|max_length[120]',
            'ram'          => 'permit_empty|max_length[60]',
            'storage'      => 'permit_empty|max_length[60]',
            'operating_system' => 'permit_empty|max_length[120]',
            'purchase_date'=> 'permit_empty|valid_date[Y-m-d]',
            'purchase_cost'=> 'permit_empty|decimal',
            'sale_price'   => ['label' => 'Selling price', 'rules' => 'permit_empty|decimal|greater_than_equal_to[0]'],
            'supplier'     => 'permit_empty|max_length[150]',
            'warranty_expiry' => 'permit_empty|valid_date[Y-m-d]',
            'status'       => 'required|in_list[' . implode(',', AssetModel::STATUSES) . ']',
            'condition'    => 'required|in_list[Excellent,Good,Fair,Damaged]',
            'sale_condition' => ['label' => 'Condition sold as', 'rules' => 'permit_empty|in_list[New,Used,Refurbished]'],
            'warranty_terms' => ['label' => 'Warranty', 'rules' => 'permit_empty|max_length[255]'],
            'safety_notes' => ['label' => 'Safety information', 'rules' => 'permit_empty|max_length[2000]'],
            'assigned_to'  => 'permit_empty|max_length[150]',
            'location'     => 'permit_empty|max_length[150]',
            'notes'        => 'permit_empty|max_length[2000]',
        ];

        $existingImages = (new AssetImageModel())->forAsset($id);
        // Only images that belong to this item can be removed, whatever ids the form sends.
        $removeIds = array_values(array_intersect(
            array_map('intval', (array) $this->request->getPost('remove_images')),
            array_map('intval', array_column($existingImages, 'id'))
        ));
        $newImages = $this->uploadedImages();
        if ($newImages !== []) {
            $rules['images'] = self::IMAGE_RULES;
        }
        $imageCount = count($existingImages) - count($removeIds) + count($newImages);

        if (! $this->validate($rules) || ! $this->checkImageCount($imageCount)) {
            return view('assets/form', [
                'title' => 'Edit hardware', 'asset' => $old, 'images' => $existingImages,
                'categories' => (new CategoryModel())->orderBy('name')->findAll(),
                'isEdit' => true, 'validation' => $this->validator,
            ]);
        }

        $data = $this->assetInput();
        $openOrder = $this->openOrderFor($id);
        if ($openOrder !== null && $data['status'] !== $old['status']) {
            $this->validator->setError('status', 'This item is part of order ' . $openOrder . '. Its status follows that order; update the order instead.');
            return view('assets/form', [
                'title' => 'Edit hardware', 'asset' => $old, 'images' => $existingImages,
                'categories' => (new CategoryModel())->orderBy('name')->findAll(),
                'isEdit' => true, 'validation' => $this->validator,
            ]);
        }
        $data['updated_by'] = (int) session()->get('user_id');
        $data['product_id'] = (new ProductModel())->idForAsset($data);
        $model->update($id, $data);
        $gallery = $this->saveImages($id, $existingImages, $removeIds, $newImages);
        $this->recordEditStock($old, $data, $id);
        write_audit('UPDATE', 'Asset', $id, 'Updated hardware asset ' . $data['asset_tag'] . $gallery['summary'] . '.', $old, $data + ['image' => $gallery['primary']]);

        return redirect()->to('/assets/' . $id)->with('success', 'Hardware record updated successfully' . $gallery['summary'] . '.');
    }

    /** Fields every unit of a product shares, edited together on the Edit product page. */
    private const PRODUCT_FIELDS = ['name', 'category_id', 'brand', 'model', 'sale_price', 'processor', 'ram', 'storage', 'operating_system', 'description', 'sale_condition', 'warranty_terms', 'safety_notes'];

    /** Edit product: the shared details of all units of one product, prefilled from its newest unit. */
    public function editProduct(int $productId)
    {
        [$product, $units] = $this->productWithUnits($productId);
        $template = end($units);

        return view('assets/product-form', [
            'title' => 'Edit product',
            'product' => $product,
            'asset' => $template,
            'unitCount' => count($units),
            'varies' => $this->varyingFields($units),
            'images' => (new AssetImageModel())->forAsset((int) $template['id']),
            'categories' => (new CategoryModel())->orderBy('name')->findAll(),
        ]);
    }

    /**
     * Saves the Edit product form. Only the fields that were changed are written, to every unit of
     * the product, so per-unit differences in untouched fields survive. The product keeps its id
     * (and its stock history); it is never merged into, or duplicated as, another product.
     */
    public function updateProduct(int $productId)
    {
        [$product, $units] = $this->productWithUnits($productId);
        $template = end($units);
        $templateId = (int) $template['id'];

        $rules = [
            'name'        => 'required|max_length[150]',
            'category_id' => 'required|is_natural_no_zero|is_not_unique[categories.id]',
            'brand'       => 'permit_empty|max_length[100]',
            'model'       => 'permit_empty|max_length[100]',
            'sale_price'  => ['label' => 'Selling price', 'rules' => 'permit_empty|decimal|greater_than_equal_to[0]|less_than[100000000]'],
            'processor'   => 'permit_empty|max_length[120]',
            'ram'         => 'permit_empty|max_length[60]',
            'storage'     => 'permit_empty|max_length[60]',
            'operating_system' => 'permit_empty|max_length[120]',
            'description' => 'permit_empty|max_length[2000]',
            'sale_condition' => ['label' => 'Condition sold as', 'rules' => 'permit_empty|in_list[New,Used,Refurbished]'],
            'warranty_terms' => ['label' => 'Warranty', 'rules' => 'permit_empty|max_length[255]'],
            'safety_notes' => ['label' => 'Safety information', 'rules' => 'permit_empty|max_length[2000]'],
        ];
        $existingImages = (new AssetImageModel())->forAsset($templateId);
        $removeIds = array_values(array_intersect(
            array_map('intval', (array) $this->request->getPost('remove_images')),
            array_map('intval', array_column($existingImages, 'id'))
        ));
        $newImages = $this->uploadedImages();
        if ($newImages !== []) {
            $rules['images'] = self::IMAGE_RULES;
        }
        $redisplay = fn () => view('assets/product-form', [
            'title' => 'Edit product', 'product' => $product, 'asset' => $template,
            'unitCount' => count($units), 'varies' => $this->varyingFields($units),
            'images' => $existingImages,
            'categories' => (new CategoryModel())->orderBy('name')->findAll(),
            'validation' => $this->validator,
        ]);
        if (! $this->validate($rules) || ! $this->checkImageCount(count($existingImages) - count($removeIds) + count($newImages))) {
            return $redisplay();
        }

        // What changed compared with the values the form showed.
        $changes = [];
        foreach (self::PRODUCT_FIELDS as $field) {
            $raw = trim((string) $this->request->getPost($field));
            $new = match ($field) {
                'name' => $raw,
                'category_id' => (int) $raw,
                'sale_price' => $raw === '' ? null : number_format((float) $raw, 2, '.', ''),
                default => $raw === '' ? null : $raw,
            };
            $old = $template[$field] ?? null;
            $same = match ($field) {
                'category_id' => (int) $old === $new,
                'sale_price' => ($old === null || $old === '' ? null : number_format((float) $old, 2, '.', '')) === $new,
                default => (string) ($old ?? '') === (string) ($new ?? ''),
            };
            if (! $same) {
                $changes[$field] = $new;
            }
        }

        $identity = array_intersect_key($changes + $template, array_flip(['name', 'brand', 'model', 'category_id']));
        $newKey = ProductModel::keyFor($identity['name'], $identity['brand'], $identity['model'], $identity['category_id']);
        $products = new ProductModel();
        if ($newKey !== $product['product_key']) {
            $other = $products->where('product_key', $newKey)->where('id !=', $productId)->first();
            if ($other) {
                $this->validator->setError('name', 'Another product already has this name, brand, model and category (' . trim($other['name'] . ' ' . $other['brand'] . ' ' . $other['model']) . '). Use different details, or add stock to that product instead.');
                return $redisplay();
            }
        }

        $primaryChoice = (string) $this->request->getPost('primary_image');
        $currentPrimary = '';
        foreach ($existingImages as $image) {
            if ((int) $image['is_primary'] === 1) {
                $currentPrimary = 'existing-' . $image['id'];
            }
        }
        $imagesChanged = $newImages !== [] || $removeIds !== [] || ($primaryChoice !== '' && $primaryChoice !== $currentPrimary);

        if ($changes === [] && ! $imagesChanged) {
            return redirect()->to($this->productListUrl($product['name']))->with('success', 'No changes to save for ' . $product['name'] . '.');
        }

        $db = db_connect();
        try {
            $db->transStart();
            // Waits for any stock operation on this product to finish, and blocks new ones until done.
            (new StockLedger($db))->lockProduct($productId);
            if ($changes !== []) {
                $db->table('assets')->where('product_id', $productId)
                    ->update($changes + ['updated_by' => (int) session()->get('user_id'), 'updated_at' => date('Y-m-d H:i:s')]);
            }
            if (array_intersect_key($changes, $identity) !== []) {
                $products->update($productId, [
                    'name' => $identity['name'], 'brand' => $identity['brand'], 'model' => $identity['model'],
                    'category_id' => $identity['category_id'], 'product_key' => $newKey,
                ]);
            }
            $db->transComplete();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Updating product {id} failed: {message}', ['id' => $productId, 'message' => $e->getMessage()]);
            return redirect()->back()->withInput()->with('error', 'The product could not be saved. Nothing was changed; please try again.');
        }
        if (! $db->transStatus()) {
            return redirect()->back()->withInput()->with('error', 'The product could not be saved. Nothing was changed; please try again.');
        }

        $gallery = ['summary' => ''];
        if ($imagesChanged) {
            $gallery = $this->saveImages($templateId, $existingImages, $removeIds, $newImages);
            $this->copyGallery($templateId, array_map('intval', array_column($units, 'id')));
        }

        $name = $changes['name'] ?? $product['name'];
        $changedLabels = array_map(static fn ($f) => str_replace(['_id', '_'], ['', ' '], $f), array_keys($changes));
        write_audit('UPDATE', 'Product', $productId, 'Updated product ' . $name . ' (' . count($units) . ' units)'
            . ($changedLabels !== [] ? ': ' . implode(', ', $changedLabels) : '') . $gallery['summary'] . '.',
            array_intersect_key($template, $changes), $changes);

        return redirect()->to($this->productListUrl($name))->with('success', 'Product updated successfully: ' . $name
            . ' (' . count($units) . ' unit' . (count($units) === 1 ? '' : 's') . ')' . $gallery['summary'] . '.');
    }

    /**
     * Deletes every unit of a product, only when none of them is assigned, reserved, in a customer
     * order or has assignment history. Otherwise nothing is deleted. The product row and its stock
     * history are kept; a product without units no longer appears on the Hardware tab.
     */
    public function deleteProduct(int $productId)
    {
        $product = (new ProductModel())->find($productId);
        $units = $product ? (new AssetModel())->where('product_id', $productId)->findAll() : [];
        if ($units === []) {
            return $this->backToInventory()->with('error', 'That hardware product was not found. It may already have been deleted.');
        }

        $db = db_connect();
        $ids = array_map('intval', array_column($units, 'id'));
        $label = trim($product['name'] . ' ' . ($product['brand'] ?? '') . ' ' . ($product['model'] ?? ''));
        $activeIds = array_column($db->table('asset_assignments')->select('asset_id')->whereIn('asset_id', $ids)->where('assignment_status', 'Assigned')->get()->getResultArray(), 'asset_id');
        $statusIds = array_column(array_filter($units, static fn ($u) => $u['status'] === 'Assigned'), 'id');
        $assigned = count(array_unique(array_map('intval', [...$activeIds, ...$statusIds])));
        $reserved = count(array_filter($units, static fn ($u) => $u['status'] === 'Reserved'));
        $withHistory = count($db->table('asset_assignments')->select('asset_id')->whereIn('asset_id', $ids)->groupBy('asset_id')->get()->getResultArray());
        $ordered = count($db->table('order_items')->select('asset_id')->whereIn('asset_id', $ids)->groupBy('asset_id')->get()->getResultArray());

        $reasons = array_filter([
            $assigned > 0 ? $assigned . ' assigned to users' : '',
            $reserved > 0 ? $reserved . ' reserved for orders' : '',
            $ordered > 0 ? $ordered . ' in customer orders' : '',
            $withHistory > 0 ? $withHistory . ' with assignment history' : '',
        ]);
        if ($reasons !== []) {
            write_audit('DELETE_FAILED', 'Product', $productId, 'Delete rejected for product ' . $label . ': ' . implode(', ', $reasons) . '.');
            return $this->backToInventory()->with('error', $label . ' cannot be deleted because some of its units are ' . implode('; ', $reasons)
                . '. That history is kept. Use Remove stock to retire the available units instead.');
        }

        $images = new AssetImageModel();
        $paths = [];
        foreach ($units as $unit) {
            $paths = [...$paths, ...array_column($images->forAsset((int) $unit['id']), 'path'), $unit['image']];
        }
        try {
            $db->transStart();
            $ledger = new StockLedger($db);
            $ledger->lockProduct($productId);
            $db->table('cart_items')->where('product_id', $productId)->delete();
            foreach ($units as $unit) {
                (new AssetModel())->delete((int) $unit['id']);
                $ledger->record($productId, 'deleted', $unit['status'] === 'Available' ? -1 : 0, 'Unit ' . $unit['asset_tag'] . ' deleted with the product (' . $unit['status'] . ').');
            }
            write_audit('DELETE', 'Product', $productId, 'Deleted product ' . $label . ' and its ' . count($units) . ' unit(s): ' . implode(', ', array_column($units, 'asset_tag')) . '.', ['units' => array_column($units, 'asset_tag')], null);
            $db->transComplete();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Deleting product {id} failed: {message}', ['id' => $productId, 'message' => $e->getMessage()]);
            return $this->backToInventory()->with('error', $label . ' could not be deleted. Nothing was changed; please try again.');
        }
        if (! $db->transStatus()) {
            return $this->backToInventory()->with('error', $label . ' could not be deleted. Nothing was changed; please try again.');
        }
        foreach (array_unique(array_filter($paths)) as $path) {
            AssetImageModel::deleteFile($path);
        }

        return $this->backToInventory()->with('success', 'Hardware deleted successfully: ' . $label . ' (' . count($units) . ' unit' . (count($units) === 1 ? '' : 's') . ').');
    }

    /** @return array{0: array, 1: list<array>} the product and its units (oldest first); 404 if it has none */
    private function productWithUnits(int $productId): array
    {
        $product = (new ProductModel())->find($productId);
        $units = $product ? (new AssetModel())->where('product_id', $productId)->orderBy('id')->findAll() : [];
        if ($units === []) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Hardware product not found.');
        }

        return [$product, $units];
    }

    /** Shared fields whose value is not the same on every unit. */
    private function varyingFields(array $units): array
    {
        return array_values(array_filter(self::PRODUCT_FIELDS, static fn ($field) => count(array_unique(array_map(
            static fn ($unit) => (string) ($unit[$field] ?? ''), $units
        ))) > 1));
    }

    /** Gives every other unit the same gallery as the template unit; files no longer used are removed. */
    private function copyGallery(int $templateId, array $unitIds): void
    {
        $images = new AssetImageModel();
        $gallery = $images->forAsset($templateId);
        $primary = null;
        foreach ($gallery as $image) {
            if ((int) $image['is_primary'] === 1) {
                $primary = $image['path'];
            }
        }
        $oldPaths = [];
        $db = db_connect();
        $db->transStart();
        foreach ($unitIds as $unitId) {
            if ($unitId === $templateId) {
                continue;
            }
            $oldPaths = [...$oldPaths, ...array_column($images->forAsset($unitId), 'path')];
            $db->table('asset_images')->where('asset_id', $unitId)->delete();
            foreach ($gallery as $image) {
                $db->table('asset_images')->insert([
                    'asset_id' => $unitId, 'path' => $image['path'], 'is_primary' => $image['is_primary'],
                    'sort_order' => $image['sort_order'], 'created_by' => (int) session()->get('user_id'),
                    'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
            $db->table('assets')->where('id', $unitId)->update(['image' => $primary]);
        }
        $db->transComplete();
        foreach (array_unique($oldPaths) as $path) {
            AssetImageModel::deleteFile($path); // skipped while any unit still uses the file
        }
    }

    private function productListUrl(string $name): string
    {
        return site_url('assets') . '?q=' . rawurlencode($name);
    }

    public function delete(int $id)
    {
        $model = new AssetModel();
        $old = $model->find($id);
        if (! $old) {
            return $this->backToInventory()->with('error', 'That hardware item was not found. It may already have been deleted.');
        }

        $db = db_connect();
        $label = $old['name'] . ' (' . $old['asset_tag'] . ')';

        // Hardware that someone currently has must be returned first.
        $activeAssignments = $db->table('asset_assignments')
            ->where('asset_id', $id)->where('assignment_status', 'Assigned')->countAllResults();
        if ($activeAssignments > 0 || $old['status'] === 'Assigned') {
            write_audit('DELETE_FAILED', 'Asset', $id, 'Delete rejected: ' . $old['asset_tag'] . ' is currently assigned.');
            return $this->backToInventory()->with('error', $label . ' is currently assigned to a user. Record its return before deleting it.');
        }

        // Past assignments reference this item (the foreign key is ON DELETE RESTRICT), and that
        // history is kept on purpose, so such items are retired rather than deleted.
        $history = $db->table('asset_assignments')->where('asset_id', $id)->countAllResults();
        $ordered = $db->table('order_items')->where('asset_id', $id)->countAllResults();
        if ($ordered > 0) {
            write_audit('DELETE_FAILED', 'Asset', $id, 'Delete rejected: ' . $old['asset_tag'] . ' appears in customer orders.');
            return $this->backToInventory()->with('error', $label . ' appears in ' . $ordered . ' customer order' . ($ordered === 1 ? '' : 's') . ', so it cannot be deleted. Set its status to Retired instead.');
        }

        if ($history > 0) {
            write_audit('DELETE_FAILED', 'Asset', $id, 'Delete rejected: ' . $old['asset_tag'] . ' has assignment history.');
            return $this->backToInventory()->with('error', $label . ' has ' . $history . ' past assignment' . ($history === 1 ? '' : 's') . ' on record, so it cannot be deleted without losing that history. Set its status to Retired instead.');
        }

        $imagePaths = array_column((new AssetImageModel())->forAsset($id), 'path');
        try {
            $db->transStart();
            // Gallery rows go with the asset (ON DELETE CASCADE).
            $model->delete($id);
            if (! empty($old['product_id'])) {
                (new StockLedger($db))->record((int) $old['product_id'], 'deleted', $old['status'] === 'Available' ? -1 : 0, 'Unit ' . $old['asset_tag'] . ' deleted (' . $old['status'] . ').');
            }
            write_audit('DELETE', 'Asset', $id, 'Deleted hardware asset ' . $old['asset_tag'] . '.', $old, null);
            $db->transComplete();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Deleting asset {id} failed: {message}', ['id' => $id, 'message' => $e->getMessage()]);
            return $this->backToInventory()->with('error', $label . ' could not be deleted. Nothing was changed; please try again.');
        }
        if (! $db->transStatus()) {
            log_message('error', 'Deleting asset {id} failed: transaction rolled back.', ['id' => $id]);
            return $this->backToInventory()->with('error', $label . ' could not be deleted. Nothing was changed; please try again.');
        }

        // Only once the record is gone: remove this item's own image files.
        foreach (array_unique(array_filter([...$imagePaths, $old['image']])) as $path) {
            AssetImageModel::deleteFile($path);
        }

        return $this->backToInventory()->with('success', 'Hardware deleted successfully: ' . $label . '.');
    }

    /**
     * Stock effect of editing a unit: a change between Available and another status, or a move to
     * a different product because its name, brand, model or category changed.
     */
    private function recordEditStock(array $old, array $new, int $assetId): void
    {
        $ledger = new StockLedger();
        $wasAvailable = $old['status'] === 'Available' ? 1 : 0;
        $isAvailable = $new['status'] === 'Available' ? 1 : 0;
        $oldProduct = (int) ($old['product_id'] ?? 0);
        $newProduct = (int) $new['product_id'];

        if ($oldProduct !== 0 && $oldProduct !== $newProduct) {
            $ledger->record($oldProduct, 'moved', -$wasAvailable, 'Unit ' . $new['asset_tag'] . ' edited and moved to another product.', $assetId);
            $ledger->record($newProduct, 'moved', $isAvailable, 'Unit ' . $new['asset_tag'] . ' edited and moved to this product (' . $new['status'] . ').', $assetId);
        } elseif ($old['status'] !== $new['status'] && $isAvailable !== $wasAvailable) {
            $ledger->record($newProduct, 'status_changed', $isAvailable - $wasAvailable, 'Unit ' . $new['asset_tag'] . ' changed from ' . $old['status'] . ' to ' . $new['status'] . ' on the edit form.', $assetId);
        }
    }

    /** Order number of an open order holding this hardware, if any. */
    private function openOrderFor(int $assetId): ?string
    {
        $row = db_connect()->table('order_items oi')
            ->select('o.order_number')
            ->join('orders o', 'o.id = oi.order_id')
            ->where('oi.asset_id', $assetId)
            ->whereIn('o.order_status', \App\Models\OrderModel::OPEN_STATUSES)
            ->get()->getRowArray();

        return $row['order_number'] ?? null;
    }

    /** Back to the inventory list the delete came from (keeping its filters), else the full list. */
    private function backToInventory()
    {
        $referer = (string) $this->request->getServer('HTTP_REFERER');
        $list = site_url('assets');
        if ($referer === $list || str_starts_with($referer, $list . '?')) {
            return redirect()->to($referer);
        }

        return redirect()->to('/assets');
    }

    private function assetInput(): array
    {
        $purchaseDate = trim((string) $this->request->getPost('purchase_date'));
        $warrantyExpiry = trim((string) $this->request->getPost('warranty_expiry'));
        $cost = trim((string) $this->request->getPost('purchase_cost'));
        $salePrice = trim((string) $this->request->getPost('sale_price'));

        return [
            'asset_tag'     => strtoupper(trim((string) $this->request->getPost('asset_tag'))),
            'name'          => trim((string) $this->request->getPost('name')),
            'category_id'   => (int) $this->request->getPost('category_id'),
            'brand'         => trim((string) $this->request->getPost('brand')) ?: null,
            'model'         => trim((string) $this->request->getPost('model')) ?: null,
            'serial_number' => trim((string) $this->request->getPost('serial_number')) ?: null,
            'processor'     => trim((string) $this->request->getPost('processor')) ?: null,
            'ram'           => trim((string) $this->request->getPost('ram')) ?: null,
            'storage'       => trim((string) $this->request->getPost('storage')) ?: null,
            'operating_system' => trim((string) $this->request->getPost('operating_system')) ?: null,
            'purchase_date' => $purchaseDate !== '' ? $purchaseDate : null,
            'purchase_cost' => $cost !== '' ? $cost : null,
            'sale_price'    => $salePrice !== '' ? $salePrice : null,
            'supplier'      => trim((string) $this->request->getPost('supplier')) ?: null,
            'warranty_expiry' => $warrantyExpiry !== '' ? $warrantyExpiry : null,
            'status'        => (string) $this->request->getPost('status'),
            'condition'     => (string) $this->request->getPost('condition'),
            'sale_condition' => in_array($this->request->getPost('sale_condition'), ['New', 'Used', 'Refurbished'], true) ? (string) $this->request->getPost('sale_condition') : null,
            'warranty_terms' => trim((string) $this->request->getPost('warranty_terms')) ?: null,
            'safety_notes'  => trim((string) $this->request->getPost('safety_notes')) ?: null,
            'assigned_to'   => trim((string) $this->request->getPost('assigned_to')) ?: null,
            'location'      => trim((string) $this->request->getPost('location')) ?: null,
            'notes'         => trim((string) $this->request->getPost('notes')) ?: null,
            'description'   => trim((string) $this->request->getPost('description')) ?: null,
        ];
    }

    /** @return list<\CodeIgniter\HTTP\Files\UploadedFile> the files actually chosen in images[] */
    private function uploadedImages(): array
    {
        $files = $this->request->getFileMultiple('images') ?? [];

        return array_values(array_filter($files, static fn ($file) => $file->getError() !== UPLOAD_ERR_NO_FILE));
    }

    private function checkImageCount(int $count): bool
    {
        if ($count <= AssetImageModel::MAX_IMAGES) {
            return true;
        }
        $this->validator->setError('images', 'Each hardware item can have up to ' . AssetImageModel::MAX_IMAGES . ' images. Remove some before adding more.');

        return false;
    }

    /**
     * Applies the gallery changes from the form: stores new uploads, removes the images the
     * user ticked, picks the primary image, and mirrors its path into assets.image.
     *
     * @return array{primary: ?string, summary: string}
     */
    private function saveImages(int $assetId, array $existing, array $removeIds, array $newFiles): array
    {
        $images = new AssetImageModel();
        $directory = FCPATH . AssetImageModel::UPLOAD_DIR;
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $nextOrder = $existing === [] ? 0 : max(array_map('intval', array_column($existing, 'sort_order'))) + 1;
        $newIds = [];
        foreach ($newFiles as $index => $file) {
            if (! $file->isValid() || $file->hasMoved()) {
                continue;
            }
            // Random name with an extension from the detected MIME type, never the client's name.
            $name = $file->getRandomName();
            $file->move($directory, $name);
            $newIds[$index] = (int) $images->insert([
                'asset_id'   => $assetId,
                'path'       => AssetImageModel::UPLOAD_DIR . '/' . $name,
                'sort_order' => $nextOrder++,
                'created_by' => (int) session()->get('user_id'),
            ], true);
        }

        $removedPaths = [];
        foreach ($existing as $image) {
            if (in_array((int) $image['id'], $removeIds, true)) {
                $images->delete((int) $image['id']);
                $removedPaths[] = $image['path'];
            }
        }

        $remaining = $images->forAsset($assetId);
        $remainingIds = array_map('intval', array_column($remaining, 'id'));

        // primary_image is "existing-<id>" or "new-<position in images[]>".
        $choice = (string) $this->request->getPost('primary_image');
        $primaryId = null;
        if (preg_match('/^existing-(\d+)$/', $choice, $m) && in_array((int) $m[1], $remainingIds, true)) {
            $primaryId = (int) $m[1];
        } elseif (preg_match('/^new-(\d+)$/', $choice, $m) && isset($newIds[(int) $m[1]])) {
            $primaryId = $newIds[(int) $m[1]];
        }
        // Otherwise keep the current primary, or fall back to the first remaining image.
        $primaryId ??= $remaining === [] ? null : (int) $remaining[0]['id'];

        $images->where('asset_id', $assetId)->set('is_primary', 0)->update();
        $primaryPath = null;
        if ($primaryId !== null) {
            $images->update($primaryId, ['is_primary' => 1]);
            $primaryPath = $images->find($primaryId)['path'];
        }
        (new AssetModel())->update($assetId, ['image' => $primaryPath]);
        // Files go only after assets.image stops pointing at them (and if no other unit shares them).
        foreach ($removedPaths as $path) {
            AssetImageModel::deleteFile($path);
        }

        $changes = [];
        if ($newIds !== []) {
            $changes[] = count($newIds) . ' image' . (count($newIds) === 1 ? '' : 's') . ' added';
        }
        if ($removeIds !== []) {
            $changes[] = count($removeIds) . ' removed';
        }

        return [
            'primary' => $primaryPath,
            'summary' => $changes === [] ? '' : ' (' . implode(', ', $changes) . ')',
        ];
    }
}
