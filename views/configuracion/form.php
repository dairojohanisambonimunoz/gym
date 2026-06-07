<?php
$c = $config;
$formAction = $isEdit
    ? URL . 'configuracion/actualizar/' . (int) $c['id']
    : URL . 'configuracion/guardar';
require_once 'views/layout/header.php';
?>

<div class="row mb-4">
    <div class="col-md-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-2">
                <li class="breadcrumb-item"><a href="<?php echo URL; ?>configuracion">Configuración</a></li>
                <li class="breadcrumb-item active"><?php echo $isEdit ? 'Editar' : 'Nueva'; ?></li>
            </ol>
        </nav>
        <h1 class="h3 mb-0"><?php echo htmlspecialchars($title); ?></h1>
    </div>
</div>

<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?php echo htmlspecialchars((string)($_SESSION['error'] ?? '')); unset($_SESSION['error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<form method="POST" action="<?php echo $formAction; ?>" enctype="multipart/form-data">
    <?php echo csrf_input(); ?>
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white fw-bold">
                    <i class="fas fa-store me-2 text-primary"></i>Datos del negocio
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label for="company_name" class="form-label">Nombre del negocio <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="company_name" name="company_name" required
                                   value="<?php echo htmlspecialchars($c['company_name'] ?? ''); ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="tax_id" class="form-label">NIT</label>
                            <input type="text" class="form-control" id="tax_id" name="tax_id"
                                   value="<?php echo htmlspecialchars($c['tax_id'] ?? ''); ?>">
                        </div>
                        <div class="col-12">
                            <label for="address" class="form-label">Dirección</label>
                            <textarea class="form-control" id="address" name="address" rows="2"><?php echo htmlspecialchars($c['address'] ?? ''); ?></textarea>
                        </div>
                        <div class="col-md-4">
                            <label for="phone" class="form-label">Teléfono</label>
                            <input type="text" class="form-control" id="phone" name="phone"
                                   value="<?php echo htmlspecialchars($c['phone'] ?? ''); ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="email" class="form-label">Correo</label>
                            <input type="email" class="form-control" id="email" name="email"
                                   value="<?php echo htmlspecialchars($c['email'] ?? ''); ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="currency_symbol" class="form-label">Símbolo moneda</label>
                            <input type="text" class="form-control" id="currency_symbol" name="currency_symbol" maxlength="5"
                                   value="<?php echo htmlspecialchars($c['currency_symbol'] ?? '$'); ?>">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white fw-bold">
                    <i class="fas fa-percent me-2 text-success"></i>Impuestos
                </div>
                <div class="card-body">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label for="tax_name" class="form-label">Nombre del impuesto</label>
                            <input type="text" class="form-control" id="tax_name" name="tax_name"
                                   value="<?php echo htmlspecialchars($c['tax_name'] ?? 'IVA'); ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="tax_percentage" class="form-label">Porcentaje (%)</label>
                            <input type="number" class="form-control" id="tax_percentage" name="tax_percentage"
                                   min="0" max="100" step="0.01"
                                   value="<?php echo htmlspecialchars($c['tax_percentage'] ?? '0'); ?>">
                        </div>
                        <div class="col-md-4">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="tax_enabled" name="tax_enabled" value="1"
                                    <?php echo !empty($c['tax_enabled']) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="tax_enabled">Impuesto activo en ventas</label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-header bg-white fw-bold">
                    <i class="fas fa-print me-2 text-dark"></i>Impresora térmica
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="thermal_printer_type" class="form-label">Tipo</label>
                            <select class="form-select" id="thermal_printer_type" name="thermal_printer_type">
                                <?php foreach ($printerTypes as $key => $label): ?>
                                    <option value="<?php echo $key; ?>"
                                        <?php echo (($c['thermal_printer_type'] ?? 'none') === $key) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($label); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="thermal_printer_name" class="form-label">Nombre impresora</label>
                            <input type="text" class="form-control" id="thermal_printer_name" name="thermal_printer_name"
                                   placeholder="Ej: EPSON TM-T20"
                                   value="<?php echo htmlspecialchars($c['thermal_printer_name'] ?? ''); ?>">
                        </div>
                        <div class="col-md-4" id="printerAddressGroup">
                            <label for="thermal_printer_address" class="form-label">Dirección / IP / Puerto</label>
                            <input type="text" class="form-control" id="thermal_printer_address" name="thermal_printer_address"
                                   placeholder="192.168.1.100:9100"
                                   value="<?php echo htmlspecialchars($c['thermal_printer_address'] ?? ''); ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="paper_width_mm" class="form-label">Ancho papel</label>
                            <select class="form-select" id="paper_width_mm" name="paper_width_mm">
                                <option value="58" <?php echo ((int) ($c['paper_width_mm'] ?? 80) === 58) ? 'selected' : ''; ?>>58 mm</option>
                                <option value="80" <?php echo ((int) ($c['paper_width_mm'] ?? 80) === 80) ? 'selected' : ''; ?>>80 mm</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white fw-bold">
                    <i class="fas fa-image me-2"></i>Logo
                </div>
                <div class="card-body text-center">
                    <?php if (!empty($c['logo'])): ?>
                        <img src="<?php echo URL . htmlspecialchars($c['logo']); ?>" alt="Logo actual"
                             class="img-fluid rounded mb-3 border p-2" style="max-height:120px;">
                    <?php else: ?>
                        <div class="bg-light rounded p-4 mb-3 text-muted">
                            <i class="fas fa-image fa-3x"></i>
                            <p class="small mb-0 mt-2">Sin logo</p>
                        </div>
                    <?php endif; ?>
                    <input type="file" class="form-control" name="logo" accept="image/jpeg,image/png,image/gif,image/webp">
                    <small class="text-muted">JPG, PNG, GIF o WebP. Máx. 2 MB.</small>
                </div>
            </div>

            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="is_primary" name="is_primary" value="1"
                            <?php echo !empty($c['is_primary']) ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="is_primary">
                            <strong>Configuración principal</strong><br>
                            <small class="text-muted">Usada en facturas, POS y reportes.</small>
                        </label>
                    </div>
                </div>
            </div>

            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="fas fa-save me-1"></i><?php echo $isEdit ? 'Actualizar' : 'Guardar'; ?>
                </button>
                <a href="<?php echo URL; ?>configuracion" class="btn btn-outline-secondary">Cancelar</a>
            </div>
        </div>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const typeSelect = document.getElementById('thermal_printer_type');
    const nameInput = document.getElementById('thermal_printer_name');
    const addressGroup = document.getElementById('printerAddressGroup');

    function togglePrinterFields() {
        const type = typeSelect.value;
        const disabled = type === 'none';
        nameInput.required = !disabled;
        nameInput.disabled = disabled;
        addressGroup.style.display = (type === 'network' || type === 'windows' || type === 'usb') ? '' : 'none';
    }

    typeSelect.addEventListener('change', togglePrinterFields);
    togglePrinterFields();
});
</script>

<?php require_once 'views/layout/footer.php'; ?>
