USE `cabanas_el_capitan`;

-- Permiso exclusivo para que solo el rol ADMIN pueda acceder a crear cuentas de administrador.
INSERT IGNORE INTO `funciones` (`fncod`, `fndsc`, `fnest`, `fntyp`) VALUES
    ('Controllers\\Mnt\\Users\\AdminUsers', 'Controllers\\Mnt\\Users\\AdminUsers', 'ACT', 'CTR'),
    ('Menu_Mnt_AdminUsers', 'Menu_Mnt_AdminUsers', 'ACT', 'MNU');

INSERT IGNORE INTO `funciones_roles` (`rolescod`, `fncod`, `fnrolest`, `fnexp`)
SELECT 'ADMIN', `fncod`, 'ACT', '2099-12-31'
FROM `funciones`
WHERE `fncod` IN (
    'Controllers\\Mnt\\Users\\AdminUsers',
    'Menu_Mnt_AdminUsers'
);
