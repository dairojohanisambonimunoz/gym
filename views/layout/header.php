<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Sistema POS para restaurante - MOKANA">
    <meta name="csrf-token" content="<?php echo csrf_token(); ?>">
    <title><?php echo isset($title) ? htmlspecialchars($title) : APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo URL; ?>assets/css/style.css">
</head>
<body class="d-flex flex-column min-vh-100">
<?php
$currentModule = $currentModule ?? Auth::currentModule();
$navItems = $navItems ?? Auth::getNavItems();
$invAlertCount = 0;
if (Auth::check() && Auth::canAccess('inventario')) {
    require_once __DIR__ . '/../../models/InventarioModel.php';
    $invAlertCount = (new InventarioModel())->countLowStockProducts();
}
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
    <div class="container-fluid">
        <a class="navbar-brand" href="<?php echo URL; ?>home">
            <i class="fas fa-utensils me-2"></i><?php echo APP_NAME; ?>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
                aria-controls="navbarNav" aria-expanded="false" aria-label="Menú">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <?php if (Auth::check()): ?>
            <ul class="navbar-nav me-auto">
                <?php foreach ($navItems as $item): ?>
                    <?php
                    $isActive = ($currentModule === $item['module']);
                    $badge = ($item['module'] === 'inventario' && $invAlertCount > 0)
                        ? '<span class="badge bg-warning text-dark ms-1">' . (int) $invAlertCount . '</span>' : '';
                    ?>
                    <li class="nav-item">
                        <a class="nav-link<?php echo $isActive ? ' active' : ''; ?>"
                           href="<?php echo URL . $item['url']; ?>">
                            <i class="fas fa-<?php echo $item['icon']; ?> me-1"></i>
                            <?php echo htmlspecialchars($item['label']); ?><?php echo $badge; ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <ul class="navbar-nav">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                        <i class="fas fa-user-circle me-1"></i>
                        <?php echo htmlspecialchars($_SESSION['full_name'] ?? 'Usuario'); ?>
                        <span class="badge bg-secondary ms-1"><?php echo htmlspecialchars($_SESSION['role_name'] ?? ''); ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                        <?php if (Auth::canAccess('configuracion')): ?>
                        <li><a class="dropdown-item" href="<?php echo URL; ?>configuracion"><i class="fas fa-cog me-2"></i>Configuración</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <?php endif; ?>
                        <li><a class="dropdown-item text-danger" href="<?php echo URL; ?>login/logout"><i class="fas fa-sign-out-alt me-2"></i>Cerrar sesión</a></li>
                    </ul>
                </li>
            </ul>
            <?php endif; ?>
        </div>
    </div>
</nav>
<main class="container-fluid flex-grow-1 py-4 px-3 px-lg-4">
