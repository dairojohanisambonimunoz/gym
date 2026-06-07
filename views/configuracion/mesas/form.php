<?php
$action = $isEdit ? URL . 'mesasAdmin/actualizar/' . (int) $mesa['id'] : URL . 'mesasAdmin/guardar';
require_once 'views/layout/header.php';
?>

<div class="row mb-4 align-items-center">
    <div class="col-md-8">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-2">
                <li class="breadcrumb-item"><a href="<?php echo URL; ?>configuracion">Configuración</a></li>
                <li class="breadcrumb-item"><a href="<?php echo URL; ?>mesasAdmin">Mesas</a></li>
                <li class="breadcrumb-item active"><?php echo $isEdit ? 'Editar' : 'Nueva'; ?></li>
            </ol>
        </nav>
        <h1 class="h3 mb-1"><i class="fas fa-chair me-2 text-primary"></i><?php echo $isEdit ? 'Editar Mesa' : 'Nueva Mesa'; ?></h1>
    </div>
</div>

<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-body">
                <form action="<?php echo $action; ?>" method="POST">
                    <?php echo csrf_input(); ?>
                    
                    <div class="mb-3">
                        <label for="number" class="form-label">Número o Nombre de la Mesa *</label>
                        <input type="text" name="number" id="number" class="form-control" required
                               value="<?php echo htmlspecialchars($mesa['number']); ?>" placeholder="Ej: Mesa 1">
                    </div>

                    <div class="mb-3">
                        <label for="capacity" class="form-label">Capacidad (personas)</label>
                        <input type="number" name="capacity" id="capacity" class="form-control" min="1" max="50"
                               value="<?php echo (int) $mesa['capacity']; ?>">
                    </div>

                    <div class="mb-3">
                        <label for="location" class="form-label">Ubicación</label>
                        <input type="text" name="location" id="location" class="form-control"
                               value="<?php echo htmlspecialchars($mesa['location'] ?? 'Salón'); ?>" placeholder="Ej: Terraza, Segundo Piso">
                    </div>

                    <div class="d-grid gap-2 mt-4">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-save me-1"></i><?php echo $isEdit ? 'Actualizar Mesa' : 'Guardar Mesa'; ?>
                        </button>
                        <a href="<?php echo URL; ?>mesasAdmin" class="btn btn-outline-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once 'views/layout/footer.php'; ?>
