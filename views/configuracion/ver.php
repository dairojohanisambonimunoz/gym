<?php require_once 'views/layout/header.php'; ?>

<div class="row mb-4">
    <div class="col-md-8">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-2">
                <li class="breadcrumb-item"><a href="<?php echo URL; ?>configuracion">Configuración</a></li>
                <li class="breadcrumb-item active">Detalle</li>
            </ol>
        </nav>
        <h1 class="h3 mb-0"><?php echo htmlspecialchars($config['company_name']); ?></h1>
        <?php if (!empty($config['is_primary'])): ?>
            <span class="badge bg-success">Configuración principal</span>
        <?php endif; ?>
    </div>
    <div class="col-md-4 text-md-end mt-3 mt-md-0">
        <a href="<?php echo URL; ?>configuracion/editar/<?php echo (int) $config['id']; ?>" class="btn btn-primary btn-sm">
            <i class="fas fa-edit me-1"></i>Editar
        </a>
        <a href="<?php echo URL; ?>configuracion" class="btn btn-outline-secondary btn-sm">Volver</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card shadow-sm text-center">
            <div class="card-body">
                <?php if (!empty($config['logo'])): ?>
                    <img src="<?php echo URL . htmlspecialchars($config['logo']); ?>" alt="Logo"
                         class="img-fluid rounded border p-2 mb-3" style="max-height:150px;">
                <?php else: ?>
                    <div class="bg-light rounded p-5 mb-3 text-muted">
                        <i class="fas fa-store fa-4x"></i>
                    </div>
                <?php endif; ?>
                <h5 class="mb-1"><?php echo htmlspecialchars($config['company_name']); ?></h5>
                <?php if (!empty($config['tax_id'])): ?>
                    <p class="text-muted mb-0">NIT: <?php echo htmlspecialchars($config['tax_id']); ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white fw-bold">Información general</div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-3">Dirección</dt>
                    <dd class="col-sm-9"><?php echo nl2br(htmlspecialchars($config['address'] ?? '—')); ?></dd>
                    <dt class="col-sm-3">Teléfono</dt>
                    <dd class="col-sm-9"><?php echo htmlspecialchars($config['phone'] ?? '—'); ?></dd>
                    <dt class="col-sm-3">Correo</dt>
                    <dd class="col-sm-9"><?php echo htmlspecialchars($config['email'] ?? '—'); ?></dd>
                    <dt class="col-sm-3">Moneda</dt>
                    <dd class="col-sm-9"><?php echo htmlspecialchars($config['currency_symbol'] ?? '$'); ?></dd>
                </dl>
            </div>
        </div>
        <div class="row g-4">
            <div class="col-md-6">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-white fw-bold">Impuestos</div>
                    <div class="card-body">
                        <p class="mb-1"><strong>Estado:</strong>
                            <?php echo !empty($config['tax_enabled']) ? 'Activo' : 'Inactivo'; ?>
                        </p>
                        <p class="mb-0"><strong><?php echo htmlspecialchars($config['tax_name'] ?? 'IVA'); ?>:</strong>
                            <?php echo number_format((float) $config['tax_percentage'], 2); ?>%
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-white fw-bold">Impresora térmica</div>
                    <div class="card-body">
                        <p class="mb-1"><strong>Tipo:</strong>
                            <?php echo htmlspecialchars($printerTypes[$config['thermal_printer_type']] ?? '—'); ?>
                        </p>
                        <p class="mb-1"><strong>Nombre:</strong>
                            <?php echo htmlspecialchars($config['thermal_printer_name'] ?? '—'); ?>
                        </p>
                        <p class="mb-1"><strong>Dirección:</strong>
                            <?php echo htmlspecialchars($config['thermal_printer_address'] ?? '—'); ?>
                        </p>
                        <p class="mb-0"><strong>Papel:</strong> <?php echo (int) $config['paper_width_mm']; ?> mm</p>
                    </div>
                </div>
            </div>
        </div>
        <?php if (!empty($config['updated_at'])): ?>
            <p class="text-muted small mt-3 mb-0">
                Última actualización: <?php echo date('d/m/Y H:i', strtotime($config['updated_at'])); ?>
            </p>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'views/layout/footer.php'; ?>
