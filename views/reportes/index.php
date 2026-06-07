<?php require_once 'views/layout/header.php'; ?>

<div class="row mb-4">
    <div class="col-md-12">
        <h1 class="h3 mb-1"><i class="fas fa-chart-bar me-2 text-primary"></i>Reportes</h1>
        <p class="text-muted mb-0">Consulte y exporte reportes del restaurante en Excel o PDF.</p>
    </div>
</div>

<div class="row g-4">
    <?php
    $icons = [
        'ventas_dia' => ['icon' => 'calendar-day', 'color' => 'primary'],
        'ventas_mes' => ['icon' => 'calendar-alt', 'color' => 'success'],
        'productos'  => ['icon' => 'trophy', 'color' => 'warning'],
        'usuarios'   => ['icon' => 'users', 'color' => 'info'],
        'caja'       => ['icon' => 'cash-register', 'color' => 'dark'],
        'inventario' => ['icon' => 'boxes', 'color' => 'secondary']
    ];
    foreach ($reports as $key => $label):
        $meta = $icons[$key] ?? ['icon' => 'file', 'color' => 'primary'];
    ?>
    <div class="col-md-6 col-lg-4">
        <div class="card shadow-sm h-100 border-0">
            <div class="card-body d-flex flex-column">
                <div class="d-flex align-items-center mb-3">
                    <div class="rounded-circle bg-<?php echo $meta['color']; ?> bg-opacity-10 p-3 me-3">
                        <i class="fas fa-<?php echo $meta['icon']; ?> fa-lg text-<?php echo $meta['color']; ?>"></i>
                    </div>
                    <h5 class="card-title mb-0"><?php echo htmlspecialchars($label); ?></h5>
                </div>
                <p class="text-muted small flex-grow-1">
                    <?php
                    $desc = [
                        'ventas_dia' => 'Totales diarios de ventas cobradas.',
                        'ventas_mes' => 'Resumen mensual del año seleccionado.',
                        'productos'  => 'Ranking de productos por cantidad vendida.',
                        'usuarios'   => 'Desempeño de ventas por cajero/mesero.',
                        'caja'       => 'Aperturas, cierres, ingresos y egresos.',
                        'inventario' => 'Stock actual y alertas de mínimo.'
                    ];
                    echo $desc[$key] ?? '';
                    ?>
                </p>
                <a href="<?php echo URL; ?>reportes/ver/<?php echo $key; ?>" class="btn btn-<?php echo $meta['color']; ?> btn-sm">
                    <i class="fas fa-eye me-1"></i>Ver reporte
                </a>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php require_once 'views/layout/footer.php'; ?>
