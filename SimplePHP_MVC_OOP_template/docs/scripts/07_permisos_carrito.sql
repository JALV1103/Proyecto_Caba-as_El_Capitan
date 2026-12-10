USE ecommerce;

INSERT IGNORE INTO roles (rolescod, rolesdsc, rolesest) VALUES ('CLIENTE', 'Cliente', 'ACT');

INSERT IGNORE INTO funciones (fncod, fndsc, fnest, fntyp) VALUES
    ('Controllers\\Cart\\Catalog', 'Controllers\\Cart\\Catalog', 'ACT', 'CTR'),
    ('Controllers\\Cart\\CartList', 'Controllers\\Cart\\CartList', 'ACT', 'CTR'),
    ('Controllers\\Cart\\CartForm', 'Controllers\\Cart\\CartForm', 'ACT', 'CTR'),
    ('Controllers\\Cart\\CartConfirm', 'Controllers\\Cart\\CartConfirm', 'ACT', 'CTR'),
    ('Controllers\\Cart\\MisReservas', 'Controllers\\Cart\\MisReservas', 'ACT', 'CTR'),
    ('Menu_Cart_Catalog', 'Menu_Cart_Catalog', 'ACT', 'MNU'),
    ('Menu_Cart_CartList', 'Menu_Cart_CartList', 'ACT', 'MNU'),
    ('Menu_Cart_Reservas', 'Menu_Cart_Reservas', 'ACT', 'MNU');

INSERT IGNORE INTO funciones_roles (rolescod, fncod, fnrolest, fnexp)
SELECT 'CLIENTE', fncod, 'ACT', '2099-12-31'
FROM funciones
WHERE fncod IN (
    'Controllers\\Cart\\Catalog',
    'Controllers\\Cart\\CartList',
    'Controllers\\Cart\\CartForm',
    'Controllers\\Cart\\CartConfirm',
    'Controllers\\Cart\\MisReservas',
    'Menu_Cart_Catalog',
    'Menu_Cart_CartList',
    'Menu_Cart_Reservas'
);
