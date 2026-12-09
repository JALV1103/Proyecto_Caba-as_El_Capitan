-- Carrito de compras de reservas de cabanas.
-- Ejecutar UNA vez en la base ecommerce (despues de 01_security.sql y 03_cabanas.sql).
USE ecommerce;

-- Un carrito ACTIVO por usuario. Al confirmar pasa a CONFIRMADO.
CREATE TABLE IF NOT EXISTS carritos (
    id_carrito INT AUTO_INCREMENT PRIMARY KEY,
    usercod BIGINT(10) NOT NULL,
    estado ENUM('ACTIVO', 'CONFIRMADO', 'ABANDONADO') NOT NULL DEFAULT 'ACTIVO',
    fecha_creacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_carrito_usuario (usercod, estado),
    CONSTRAINT carritos_user_fk FOREIGN KEY (usercod) REFERENCES usuario (usercod)
        ON DELETE NO ACTION ON UPDATE NO ACTION
) ENGINE = InnoDB DEFAULT CHARSET = utf8;

-- Cada linea del carrito es una cabana con sus fechas y huespedes.
-- Los precios se guardan al agregar la linea (precio por persona por noche).
CREATE TABLE IF NOT EXISTS carrito_items (
    id_item INT AUTO_INCREMENT PRIMARY KEY,
    id_carrito INT NOT NULL,
    id_cabana INT NOT NULL,
    fecha_entrada DATE NOT NULL,
    fecha_salida DATE NOT NULL,
    adultos INT NOT NULL,
    ninos INT NOT NULL DEFAULT 0,
    precio_adulto DECIMAL(10, 2) NOT NULL,
    precio_nino DECIMAL(10, 2) NOT NULL,
    noches INT NOT NULL,
    subtotal DECIMAL(12, 2) NOT NULL,
    fecha_agregado TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_item_carrito (id_carrito),
    INDEX idx_item_cabana (id_cabana, fecha_entrada, fecha_salida),
    CONSTRAINT carrito_items_carrito_fk FOREIGN KEY (id_carrito) REFERENCES carritos (id_carrito)
        ON DELETE CASCADE ON UPDATE NO ACTION,
    CONSTRAINT carrito_items_cabana_fk FOREIGN KEY (id_cabana) REFERENCES cabanas (id_cabana)
        ON DELETE CASCADE ON UPDATE NO ACTION,
    CHECK (fecha_salida > fecha_entrada),
    CHECK (adultos > 0),
    CHECK (ninos >= 0)
) ENGINE = InnoDB DEFAULT CHARSET = utf8;
