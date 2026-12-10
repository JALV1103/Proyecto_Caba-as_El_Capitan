USE ecommerce;
SET @correo = 'su_correo@ejemplo.com';

INSERT IGNORE INTO roles (rolescod, rolesdsc, rolesest) VALUES ('ADMIN', 'Administrador', 'ACT');

INSERT IGNORE INTO funciones (fncod, fndsc, fnest, fntyp) VALUES
    ('Controllers\\Mnt\\Cabanas\\CabanaList', 'Controllers\\Mnt\\Cabanas\\CabanaList', 'ACT', 'CTR'),
    ('Controllers\\Mnt\\Cabanas\\CabanaForm', 'Controllers\\Mnt\\Cabanas\\CabanaForm', 'ACT', 'CTR'),
    ('Controllers\\Mnt\\Cabanas\\ReservasList', 'Controllers\\Mnt\\Cabanas\\ReservasList', 'ACT', 'CTR'),
    ('Controllers\\Mnt\\Cabanas\\INS', 'Controllers\\Mnt\\Cabanas\\INS', 'ACT', 'FNC'),
    ('Controllers\\Mnt\\Cabanas\\DSP', 'Controllers\\Mnt\\Cabanas\\DSP', 'ACT', 'FNC'),
    ('Controllers\\Mnt\\Cabanas\\UPD', 'Controllers\\Mnt\\Cabanas\\UPD', 'ACT', 'FNC'),
    ('Controllers\\Mnt\\Cabanas\\DEL', 'Controllers\\Mnt\\Cabanas\\DEL', 'ACT', 'FNC'),
    ('Menu_Mnt_Cabanas', 'Menu_Mnt_Cabanas', 'ACT', 'MNU'),
    ('Menu_Mnt_Reservas', 'Menu_Mnt_Reservas', 'ACT', 'MNU');

INSERT IGNORE INTO funciones_roles (rolescod, fncod, fnrolest, fnexp)
SELECT 'ADMIN', fncod, 'ACT', '2099-12-31'
FROM funciones
WHERE fncod IN (
    'Controllers\\Mnt\\Cabanas\\CabanaList',
    'Controllers\\Mnt\\Cabanas\\CabanaForm',
    'Controllers\\Mnt\\Cabanas\\ReservasList',
    'Controllers\\Mnt\\Cabanas\\INS',
    'Controllers\\Mnt\\Cabanas\\DSP',
    'Controllers\\Mnt\\Cabanas\\UPD',
    'Controllers\\Mnt\\Cabanas\\DEL',
    'Menu_Mnt_Cabanas',
    'Menu_Mnt_Reservas'
);

INSERT IGNORE INTO roles_usuarios (usercod, rolescod, roleuserest, roleuserfch, roleuserexp)
SELECT usercod, 'ADMIN', 'ACT', NOW(), '2099-12-31' FROM usuario WHERE useremail = @correo;
