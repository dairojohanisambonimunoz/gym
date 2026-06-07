<?php
require_once 'views/layout/header.php';

function report_format_value($value, $format, $currency) {
    switch ($format) {
        case 'money':
            return format_money($value, $currency);
        case 'int':
            return (int) $value;
        case 'date':
            return $value ? date('d/m/Y', strtotime($value)) : '-';
        case 'datetime':
            return $value ? date('d/m/Y H:i', strtotime($value)) : '-';
        default:
            return htmlspecialchars($value ?? '-');
    }
}

$exportQuery = [];
foreach ($filters as $k => $v) {
    if ($v !== '' && $v !== null) {
        $exportQuery[$k] = $v;
    }
}
$exportQueryString = http_build_query($exportQuery);
$exportExcelUrl = URL . 'reportes/exportar/' . $tipo . '/excel' . ($exportQueryString ? '?' . $exportQueryString : '');
$exportPdfUrl = URL . 'reportes/exportar/' . $tipo . '/pdf' . ($exportQueryString ? '?' . $exportQueryString : '');
?>

<div class="row mb-4 align-items-center">
    <div class="col-md-7">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-2">
                <li class="breadcrumb-item"><a href="<?php echo URL; ?>reportes">Reportes</a></li>
                <li class="breadcrumb-item active"><?php echo htmlspecialchars($tipoLabel); ?></li>
            </ol>
        </nav>
        <h1 class="h3 mb-0"><?php echo htmlspecialchars($tipoLabel); ?></h1>
        <?php if ($periodText): ?>
            <p class="text-muted mb-0"><i class="fas fa-calendar me-1"></i><?php echo htmlspecialchars($periodText); ?></p>
        <?php endif; ?>
    </div>
    <div class="col-md-5 text-md-end mt-3 mt-md-0">
        <div class="btn-group">
            <a href="<?php echo $exportExcelUrl; ?>" class="btn btn-success btn-sm">
                <i class="fas fa-file-excel me-1"></i>Excel
            </a>
            <a href="<?php echo $exportPdfUrl; ?>" class="btn btn-danger btn-sm">
                <i class="fas fa-file-pdf me-1"></i>PDF
            </a>
        </div>
        <a href="<?php echo URL; ?>reportes" class="btn btn-outline-secondary btn-sm ms-1">Volver</a>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white">
        <h6 class="m-0 fw-bold"><i class="fas fa-filter me-2"></i>Filtros</h6>
    </div>
    <div class="card-body">
        <form method="GET" action="<?php echo URL; ?>reportes/ver/<?php echo $tipo; ?>" class="row g-3 align-items-end">
            <?php if ($tipo === 'ventas_mes'): ?>
                <div class="col-md-3">
                    <label class="form-label">Año</label>
                    <input type="number" name="year" class="form-control" min="2020" max="2099"
                           value="<?php echo (int) $filters['year']; ?>">
                </div>
            <?php elseif ($tipo === 'inventario'): ?>
                <div class="col-md-4">
                    <label class="form-label">Buscar</label>
                    <input type="search" name="q" class="form-control" placeholder="Producto o SKU"
                           value="<?php echo htmlspecialchars($filters['q']); ?>">
                </div>
                <div class="col-md-3">
                    <div class="form-check mt-4">
                        <input type="checkbox" name="solo_bajo" value="1" class="form-check-input" id="solo_bajo"
                            <?php echo !empty($filters['solo_bajo']) ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="solo_bajo">Solo stock bajo</label>
                    </div>
                </div>
            <?php else: ?>
                <div class="col-md-3">
                    <label class="form-label">Desde</label>
                    <input type="date" name="date_from" class="form-control"
                           value="<?php echo htmlspecialchars($filters['date_from']); ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Hasta</label>
                    <input type="date" name="date_to" class="form-control"
                           value="<?php echo htmlspecialchars($filters['date_to']); ?>">
                </div>
                <?php if ($tipo === 'usuarios'): ?>
                <div class="col-md-3">
                    <label class="form-label">Usuario</label>
                    <select name="user_id" class="form-select">
                        <option value="">Todos</option>
                        <?php foreach ($users as $user): ?>
                            <option value="<?php echo (int) $user['id']; ?>"
                                <?php echo ((int) ($filters['user_id'] ?? 0) === (int) $user['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($user['full_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <?php if ($tipo === 'productos'): ?>
                <div class="col-md-2">
                    <label class="form-label">Top</label>
                    <input type="number" name="limit" class="form-control" min="5" max="200"
                           value="<?php echo (int) $filters['limit']; ?>">
                </div>
                <?php endif; ?>
            <?php endif; ?>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-search me-1"></i>Generar
                </button>
            </div>
        </form>
    </div>
</div>

<?php if (!empty($summary)): ?>
<div class="row g-3 mb-4">
    <?php
    $currency = $config['currency_symbol'] ?? '$';
    $summaryCards = [];
    if (isset($summary['total'])) {
        $summaryCards = [
            ['label' => 'Ventas', 'value' => $summary['total_ventas'] ?? $summary['total_registros'], 'money' => false],
            ['label' => 'Subtotal', 'value' => $summary['subtotal'] ?? 0, 'money' => true],
            ['label' => 'Impuesto', 'value' => $summary['impuesto'] ?? 0, 'money' => true],
            ['label' => 'Total', 'value' => $summary['total'], 'money' => true]
        ];
    } elseif (isset($summary['total_monto'])) {
        $summaryCards = [
            ['label' => 'Productos', 'value' => $summary['total_registros'], 'money' => false],
            ['label' => 'Unidades', 'value' => $summary['total_cantidad'], 'money' => false],
            ['label' => 'Monto', 'value' => $summary['total_monto'], 'money' => true]
        ];
    } elseif (isset($summary['total_movimientos'])) {
        $summaryCards = [
            ['label' => 'Movimientos', 'value' => $summary['total_movimientos'], 'money' => false],
            ['label' => 'Ingresos', 'value' => $summary['total_ingresos'], 'money' => true],
            ['label' => 'Egresos', 'value' => $summary['total_egresos'], 'money' => true]
        ];
    } elseif (isset($summary['total_productos'])) {
        $summaryCards = [
            ['label' => 'Productos', 'value' => $summary['total_productos'], 'money' => false],
            ['label' => 'Stock bajo', 'value' => $summary['stock_bajo'], 'money' => false],
            ['label' => 'Unidades', 'value' => $summary['unidades_totales'], 'money' => false]
        ];
    }
    foreach ($summaryCards as $card):
    ?>
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center">
                <small class="text-muted text-uppercase"><?php echo $card['label']; ?></small>
                <h4 class="mb-0 mt-1 text-primary">
                    <?php echo $card['money'] ? format_money($card['value'], $currency) : (int) $card['value']; ?>
                </h4>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-striped mb-0 align-middle">
                <thead class="table-dark">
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
                                    <td>
                                        <?php
                                        $val = $row[$col['key']] ?? '';
                                        if (in_array($col['format'], ['money', 'int', 'date', 'datetime'], true)) {
                                            echo report_format_value($val, $col['format'], $currency);
                                        } else {
                                            echo htmlspecialchars($val);
                                        }
                                        if ($col['key'] === 'estado' && $val === 'Bajo') {
                                            echo ' <span class="badge bg-warning text-dark">!</span>';
                                        }
                                        ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="<?php echo count($columns); ?>" class="text-center text-muted py-5">
                                No hay datos para los filtros seleccionados.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once 'views/layout/footer.php'; ?>
