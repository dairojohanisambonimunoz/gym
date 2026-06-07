<?php
$action = $isEdit ? URL . 'roles/actualizar/' . (int) $role['id'] : URL . 'roles/guardar';
require_once 'views/layout/header.php';
?>
<link rel="stylesheet" href="<?php echo URL; ?>assets/css/usuarios.css">

<div class="row mb-4">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-2">
                <li class="breadcrumb-item"><a href="<?php echo URL; ?>roles">Roles</a></li>
                <li class="breadcrumb-item active"><?php echo $isEdit ? 'Editar' : 'Nuevo'; ?></li>
            </ol>
        </nav>
        <h1 class="h3"><?php echo htmlspecialchars($title); ?></h1>
    </div>
</div>

<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
<?php endif; ?>

<form method="POST" action="<?php echo $action; ?>">
    <?php echo csrf_input(); ?>
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Nombre del rol *</label>
                        <input type="text" name="name" class="form-control" required
                               value="<?php echo htmlspecialchars($role['name']); ?>"
                               <?php echo ((int) ($role['is_system'] ?? 0) === 1) ? 'readonly' : ''; ?>>
                    </div>
                    <?php if ((int) ($role['is_system'] ?? 0) === 0): ?>
                    <div class="mb-3">
                        <label class="form-label">Identificador (slug) *</label>
                        <input type="text" name="slug" class="form-control" required
                               value="<?php echo htmlspecialchars($role['slug']); ?>"
                               pattern="[a-z0-9\-]+" title="Solo minúsculas, números y guiones">
                    </div>
                    <?php else: ?>
                        <input type="hidden" name="slug" value="<?php echo htmlspecialchars($role['slug']); ?>">
                    <?php endif; ?>
                    <div class="mb-3">
                        <label class="form-label">Descripción</label>
                        <textarea name="description" class="form-control" rows="3"><?php echo htmlspecialchars($role['description'] ?? ''); ?></textarea>
                    </div>
                    <div class="form-check mb-3">
                        <input type="checkbox" name="status" value="1" class="form-check-input" id="roleStatus"
                            <?php echo !empty($role['status']) ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="roleStatus">Rol activo</label>
                    </div>
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-save me-1"></i>Guardar rol</button>
                    <a href="<?php echo URL; ?>roles" class="btn btn-outline-secondary w-100 mt-2">Cancelar</a>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-body">
                    <?php
                    $permissionSectionTitle = 'Permisos del rol (plantilla)';
                    $permissionSectionHint = 'Se aplican como valores iniciales al crear nuevos usuarios con este rol.';
                    require 'views/usuarios/_permisos.php';
                    ?>
                </div>
            </div>
        </div>
    </div>
</form>

<script src="<?php echo URL; ?>assets/js/usuarios.js"></script>
<?php require_once 'views/layout/footer.php'; ?>
