<?php require_once 'views/layout/header.php'; ?>

<?php if (!empty($quickModules)): ?>
<div class="row g-3 mb-4">
    <?php foreach ($quickModules as $mod): ?>
    <div class="col-6 col-md-4 col-xl-2">
        <a href="<?php echo URL . $mod['url']; ?>" class="text-decoration-none">
            <div class="card border-0 shadow-sm h-100 text-center module-card">
                <div class="card-body py-3">
                    <i class="fas fa-<?php echo $mod['icon']; ?> fa-2x text-<?php echo $mod['color']; ?> mb-2"></i>
                    <div class="fw-semibold text-dark small"><?php echo htmlspecialchars($mod['label']); ?></div>
                </div>
            </div>
        </a>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="row mb-4">
    <div class="col-md-12">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h1 class="h3 mb-0 text-gray-800">Panel de Control</h1>
            <div class="badge <?php echo ($cashStatus === 'Abierta') ? 'bg-success' : 'bg-danger'; ?> p-2 px-3">
                <i class="fas fa-cash-register me-2"></i>Caja: <?php echo $cashStatus; ?>
            </div>
        </div>
    </div>
</div>

<!-- Tarjetas de Estadísticas -->
<div class="row g-4 mb-4">
    <!-- Ventas del Día -->
    <div class="col-xl-3 col-md-6">
        <div class="card border-start border-primary border-4 shadow-sm h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Ventas del Día</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo format_money($dailySales); ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-calendar-day fa-2x text-gray-300 text-opacity-25"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Ventas del Mes -->
    <div class="col-xl-3 col-md-6">
        <div class="card border-start border-success border-4 shadow-sm h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Ventas del Mes</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo format_money($monthlySales); ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-dollar-sign fa-2x text-gray-300 text-opacity-25"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Mesas Ocupadas -->
    <div class="col-xl-3 col-md-6">
        <div class="card border-start border-warning border-4 shadow-sm h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Mesas Ocupadas</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $occupiedTables; ?> / <?php echo ($occupiedTables + $availableTables); ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-chair fa-2x text-gray-300 text-opacity-25"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Mesas Libres -->
    <div class="col-xl-3 col-md-6">
        <div class="card border-start border-info border-4 shadow-sm h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Mesas Libres</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $availableTables; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-check-circle fa-2x text-gray-300 text-opacity-25"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($lowStockCount)): ?>
<div class="row mb-4">
    <div class="col-12">
        <div class="alert alert-warning border-0 shadow-sm mb-0">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <strong><i class="fas fa-exclamation-triangle me-2"></i>Stock bajo (<?php echo (int) $lowStockCount; ?> productos)</strong>
                <a href="<?php echo URL; ?>inventario" class="btn btn-sm btn-warning">Ver inventario</a>
            </div>
            <div class="row g-2">
                <?php foreach ($lowStockProducts as $item): ?>
                    <div class="col-md-6 col-lg-3">
                        <div class="bg-white bg-opacity-50 rounded p-2 small">
                            <span class="fw-semibold"><?php echo htmlspecialchars($item['name']); ?></span><br>
                            Stock: <span class="text-danger fw-bold"><?php echo (int) $item['stock_qty']; ?></span>
                            / mín. <?php echo (int) $item['min_stock']; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="row g-4">
    <!-- Gráfico de Ventas -->
    <div class="col-lg-8">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-chart-area me-2"></i>Ventas Últimos 7 Días</h6>
            </div>
            <div class="card-body">
                <canvas id="salesChart" height="300"></canvas>
            </div>
        </div>
    </div>

    <!-- Productos más vendidos -->
    <div class="col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-star me-2"></i>Top 5 Productos</h6>
            </div>
            <div class="card-body">
                <?php if (!empty($topProducts)): ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($topProducts as $product): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center border-0 px-0">
                                <div class="d-flex align-items-center">
                                    <div class="bg-light p-2 rounded me-3">
                                        <i class="fas fa-hamburger text-primary"></i>
                                    </div>
                                    <span class="fw-bold text-dark"><?php echo $product['name']; ?></span>
                                </div>
                                <span class="badge bg-primary rounded-pill"><?php echo $product['total_sold']; ?> vendidos</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="text-center text-muted py-4">No hay ventas registradas aún.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Carga de Chart.js desde CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('salesChart').getContext('2d');
    
    // Preparar datos desde PHP
    const labels = <?php echo json_encode(array_column($salesChart, 'date')); ?>;
    const totals = <?php echo json_encode(array_column($salesChart, 'total')); ?>;

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Ventas ($)',
                data: totals,
                backgroundColor: 'rgba(13, 110, 253, 0.1)',
                borderColor: '#0d6efd',
                borderWidth: 3,
                tension: 0.4,
                fill: true,
                pointBackgroundColor: '#0d6efd',
                pointRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        drawBorder: false,
                        color: 'rgba(0, 0, 0, 0.05)'
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
});
</script>

<?php require_once 'views/layout/footer.php'; ?>
