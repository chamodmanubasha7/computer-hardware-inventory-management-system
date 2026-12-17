<?php

namespace App\Models;

use CodeIgniter\Model;

/** Read side of the stock history; rows are written by App\Libraries\StockLedger. */
class StockMovementModel extends Model
{
    protected $table      = 'stock_movements';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
}
