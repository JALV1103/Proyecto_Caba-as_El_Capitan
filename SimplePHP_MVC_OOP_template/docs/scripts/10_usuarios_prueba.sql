USE `cabanas_el_capitan`;

-- Usuarios de prueba (requiere PWD_HASH = ChangeThisSecretAsap en parameters.env)
-- ADMIN:   admin@elcapitan.hn   / AdminCapitan2026!
-- CLIENTE: cliente@elcapitan.hn / ClienteCapitan2026!

INSERT IGNORE INTO `usuario` (
    `useremail`, `username`, `userphone`, `userpswd`,
    `userfching`, `userpswdest`, `userpswdexp`, `userest`,
    `useractcod`, `userpswdchg`, `usertipo`
) VALUES
(
    'admin@elcapitan.hn',
    'Administrador El Capitán',
    '+504 9999-0001',
    '$2y$10$nwTv2sWgLUuOrHZqzrSfSuBd4XrN9oLYyesXPJY5tGOq5pGSWPPEm',
    NOW(), 'ACT', '2099-12-31 00:00:00', 'ACT',
    SHA2('admin@elcapitan.hn', 256), NOW(), 'ADM'
),
(
    'cliente@elcapitan.hn',
    'Cliente Prueba El Capitán',
    '+504 9999-0002',
    '$2y$10$pDqsdOA7Z3FBO0VZvNAN8O4B14D20Tn8DuR9iocGqQ3.RLKqW4wCK',
    NOW(), 'ACT', '2099-12-31 00:00:00', 'ACT',
    SHA2('cliente@elcapitan.hn', 256), NOW(), 'PBL'
);

INSERT IGNORE INTO `roles_usuarios` (`usercod`, `rolescod`, `roleuserest`, `roleuserfch`, `roleuserexp`)
SELECT `usercod`, 'ADMIN', 'ACT', NOW(), '2099-12-31'
FROM `usuario` WHERE `useremail` = 'admin@elcapitan.hn';

INSERT IGNORE INTO `roles_usuarios` (`usercod`, `rolescod`, `roleuserest`, `roleuserfch`, `roleuserexp`)
SELECT `usercod`, 'CLIENTE', 'ACT', NOW(), '2099-12-31'
FROM `usuario` WHERE `useremail` = 'cliente@elcapitan.hn';
