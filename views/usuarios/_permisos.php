<?php
/** @var array $permissions */
/** @var array $permissionMap */
/** @var string $prefix - prefijo de name en inputs (permissions) */
$prefix = $prefix ?? 'permissions';
?>
<section class="permission-section mt-4">
    <h2 class="permission-section-title">
        <i class="fas fa-shield-alt text-primary me-2"></i><?php echo htmlspecialchars($permissionSectionTitle ?? 'Permisos del Usuario'); ?>
    </h2>
    <p class="text-muted small mb-3">
        <?php echo htmlspecialchars($permissionSectionHint ?? 'Active o desactive cada módulo. Si está apagado, el menú se oculta y no podrá acceder por URL.'); ?>
    </p>
    <div class="permission-grid" id="permissionGrid">
        <?php foreach ($permissions as $perm): ?>
            <?php
            $slug = $perm['slug'];
            $isOn = !empty($permissionMap[$slug]);
            ?>
            <div class="permission-card <?php echo $isOn ? 'is-on' : 'is-off'; ?>" data-permission-card="<?php echo htmlspecialchars($slug); ?>">
                <div class="permission-card__info">
                    <div class="permission-card__icon">
                        <i class="fas fa-<?php echo htmlspecialchars($perm['icon'] ?? 'circle'); ?>"></i>
                    </div>
                    <div>
                        <div class="permission-card__name"><?php echo htmlspecialchars($perm['name']); ?></div>
                        <div class="permission-card__desc"><?php echo htmlspecialchars($perm['description'] ?? ''); ?></div>
                    </div>
                </div>
                <label class="permission-switch" title="<?php echo $isOn ? 'Permitir' : 'Denegar'; ?>">
                    <input type="checkbox"
                           name="<?php echo $prefix; ?>[<?php echo htmlspecialchars($slug); ?>]"
                           value="1"
                           class="permission-toggle"
                           data-slug="<?php echo htmlspecialchars($slug); ?>"
                           <?php echo $isOn ? 'checked' : ''; ?>>
                    <span class="permission-switch__slider"></span>
                </label>
            </div>
        <?php endforeach; ?>
    </div>
</section>
