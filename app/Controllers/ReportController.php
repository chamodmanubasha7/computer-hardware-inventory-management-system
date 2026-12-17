<?php

namespace App\Controllers;

use App\Models\AssetModel;

class ReportController extends BaseController
{
    public function index()
    {
        $status = (string) $this->request->getGet('status');
        $allowed = \App\Models\AssetModel::STATUSES;
        $builder = (new AssetModel())->select('assets.*, categories.name AS category_name')
            ->join('categories', 'categories.id = assets.category_id', 'left');
        if (in_array($status, $allowed, true)) {
            $builder->where('assets.status', $status);
        }

        return view('reports/index', [
            'title' => 'Inventory reports',
            'assets' => $builder->orderBy('assets.asset_tag')->findAll(),
            'status' => $status,
        ]);
    }

    public function csv()
    {
        $assets = (new AssetModel())->select('assets.*, categories.name AS category_name')
            ->join('categories', 'categories.id = assets.category_id', 'left')
            ->orderBy('assets.asset_tag')->findAll();

        $csv = fopen('php://temp', 'r+');
        fputcsv($csv, ['Asset Tag', 'Hardware', 'Category', 'Brand', 'Model', 'Serial Number', 'Status', 'Condition', 'Location', 'Purchase Cost']);
        foreach ($assets as $asset) {
            fputcsv($csv, [
                $asset['asset_tag'], $asset['name'], $asset['category_name'],
                $asset['brand'], $asset['model'], $asset['serial_number'],
                $asset['status'], $asset['condition'] ?? '', $asset['location'], $asset['purchase_cost'],
            ]);
        }
        rewind($csv);
        $content = stream_get_contents($csv);
        fclose($csv);

        return $this->response->setHeader('Content-Type', 'text/csv')
            ->setHeader('Content-Disposition', 'attachment; filename="inventory-report.csv"')
            ->setBody($content);
    }
}
