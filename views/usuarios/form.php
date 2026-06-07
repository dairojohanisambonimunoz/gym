<?php
$action = $isEdit ? URL . 'usuarios/actualizar/' . (int) $user['id'] : URL . 'usuarios/guardar';
require_once 'views/layout/header.php';
?>
<link rel="stylesheet" href="<?php echo URL; ?>assets/css/usuarios.css">

<div class="row mb-4">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-2">
                <li class="breadcrumb-item"><a href="<?php echo URL; ?>usuarios">Usuarios</a></li>
                <li class="breadcrumb-item active"><?php echo $isEdit ? 'Editar' : 'Nuevo'; ?></li>
            </ol>
        </nav>
        <h1 class="h3"><?php echo htmlspecialchars($title); ?></h1>
    </div>
</div>

<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show"><?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<form method="POST" action="<?php echo $action; ?>" id="userForm">
    <?php echo csrf_input(); ?>
    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card shadow-sm">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0"><i class="fas fa-user me-2 text-primary"></i>Datos del usuario</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Nombre completo *</label>
                        <input type="text" name="full_name" class="form-control" required
                               value="<?php echo htmlspecialchars($user['full_name']); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Documento</label>
                        <input type="text" name="document" class="form-control" maxlength="30"
                               value="<?php echo htmlspecialchars($user['document'] ?? ''); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Usuario (login) *</label>
                        <input type="text" name="username" class="form-control" required autocomplete="off"
                               value="<?php echo htmlspecialchars($user['username']); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Contraseña <?php echo $isEdit ? '(vacío = sin cambio)' : '*'; ?></label>
                        <input type="password" name="password" class="form-control" autocomplete="new-password"
                               <?php echo $isEdit ? '' : 'required minlength="6"'; ?>>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Rol *</label>
                        <select name="role_id" id="roleSelect" class="form-select" required>
                            <option value="">Seleccione...</option>
                            <?php foreach ($roles as $role): ?>
                                <option value="<?php echo (int) $role['id']; ?>"
                                    data-slug="<?php echo htmlspecialchars($role['slug'] ?? ''); ?>"
                                    <?php echo ((int) ($user['role_id'] ?? 0) === (int) $role['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($role['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Al cambiar el rol puede cargar la plantilla de permisos del rol.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Correo electrónico</label>
                        <input type="email" name="email" class="form-control"
                               value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Teléfono</label>
                        <input type="text" name="phone" class="form-control"
                               value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                    </div>
                    <div class="form-check mb-3">
                        <input type="checkbox" name="status" value="1" class="form-check-input" id="status"
                            <?php echo !empty($user['status']) ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="status">Usuario activo</label>
                    </div>

                    <?php if ($isEdit): ?>
                    <dl class="row user-meta-list mb-0">
                        <dt class="col-5">Fecha creación</dt>
                        <dd class="col-7"><?php echo !empty($user['created_at']) ? date('d/m/Y H:i', strtotime($user['created_at'])) : '—'; ?></dd>
                        <dt class="col-5">Último acceso</dt>
                        <dd class="col-7"><?php echo !empty($user['last_login_at']) ? date('d/m/Y H:i', strtotime($user['last_login_at'])) : '—'; ?></dd>
                    </dl>
                    <?php endif; ?>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2 mt-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Guardar</button>
                <a href="<?php echo URL; ?>usuarios" class="btn btn-outline-secondary">Cancelar</a>
                <?php if ($isEdit): ?>
                <button type="button" class="btn btn-outline-warning ms-auto" id="loadRolePermissionsBtn">
                    <i class="fas fa-sync me-1"></i>Cargar permisos del rol
                </button>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card shadow-sm">
                <div class="card-body">
                    <?php
                    require 'views/usuarios/_permisos.php';
                    ?>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
window.USUARIOS_CONFIG = {
    permisosRolUrl: '<?php echo URL; ?>usuarios/permisosRol'
};
</script>
<script src="<?php echo URL; ?>assets/js/usuarios.js"></script>
<?php require_once 'views/layout/footer.php'; ?>
