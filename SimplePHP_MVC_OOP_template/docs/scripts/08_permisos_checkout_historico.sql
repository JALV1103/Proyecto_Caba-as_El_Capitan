INSERT IGNORE INTO roles (rolescod, rolesdsc, rolesest) VALUES ('CLIENTE', 'Cliente', 'ACT');
INSERT IGNORE INTO roles (rolescod, rolesdsc, rolesest) VALUES ('ADMIN', 'Administrador', 'ACT');

INSERT IGNORE INTO funciones (fncod, fndsc, fnest, fntyp) VALUES
    ('Controllers\\Checkout\\Checkout', 'Controllers\\Checkout\\Checkout', 'ACT', 'CTR'),
    ('Controllers\\Checkout\\Accept', 'Controllers\\Checkout\\Accept', 'ACT', 'CTR'),
    ('Controllers\\Checkout\\Error', 'Controllers\\Checkout\\Error', 'ACT', 'CTR'),
    ('Controllers\\Checkout\\TransactionList', 'Controllers\\Checkout\\TransactionList', 'ACT', 'CTR'),
    ('Controllers\\Checkout\\TransactionDetail', 'Controllers\\Checkout\\TransactionDetail', 'ACT', 'CTR'),
    ('Controllers\\Checkout\\AllTransactions', 'Controllers\\Checkout\\AllTransactions', 'ACT', 'CTR'),
    ('Menu_Checkout_TransactionList', 'Menu_Checkout_TransactionList', 'ACT', 'MNU'),
    ('Menu_Mnt_Transactions', 'Menu_Mnt_Transactions', 'ACT', 'MNU');

INSERT IGNORE INTO funciones_roles (rolescod, fncod, fnrolest, fnexp)
SELECT 'CLIENTE', fncod, 'ACT', '2099-12-31'
FROM funciones
WHERE fncod IN (
    'Controllers\\Checkout\\Checkout',
    'Controllers\\Checkout\\Accept',
    'Controllers\\Checkout\\Error',
    'Controllers\\Checkout\\TransactionList',
    'Controllers\\Checkout\\TransactionDetail',
    'Menu_Checkout_TransactionList'
);

INSERT IGNORE INTO funciones_roles (rolescod, fncod, fnrolest, fnexp)
SELECT 'ADMIN', fncod, 'ACT', '2099-12-31'
FROM funciones
WHERE fncod IN (
    'Controllers\\Checkout\\AllTransactions',
    'Controllers\\Checkout\\TransactionDetail',
    'Menu_Mnt_Transactions'
);
