<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #333; }
        h1 { font-size: 16px; margin: 0 0 4px; color: #0d6efd; }
        .meta { font-size: 9px; color: #666; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th { background: #0d6efd; color: #fff; padding: 6px 4px; text-align: left; font-size: 9px; }
        td { padding: 5px 4px; border-bottom: 1px solid #ddd; font-size: 9px; }
        tr:nth-child(even) { background: #f8f9fa; }
        .summary { margin-top: 16px; padding: 8px; background: #f0f4ff; border: 1px solid #cce; }
        .summary strong { display: block; margin-bottom: 4px; }
    </style>
</head>
<body>
    <h1><?php echo htmlspecialchars($title); ?></h1>
    <div class="meta">
        <?php echo htmlspecialchars($meta['company'] ?? APP_NAME); ?><br>
        <?php if (!empty($meta['period'])): ?>Período: <?php echo htmlspecialchars($meta['period']); ?><br><?php endif; ?>
        Generado: <?php echo date('d/m/Y H:i'); ?>
    </div>

    <table>
        <thead>
            <tr>
                <?php foreach ($columns as $col): ?>
                    <th><?php echo htmlspecialchars($col['label']); ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($rows)): ?>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <?php foreach ($columns as $col): ?>
                            <td><?php echo htmlspecialchars($exporter->formatDisplayValue($row[$col['key']] ?? '', $col['format'] ?? 'text')); ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="<?php echo count($columns); ?>">Sin datos</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <?php if (!empty($summary)): ?>
        <div class="summary">
            <strong>Resumen</strong>
            <?php
            $labels = [
                'total_registros' => 'Registros', 'total_ventas' => 'Ventas',
                'subtotal' => 'Subtotal', 'impuesto' => 'Impuesto', 'total' => 'Total',
                'total_cantidad' => 'Cantidad', 'total_monto' => 'Monto',
                'total_movimientos' => 'Movimientos', 'total_ingresos' => 'Ingresos',
                'total_egresos' => 'Egresos', 'total_productos' => 'Productos',
                'stock_bajo' => 'Stock bajo', 'unidades_totales' => 'Unidades'
            ];
            foreach ($summary as $key => $val):
                $lbl = $labels[$key] ?? $key;
                $display = is_float($val) && strpos($key, 'total') !== false && !in_array($key, ['total_ventas', 'total_registros', 'total_movimientos', 'total_productos', 'total_cantidad', 'stock_bajo', 'unidades_totales'], true)
                    ? format_money($val, $currency) : $val;
            ?>
                <?php echo htmlspecialchars($lbl); ?>: <?php echo htmlspecialchars($display); ?><br>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</body>
</html>
