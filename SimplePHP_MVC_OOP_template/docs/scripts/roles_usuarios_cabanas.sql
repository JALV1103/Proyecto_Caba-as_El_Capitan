-- Proyecto Cabañas El Capitán
-- Configuración inicial de roles y permisos.
-- Este script solo modifica: roles, funciones, funciones_roles y roles_usuarios.
-- No crea ni altera tablas de reservaciones, cabañas o pagos.

USE ecommerce;
START TRANSACTION;

-- 1. Roles
INSERT INTO roles (rolescod, rolesdsc, rolesest) VALUES
    ('ADM', 'Administrador', 'ACT'),
    ('RES', 'Encargado de reservaciones', 'ACT'),
    ('CLI', 'Cliente', 'ACT')
ON DUPLICATE KEY UPDATE
    rolesdsc = VALUES(rolesdsc),
    rolesest = 'ACT';

-- 2. Permisos funcionales
INSERT INTO funciones (fncod, fndsc, fnest, fntyp) VALUES
    ('FNC_CABANAS_VER', 'Consultar el catálogo de cabañas', 'ACT', 'FNC'),
    ('FNC_DISPONIBILIDAD_VER', 'Consultar disponibilidad de cabañas', 'ACT', 'FNC'),
    ('FNC_RESERVAS_CREAR', 'Crear reservaciones', 'ACT', 'FNC'),
    ('FNC_RESERVAS_VER_PROPIAS', 'Consultar reservaciones propias', 'ACT', 'FNC'),
    ('FNC_RESERVAS_VER_TODAS', 'Consultar todas las reservaciones', 'ACT', 'FNC'),
    ('FNC_RESERVAS_MODIFICAR_PROPIAS', 'Modificar reservaciones propias', 'ACT', 'FNC'),
    ('FNC_RESERVAS_MODIFICAR_TODAS', 'Modificar reservaciones de cualquier cliente', 'ACT', 'FNC'),
    ('FNC_RESERVAS_CANCELAR_PROPIAS', 'Solicitar cancelación de reservaciones propias', 'ACT', 'FNC'),
    ('FNC_RESERVAS_CANCELAR_TODAS', 'Gestionar cancelaciones de reservaciones', 'ACT', 'FNC'),
    ('FNC_PAGOS_INICIAR', 'Iniciar el proceso de pago en línea', 'ACT', 'FNC'),
    ('FNC_PAGOS_VER_PROPIOS', 'Consultar pagos propios', 'ACT', 'FNC'),
    ('FNC_PAGOS_VER_TODOS', 'Consultar pagos de todos los clientes', 'ACT', 'FNC'),
    ('FNC_USUARIOS_GESTIONAR', 'Gestionar cuentas de usuarios', 'ACT', 'FNC'),
    ('FNC_ROLES_GESTIONAR', 'Gestionar roles y permisos', 'ACT', 'FNC'),
    ('FNC_REPORTES_VER', 'Consultar reportes administrativos', 'ACT', 'FNC'),
    ('FNC_BITACORA_VER', 'Consultar bitácora del sistema', 'ACT', 'FNC')
ON DUPLICATE KEY UPDATE
    fndsc = VALUES(fndsc),
    fnest = 'ACT',
    fntyp = 'FNC';

-- 3. Permisos del Administrador: todos los permisos definidos arriba.
INSERT INTO funciones_roles (rolescod, fncod, fnrolest, fnexp)
SELECT 'ADM', fncod, 'ACT', NULL
FROM funciones
WHERE fncod IN (
    'FNC_CABANAS_VER',
    'FNC_DISPONIBILIDAD_VER',
    'FNC_RESERVAS_CREAR',
    'FNC_RESERVAS_VER_PROPIAS',
    'FNC_RESERVAS_VER_TODAS',
    'FNC_RESERVAS_MODIFICAR_PROPIAS',
    'FNC_RESERVAS_MODIFICAR_TODAS',
    'FNC_RESERVAS_CANCELAR_PROPIAS',
    'FNC_RESERVAS_CANCELAR_TODAS',
    'FNC_PAGOS_INICIAR',
    'FNC_PAGOS_VER_PROPIOS',
    'FNC_PAGOS_VER_TODOS',
    'FNC_USUARIOS_GESTIONAR',
    'FNC_ROLES_GESTIONAR',
    'FNC_REPORTES_VER',
    'FNC_BITACORA_VER'
)
ON DUPLICATE KEY UPDATE fnrolest = 'ACT', fnexp = NULL;

-- 4. Permisos del Encargado de reservaciones.
INSERT INTO funciones_roles (rolescod, fncod, fnrolest, fnexp) VALUES
    ('RES', 'FNC_CABANAS_VER', 'ACT', NULL),
    ('RES', 'FNC_DISPONIBILIDAD_VER', 'ACT', NULL),
    ('RES', 'FNC_RESERVAS_CREAR', 'ACT', NULL),
    ('RES', 'FNC_RESERVAS_VER_TODAS', 'ACT', NULL),
    ('RES', 'FNC_RESERVAS_MODIFICAR_TODAS', 'ACT', NULL),
    ('RES', 'FNC_RESERVAS_CANCELAR_TODAS', 'ACT', NULL),
    ('RES', 'FNC_PAGOS_VER_TODOS', 'ACT', NULL)
ON DUPLICATE KEY UPDATE fnrolest = 'ACT', fnexp = NULL;

-- 5. Permisos del Cliente.
INSERT INTO funciones_roles (rolescod, fncod, fnrolest, fnexp) VALUES
    ('CLI', 'FNC_CABANAS_VER', 'ACT', NULL),
    ('CLI', 'FNC_DISPONIBILIDAD_VER', 'ACT', NULL),
    ('CLI', 'FNC_RESERVAS_CREAR', 'ACT', NULL),
    ('CLI', 'FNC_RESERVAS_VER_PROPIAS', 'ACT', NULL),
    ('CLI', 'FNC_RESERVAS_MODIFICAR_PROPIAS', 'ACT', NULL),
    ('CLI', 'FNC_RESERVAS_CANCELAR_PROPIAS', 'ACT', NULL),
    ('CLI', 'FNC_PAGOS_INICIAR', 'ACT', NULL),
    ('CLI', 'FNC_PAGOS_VER_PROPIOS', 'ACT', NULL)
ON DUPLICATE KEY UPDATE fnrolest = 'ACT', fnexp = NULL;

-- 6. Asignar el rol CLI a las cuentas públicas que ya existen.
-- No se asignan roles administrativos automáticamente.
INSERT INTO roles_usuarios (usercod, rolescod, roleuserest, roleuserfch, roleuserexp)
SELECT usercod, 'CLI', 'ACT', NOW(), NULL
FROM usuario
WHERE usertipo = 'PBL'
ON DUPLICATE KEY UPDATE
    roleuserest = 'ACT',
    roleuserfch = NOW(),
    roleuserexp = NULL;

COMMIT;

-- 7. Consultas de comprobación
SELECT rolescod, rolesdsc, rolesest
FROM roles
WHERE rolescod IN ('ADM', 'RES', 'CLI');

SELECT rolescod, COUNT(*) AS cantidad_permisos
FROM funciones_roles
WHERE fnrolest = 'ACT'
  AND rolescod IN ('ADM', 'RES', 'CLI')
GROUP BY rolescod
ORDER BY rolescod;

SELECT u.usercod, u.useremail, u.usertipo, ru.rolescod, ru.roleuserest
FROM usuario u
LEFT JOIN roles_usuarios ru ON ru.usercod = u.usercod
WHERE u.usertipo = 'PBL'
ORDER BY u.usercod;
