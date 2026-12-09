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
);

CREATE TABLE clientes (
    id_cliente INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    correo VARCHAR(150) UNIQUE NOT NULL,
    telefono VARCHAR(20),

    fecha_registro TIMESTAMP
        DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE reservas (
    id_reserva INT AUTO_INCREMENT PRIMARY KEY,

    id_cliente INT NOT NULL,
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

    FOREIGN KEY (id_cliente)
        REFERENCES clientes(id_cliente),

    FOREIGN KEY (id_cabana)
        REFERENCES cabanas(id_cabana),

    CHECK (fecha_salida > fecha_entrada),
    CHECK (adultos > 0),
    CHECK (ninos >= 0)
);

CREATE INDEX idx_cabana_fechas
ON reservas(id_cabana, fecha_entrada, fecha_salida);


