<?php

namespace App\Models;

use CodeIgniter\Model;

class AssetModel extends Model
{
    /**
     * Every hardware status. Reserved and Sold are set by online orders: Reserved while an order
     * holds the item, Sold once it is delivered.
     */
    public const STATUSES = ['Available', 'Assigned', 'Reserved', 'Sold', 'Under Repair', 'Under Maintenance', 'Damaged', 'Retired'];

    protected $table         = 'assets';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'asset_tag', 'name', 'category_id', 'product_id', 'brand', 'model', 'serial_number',
        'processor', 'ram', 'storage', 'operating_system', 'purchase_date',
        'purchase_cost', 'sale_price', 'supplier', 'warranty_expiry', 'status', 'assigned_to',
        'location', 'condition', 'sale_condition', 'warranty_terms', 'safety_notes', 'description', 'image', 'notes',
        'created_by', 'updated_by',
    ];
    protected $useTimestamps = true;
}
