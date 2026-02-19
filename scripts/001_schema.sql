-- 001_schema.sql
-- MySQL 8+ / InnoDB / utf8mb4

SET NAMES utf8mb4;
SET time_zone = '+00:00';

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS paciente;
DROP TABLE IF EXISTS municipios;
DROP TABLE IF EXISTS departamentos;
DROP TABLE IF EXISTS tipos_documento;
DROP TABLE IF EXISTS genero;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE departamentos (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(120) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_departamentos_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE municipios (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  departamento_id BIGINT UNSIGNED NOT NULL,
  nombre VARCHAR(120) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_municipios_depto_nombre (departamento_id, nombre),
  KEY idx_municipios_departamento_id (departamento_id),
  CONSTRAINT fk_municipios_departamentos
    FOREIGN KEY (departamento_id) REFERENCES departamentos(id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tipos_documento (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(80) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_tipos_documento_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE genero (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(80) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_genero_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  email VARCHAR(254) NOT NULL,
  nombre VARCHAR(150) NOT NULL,
  password VARCHAR(255) NOT NULL,
  role VARCHAR(40) NOT NULL DEFAULT 'admin',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE paciente (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tipo_documento_id BIGINT UNSIGNED NOT NULL,
  numero_documento VARCHAR(30) NOT NULL,
  nombre1 VARCHAR(80) NOT NULL,
  nombre2 VARCHAR(80) NULL,
  apellido1 VARCHAR(80) NOT NULL,
  apellido2 VARCHAR(80) NULL,
  genero_id BIGINT UNSIGNED NOT NULL,
  departamento_id BIGINT UNSIGNED NOT NULL,
  municipio_id BIGINT UNSIGNED NOT NULL,
  correo VARCHAR(254) NOT NULL,
  foto_url VARCHAR(512) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_paciente_tipo_numero (tipo_documento_id, numero_documento),
  UNIQUE KEY uk_paciente_correo (correo),
  KEY idx_paciente_genero_id (genero_id),
  KEY idx_paciente_departamento_id (departamento_id),
  KEY idx_paciente_municipio_id (municipio_id),
  CONSTRAINT fk_paciente_tipos_documento
    FOREIGN KEY (tipo_documento_id) REFERENCES tipos_documento(id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT fk_paciente_genero
    FOREIGN KEY (genero_id) REFERENCES genero(id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT fk_paciente_departamentos
    FOREIGN KEY (departamento_id) REFERENCES departamentos(id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT fk_paciente_municipios
    FOREIGN KEY (municipio_id) REFERENCES municipios(id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

