-- Migration para Rate Limiting
-- Fecha: 2025-12-04
-- Descripción: Tabla para rastrear intentos de login y prevenir fuerza bruta

CREATE TABLE IF NOT EXISTS login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    identifier VARCHAR(255) NOT NULL COMMENT 'IP address o username',
    attempt_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    success TINYINT(1) DEFAULT 0 COMMENT '1 = éxito, 0 = fallido',
    INDEX idx_identifier_time (identifier, attempt_time),
    INDEX idx_attempt_time (attempt_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Rastrea intentos de login para rate limiting';
