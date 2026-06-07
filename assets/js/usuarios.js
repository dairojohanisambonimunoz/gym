/**
 * MOKANA POS — Usuarios y permisos ON/OFF
 */
(function () {
    'use strict';

    const config = window.USUARIOS_CONFIG || {};
    const baseUrl = window.USUARIOS_BASE || '/';

    document.querySelectorAll('.permission-toggle').forEach(function (input) {
        input.addEventListener('change', function () {
            const card = input.closest('[data-permission-card]');
            if (card) {
                card.classList.toggle('is-on', input.checked);
                card.classList.toggle('is-off', !input.checked);
            }
        });
    });

    const roleSelect = document.getElementById('roleSelect');
    const loadBtn = document.getElementById('loadRolePermissionsBtn');

    function applyPermissionMap(map) {
        if (!map) return;
        document.querySelectorAll('.permission-toggle').forEach(function (input) {
            const slug = input.dataset.slug;
            const granted = !!map[slug];
            input.checked = granted;
            const card = input.closest('[data-permission-card]');
            if (card) {
                card.classList.toggle('is-on', granted);
                card.classList.toggle('is-off', !granted);
            }
        });
    }

    function fetchRolePermissions(roleId) {
        if (!config.permisosRolUrl || !roleId) return;
        fetch(config.permisosRolUrl + '?role_id=' + encodeURIComponent(roleId), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.success && data.permissions) {
                    applyPermissionMap(data.permissions);
                }
            })
            .catch(function () {});
    }

    if (roleSelect) {
        roleSelect.addEventListener('change', function () {
            if (!roleSelect.value) return;
            if (confirm('¿Cargar los permisos predeterminados de este rol? Se reemplazarán los interruptores actuales.')) {
                fetchRolePermissions(roleSelect.value);
            }
        });
    }

    if (loadBtn && roleSelect) {
        loadBtn.addEventListener('click', function () {
            if (!roleSelect.value) {
                alert('Seleccione un rol primero.');
                return;
            }
            fetchRolePermissions(roleSelect.value);
        });
    }

    document.querySelectorAll('.btn-reset-password').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const id = btn.dataset.userId;
            const name = btn.dataset.userName || '';
            const modalEl = document.getElementById('resetPasswordModal');
            const form = document.getElementById('resetPasswordForm');
            if (!modalEl || !form) return;

            form.action = baseUrl + 'usuarios/restablecerClave/' + id;
            const resetName = document.getElementById('resetUserName');
            if (resetName) resetName.textContent = name;
            const pwd = form.querySelector('[name="new_password"]');
            if (pwd) pwd.value = '';
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });
    });
})();
