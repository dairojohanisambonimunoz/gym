<?php require_once 'views/layout/header.php'; ?>

<div class="row mb-4 align-items-center">
    <div class="col-md-8">
        <h1 class="h3 mb-1"><i class="fas fa-chair me-2 text-primary"></i>Gestión de Mesas</h1>
        <p class="text-muted mb-0">Seleccione una mesa para abrir o continuar su pedido.</p>
    </div>
    <div class="col-md-4 text-md-end mt-3 mt-md-0">
        <a href="<?php echo URL; ?>" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left me-1"></i>Volver al inicio
        </a>
    </div>
</div>

<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Leyenda de estados -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="mesa-legend mesa-legend--available">
            <span class="mesa-legend__dot"></span>
            <div>
                <strong>Libre</strong>
                <small class="d-block text-muted"><?php echo $stats['libre']; ?> mesa(s)</small>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="mesa-legend mesa-legend--occupied">
            <span class="mesa-legend__dot"></span>
            <div>
                <strong>Ocupada</strong>
                <small class="d-block text-muted"><?php echo $stats['ocupada']; ?> mesa(s)</small>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="mesa-legend mesa-legend--reserved">
            <span class="mesa-legend__dot"></span>
            <div>
                <strong>Reservada</strong>
                <small class="d-block text-muted"><?php echo $stats['reservada']; ?> mesa(s)</small>
            </div>
        </div>
    </div>
</div>

<!-- Filtro por ubicación -->
<?php if (!empty($locations)): ?>
<div class="mb-4">
    <div class="btn-group flex-wrap" role="group" aria-label="Filtrar por ubicación">
        <button type="button" class="btn btn-outline-primary active mesa-filter" data-location="all">
            Todas
        </button>
        <?php foreach ($locations as $location): ?>
            <button type="button" class="btn btn-outline-primary mesa-filter" data-location="<?php echo htmlspecialchars($location); ?>">
                <?php echo htmlspecialchars($location); ?>
            </button>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- Tarjetas de mesas -->
<div class="row g-4" id="mesasGrid">
    <?php if (!empty($mesas)): ?>
        <?php foreach ($mesas as $mesa): ?>
            <?php
                $statusClass = 'mesa-card--' . htmlspecialchars($mesa['display_status']);
                $hasOrder = !empty($mesa['sale_id']);
            ?>
            <div class="col-6 col-md-4 col-lg-3 mesa-item" data-location="<?php echo htmlspecialchars($mesa['location']); ?>">
                <div class="card mesa-card <?php echo $statusClass; ?> shadow-sm h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="mesa-card__status badge rounded-pill">
                                <?php echo htmlspecialchars($mesa['status_label']); ?>
                            </span>

                            <?php if (!$hasOrder): ?>
                            <div class="dropdown">
                                <button class="btn btn-sm btn-light border-0" type="button" data-bs-toggle="dropdown" aria-label="Opciones de mesa">
                                    <i class="fas fa-ellipsis-v"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                                    <?php if ($mesa['display_status'] !== 'reserved'): ?>
                                    <li>
                                        <form method="POST" action="<?php echo URL; ?>mesas/cambiarEstado">
                                            <?php echo csrf_input(); ?>
                                            <input type="hidden" name="table_id" value="<?php echo (int) $mesa['id']; ?>">
                                            <input type="hidden" name="status" value="reserved">
                                            <button type="submit" class="dropdown-item">
                                                <i class="fas fa-bookmark me-2 text-warning"></i>Marcar reservada
                                            </button>
                                        </form>
                                    </li>
                                    <?php endif; ?>
                                    <?php if ($mesa['display_status'] === 'available'): ?>
                                    <li>
                                        <form method="POST" action="<?php echo URL; ?>mesas/cambiarEstado">
                                            <?php echo csrf_input(); ?>
                                            <input type="hidden" name="table_id" value="<?php echo (int) $mesa['id']; ?>">
                                            <input type="hidden" name="status" value="available">
                                            <button type="submit" class="dropdown-item">
                                                <i class="fas fa-check me-2 text-success"></i>Marcar libre
                                            </button>
                                        </form>
                                    </li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                            <?php endif; ?>
                        </div>

                        <a href="<?php echo URL; ?>mesas/pedido/<?php echo (int) $mesa['id']; ?>" class="mesa-card__link text-decoration-none flex-grow-1">
                            <div class="text-center py-3">
                                <div class="mesa-card__icon mb-3">
                                    <i class="fas fa-utensils"></i>
                                </div>
                                <h5 class="mesa-card__title mb-1"><?php echo htmlspecialchars($mesa['number']); ?></h5>
                                <p class="mesa-card__meta mb-2">
                                    <i class="fas fa-map-marker-alt me-1"></i><?php echo htmlspecialchars($mesa['location']); ?>
                                </p>
                                <p class="mesa-card__capacity mb-0">
                                    <i class="fas fa-users me-1"></i><?php echo (int) $mesa['capacity']; ?> personas
                                </p>
                            </div>
                        </a>

                        <?php if ($hasOrder): ?>
                        <div class="mesa-card__order-info mt-auto pt-2 border-top">
                            <small class="text-muted d-block">
                                <i class="fas fa-receipt me-1"></i>
                                Pedido #<?php echo (int) $mesa['sale_id']; ?>
                            </small>
                            <small class="fw-semibold">
                                <?php echo (int) $mesa['items_count']; ?> ítem(s) ·
                                <?php echo format_money($mesa['order_total']); ?>
                            </small>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="col-12">
            <div class="alert alert-info mb-0">
                <i class="fas fa-info-circle me-2"></i>No hay mesas registradas. Importe la base de datos desde <code>database.sql</code>.
            </div>
        </div>
    <?php endif; ?>
</div>

<script src="<?php echo URL; ?>assets/js/mesas.js"></script>

<?php require_once 'views/layout/footer.php'; ?>
