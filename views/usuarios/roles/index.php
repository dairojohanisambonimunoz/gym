<?php require_once 'views/layout/header.php'; ?>
<link rel="stylesheet" href="<?php echo URL; ?>assets/css/usuarios.css">

<div class="row mb-4 align-items-center">
    <div class="col-lg-7">
        <h1 class="h3 mb-1"><i class="fas fa-user-tag me-2 text-primary"></i>Roles</h1>
        <p class="text-muted mb-0">Plantillas de permisos por rol. Los usuarios heredan estos valores al crearse.</p>
    </div>
    <div class="col-lg-5 text-lg-end mt-3 mt-lg-0">
        <a href="<?php echo URL; ?>usuarios" class="btn btn-outline-secondary me-1">
            <i class="fas fa-users me-1"></i>Usuarios
        </a>
        <a href="<?php echo URL; ?>roles/crear" class="btn btn-primary">
            <i class="fas fa-plus me-1"></i>Nuevo rol
        </a>
    </div>
</div>

<ul class="nav nav-tabs usuarios-tabs mb-4">
    <li class="nav-item"><a class="nav-link" href="<?php echo URL; ?>usuarios">Usuarios</a></li>
    <li class="nav-item"><a class="nav-link active" href="<?php echo URL; ?>roles">Roles</a></li>
</ul>

<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show"><?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show"><?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="row g-3">
    <?php foreach ($roles as $role): ?>
    <div class="col-md-6 col-xl-4">
        <div class="card shadow-sm h-100">
            <div class="card-body d-flex flex-column">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <h5 class="card-title mb-0"><?php echo htmlspecialchars($role['name']); ?></h5>
                    <?php if ((int) $role['is_system'] === 1): ?>
                        <span class="badge bg-dark">Sistema</span>
                    <?php else: ?>
                        <span class="badge bg-info text-dark">Personalizado</span>
                    <?php endif; ?>
                </div>
                <p class="text-muted small flex-grow-1"><?php echo htmlspecialchars($role['description'] ?? 'Sin descripción'); ?></p>
                <code class="small text-muted mb-3"><?php echo htmlspecialchars($role['slug']); ?></code>
                <div class="d-flex gap-2">
                    <a href="<?php echo URL; ?>roles/editar/<?php echo (int) $role['id']; ?>" class="btn btn-sm btn-outline-primary flex-grow-1">
                        <i class="fas fa-edit me-1"></i>Editar permisos
                    </a>
                    <?php if ((int) $role['is_system'] === 0): ?>
                    <form method="POST" action="<?php echo URL; ?>roles/eliminar/<?php echo (int) $role['id']; ?>"
                          onsubmit="return confirm('¿Eliminar este rol?');">
                        <?php echo csrf_input(); ?>
                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php require_once 'views/layout/footer.php'; ?>
