-- 002_seed.sql

SET NAMES utf8mb4;
SET time_zone = '+00:00';

START TRANSACTION;

INSERT INTO departamentos (id, nombre) VALUES
  (1, 'Antioquia'),
  (2, 'Cundinamarca'),
  (3, 'Valle del Cauca'),
  (4, 'Atlántico'),
  (5, 'Santander');

INSERT INTO municipios (id, departamento_id, nombre) VALUES
  (1, 1, 'Medellín'),
  (2, 1, 'Envigado'),
  (3, 2, 'Bogotá'),
  (4, 2, 'Soacha'),
  (5, 3, 'Cali'),
  (6, 3, 'Palmira'),
  (7, 4, 'Barranquilla'),
  (8, 4, 'Soledad'),
  (9, 5, 'Bucaramanga'),
  (10, 5, 'Floridablanca');

INSERT INTO tipos_documento (id, nombre) VALUES
  (1, 'CC'),
  (2, 'CE');

INSERT INTO genero (id, nombre) VALUES
  (1, 'Masculino'),
  (2, 'Femenino');

INSERT INTO users (id, email, nombre, password, role) VALUES
  (1, 'admin@sihos.local', 'Administrador', '1234567890', 'admin');

INSERT INTO paciente (
  id, tipo_documento_id, numero_documento,
  nombre1, nombre2, apellido1, apellido2,
  genero_id, departamento_id, municipio_id,
  correo, foto_url
) VALUES
  (1, 1, '100000001', 'Juan', NULL, 'Pérez', NULL, 1, 1, 1, 'juan.perez@example.com', NULL),
  (2, 1, '100000002', 'María', 'Elena', 'Gómez', 'Ruiz', 2, 2, 3, 'maria.gomez@example.com', NULL),
  (3, 2, 'CE9000001', 'Carlos', NULL, 'Ramírez', 'López', 1, 3, 5, 'carlos.ramirez@example.com', NULL),
  (4, 1, '100000003', 'Ana', NULL, 'Martínez', 'Díaz', 2, 4, 7, 'ana.martinez@example.com', NULL),
  (5, 1, '100000004', 'Luis', 'Fernando', 'Suárez', NULL, 1, 5, 9, 'luis.suarez@example.com', NULL);

COMMIT;

