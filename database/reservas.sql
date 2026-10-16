-- Prueba técnica: gestión de reservas
-- Para importar: mysql -u root -p < database/reservas.sql

CREATE DATABASE IF NOT EXISTS reservas
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE reservas;

DROP TABLE IF EXISTS reserva_evento;
DROP TABLE IF EXISTS reserva;

CREATE TABLE reserva (
    id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre_huesped      VARCHAR(150) NOT NULL,
    email_huesped       VARCHAR(255) NOT NULL,
    nombre_alojamiento  VARCHAR(150) NOT NULL,
    fecha_entrada       DATE NOT NULL,
    fecha_salida        DATE NOT NULL,
    estado              ENUM('pendiente', 'confirmada', 'cancelada') NOT NULL DEFAULT 'pendiente',
    importe             DECIMAL(10,2) NOT NULL,
    notas               TEXT NULL,
    fecha_creacion      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_reserva_estado (estado),
    INDEX idx_reserva_fechas (fecha_entrada, fecha_salida),
    INDEX idx_reserva_huesped (nombre_huesped),
    CONSTRAINT chk_reserva_fechas CHECK (fecha_salida > fecha_entrada),
    CONSTRAINT chk_reserva_importe CHECK (importe >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE reserva_evento (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    reserva_id      INT UNSIGNED NOT NULL,
    tipo            VARCHAR(50) NOT NULL,
    descripcion     VARCHAR(255) NOT NULL,
    fecha_creacion  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_evento_reserva (reserva_id),
    CONSTRAINT fk_evento_reserva
        FOREIGN KEY (reserva_id) REFERENCES reserva (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- Datos de ejemplo
-- ---------------------------------------------------------------

INSERT INTO reserva
    (id, nombre_huesped, email_huesped, nombre_alojamiento, fecha_entrada, fecha_salida, estado, importe, notas, fecha_creacion)
VALUES
    (1,  'Lucía Fernández Gómez', 'lucia.fernandez@example.com', 'Hotel Plaza Mayor',          '2026-08-10', '2026-08-15', 'confirmada', 425.00, 'Habitación doble con vistas',  '2026-07-02 10:15:00'),
    (2,  'Javier García Muñoz',   'javier.garcia@example.com',   'Casa Rural La Vera',         '2026-09-04', '2026-09-07', 'confirmada', 270.50, NULL,                              '2026-08-12 18:40:00'),
    (3,  'María José García Pérez','mj.garcia@example.com',      'Apartamentos Sierra de Gata','2026-11-20', '2026-11-23', 'pendiente',  310.00, 'Llegada tardía, pide cuna',   '2026-10-05 09:05:00'),
    (4,  'Andrés Núñez Ibáñez',   'andres.nunez@example.com',    'Hotel Plaza Mayor',          '2026-12-04', '2026-12-08', 'confirmada', 560.00, 'Puente de diciembre',         '2026-10-01 12:30:00'),
    (5,  'Carla Rodríguez Sanz',  'carla.rodriguez@example.com', 'Hotel Mérida Romana',        '2026-10-25', '2026-10-27', 'cancelada',  180.00, 'Cancelada por enfermedad',    '2026-09-20 16:20:00'),
    (6,  'Pablo Martín Díaz',     'pablo.martin@example.com',    'Casa Rural La Vera',         '2026-12-26', '2027-01-02', 'pendiente',  840.00, 'Estancia de fin de año',      '2026-10-10 20:10:00'),
    (7,  'Elena Torres Vidal',    'elena.torres@example.com',    'Apartamentos Sierra de Gata','2026-10-30', '2026-11-02', 'confirmada', 295.75, 'Puente de Todos los Santos', '2026-10-08 11:00:00'),
    (8,  'Sergio Blanco Ortega',  'sergio.blanco@example.com',   'Hotel Mérida Romana',        '2026-09-18', '2026-09-20', 'cancelada',  195.00, NULL,                              '2026-08-30 08:45:00'),
    (9,  'Irene Castillo Ramos',  'irene.castillo@example.com',  'Hotel Plaza Mayor',          '2027-01-15', '2027-01-18', 'pendiente',  390.00, NULL,                              '2026-10-14 17:25:00'),
    (10, 'Daniel O''Connor Ruiz', 'daniel.oconnor@example.com',  'Casa Rural La Vera',         '2026-11-06', '2026-11-09', 'confirmada', 255.00, 'Incluye desayuno',            '2026-10-12 13:50:00');

INSERT INTO reserva_evento
    (reserva_id, tipo, descripcion, fecha_creacion)
VALUES
    (1,  'creada',     'Reserva creada',      '2026-07-02 10:15:00'),
    (1,  'confirmada', 'Reserva confirmada',  '2026-07-02 11:30:00'),
    (2,  'creada',     'Reserva creada',      '2026-08-12 18:40:00'),
    (2,  'confirmada', 'Reserva confirmada',  '2026-08-13 09:10:00'),
    (3,  'creada',     'Reserva creada',      '2026-10-05 09:05:00'),
    (4,  'creada',     'Reserva creada',      '2026-10-01 12:30:00'),
    (4,  'confirmada', 'Reserva confirmada',  '2026-10-02 10:00:00'),
    (5,  'creada',     'Reserva creada',      '2026-09-20 16:20:00'),
    (5,  'cancelada',  'Reserva cancelada',   '2026-10-15 08:00:00'),
    (6,  'creada',     'Reserva creada',      '2026-10-10 20:10:00'),
    (7,  'creada',     'Reserva creada',      '2026-10-08 11:00:00'),
    (7,  'confirmada', 'Reserva confirmada',  '2026-10-08 15:45:00'),
    (8,  'creada',     'Reserva creada',      '2026-08-30 08:45:00'),
    (8,  'confirmada', 'Reserva confirmada',  '2026-08-31 12:00:00'),
    (8,  'cancelada',  'Reserva cancelada',   '2026-09-10 19:30:00'),
    (9,  'creada',     'Reserva creada',      '2026-10-14 17:25:00'),
    (10, 'creada',     'Reserva creada',      '2026-10-12 13:50:00'),
    (10, 'confirmada', 'Reserva confirmada',  '2026-10-12 16:20:00');