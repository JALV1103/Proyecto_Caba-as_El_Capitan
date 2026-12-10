CREATE SCHEMA IF NOT EXISTS `cabanas_el_capitan` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `cabanas_el_capitan`;

CREATE TABLE IF NOT EXISTS `usuario` (
    `usercod` bigint(10) NOT NULL AUTO_INCREMENT,
    `useremail` varchar(80) DEFAULT NULL,
    `username` varchar(80) DEFAULT NULL,
    `userphone` varchar(20) DEFAULT NULL,
    `userpswd` varchar(128) DEFAULT NULL,
    `userfching` datetime DEFAULT NULL,
    `userpswdest` char(3) DEFAULT NULL,
    `userpswdexp` datetime DEFAULT NULL,
    `userest` char(3) DEFAULT NULL,
    `useractcod` varchar(128) DEFAULT NULL,
    `userpswdchg` varchar(128) DEFAULT NULL,
    `usertipo` char(3) DEFAULT NULL,
    PRIMARY KEY (`usercod`),
    UNIQUE KEY `useremail_UNIQUE` (`useremail`),
    KEY `usertipo` (`usertipo`, `useremail`, `usercod`, `userest`)
) ENGINE = InnoDB AUTO_INCREMENT = 1 DEFAULT CHARSET = utf8mb4;

CREATE TABLE IF NOT EXISTS `roles` (
    `rolescod` varchar(128) NOT NULL,
    `rolesdsc` varchar(45) DEFAULT NULL,
    `rolesest` char(3) DEFAULT NULL,
    PRIMARY KEY (`rolescod`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE IF NOT EXISTS `roles_usuarios` (
    `usercod` bigint(10) NOT NULL,
    `rolescod` varchar(128) NOT NULL,
    `roleuserest` char(3) DEFAULT NULL,
    `roleuserfch` datetime DEFAULT NULL,
    `roleuserexp` datetime DEFAULT NULL,
    PRIMARY KEY (`usercod`, `rolescod`),
    KEY `rol_usuario_key_idx` (`rolescod`),
    CONSTRAINT `rol_usuario_key` FOREIGN KEY (`rolescod`) REFERENCES `roles` (`rolescod`) ON DELETE NO ACTION ON UPDATE NO ACTION,
    CONSTRAINT `usuario_rol_key` FOREIGN KEY (`usercod`) REFERENCES `usuario` (`usercod`) ON DELETE NO ACTION ON UPDATE NO ACTION
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE IF NOT EXISTS `funciones` (
    `fncod` varchar(255) NOT NULL,
    `fndsc` varchar(255) DEFAULT NULL,
    `fnest` char(3) DEFAULT NULL,
    `fntyp` char(3) DEFAULT NULL,
    PRIMARY KEY (`fncod`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE IF NOT EXISTS `funciones_roles` (
    `rolescod` varchar(128) NOT NULL,
    `fncod` varchar(255) NOT NULL,
    `fnrolest` char(3) DEFAULT NULL,
    `fnexp` datetime DEFAULT NULL,
    PRIMARY KEY (`rolescod`, `fncod`),
    KEY `rol_funcion_key_idx` (`fncod`),
    CONSTRAINT `funcion_rol_key` FOREIGN KEY (`rolescod`) REFERENCES `roles` (`rolescod`) ON DELETE NO ACTION ON UPDATE NO ACTION,
    CONSTRAINT `rol_funcion_key` FOREIGN KEY (`fncod`) REFERENCES `funciones` (`fncod`) ON DELETE NO ACTION ON UPDATE NO ACTION
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE IF NOT EXISTS `bitacora` (
    `bitacoracod` int(11) NOT NULL AUTO_INCREMENT,
    `bitacorafch` datetime DEFAULT NULL,
    `bitprograma` varchar(255) DEFAULT NULL,
    `bitdescripcion` varchar(255) DEFAULT NULL,
    `bitobservacion` mediumtext,
    `bitTipo` char(3) DEFAULT NULL,
    `bitusuario` bigint(18) DEFAULT NULL,
    PRIMARY KEY (`bitacoracod`)
) ENGINE = InnoDB AUTO_INCREMENT = 1 DEFAULT CHARSET = utf8mb4;

CREATE TABLE IF NOT EXISTS `cabanas` (
    `id_cabana` INT AUTO_INCREMENT PRIMARY KEY,
    `numero_cabana` INT NULL UNIQUE,
    `nombre` VARCHAR(100) NOT NULL,
    `descripcion` TEXT,
    `imagen` VARCHAR(255) NULL DEFAULT 'area_social_1.jpg',
    `capacidad_adultos` INT NOT NULL,
    `capacidad_ninos` INT NOT NULL,
    `capacidad_total` INT NOT NULL,
    `precio_adulto` DECIMAL(10, 2) NOT NULL,
    `precio_nino` DECIMAL(10, 2) NOT NULL,
    `estado` ENUM('DISPONIBLE', 'MANTENIMIENTO') DEFAULT 'DISPONIBLE',
    `fecha_creacion` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE IF NOT EXISTS `reservas` (
    `id_reserva` INT AUTO_INCREMENT PRIMARY KEY,
    `usercod` BIGINT(10) NOT NULL,
    `id_cabana` INT NOT NULL,
    `adultos` INT NOT NULL,
    `ninos` INT NOT NULL,
    `fecha_entrada` DATE NOT NULL,
    `fecha_salida` DATE NOT NULL,
    `precio_adulto_reserva` DECIMAL(10, 2) NOT NULL,
    `precio_nino_reserva` DECIMAL(10, 2) NOT NULL,
    `total` DECIMAL(10, 2) NOT NULL,
    `estado` ENUM('PENDIENTE', 'CONFIRMADA', 'CANCELADA', 'FINALIZADA') DEFAULT 'PENDIENTE',
    `fecha_reserva` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_reservas_usercod` (`usercod`),
    CONSTRAINT `reservas_user_fk` FOREIGN KEY (`usercod`) REFERENCES `usuario`(`usercod`),
    CONSTRAINT `reservas_cabana_fk` FOREIGN KEY (`id_cabana`) REFERENCES `cabanas`(`id_cabana`),
    CHECK (`fecha_salida` > `fecha_entrada`),
    CHECK (`adultos` > 0),
    CHECK (`ninos` >= 0)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE INDEX `idx_cabana_fechas` ON `reservas`(`id_cabana`, `fecha_entrada`, `fecha_salida`);

CREATE TABLE IF NOT EXISTS `carritos` (
    `id_carrito` INT AUTO_INCREMENT PRIMARY KEY,
    `usercod` BIGINT(10) NOT NULL,
    `estado` ENUM('ACTIVO', 'CONFIRMADO', 'ABANDONADO') NOT NULL DEFAULT 'ACTIVO',
    `fecha_creacion` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_actualizacion` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_carrito_usuario` (`usercod`, `estado`),
    CONSTRAINT `carritos_user_fk` FOREIGN KEY (`usercod`) REFERENCES `usuario` (`usercod`) ON DELETE NO ACTION ON UPDATE NO ACTION
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE IF NOT EXISTS `carrito_items` (
    `id_item` INT AUTO_INCREMENT PRIMARY KEY,
    `id_carrito` INT NOT NULL,
    `id_cabana` INT NOT NULL,
    `fecha_entrada` DATE NOT NULL,
    `fecha_salida` DATE NOT NULL,
    `adultos` INT NOT NULL,
    `ninos` INT NOT NULL DEFAULT 0,
    `precio_adulto` DECIMAL(10, 2) NOT NULL,
    `precio_nino` DECIMAL(10, 2) NOT NULL,
    `noches` INT NOT NULL,
    `subtotal` DECIMAL(12, 2) NOT NULL,
    `fecha_agregado` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_item_carrito` (`id_carrito`),
    INDEX `idx_item_cabana` (`id_cabana`, `fecha_entrada`, `fecha_salida`),
    CONSTRAINT `carrito_items_carrito_fk` FOREIGN KEY (`id_carrito`) REFERENCES `carritos` (`id_carrito`) ON DELETE CASCADE ON UPDATE NO ACTION,
    CONSTRAINT `carrito_items_cabana_fk` FOREIGN KEY (`id_cabana`) REFERENCES `cabanas` (`id_cabana`) ON DELETE CASCADE ON UPDATE NO ACTION,
    CHECK (`fecha_salida` > `fecha_entrada`),
    CHECK (`adultos` > 0),
    CHECK (`ninos` >= 0)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE IF NOT EXISTS `transactions` (
    `transactionId` INT(11) NOT NULL AUTO_INCREMENT,
    `usercod` BIGINT(10) NOT NULL,
    `referenceId` VARCHAR(64) NOT NULL,
    `paypalOrderId` VARCHAR(64) NOT NULL,
    `paypalCaptureId` VARCHAR(64) DEFAULT NULL,
    `paymentGateway` VARCHAR(32) NOT NULL DEFAULT 'PAYPAL',
    `status` VARCHAR(32) NOT NULL,
    `currency` CHAR(3) NOT NULL DEFAULT 'USD',
    `subtotal` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `taxTotal` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `totalAmount` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `payerName` VARCHAR(160) DEFAULT NULL,
    `payerEmail` VARCHAR(160) DEFAULT NULL,
    `rawResponse` LONGTEXT DEFAULT NULL,
    `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updatedAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`transactionId`),
    UNIQUE KEY `transactions_reference_uq` (`referenceId`),
    UNIQUE KEY `transactions_paypal_order_uq` (`paypalOrderId`),
    INDEX `transactions_user_idx` (`usercod`, `createdAt`),
    CONSTRAINT `transactions_user_fk` FOREIGN KEY (`usercod`) REFERENCES `usuario` (`usercod`) ON DELETE NO ACTION ON UPDATE NO ACTION
) ENGINE = InnoDB AUTO_INCREMENT = 1 DEFAULT CHARSET = utf8mb4;

CREATE TABLE IF NOT EXISTS `transaction_items` (
    `itemId` INT(11) NOT NULL AUTO_INCREMENT,
    `transactionId` INT(11) NOT NULL,
    `productId` INT(11) DEFAULT NULL,
    `itemSku` VARCHAR(64) NOT NULL,
    `itemName` VARCHAR(255) NOT NULL,
    `itemDescription` VARCHAR(255) DEFAULT NULL,
    `unitPrice` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `unitTax` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `quantity` INT(5) NOT NULL DEFAULT 1,
    `lineTotal` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    PRIMARY KEY (`itemId`),
    INDEX `transaction_items_tx_idx` (`transactionId`),
    INDEX `transaction_items_product_idx` (`productId`),
    CONSTRAINT `transaction_items_tx_fk` FOREIGN KEY (`transactionId`) REFERENCES `transactions` (`transactionId`) ON DELETE CASCADE ON UPDATE NO ACTION
) ENGINE = InnoDB AUTO_INCREMENT = 1 DEFAULT CHARSET = utf8mb4;

INSERT IGNORE INTO `roles` (`rolescod`, `rolesdsc`, `rolesest`) VALUES
    ('ADMIN', 'Administrador', 'ACT'),
    ('CLIENTE', 'Cliente', 'ACT');

INSERT IGNORE INTO `funciones` (`fncod`, `fndsc`, `fnest`, `fntyp`) VALUES
    ('Controllers\\Mnt\\Cabanas\\CabanaList', 'Controllers\\Mnt\\Cabanas\\CabanaList', 'ACT', 'CTR'),
    ('Controllers\\Mnt\\Cabanas\\CabanaForm', 'Controllers\\Mnt\\Cabanas\\CabanaForm', 'ACT', 'CTR'),
    ('Controllers\\Mnt\\Cabanas\\ReservasList', 'Controllers\\Mnt\\Cabanas\\ReservasList', 'ACT', 'CTR'),
    ('Controllers\\Mnt\\Cabanas\\INS', 'Controllers\\Mnt\\Cabanas\\INS', 'ACT', 'FNC'),
    ('Controllers\\Mnt\\Cabanas\\DSP', 'Controllers\\Mnt\\Cabanas\\DSP', 'ACT', 'FNC'),
    ('Controllers\\Mnt\\Cabanas\\UPD', 'Controllers\\Mnt\\Cabanas\\UPD', 'ACT', 'FNC'),
    ('Controllers\\Mnt\\Cabanas\\DEL', 'Controllers\\Mnt\\Cabanas\\DEL', 'ACT', 'FNC'),
    ('Menu_Mnt_Cabanas', 'Menu_Mnt_Cabanas', 'ACT', 'MNU'),
    ('Menu_Mnt_Reservas', 'Menu_Mnt_Reservas', 'ACT', 'MNU'),
    ('Controllers\\Cart\\Catalog', 'Controllers\\Cart\\Catalog', 'ACT', 'CTR'),
    ('Controllers\\Cart\\CartList', 'Controllers\\Cart\\CartList', 'ACT', 'CTR'),
    ('Controllers\\Cart\\CartForm', 'Controllers\\Cart\\CartForm', 'ACT', 'CTR'),
    ('Controllers\\Cart\\CartConfirm', 'Controllers\\Cart\\CartConfirm', 'ACT', 'CTR'),
    ('Controllers\\Cart\\MisReservas', 'Controllers\\Cart\\MisReservas', 'ACT', 'CTR'),
    ('Menu_Cart_Catalog', 'Menu_Cart_Catalog', 'ACT', 'MNU'),
    ('Menu_Cart_CartList', 'Menu_Cart_CartList', 'ACT', 'MNU'),
    ('Menu_Cart_Reservas', 'Menu_Cart_Reservas', 'ACT', 'MNU'),
    ('Controllers\\Checkout\\Checkout', 'Controllers\\Checkout\\Checkout', 'ACT', 'CTR'),
    ('Controllers\\Checkout\\Accept', 'Controllers\\Checkout\\Accept', 'ACT', 'CTR'),
    ('Controllers\\Checkout\\Error', 'Controllers\\Checkout\\Error', 'ACT', 'CTR'),
    ('Controllers\\Checkout\\TransactionList', 'Controllers\\Checkout\\TransactionList', 'ACT', 'CTR'),
    ('Controllers\\Checkout\\TransactionDetail', 'Controllers\\Checkout\\TransactionDetail', 'ACT', 'CTR'),
    ('Controllers\\Checkout\\AllTransactions', 'Controllers\\Checkout\\AllTransactions', 'ACT', 'CTR'),
    ('Controllers\\Mnt\\Users\\AdminUsers', 'Controllers\\Mnt\\Users\\AdminUsers', 'ACT', 'CTR'),
    ('Menu_Checkout_TransactionList', 'Menu_Checkout_TransactionList', 'ACT', 'MNU'),
    ('Menu_Mnt_Transactions', 'Menu_Mnt_Transactions', 'ACT', 'MNU'),
    ('Menu_Mnt_AdminUsers', 'Menu_Mnt_AdminUsers', 'ACT', 'MNU');

INSERT IGNORE INTO `funciones_roles` (`rolescod`, `fncod`, `fnrolest`, `fnexp`)
SELECT 'ADMIN', `fncod`, 'ACT', '2099-12-31' FROM `funciones`
WHERE `fncod` IN (
    'Controllers\\Mnt\\Cabanas\\CabanaList',
    'Controllers\\Mnt\\Cabanas\\CabanaForm',
    'Controllers\\Mnt\\Cabanas\\ReservasList',
    'Controllers\\Mnt\\Cabanas\\INS',
    'Controllers\\Mnt\\Cabanas\\DSP',
    'Controllers\\Mnt\\Cabanas\\UPD',
    'Controllers\\Mnt\\Cabanas\\DEL',
    'Controllers\\Mnt\\Users\\AdminUsers',
    'Controllers\\Checkout\\AllTransactions',
    'Controllers\\Checkout\\TransactionDetail',
    'Menu_Mnt_Cabanas',
    'Menu_Mnt_Reservas',
    'Menu_Mnt_Transactions',
    'Menu_Mnt_AdminUsers'
);

INSERT IGNORE INTO `funciones_roles` (`rolescod`, `fncod`, `fnrolest`, `fnexp`)
SELECT 'CLIENTE', `fncod`, 'ACT', '2099-12-31' FROM `funciones`
WHERE `fncod` IN (
    'Controllers\\Cart\\Catalog',
    'Controllers\\Cart\\CartList',
    'Controllers\\Cart\\CartForm',
    'Controllers\\Cart\\CartConfirm',
    'Controllers\\Cart\\MisReservas',
    'Controllers\\Checkout\\Checkout',
    'Controllers\\Checkout\\Accept',
    'Controllers\\Checkout\\Error',
    'Controllers\\Checkout\\TransactionList',
    'Controllers\\Checkout\\TransactionDetail',
    'Menu_Cart_Catalog',
    'Menu_Cart_CartList',
    'Menu_Cart_Reservas',
    'Menu_Checkout_TransactionList'
);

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
