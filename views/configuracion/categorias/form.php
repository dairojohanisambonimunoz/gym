<?php
$action = $isEdit ? URL . 'categorias/actualizar/' . (int) $categoria['id'] : URL . 'categorias/guardar';
require_once 'views/layout/header.php';
?>

<div class="row mb-4 align-items-center">
    <div class="col-md-8">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-2">
                <li class="breadcrumb-item"><a href="<?php echo URL; ?>configuracion">Configuración</a></li>
                <li class="breadcrumb-item"><a href="<?php echo URL; ?>categorias">Categorías</a></li>
                <li class="breadcrumb-item active"><?php echo $isEdit ? 'Editar' : 'Nueva'; ?></li>
            </ol>
        </nav>
        <h1 class="h3 mb-1"><i class="fas fa-tags me-2 text-primary"></i><?php echo $isEdit ? 'Editar Categoría' : 'Nueva Categoría'; ?></h1>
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
                        <label for="name" class="form-label">Nombre de la Categoría *</label>
                        <input type="text" name="name" id="name" class="form-control" required
                               value="<?php echo htmlspecialchars($categoria['name']); ?>" placeholder="Ej: Entradas, Bebidas, Postres">
                    </div>

                    <div class="d-grid gap-2 mt-4">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-save me-1"></i><?php echo $isEdit ? 'Actualizar Categoría' : 'Guardar Categoría'; ?>
                        </button>
                        <a href="<?php echo URL; ?>categorias" class="btn btn-outline-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once 'views/layout/footer.php'; ?>
