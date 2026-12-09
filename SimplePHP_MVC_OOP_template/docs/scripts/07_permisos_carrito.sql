-- Permisos del carrito de reservas. Ejecutar UNA vez en la base ecommerce
-- (despues de 06_carrito.sql). Se puede repetir sin problema (INSERT IGNORE).
-- Crea el rol CLIENTE, le da acceso al catalogo y al carrito, y se lo asigna
-- a todos los usuarios que ya existen. Los usuarios nuevos lo reciben al
-- registrarse (ver Dao\Security\Security::newUsuario).
USE ecommerce;

INSERT IGNORE INTO roles (rolescod, rolesdsc, rolesest) VALUES ('CLIENTE', 'Cliente', 'ACT');
INSERT IGNORE INTO roles (rolescod, rolesdsc, rolesest) VALUES ('ADMIN', 'Administrador', 'ACT');

INSERT IGNORE INTO funciones (fncod, fndsc, fnest, fntyp) VALUES
    ('Controllers\\Cart\\Catalog', 'Controllers\\Cart\\Catalog', 'ACT', 'CTR'),
    ('Controllers\\Cart\\CartList', 'Controllers\\Cart\\CartList', 'ACT', 'CTR'),
    ('Controllers\\Cart\\CartForm', 'Controllers\\Cart\\CartForm', 'ACT', 'CTR'),
    ('Controllers\\Cart\\CartConfirm', 'Controllers\\Cart\\CartConfirm', 'ACT', 'CTR'),
    ('Menu_Cart_Catalog', 'Menu_Cart_Catalog', 'ACT', 'MNU'),
    ('Menu_Cart_CartList', 'Menu_Cart_CartList', 'ACT', 'MNU');

INSERT IGNORE INTO funciones_roles (rolescod, fncod, fnrolest, fnexp)
SELECT r.rolescod, f.fncod, 'ACT', '2099-12-31'
FROM roles r
INNER JOIN funciones f ON f.fncod IN (
    'Controllers\\Cart\\Catalog',
    'Controllers\\Cart\\CartList',
    'Controllers\\Cart\\CartForm',
    'Controllers\\Cart\\CartConfirm',
    'Menu_Cart_Catalog',
    'Menu_Cart_CartList'
)
WHERE r.rolescod IN ('CLIENTE', 'ADMIN');

INSERT IGNORE INTO roles_usuarios (usercod, rolescod, roleuserest, roleuserfch, roleuserexp)
SELECT usercod, 'CLIENTE', 'ACT', NOW(), '2099-12-31' FROM usuario;
