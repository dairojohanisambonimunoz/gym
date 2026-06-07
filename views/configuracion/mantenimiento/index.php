<?php require_once 'views/layout/header.php'; ?>

<div class="row mb-4 align-items-center">
    <div class="col-md-8">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-2">
                <li class="breadcrumb-item"><a href="<?php echo URL; ?>configuracion">Configuración</a></li>
                <li class="breadcrumb-item active">Mantenimiento</li>
            </ol>
        </nav>
        <h1 class="h3 mb-1"><i class="fas fa-database me-2 text-primary"></i>Mantenimiento de Base de Datos</h1>
        <p class="text-muted mb-0">Gestione copias de seguridad y estado de la base de datos.</p>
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

<div class="row g-4">
    <!-- Acciones Principales -->
    <div class="col-md-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white fw-bold">
                <i class="fas fa-tools me-2"></i>Acciones Críticas
            </div>
            <div class="card-body">
                <div class="d-grid gap-3">
                    <a href="<?php echo URL; ?>mantenimiento/backup" class="btn btn-outline-primary btn-lg">
                        <i class="fas fa-download me-2"></i>Crear Backup
                    </a>
                    
                    <hr>
                    
                    <form method="POST" action="<?php echo URL; ?>mantenimiento/reset" 
                          onsubmit="return confirm('¡ADVERTENCIA CRÍTICA!\n\nEsta acción borrará TODOS los datos actuales y restaurará la base de datos a su estado inicial de fábrica.\n\n¿Está seguro de que desea continuar?');">
                        <?php echo csrf_input(); ?>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-outline-danger">
                                <i class="fas fa-sync-alt me-2"></i>Reinicializar DB
                            </button>
                        </div>
                        <small class="text-muted d-block mt-2 text-center">
                            Borra ventas, productos y configuraciones actuales.
                        </small>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Lista de Backups -->
    <div class="col-md-8">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center">
                <span><i class="fas fa-history me-2"></i>Historial de Respaldos</span>
                <span class="badge bg-secondary"><?php echo count($backups); ?> archivos</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Archivo</th>
                                <th>Fecha</th>
                                <th>Tamaño</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($backups)): ?>
                                <?php foreach ($backups as $b): ?>
                                    <tr>
                                        <td><code class="text-primary"><?php echo htmlspecialchars($b['name']); ?></code></td>
                                        <td><small><?php echo $b['date']; ?></small></td>
                                        <td><small><?php echo $b['size']; ?></small></td>
                                        <td class="text-end">
                                            <a href="<?php echo URL; ?>mantenimiento/descargar/<?php echo $b['name']; ?>" 
                                               class="btn btn-sm btn-outline-secondary" title="Descargar">
                                                <i class="fas fa-download"></i>
                                            </a>
                                            <form method="POST" action="<?php echo URL; ?>mantenimiento/restore/<?php echo $b['name']; ?>" 
                                                  class="d-inline" onsubmit="return confirm('¿Restaurar este respaldo? Se perderán los datos actuales no guardados.');">
                                                <?php echo csrf_input(); ?>
                                                <button type="submit" class="btn btn-sm btn-outline-success" title="Restaurar">
                                                    <i class="fas fa-upload"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-5">
                                        No hay respaldos generados todavía.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'views/layout/footer.php'; ?>
