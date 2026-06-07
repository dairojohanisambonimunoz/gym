<?php require_once 'views/layout/header.php'; ?>

<div class="row mb-4 align-items-center">
    <div class="col-md-8">
        <h1 class="h3 mb-1"><i class="fas fa-cog me-2 text-primary"></i>Configuración del negocio</h1>
        <p class="text-muted mb-0">Datos del restaurante, impuestos e impresora térmica.</p>
    </div>
    <div class="col-md-4 text-md-end mt-3 mt-md-0">
        <a href="<?php echo URL; ?>configuracion/crear" class="btn btn-primary">
            <i class="fas fa-plus me-1"></i>Nueva configuración
        </a>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-12">
        <div class="card shadow-sm border-0 bg-light">
            <div class="card-body d-flex gap-3 flex-wrap">
                <a href="<?php echo URL; ?>mesasAdmin" class="btn btn-outline-primary shadow-sm">
                    <i class="fas fa-chair me-2"></i>Gestionar Mesas
                </a>
                <a href="<?php echo URL; ?>categorias" class="btn btn-outline-primary shadow-sm">
                    <i class="fas fa-tags me-2"></i>Gestionar Categorías
                </a>
                <a href="<?php echo URL; ?>usuarios" class="btn btn-outline-secondary shadow-sm">
                    <i class="fas fa-users-cog me-2"></i>Usuarios y Roles
                </a>
                <a href="<?php echo URL; ?>mantenimiento" class="btn btn-outline-danger shadow-sm">
                    <i class="fas fa-database me-2"></i>Mantenimiento DB
                </a>
            </div>
        </div>
    </div>
</div>

<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Negocio</th>
                        <th>NIT</th>
                        <th>Teléfono</th>
                        <th>Impuesto</th>
                        <th>Impresora</th>
                        <th class="text-center">Principal</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($configs)): ?>
                        <?php foreach ($configs as $cfg): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <?php if (!empty($cfg['logo'])): ?>
                                            <img src="<?php echo URL . htmlspecialchars($cfg['logo']); ?>"
                                                 alt="Logo" class="rounded" style="width:36px;height:36px;object-fit:contain;">
                                        <?php else: ?>
                                            <span class="bg-light rounded d-inline-flex align-items-center justify-content-center"
                                                  style="width:36px;height:36px;">
                                                <i class="fas fa-store text-muted"></i>
                                            </span>
                                        <?php endif; ?>
                                        <strong><?php echo htmlspecialchars($cfg['company_name']); ?></strong>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($cfg['tax_id'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($cfg['phone'] ?? '-'); ?></td>
                                <td>
                                    <?php if (!empty($cfg['tax_enabled'])): ?>
                                        <?php echo htmlspecialchars($cfg['tax_name'] ?? 'IVA'); ?>
                                        <?php echo number_format((float) $cfg['tax_percentage'], 2); ?>%
                                    <?php else: ?>
                                        <span class="text-muted">Desactivado</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $types = ConfiguracionModel::PRINTER_TYPES;
                                    echo htmlspecialchars($types[$cfg['thermal_printer_type']] ?? '—');
                                    if (!empty($cfg['thermal_printer_name'])) {
                                        echo '<br><small class="text-muted">' . htmlspecialchars($cfg['thermal_printer_name']) . '</small>';
                                    }
                                    ?>
                                </td>
                                <td class="text-center">
                                    <?php if (!empty($cfg['is_primary'])): ?>
                                        <span class="badge bg-success">Sí</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">No</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="<?php echo URL; ?>configuracion/ver/<?php echo (int) $cfg['id']; ?>"
                                       class="btn btn-sm btn-outline-secondary" title="Ver">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="<?php echo URL; ?>configuracion/editar/<?php echo (int) $cfg['id']; ?>"
                                       class="btn btn-sm btn-outline-primary" title="Editar">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form method="POST" action="<?php echo URL; ?>configuracion/eliminar/<?php echo (int) $cfg['id']; ?>"
                                          class="d-inline" onsubmit="return confirm('¿Eliminar esta configuración?');">
                                        <?php echo csrf_input(); ?>
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Eliminar">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                No hay configuraciones. <a href="<?php echo URL; ?>configuracion/crear">Crear la primera</a>.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once 'views/layout/footer.php'; ?>
