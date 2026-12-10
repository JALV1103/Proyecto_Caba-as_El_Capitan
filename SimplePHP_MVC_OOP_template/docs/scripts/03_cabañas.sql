CREATE TABLE cabanas (
    id_cabana INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    descripcion TEXT,

    capacidad_adultos INT NOT NULL,
    capacidad_ninos INT NOT NULL,
    capacidad_total INT NOT NULL,

    precio_adulto DECIMAL(10,2) NOT NULL,
    precio_nino DECIMAL(10,2) NOT NULL,

    estado ENUM('DISPONIBLE','MANTENIMIENTO')
        DEFAULT 'DISPONIBLE',

    fecha_creacion TIMESTAMP
        DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE reservas (
    id_reserva INT AUTO_INCREMENT PRIMARY KEY,

    usercod BIGINT(10) NOT NULL,
    id_cabana INT NOT NULL,

    adultos INT NOT NULL,
    ninos INT NOT NULL,

    fecha_entrada DATE NOT NULL,
    fecha_salida DATE NOT NULL,

    precio_adulto_reserva DECIMAL(10,2) NOT NULL,
    precio_nino_reserva DECIMAL(10,2) NOT NULL,

    total DECIMAL(10,2) NOT NULL,

    estado ENUM(
        'PENDIENTE',
        'CONFIRMADA',
        'CANCELADA',
        'FINALIZADA'
    ) DEFAULT 'PENDIENTE',

    fecha_reserva TIMESTAMP
        DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_reservas_usuario FOREIGN KEY (usercod)
        REFERENCES usuario(usercod),

    CONSTRAINT fk_reservas_cabana FOREIGN KEY (id_cabana)
        REFERENCES cabanas(id_cabana),

    CHECK (fecha_salida > fecha_entrada),
    CHECK (adultos > 0),
    CHECK (ninos >= 0)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE INDEX idx_reservas_usercod
ON reservas(usercod);

CREATE INDEX idx_cabana_fechas
ON reservas(id_cabana, fecha_entrada, fecha_salida);


