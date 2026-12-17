<?php

namespace App\Controllers;

use App\Models\AssetModel;
use App\Models\CategoryModel;
use App\Models\UserModel;

class DashboardController extends BaseController
{
    public function index()
    {
        if (session()->get('role') === 'user') {
            return redirect()->to('/user/shop');
        }

        if (session()->get('role') === 'staff') {
            return redirect()->to('/staff/dashboard');
        }

        $assets = new AssetModel();
        $total  = $assets->countAllResults();
        $available = (new AssetModel())->where('status', 'Available')->countAllResults();
        $assigned  = (new AssetModel())->where('status', 'Assigned')->countAllResults();
        $repair    = (new AssetModel())->where('status', 'Under Repair')->countAllResults();
        $maintenance = (new AssetModel())->where('status', 'Under Maintenance')->countAllResults();
        $damaged = (new AssetModel())->where('status', 'Damaged')->countAllResults();
        $retired = (new AssetModel())->where('status', 'Retired')->countAllResults();
        $categoryCount = (new CategoryModel())->countAllResults();

        $recent = (new AssetModel())
            ->select('assets.*, categories.name AS category_name')
            ->join('categories', 'categories.id = assets.category_id', 'left')
            ->orderBy('assets.created_at', 'DESC')
            ->findAll(6);

        $statusRows = db_connect()->table('assets')
            ->select('status, COUNT(*) AS total')
            ->groupBy('status')->get()->getResultArray();
        $categoryRows = db_connect()->table('categories c')
            ->select('c.name, COUNT(a.id) AS total')
            ->join('assets a', 'a.category_id = c.id', 'left')
            ->groupBy('c.id')->orderBy('c.name')->get()->getResultArray();
        // Categories that hold hardware but have none left to assign.
        $lowStock = db_connect()->table('categories c')
            ->select("c.name, SUM(a.status = 'Available') AS available", false)
            ->join('assets a', 'a.category_id = c.id')
            ->groupBy('c.id')->having('available', 0)->orderBy('c.name')
            ->get()->getResultArray();
        $roleCounts = array_column(db_connect()->table('users')
            ->select('role, COUNT(*) AS total')
            ->where('deleted_at', null)
            ->groupBy('role')->get()->getResultArray(), 'total', 'role');
        $purchaseRows = db_connect()->table('assets')
            ->select("DATE_FORMAT(purchase_date, '%Y-%m') AS month, COUNT(*) AS total")
            ->where('purchase_date IS NOT NULL', null, false)
            ->groupBy('month')->orderBy('month')->get()->getResultArray();
        $recentActivities = db_connect()->table('audit_logs al')
            ->select('al.*, u.name AS user_name')
            ->join('users u', 'u.id = al.user_id', 'left')
            ->orderBy('al.created_at', 'DESC')
            ->limit(8)
            ->get()->getResultArray();

        return view('dashboard/index', [
            'title'     => 'Dashboard',
            'total'     => $total,
            'available' => $available,
            'assigned'  => $assigned,
            'repair'    => $repair,
            'maintenance' => $maintenance,
            'damaged' => $damaged,
            'retired' => $retired,
            'lowStock' => $lowStock,
            'roleCounts' => $roleCounts,
            'categoryCount' => $categoryCount,
            'pendingOrders' => db_connect()->table('orders')->where('order_status', 'Pending')->countAllResults(),
            'unpaidOrders' => db_connect()->table('orders')->where('payment_status', 'Pending')->where('order_status !=', 'Cancelled')->countAllResults(),
            'recent'    => $recent,
            'recentActivities' => $recentActivities,
            'statusRows' => $statusRows,
            'categoryRows' => $categoryRows,
            'purchaseRows' => $purchaseRows,
            'userCount' => session()->get('role') === 'admin' ? (new UserModel())->countAllResults() : null,
        ]);
    }
}
