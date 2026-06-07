<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <style>

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {

            font-family: DejaVu Sans, sans-serif;

            font-size: 9px;

            color: #000;

            width: 72mm;

            line-height: 1.35;

        }

        .center { text-align: center; }

        .bold { font-weight: bold; }

        .divider {

            border-top: 1px dashed #000;

            margin: 6px 0;

        }

        .company-name {

            font-size: 11px;

            font-weight: bold;

            text-transform: uppercase;

        }

        .meta { font-size: 8px; color: #333; }

        table.items {

            width: 100%;

            border-collapse: collapse;

            margin: 4px 0;

        }

        table.items th {

            font-size: 8px;

            text-align: left;

            border-bottom: 1px solid #000;

            padding: 2px 0;

        }

        table.items td {

            font-size: 8px;

            padding: 3px 0;

            vertical-align: top;

        }

        table.items .qty { width: 12%; text-align: center; }

        table.items .price { width: 22%; text-align: right; }

        table.items .total { width: 22%; text-align: right; }

        .totals { width: 100%; font-size: 9px; }

        .totals td { padding: 2px 0; }

        .totals .label { text-align: left; }

        .totals .value { text-align: right; font-weight: bold; }

        .total-row td {

            font-size: 11px;

            font-weight: bold;

            padding-top: 4px;

            border-top: 1px solid #000;

        }

        .payment-box {

            margin-top: 6px;

            font-size: 8px;

        }

        .footer {

            margin-top: 10px;

            font-size: 7px;

            text-align: center;

        }

    </style>

</head>

<body>

<?php

$config = $sale['config'] ?? [];

$currency = $config['currency_symbol'] ?? '$';

$fmt = function ($n) use ($currency) {

    return format_money($n, $currency);

};

?>



<div class="center">
    <?php
    if (!empty($config['logo'])) {
        $logoFile = dirname(__DIR__, 2) . '/' . ltrim($config['logo'], '/');
        if (is_file($logoFile)) {
            $logoMime = mime_content_type($logoFile) ?: 'image/png';
            $logoB64 = base64_encode(file_get_contents($logoFile));
            echo '<img src="data:' . $logoMime . ';base64,' . $logoB64 . '" style="max-width:50mm;max-height:25mm;margin-bottom:4px;">';
        }
    }
    ?>
    <div class="company-name"><?php echo htmlspecialchars($config['company_name'] ?? APP_NAME); ?></div>

    <?php if (!empty($config['tax_id'])): ?>

        <div class="meta">NIT: <?php echo htmlspecialchars($config['tax_id']); ?></div>

    <?php endif; ?>

    <?php if (!empty($config['address'])): ?>

        <div class="meta"><?php echo htmlspecialchars($config['address']); ?></div>

    <?php endif; ?>

    <?php if (!empty($config['phone'])): ?>

        <div class="meta">Tel: <?php echo htmlspecialchars($config['phone']); ?></div>

    <?php endif; ?>

</div>



<div class="divider"></div>



<div class="center bold">FACTURA DE VENTA</div>

<div class="meta center" style="margin-top: 4px;">

    No. <?php echo htmlspecialchars($sale['invoice_number'] ?? ''); ?><br>

    Fecha: <?php echo date('d/m/Y H:i', strtotime($sale['updated_at'] ?? $sale['created_at'])); ?>

</div>



<?php if (!empty($sale['table_number'])): ?>

    <div class="meta center" style="margin-top: 2px;">Mesa: <?php echo htmlspecialchars($sale['table_number']); ?></div>

<?php endif; ?>



<div class="meta" style="margin-top: 4px;">Cajero: <?php echo htmlspecialchars($sale['cashier_name'] ?? ''); ?></div>



<div class="divider"></div>



<table class="items">

    <thead>

        <tr>

            <th>Producto</th>

            <th class="qty">Cant</th>

            <th class="price">P.U.</th>

            <th class="total">Total</th>

        </tr>

    </thead>

    <tbody>

        <?php foreach ($sale['details'] as $detail): ?>

        <tr>

            <td><?php echo htmlspecialchars($detail['product_name']); ?></td>

            <td class="qty"><?php echo (int) $detail['quantity']; ?></td>

            <td class="price"><?php echo $fmt($detail['price']); ?></td>

            <td class="total"><?php echo $fmt($detail['total']); ?></td>

        </tr>

        <?php endforeach; ?>

    </tbody>

</table>



<div class="divider"></div>



<table class="totals">

    <tr>

        <td class="label">Subtotal</td>

        <td class="value"><?php echo $fmt($sale['subtotal']); ?></td>

    </tr>

    <tr>

        <td class="label"><?php echo htmlspecialchars($config['tax_name'] ?? 'Impuesto'); ?></td>

        <td class="value"><?php echo $fmt($sale['tax']); ?></td>

    </tr>

    <tr class="total-row">

        <td class="label">TOTAL</td>

        <td class="value"><?php echo $fmt($sale['total']); ?></td>

    </tr>

</table>



<div class="divider"></div>



<div class="payment-box">

    <div><span class="bold">Pago:</span> <?php echo htmlspecialchars($payment_label); ?></div>

    <?php if (!empty($payment['transaction_reference'])): ?>

        <div>Ref: <?php echo htmlspecialchars($payment['transaction_reference']); ?></div>

    <?php endif; ?>

    <?php if (($payment['payment_method'] ?? '') === 'cash'): ?>

        <div>Recibido: <?php echo $fmt($amount_received); ?></div>

        <div>Cambio: <?php echo $fmt($change); ?></div>

    <?php endif; ?>

</div>



<?php if (!empty($sale['notes'])): ?>

    <div class="divider"></div>

    <div class="meta">Notas: <?php echo htmlspecialchars($sale['notes']); ?></div>

<?php endif; ?>



<div class="footer">

    <div class="divider"></div>

    Gracias por su compra<br>

    <?php echo htmlspecialchars(APP_NAME); ?>

</div>

</body>

</html>

