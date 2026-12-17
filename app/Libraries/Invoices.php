<?php

namespace App\Libraries;

use App\Models\BankAccountModel;
use App\Models\InvoiceModel;
use App\Models\OrderModel;
use App\Models\PaymentModel;
use CodeIgniter\Database\BaseConnection;
use Dompdf\Dompdf;
use Dompdf\Options;
use RuntimeException;

/**
 * Issues invoices from saved orders and renders them (web, print, PDF).
 *
 * An invoice copies the order's customer details, lines and totals when it is issued; totals are
 * worked out here from the saved order lines, never from a form. Afterwards only its payment status
 * and invoice status change, and only by following the real order and payment records (sync()),
 * which OrderModel and PaymentModel call whenever they are updated. Nothing here marks money as
 * received: an invoice shows Paid / Payment Verified only when the order or payment already says so.
 */
class Invoices
{
    private BaseConnection $db;
    private InvoiceModel $invoices;

    public function __construct(?BaseConnection $db = null)
    {
        helper('store');
        $this->db = $db ?? db_connect();
        $this->invoices = new InvoiceModel();
    }

    /**
     * Issues the invoice for an order, or returns the one it already has (an order never gets a
     * second invoice; the unique order_id key enforces it too). Call inside a transaction.
     */
    public function createForOrder(int $orderId, ?string $issuedAt = null): array
    {
        $existing = $this->invoices->forOrder($orderId);
        if ($existing) {
            return $existing;
        }

        $order = $this->db->table('orders')->where('id', $orderId)->get()->getRowArray();
        if (! $order) {
            throw new RuntimeException('Order ' . $orderId . ' not found.');
        }
        $orderItems = $this->db->table('order_items')->where('order_id', $orderId)->orderBy('id')->get()->getResultArray();
        if ($orderItems === []) {
            throw new RuntimeException('Order ' . $order['order_number'] . ' has no items to invoice.');
        }

        // One line per product at one price; each unit's asset tag is kept on the line. Sums in cents.
        $lines = [];
        foreach ($orderItems as $item) {
            $key = implode('|', [$item['name_snapshot'], $item['brand_model_snapshot'], $item['category_snapshot'], $item['unit_price']]);
            $lines[$key] ??= [
                'description' => $item['name_snapshot'],
                'brand_model' => $item['brand_model_snapshot'],
                'category' => $item['category_snapshot'],
                'image' => $item['image_snapshot'],
                'unit_cents' => (int) round((float) $item['unit_price'] * 100),
                'quantity' => 0,
                'total_cents' => 0,
                'refs' => [],
            ];
            $lines[$key]['quantity'] += (int) $item['quantity'];
            $lines[$key]['total_cents'] += (int) round((float) $item['subtotal'] * 100);
            $lines[$key]['refs'][] = $item['asset_tag_snapshot'];
        }

        $subtotal = array_sum(array_column($lines, 'total_cents'));
        $delivery = (int) round((float) $order['delivery_fee'] * 100);
        $discount = 0; // The store has no discounts.
        $tax = 0;      // No tax is configured for the store.
        $total = $subtotal + $delivery - $discount + $tax;
        if ($total !== (int) round((float) $order['total_amount'] * 100)) {
            throw new RuntimeException('Order ' . $order['order_number'] . ' total does not match its lines; invoice not issued.');
        }

        $payment = $order['payment_method'] === 'bank_transfer' ? (new PaymentModel())->forOrder($orderId) : null;
        [$paymentStatus, $status] = self::statusFor($order, $payment);
        $address = implode(', ', array_filter([$order['delivery_address'], $order['delivery_city'], $order['delivery_postal_code']], static fn ($v) => trim((string) $v) !== ''));
        $date = $issuedAt ?? date('Y-m-d H:i:s');

        $id = (int) $this->invoices->insert([
            'order_id' => $orderId,
            'user_id' => (int) $order['user_id'],
            'order_number' => $order['order_number'],
            'invoice_date' => $date,
            'order_date' => $order['created_at'],
            'customer_name' => $order['customer_name'],
            'customer_email' => $order['customer_email'],
            'customer_phone' => $order['customer_phone'],
            // Checkout asks for one address, used for billing and delivery.
            'billing_address' => $address,
            'delivery_address' => $address,
            'currency' => $order['currency'],
            'subtotal' => $subtotal / 100,
            'delivery_fee' => $delivery / 100,
            'discount' => $discount / 100,
            'tax_amount' => $tax / 100,
            'total_amount' => $total / 100,
            'payment_method' => $order['payment_method'],
            'payment_status' => $paymentStatus,
            'status' => $status,
        ], true);
        if ($id === 0) {
            throw new RuntimeException('The invoice for order ' . $order['order_number'] . ' could not be saved.');
        }
        $number = sprintf('INV-%s-%06d', date('Y', strtotime($date)), $id);
        $this->invoices->update($id, ['invoice_number' => $number]);

        $lineNo = 0;
        foreach ($lines as $line) {
            $this->db->table('invoice_items')->insert([
                'invoice_id' => $id,
                'line_no' => ++$lineNo,
                'description' => $line['description'],
                'brand_model' => $line['brand_model'],
                'category' => $line['category'],
                'unit_refs' => implode(', ', $line['refs']),
                'image' => $line['image'],
                'quantity' => $line['quantity'],
                'unit_price' => $line['unit_cents'] / 100,
                'line_total' => $line['total_cents'] / 100,
            ]);
        }

        return $this->invoices->find($id);
    }

    /** Brings the invoice's payment status and status in line with its order and payment. */
    public function sync(int $orderId): void
    {
        $invoice = $this->invoices->forOrder($orderId);
        if (! $invoice) {
            return;
        }
        $order = $this->db->table('orders')->where('id', $orderId)->get()->getRowArray();
        $payment = $order['payment_method'] === 'bank_transfer' ? (new PaymentModel())->forOrder($orderId) : null;
        [$paymentStatus, $status] = self::statusFor($order, $payment);
        if ($paymentStatus !== $invoice['payment_status'] || $status !== $invoice['status']) {
            $this->invoices->update((int) $invoice['id'], ['payment_status' => $paymentStatus, 'status' => $status]);
        }
    }

    /**
     * [payment status, invoice status] from the live records. Bank transfers follow the
     * verification workflow; other methods follow orders.payment_status, which staff set to Paid
     * only after collecting the money.
     */
    public static function statusFor(array $order, ?array $payment): array
    {
        if ($payment !== null) {
            $paymentStatus = $payment['status'];
        } else {
            $paymentStatus = match ($order['payment_status']) {
                'Paid' => InvoiceModel::PAID,
                'Refunded' => PaymentModel::REFUNDED,
                'Failed' => InvoiceModel::PAYMENT_FAILED,
                default => PaymentModel::AWAITING,
            };
        }
        $cancelled = $order['order_status'] === 'Cancelled';
        if ($cancelled && in_array($paymentStatus, [PaymentModel::AWAITING, PaymentModel::REJECTED, InvoiceModel::PAYMENT_FAILED], true)) {
            $paymentStatus = InvoiceModel::NO_PAYMENT_DUE;
        }
        $status = match (true) {
            $paymentStatus === PaymentModel::REFUNDED => InvoiceModel::REFUNDED,
            $cancelled => InvoiceModel::CANCELLED,
            default => InvoiceModel::ISSUED,
        };

        return [$paymentStatus, $status];
    }

    /** Everything the invoice document needs. */
    public function documentData(array $invoice, string $mode): array
    {
        $payment = $invoice['payment_method'] === 'bank_transfer' ? (new PaymentModel())->forOrder((int) $invoice['order_id']) : null;
        $paid = InvoiceModel::isPaid($invoice['payment_status']);
        $open = $invoice['status'] === InvoiceModel::ISSUED;
        $items = $this->invoices->items((int) $invoice['id']);
        foreach ($items as &$item) {
            $item['image_src'] = $this->imageSource($item['image'], $mode);
        }
        unset($item);

        return [
            'invoice' => $invoice,
            'items' => $items,
            'store' => config('Store'),
            'mode' => $mode,
            'paid' => $paid,
            'payment' => $payment,
            'methodLabel' => OrderModel::PAYMENT_METHODS[$invoice['payment_method']] ?? $invoice['payment_method'],
            // Where to pay, only while money is still owed by bank transfer.
            'bankAccounts' => $open && ! $paid && $payment !== null && in_array($payment['status'], [PaymentModel::AWAITING, PaymentModel::REJECTED], true)
                ? (new BankAccountModel())->active() : [],
            'orderStatus' => (string) $this->db->table('orders')->select('order_status')->where('id', (int) $invoice['order_id'])->get()->getRow('order_status'),
        ];
    }

    /** The invoice as an A4 PDF. */
    public function pdf(array $invoice): string
    {
        $dir = WRITEPATH . 'cache/dompdf';
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $options = new Options();
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setIsJavascriptEnabled(false);
        $options->setChroot([FCPATH, $dir]);
        $options->setTempDir($dir);
        $options->setFontDir($dir);
        $options->setFontCache($dir);
        $options->setDefaultFont('DejaVu Sans');
        $options->setDefaultPaperSize('a4');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view('invoices/document', $this->documentData($invoice, 'pdf'), ['debug' => false]), 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->addInfo('Title', 'Invoice ' . $invoice['invoice_number']);
        $dompdf->addInfo('Author', config('Store')->storeName);
        $dompdf->render();

        $canvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->getFont('DejaVu Sans');
        $grey = [0.42, 0.42, 0.42];
        $y = $canvas->get_height() - 30;
        $canvas->page_text(40, $y, $invoice['invoice_number'] . '  ·  ' . $invoice['order_number'], $font, 7, $grey);
        $canvas->page_text($canvas->get_width() - 100, $y, 'Page {PAGE_NUM} of {PAGE_COUNT}', $font, 7, $grey);

        return $dompdf->output();
    }

    /**
     * Product photo for a line: a public URL on the web, or for the PDF a small JPEG built from the
     * stored file (keeps the PDF light and works for WebP and PNG alike). Null when there is none.
     */
    private function imageSource(?string $image, string $mode): ?string
    {
        if ($image === null || $image === '' || str_contains($image, '..') || ! str_starts_with($image, 'uploads/')) {
            return null;
        }
        $path = FCPATH . $image;
        if (! is_file($path)) {
            return null;
        }
        if ($mode !== 'pdf') {
            return base_url($image);
        }
        if (! function_exists('imagecreatefromstring') || filesize($path) > 20 * 1024 * 1024) {
            return null;
        }
        $source = @imagecreatefromstring((string) file_get_contents($path));
        if ($source === false) {
            return null;
        }
        $w = imagesx($source);
        $h = imagesy($source);
        $scale = min(1, 160 / max($w, $h));
        $tw = max(1, (int) round($w * $scale));
        $th = max(1, (int) round($h * $scale));
        $thumb = imagecreatetruecolor($tw, $th);
        imagefill($thumb, 0, 0, imagecolorallocate($thumb, 255, 255, 255));
        imagecopyresampled($thumb, $source, 0, 0, 0, 0, $tw, $th, $w, $h);
        ob_start();
        imagejpeg($thumb, null, 82);
        $jpeg = (string) ob_get_clean();
        imagedestroy($thumb);
        imagedestroy($source);

        return 'data:image/jpeg;base64,' . base64_encode($jpeg);
    }
}
