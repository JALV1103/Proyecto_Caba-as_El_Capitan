-- Propuesta de estructura para guardar pagos realizados en Pasarela
-- y consultar el Histórico de Transacciones por usuario.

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
    CONSTRAINT `transactions_user_fk`
        FOREIGN KEY (`usercod`) REFERENCES `usuario` (`usercod`)
        ON DELETE NO ACTION ON UPDATE NO ACTION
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
    CONSTRAINT `transaction_items_tx_fk`
        FOREIGN KEY (`transactionId`) REFERENCES `transactions` (`transactionId`)
        ON DELETE CASCADE ON UPDATE NO ACTION
) ENGINE = InnoDB AUTO_INCREMENT = 1 DEFAULT CHARSET = utf8mb4;
