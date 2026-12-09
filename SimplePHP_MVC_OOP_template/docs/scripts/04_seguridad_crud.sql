-- ============================================================================
-- 04_seguridad_crud.sql
-- Complemento de roles_usuarios_cabanas.sql para el CRUD de seguridad del portal
-- (Usuarios, Roles y Funciones) y tres usuarios iniciales.
-- Ejecutar DESPUÉS de 01_security.sql y roles_usuarios_cabanas.sql.
-- Se puede ejecutar más de una vez (INSERT IGNORE).
-- ============================================================================
USE ecommerce;

-- 1. Pantallas (CTR) y opciones de menú (MNU) del módulo de seguridad.
--    Los permisos de las acciones Nuevo / Editar / Eliminar ya los dan
--    FNC_USUARIOS_GESTIONAR y FNC_ROLES_GESTIONAR (roles_usuarios_cabanas.sql).
INSERT IGNORE INTO funciones (fncod, fndsc, fnest, fntyp) VALUES
  ('Controllers\\Sec\\Usuarios',  'Listado de usuarios',       'ACT', 'CTR'),
  ('Controllers\\Sec\\Usuario',   'Formulario de usuario',     'ACT', 'CTR'),
  ('Controllers\\Sec\\Roles',     'Listado de roles',          'ACT', 'CTR'),
  ('Controllers\\Sec\\Rol',       'Formulario de rol',         'ACT', 'CTR'),
  ('Controllers\\Sec\\Funciones', 'Listado de funciones',      'ACT', 'CTR'),
  ('Controllers\\Sec\\Funcion',   'Formulario de función',     'ACT', 'CTR'),
  ('Menu_Usuarios',               'Menú Usuarios',             'ACT', 'MNU'),
  ('Menu_Roles',                  'Menú Roles',                'ACT', 'MNU'),
  ('Menu_Funciones',              'Menú Funciones',            'ACT', 'MNU'),
  ('Menu_PaymentCheckout',        'Menú Carretilla de Compra', 'ACT', 'MNU');

-- 2. El Administrador entra al módulo de seguridad; el Cliente ve su carretilla.
INSERT IGNORE INTO funciones_roles (rolescod, fncod, fnrolest, fnexp)
SELECT 'ADM', fncod, 'ACT', NULL FROM funciones
WHERE fncod LIKE 'Controllers\\\\Sec\\\\%'
   OR fncod IN ('Menu_Usuarios', 'Menu_Roles', 'Menu_Funciones');

INSERT IGNORE INTO funciones_roles (rolescod, fncod, fnrolest, fnexp)
VALUES ('CLI', 'Menu_PaymentCheckout', 'ACT', NULL);

-- 3. Usuarios iniciales (cambiar las contraseñas después del primer ingreso).
--    Los hashes se generaron con PWD_HASH = ChangeThisSecretAsap (valor por
--    defecto de parameters.env). Si cambia PWD_HASH, edite la contraseña de
--    cada usuario desde el formulario de Usuarios.
--      admin@elcapitan.com      Admin#2026      (rol ADM)
--      encargado@elcapitan.com  Encargado#2026  (rol RES)
--      cliente@elcapitan.com    Cliente#2026    (rol CLI)
INSERT IGNORE INTO usuario
  (useremail, username, userpswd, userfching, userpswdest, userpswdexp, userest, useractcod, userpswdchg, usertipo)
VALUES
  ('admin@elcapitan.com',     'Administrador', '$2y$10$qPneNJRYkgXFXlt8gZuBQe5jfWXg3T4LVz..mBtrXJk3xmywY/R5O',
   NOW(), 'ACT', DATE_ADD(NOW(), INTERVAL 90 DAY), 'ACT', SHA2(CONCAT('admin@elcapitan.com', NOW()), 256),     NOW(), 'ADM'),
  ('encargado@elcapitan.com', 'Encargado',     '$2y$10$payNp/qg/Mvc8ZO6kIApGepDEIPIOK1BYBvLcuuqip29fuJtz50Dq',
   NOW(), 'ACT', DATE_ADD(NOW(), INTERVAL 90 DAY), 'ACT', SHA2(CONCAT('encargado@elcapitan.com', NOW()), 256), NOW(), 'RES'),
  ('cliente@elcapitan.com',   'Cliente',       '$2y$10$AwMHrGyvRu8phxwiqj1iDuGe3oY4Fb/SejZYoGUeqReaBWbUobOdG',
   NOW(), 'ACT', DATE_ADD(NOW(), INTERVAL 90 DAY), 'ACT', SHA2(CONCAT('cliente@elcapitan.com', NOW()), 256),   NOW(), 'PBL');

INSERT IGNORE INTO roles_usuarios (usercod, rolescod, roleuserest, roleuserfch, roleuserexp)
SELECT usercod, 'ADM', 'ACT', NOW(), NULL FROM usuario WHERE useremail = 'admin@elcapitan.com';
INSERT IGNORE INTO roles_usuarios (usercod, rolescod, roleuserest, roleuserfch, roleuserexp)
SELECT usercod, 'RES', 'ACT', NOW(), NULL FROM usuario WHERE useremail = 'encargado@elcapitan.com';
INSERT IGNORE INTO roles_usuarios (usercod, rolescod, roleuserest, roleuserfch, roleuserexp)
SELECT usercod, 'CLI', 'ACT', NOW(), NULL FROM usuario WHERE useremail = 'cliente@elcapitan.com';
