<?php
$currentModule = Auth::currentModule();
$navItems = Auth::getNavItems();
require_once __DIR__ . '/../layout/header.php';
?>

<div class="row justify-content-center py-5">
    <div class="col-md-6 text-center">
        <h1 class="display-1 text-muted">404</h1>
        <p class="lead"><?php echo htmlspecialchars($message ?? 'Página no encontrada'); ?></p>
        <a href="<?php echo URL . Auth::defaultRoute(); ?>" class="btn btn-primary">
            <i class="fas fa-home me-1"></i>Ir al inicio
        </a>
    </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
