<?php require_once 'views/layout/header.php'; ?>

<div class="row mb-4 align-items-center">
    <div class="col-md-8">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-2">
                <li class="breadcrumb-item"><a href="<?php echo URL; ?>configuracion">Configuración</a></li>
                <li class="breadcrumb-item active">Mesas</li>
            </ol>
        </nav>
        <h1 class="h3 mb-1"><i class="fas fa-chair me-2 text-primary"></i>Gestión de Mesas</h1>
        <p class="text-muted mb-0">Administre las mesas disponibles en el restaurante.</p>
    </div>
    <div class="col-md-4 text-md-end mt-3 mt-md-0">
        <a href="<?php echo URL; ?>mesasAdmin/crear" class="btn btn-primary">
            <i class="fas fa-plus me-1"></i>Nueva Mesa
        </a>
    </div>
</div>

<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Número</th>
                        <th>Capacidad</th>
                        <th>Ubicación</th>
                        <th>Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($mesas)): ?>
                        <?php foreach ($mesas as $mesa): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($mesa['number']); ?></strong></td>
                                <td><?php echo (int) $mesa['capacity']; ?> personas</td>
                                <td><?php echo htmlspecialchars($mesa['location'] ?? '-'); ?></td>
                                <td>
                                    <?php if ($mesa['status'] === 'available'): ?>
                                        <span class="badge bg-success">Libre</span>
                                    <?php elseif ($mesa['status'] === 'occupied'): ?>
                                        <span class="badge bg-danger">Ocupada</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Reservada</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <a href="<?php echo URL; ?>mesasAdmin/editar/<?php echo (int) $mesa['id']; ?>"
                                       class="btn btn-sm btn-outline-primary" title="Editar">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form method="POST" action="<?php echo URL; ?>mesasAdmin/eliminar/<?php echo (int) $mesa['id']; ?>"
                                          class="d-inline" onsubmit="return confirm('¿Eliminar esta mesa?');">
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
                            <td colspan="5" class="text-center text-muted py-4">No hay mesas registradas.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once 'views/layout/footer.php'; ?>
