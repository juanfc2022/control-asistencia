-- Script de creación de base de datos y datos iniciales
-- Motor: MySQL / MariaDB (compatible con XAMPP / Laragon)

SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS asistencia_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE asistencia_db;

-- Tabla de estudiantes o participantes
CREATE TABLE IF NOT EXISTS estudiantes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    documento VARCHAR(20) NOT NULL UNIQUE,
    nombre_completo VARCHAR(120) NOT NULL,
    grupo VARCHAR(50) NOT NULL,
    estado TINYINT(1) DEFAULT 1
) ENGINE=InnoDB;

-- Tabla de registros diarios de asistencia
CREATE TABLE IF NOT EXISTS asistencias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    estudiante_id INT NOT NULL,
    fecha DATE NOT NULL,
    estado ENUM('Presente', 'Ausente', 'Tarde', 'Excusa') NOT NULL,
    observacion VARCHAR(255) DEFAULT NULL,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (estudiante_id) REFERENCES estudiantes(id) ON DELETE CASCADE,
    UNIQUE KEY registro_unico (estudiante_id, fecha)
) ENGINE=InnoDB;

-- Datos de prueba para iniciar el sistema
INSERT IGNORE INTO estudiantes (documento, nombre_completo, grupo) VALUES
('102030401', 'Camila Andrea Gómez', 'Desarrollo Web - Mañana'),
('102030402', 'Mateo Restrepo Vélez', 'Desarrollo Web - Mañana'),
('102030403', 'Valeria Muñoz Cardona', 'Desarrollo Web - Mañana'),
('102030404', 'Sebastián Ortiz Palacio', 'Desarrollo Web - Mañana'),
('102030405', 'Mariana Quintero Ríos', 'Desarrollo Web - Mañana'),
('102030406', 'Daniel Esteban Londoño', 'Desarrollo Web - Mañana');
