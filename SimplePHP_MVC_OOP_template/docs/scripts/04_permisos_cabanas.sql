-- Permisos del CRUD de cabañas.PORFAVOR LEER ANTES DE TIEMPO ESTO IMPORTANTE
-- 1) Primero cree su cuenta en la página (Crear Cuenta).
-- 2) Cambie el correo de abajo por el suyo y ejecute este script.
USE ecommerce;
SET @correo = 'su_correo@ejemplo.com';

INSERT IGNORE INTO roles (rolescod, rolesdsc, rolesest) VALUES ('ADMIN', 'Administrador', 'ACT');

INSERT IGNORE INTO funciones (fncod, fndsc, fnest, fntyp) VALUES ('Controllers\\Mnt\\Cabanas\\CabanaList', 'Controllers\\Mnt\\Cabanas\\CabanaList', 'ACT', 'CTR');
INSERT IGNORE INTO funciones_roles (rolescod, fncod, fnrolest, fnexp) VALUES ('ADMIN', 'Controllers\\Mnt\\Cabanas\\CabanaList', 'ACT', '2099-12-31');
INSERT IGNORE INTO funciones (fncod, fndsc, fnest, fntyp) VALUES ('Controllers\\Mnt\\Cabanas\\CabanaForm', 'Controllers\\Mnt\\Cabanas\\CabanaForm', 'ACT', 'CTR');
INSERT IGNORE INTO funciones_roles (rolescod, fncod, fnrolest, fnexp) VALUES ('ADMIN', 'Controllers\\Mnt\\Cabanas\\CabanaForm', 'ACT', '2099-12-31');
INSERT IGNORE INTO funciones (fncod, fndsc, fnest, fntyp) VALUES ('Controllers\\Mnt\\Cabanas\\INS', 'Controllers\\Mnt\\Cabanas\\INS', 'ACT', 'FNC');
INSERT IGNORE INTO funciones_roles (rolescod, fncod, fnrolest, fnexp) VALUES ('ADMIN', 'Controllers\\Mnt\\Cabanas\\INS', 'ACT', '2099-12-31');
INSERT IGNORE INTO funciones (fncod, fndsc, fnest, fntyp) VALUES ('Controllers\\Mnt\\Cabanas\\DSP', 'Controllers\\Mnt\\Cabanas\\DSP', 'ACT', 'FNC');
INSERT IGNORE INTO funciones_roles (rolescod, fncod, fnrolest, fnexp) VALUES ('ADMIN', 'Controllers\\Mnt\\Cabanas\\DSP', 'ACT', '2099-12-31');
INSERT IGNORE INTO funciones (fncod, fndsc, fnest, fntyp) VALUES ('Controllers\\Mnt\\Cabanas\\UPD', 'Controllers\\Mnt\\Cabanas\\UPD', 'ACT', 'FNC');
INSERT IGNORE INTO funciones_roles (rolescod, fncod, fnrolest, fnexp) VALUES ('ADMIN', 'Controllers\\Mnt\\Cabanas\\UPD', 'ACT', '2099-12-31');
INSERT IGNORE INTO funciones (fncod, fndsc, fnest, fntyp) VALUES ('Controllers\\Mnt\\Cabanas\\DEL', 'Controllers\\Mnt\\Cabanas\\DEL', 'ACT', 'FNC');
INSERT IGNORE INTO funciones_roles (rolescod, fncod, fnrolest, fnexp) VALUES ('ADMIN', 'Controllers\\Mnt\\Cabanas\\DEL', 'ACT', '2099-12-31');
INSERT IGNORE INTO funciones (fncod, fndsc, fnest, fntyp) VALUES ('Menu_Mnt_Cabanas', 'Menu_Mnt_Cabanas', 'ACT', 'MNU');
INSERT IGNORE INTO funciones_roles (rolescod, fncod, fnrolest, fnexp) VALUES ('ADMIN', 'Menu_Mnt_Cabanas', 'ACT', '2099-12-31');

INSERT IGNORE INTO roles_usuarios (usercod, rolescod, roleuserest, roleuserfch, roleuserexp)
SELECT usercod, 'ADMIN', 'ACT', NOW(), '2099-12-31' FROM usuario WHERE useremail = @correo;
