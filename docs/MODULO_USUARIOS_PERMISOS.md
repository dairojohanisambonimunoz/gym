# Módulo de usuarios y permisos — MOKANA POS

## Instalación

1. Ejecutar en phpMyAdmin el script: `sql/users_permissions_module.sql`
2. Iniciar sesión como `admin` / `admin123`
3. Ir a **Usuarios** → crear o editar usuarios y configurar interruptores ON/OFF

## Base de datos

| Tabla | Uso |
|-------|-----|
| `roles` | Roles del sistema y personalizados (`slug`, `is_system`, `is_custom`) |
| `permissions` | Catálogo de módulos (Dashboard, POS, etc.) |
| `role_permissions` | Plantilla de permisos por rol |
| `user_permissions` | Permisos efectivos por usuario |
| `permission_audit_log` | Auditoría de cambios |
| `users` | Campos nuevos: `document`, `last_login_at` |

## Control de acceso

- **Backend:** `Controller` → `Auth::requireAccess()` → `PermissionService`
- **Middleware:** `PermissionMiddleware::handle('modulo')`
- **Menú:** `Auth::getNavItems()` solo muestra módulos permitidos
- **URL directa:** bloqueada si no hay permiso

Los permisos del **usuario** tienen prioridad. Al crear un usuario se copian los del rol seleccionado.

## Rutas

| URL | Acción |
|-----|--------|
| `/usuarios` | Listado, búsqueda y filtros |
| `/usuarios/crear` | Alta con permisos |
| `/usuarios/editar/{id}` | Edición y permisos |
| `/usuarios/activar/{id}` | Activar (POST) |
| `/usuarios/eliminar/{id}` | Desactivar (POST) |
| `/usuarios/restablecerClave/{id}` | Restablecer contraseña (POST) |
| `/usuarios/permisosRol?role_id=` | JSON plantilla del rol (AJAX) |
| `/roles` | CRUD de roles |

## Archivos principales

- `config/modules.php` — definición de módulos e iconos
- `core/PermissionService.php` — lógica de acceso y menú
- `core/PermissionMiddleware.php` — validación por módulo
- `models/PermissionModel.php`, `RoleModel.php`, `UserModel.php`
- `controllers/UsuarioController.php`, `RolController.php`
- `views/usuarios/`, `assets/css/usuarios.css`, `assets/js/usuarios.js`
