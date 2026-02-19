-- ============================================================
--  Sistema de Autenticación OTP — Esquema de Base de Datos
--  Motor: InnoDB | Charset: utf8mb4
-- ============================================================

CREATE DATABASE IF NOT EXISTS otp_auth
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE otp_auth;

-- ------------------------------------------------------------
-- Tabla: users
--   RF-01 Registro · RF-02 Encriptación · RF-03 Validación
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id            INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    email         VARCHAR(255)    NOT NULL,
    password_hash VARCHAR(255)    NOT NULL,
    created_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Tabla: otp_codes
--   RF-04 Generación · RF-05 Caducidad · RF-06 Almacenamiento
--   RF-08 Verificación · RF-09 Consumo
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS otp_codes (
    id         INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED    NOT NULL,
    code       CHAR(6)         NOT NULL,
    expires_at DATETIME        NOT NULL,
    used       TINYINT(1)      NOT NULL DEFAULT 0,
    created_at DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_otp_user_id (user_id),
    CONSTRAINT fk_otp_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Tabla: audit_logs
--   RF-11 Registro de Eventos · RF-12 Bloqueo por Fuerza Bruta
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS audit_logs (
    id         INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED    NULL,          -- NULL en intentos de email inexistente
    action     VARCHAR(100)    NOT NULL,      -- Ej: 'LOGIN_ATTEMPT_FAILED'
    ip_address VARCHAR(45)     NOT NULL,      -- Soporta IPv4 e IPv6
    details    TEXT            NULL,
    created_at DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_audit_user_id  (user_id),
    KEY idx_audit_action   (action),
    KEY idx_audit_ip_time  (ip_address, created_at),
    CONSTRAINT fk_audit_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
