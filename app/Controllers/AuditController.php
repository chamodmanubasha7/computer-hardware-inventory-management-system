<?php

namespace App\Controllers;

use App\Models\AuditLogModel;

class AuditController extends BaseController
{
    public function index()
    {
        $from = (string) $this->request->getGet('from');
        $to   = (string) $this->request->getGet('to');

        $builder = (new AuditLogModel())
            ->select('audit_logs.*, users.name AS user_name, users.email AS user_email')
            ->join('users', 'users.id = audit_logs.user_id', 'left');

        if ($from !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $builder->where('audit_logs.created_at >=', $from . ' 00:00:00');
        }
        if ($to !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $builder->where('audit_logs.created_at <=', $to . ' 23:59:59');
        }

        $logs = $builder->orderBy('audit_logs.created_at', 'DESC')->findAll(250);

        return view('audit/index', [
            'title' => 'Audit report', 'logs' => $logs,
            'from' => $from, 'to' => $to,
        ]);
    }

    public function csv()
    {
        $logs = (new AuditLogModel())
            ->select('audit_logs.*, users.name AS user_name, users.email AS user_email')
            ->join('users', 'users.id = audit_logs.user_id', 'left')
            ->orderBy('audit_logs.created_at', 'DESC')->findAll();

        $csv = fopen('php://temp', 'r+');
        fputcsv($csv, ['Date', 'User', 'Email', 'Action', 'Module', 'Record ID', 'Description', 'IP Address']);
        foreach ($logs as $log) {
            fputcsv($csv, [
                $log['created_at'], $log['user_name'], $log['user_email'], $log['action'],
                $log['entity_type'], $log['entity_id'], $log['description'], $log['ip_address'],
            ]);
        }
        rewind($csv);
        $content = stream_get_contents($csv);
        fclose($csv);

        return $this->response->setHeader('Content-Type', 'text/csv')
            ->setHeader('Content-Disposition', 'attachment; filename="audit-report.csv"')
            ->setBody($content);
    }
}
