<?php

use Dompdf\Dompdf;
use Dompdf\Options;

class FacturaController extends Controller {
    protected ?string $module = 'factura';

    private FacturacionModel $facturacionModel;

    public function __construct() {
        parent::__construct();
        $this->loadComposer();
        $this->facturacionModel = $this->model('FacturacionModel');
    }

    /**
     * Factura térmica PDF (58mm / 80mm) — DomPDF
     * URL: /factura/termica/{saleId}
     */
    public function termica($saleId = null) {
        $saleId = (int) $saleId;

        if ($saleId <= 0) {
            http_response_code(400);
            echo 'ID de venta no válido.';
            exit;
        }

        $sale = $this->facturacionModel->getSaleForInvoice($saleId);

        if (!$sale) {
            http_response_code(404);
            echo 'Factura no encontrada o venta no cobrada.';
            exit;
        }

        $payment = $sale['payments'][0] ?? [];
        $method = $payment['payment_method'] ?? 'cash';
        $amountReceived = (float) ($payment['amount_received'] ?? $payment['amount'] ?? $sale['total']);
        $change = (float) ($payment['change_amount'] ?? 0);

        $data = [
            'sale'            => $sale,
            'payment'         => $payment,
            'payment_label'   => $this->facturacionModel->getPaymentMethodLabel($method),
            'amount_received' => $amountReceived,
            'change'          => $change
        ];

        ob_start();
        extract($data);
        require __DIR__ . '/../views/facturas/termica.php';
        $html = ob_get_clean();

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);

        $paperMm = (int) ($sale['config']['paper_width_mm'] ?? 80);
        $paperPt = $paperMm === 58 ? 164.41 : 226.77;
        $dompdf->setPaper([0, 0, $paperPt, 1200], 'portrait');
        $dompdf->render();

        $filename = 'factura-' . ($sale['invoice_number'] ?? $saleId) . '.pdf';
        $dompdf->stream($filename, ['Attachment' => false]);
        exit;
    }
}
