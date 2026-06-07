<?php require_once 'views/layout/header.php'; ?>
<link rel="stylesheet" href="<?php echo URL; ?>assets/css/usuarios.css">

<div class="row mb-4 align-items-center">
    <div class="col-lg-7">
        <h1 class="h3 mb-1"><i class="fas fa-users-cog me-2 text-primary"></i>Usuarios</h1>
        <p class="text-muted mb-0">Gestión de cuentas, roles y permisos de acceso.</p>
    </div>
    <div class="col-lg-5 text-lg-end mt-3 mt-lg-0">
        <a href="<?php echo URL; ?>roles" class="btn btn-outline-secondary me-1">
            <i class="fas fa-user-tag me-1"></i>Roles
        </a>
        <a href="<?php echo URL; ?>usuarios/crear" class="btn btn-primary">
            <i class="fas fa-user-plus me-1"></i>Nuevo usuario
        </a>
    </div>
</div>

<ul class="nav nav-tabs usuarios-tabs mb-4">
    <li class="nav-item">
        <a class="nav-link active" href="<?php echo URL; ?>usuarios">Usuarios</a>
    </li>
    <li class="nav-item">
        <a class="nav-link" href="<?php echo URL; ?>roles">Roles</a>
    </li>
</ul>

<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show"><?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show"><?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="<?php echo URL; ?>usuarios" class="row g-3 align-items-end">
            <div class="col-md-5">
                <label class="form-label">Buscar</label>
                <input type="search" name="q" class="form-control" placeholder="Nombre, usuario, documento, correo..."
                       value="<?php echo htmlspecialchars($filters['q'] ?? ''); ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Rol</label>
                <select name="role_id" class="form-select">
                    <option value="">Todos</option>
                    <?php foreach ($roles as $role): ?>
                        <option value="<?php echo (int) $role['id']; ?>"
                            <?php echo ((string) ($filters['role_id'] ?? '') === (string) $role['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($role['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Estado</label>
                <select name="status" class="form-select">
                    <option value="">Todos</option>
                    <option value="1" <?php echo ($filters['status'] ?? '') === '1' ? 'selected' : ''; ?>>Activo</option>
                    <option value="0" <?php echo ($filters['status'] ?? '') === '0' ? 'selected' : ''; ?>>Inactivo</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search me-1"></i>Filtrar</button>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Usuario</th>
                        <th>Documento</th>
                        <th>Rol</th>
                        <th>Contacto</th>
                        <th>Último acceso</th>
                        <th>Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($users)): ?>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?php echo htmlspecialchars($user['full_name']); ?></div>
                                <code class="small"><?php echo htmlspecialchars($user['username']); ?></code>
                            </td>
                            <td><?php echo htmlspecialchars($user['document'] ?? '—'); ?></td>
                            <td><span class="badge bg-primary"><?php echo htmlspecialchars($user['role_name']); ?></span></td>
                            <td class="small">
                                <?php echo htmlspecialchars($user['email'] ?? '—'); ?><br>
                                <?php echo htmlspecialchars($user['phone'] ?? ''); ?>
                            </td>
                            <td class="small text-muted">
                                <?php if (!empty($user['last_login_at'])): ?>
                                    <?php echo date('d/m/Y H:i', strtotime($user['last_login_at'])); ?>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                                <div class="text-muted">Creado: <?php echo date('d/m/Y', strtotime($user['created_at'])); ?></div>
                            </td>
                            <td>
                                <?php if ($user['status']): ?>
                                    <span class="badge bg-success">Activo</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Inactivo</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="<?php echo URL; ?>usuarios/editar/<?php echo (int) $user['id']; ?>"
                                   class="btn btn-sm btn-outline-primary" title="Editar">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <?php if ((int) $user['id'] !== Auth::userId()): ?>
                                    <?php if ($user['status']): ?>
                                    <form method="POST" action="<?php echo URL; ?>usuarios/eliminar/<?php echo (int) $user['id']; ?>"
                                          class="d-inline" onsubmit="return confirm('¿Desactivar este usuario?');">
                                        <?php echo csrf_input(); ?>
                                        <button type="submit" class="btn btn-sm btn-outline-warning" title="Desactivar">
                                            <i class="fas fa-user-slash"></i>
                                        </button>
                                    </form>
                                    <?php else: ?>
                                    <form method="POST" action="<?php echo URL; ?>usuarios/activar/<?php echo (int) $user['id']; ?>" class="d-inline">
                                        <?php echo csrf_input(); ?>
                                        <button type="submit" class="btn btn-sm btn-outline-success" title="Activar">
                                            <i class="fas fa-user-check"></i>
                                        </button>
                                    </form>
                                    <?php endif; ?>
                                    <button type="button" class="btn btn-sm btn-outline-secondary btn-reset-password"
                                            data-user-id="<?php echo (int) $user['id']; ?>"
                                            data-user-name="<?php echo htmlspecialchars($user['full_name']); ?>"
                                            title="Restablecer contraseña">
                                        <i class="fas fa-key"></i>
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">No hay usuarios que coincidan con la búsqueda.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="resetPasswordModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" id="resetPasswordForm" class="modal-content">
            <?php echo csrf_input(); ?>
            <div class="modal-header">
                <h5 class="modal-title">Restablecer contraseña</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Usuario: <strong id="resetUserName"></strong></p>
                <label class="form-label">Nueva contraseña</label>
                <input type="text" name="new_password" class="form-control" minlength="6"
                       placeholder="Dejar vacío para generar automática">
                <div class="form-text">Mínimo 6 caracteres. Si deja vacío, se generará una clave temporal.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Restablecer</button>
            </div>
        </form>
    </div>
</div>

<script>window.USUARIOS_BASE = <?php echo json_encode(URL); ?>;</script>
<script src="<?php echo URL; ?>assets/js/usuarios.js"></script>
<?php require_once 'views/layout/footer.php'; ?>
