<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Invoice <?= esc($invoice['invoice_number']) ?></title>
<?php if ($mode === 'print'): ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
<?php endif; ?>
    <style>
        @page { size: A4 portrait; margin: <?= $mode === 'pdf' ? '36pt 40pt 52pt 40pt' : '14mm 14mm 16mm 14mm' ?>; }
        html, body { margin: 0; padding: 0; background: #fff; }
<?php if ($mode === 'print'): ?>
        body { background: #f2f2f2; }
        .print-bar { position: sticky; top: 0; z-index: 2; display: flex; gap: 8px; justify-content: center; padding: 12px; background: #fff; border-bottom: 1px solid #ddd; font: 13px "Helvetica Neue", Helvetica, Arial, sans-serif; }
        .print-bar button, .print-bar a { padding: 8px 16px; border: 1px solid #111; background: #fff; color: #111; font: inherit; font-weight: 600; letter-spacing: .5px; text-decoration: none; cursor: pointer; }
        .print-bar button { background: #111; color: #fff; }
        .print-paper { box-sizing: border-box; max-width: 210mm; margin: 24px auto; padding: 14mm; background: #fff; box-shadow: 0 1px 3px rgba(0, 0, 0, .12); }
        @media print {
            body { background: #fff; }
            .print-bar { display: none; }
            .print-paper { max-width: none; margin: 0; padding: 0; box-shadow: none; }
            .inv-items th, .inv-totals tr.inv-grand td, .inv-stamp--solid { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
<?php endif; ?>
    </style>
</head>
<body>
<?php if ($mode === 'print'): ?>
    <div class="print-bar">
        <button type="button" onclick="window.print()">PRINT INVOICE</button>
        <a href="<?= site_url('invoices/' . $invoice['invoice_number'] . '/pdf') ?>">DOWNLOAD PDF</a>
        <a href="<?= site_url('invoices/' . $invoice['invoice_number']) ?>">BACK TO INVOICE</a>
    </div>
    <div class="print-paper">
        <?= view('invoices/_sheet', compact('invoice', 'items', 'store', 'mode', 'paid', 'payment', 'methodLabel', 'bankAccounts', 'orderStatus')) ?>
    </div>
    <script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 250); });</script>
<?php else: ?>
    <?= view('invoices/_sheet', compact('invoice', 'items', 'store', 'mode', 'paid', 'payment', 'methodLabel', 'bankAccounts', 'orderStatus')) ?>
<?php endif; ?>
</body>
</html>
