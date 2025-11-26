-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 20-11-2025 a las 05:27:30
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `admisionnos`
--

DELIMITER $$
--
-- Procedimientos
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `add_column_if_not_exists` (IN `table_name` VARCHAR(64), IN `column_name` VARCHAR(64), IN `column_def` TEXT)   BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME  = table_name
          AND COLUMN_NAME = column_name
    ) THEN
        SET @stmt = CONCAT('ALTER TABLE `', table_name, '` ADD COLUMN `', column_name, '` ', column_def);
        PREPARE dynamic_stmt FROM @stmt;
        EXECUTE dynamic_stmt;
        DEALLOCATE PREPARE dynamic_stmt;
    END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `add_index_if_not_exists` (IN `table_name` VARCHAR(64), IN `index_name` VARCHAR(64), IN `index_def` TEXT)   BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM INFORMATION_SCHEMA.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME   = table_name
          AND INDEX_NAME   = index_name
    ) THEN
        SET @stmt = CONCAT('ALTER TABLE `', table_name, '` ADD INDEX `', index_name, '` ', index_def);
        PREPARE dynamic_stmt FROM @stmt;
        EXECUTE dynamic_stmt;
        DEALLOCATE PREPARE dynamic_stmt;
    END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `add_unique_if_not_exists` (IN `table_name` VARCHAR(64), IN `index_name` VARCHAR(64), IN `index_def` TEXT)   BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM INFORMATION_SCHEMA.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME   = table_name
          AND INDEX_NAME   = index_name
    ) THEN
        SET @stmt = CONCAT('ALTER TABLE `', table_name, '` ADD UNIQUE KEY `', index_name, '` ', index_def);
        PREPARE dynamic_stmt FROM @stmt;
        EXECUTE dynamic_stmt;
        DEALLOCATE PREPARE dynamic_stmt;
    END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `change_column_if_exists` (IN `table_name` VARCHAR(64), IN `old_name` VARCHAR(64), IN `new_name` VARCHAR(64), IN `new_def` TEXT)   BEGIN
    IF EXISTS (
        SELECT 1
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME   = table_name
          AND COLUMN_NAME  = old_name
    ) THEN
        SET @stmt = CONCAT('ALTER TABLE `', table_name, '` CHANGE COLUMN `', old_name, '` `', new_name, '` ', new_def);
        PREPARE dynamic_stmt FROM @stmt;
        EXECUTE dynamic_stmt;
        DEALLOCATE PREPARE dynamic_stmt;
    END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `drop_column_if_exists` ()   BEGIN
    IF EXISTS (
        SELECT 1
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'postulante'
          AND COLUMN_NAME = 'estado_inscripcion_id'
    ) THEN
        ALTER TABLE `postulante` DROP COLUMN `estado_inscripcion_id`;
    END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `drop_fk_if_exists` ()   BEGIN
    IF EXISTS (
        SELECT 1
        FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
        WHERE CONSTRAINT_TYPE = 'FOREIGN KEY'
          AND TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'postulante'
          AND CONSTRAINT_NAME = 'fk_postulante_estado'
    ) THEN
        ALTER TABLE `postulante` DROP FOREIGN KEY `fk_postulante_estado`;
    END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `rename_column_if_exists` (IN `table_name` VARCHAR(64), IN `old_name` VARCHAR(64), IN `new_name` VARCHAR(64), IN `new_def` TEXT)   BEGIN
    IF EXISTS (
        SELECT NULL 
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_NAME = table_name
        AND COLUMN_NAME = old_name
        AND TABLE_SCHEMA = DATABASE()
    ) THEN
        SET @stmt = CONCAT('ALTER TABLE `', table_name, '` CHANGE COLUMN `', old_name, '` `', new_name, '` ', new_def);
        PREPARE dynamic_stmt FROM @stmt;
        EXECUTE dynamic_stmt;
        DEALLOCATE PREPARE dynamic_stmt;
    END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_estadisticas_inscripciones` (IN `p_fecha_inicio` DATE, IN `p_fecha_fin` DATE)   BEGIN
    SELECT 
        ei.nombre as estado,
        COUNT(*) as total,
        ROUND((COUNT(*) * 100.0 / (SELECT COUNT(*) FROM inscripcion WHERE DATE(created_at) BETWEEN p_fecha_inicio AND p_fecha_fin)), 2) as porcentaje
    FROM inscripcion i
    LEFT JOIN estado_inscripcion ei ON i.estado_inscripcion_id = ei.id
    WHERE DATE(i.created_at) BETWEEN p_fecha_inicio AND p_fecha_fin
    GROUP BY ei.id, ei.nombre
    ORDER BY total DESC;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_limpiar_logs_antiguos` (IN `p_dias_antiguedad` INT)   BEGIN
    DELETE FROM system_logs 
    WHERE fecha_creacion < DATE_SUB(NOW(), INTERVAL p_dias_antiguedad DAY);
    
    DELETE FROM auditoria_general 
    WHERE fecha_hora < DATE_SUB(NOW(), INTERVAL p_dias_antiguedad DAY);
    
    SELECT ROW_COUNT() as registros_eliminados;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_reporte_postulantes` (IN `p_estado_id` INT, IN `p_modalidad_id` INT, IN `p_fecha_inicio` DATE, IN `p_fecha_fin` DATE)   BEGIN
  SELECT 
      p.dni,
      CONCAT(p.apellido_paterno, ' ', p.apellido_materno, ', ', p.nombres) AS nombre_completo,
      p.telefono,
      p.email,
      ei.nombre AS estado,
      m.nombre  AS modalidad,
      i.codigo_inscripcion,
      i.fecha_inscripcion
  FROM postulante p
  LEFT JOIN inscripcion i
         ON p.id = i.postulante_id
  LEFT JOIN estado_inscripcion ei
         ON i.estado_inscripcion_id = ei.id
  LEFT JOIN modalidad m
         ON i.modalidad_id = m.id
  WHERE (p_estado_id   IS NULL OR i.estado_inscripcion_id = p_estado_id)
    AND (p_modalidad_id IS NULL OR i.modalidad_id          = p_modalidad_id)
    AND (p_fecha_inicio IS NULL OR DATE(i.fecha_inscripcion) >= p_fecha_inicio)
    AND (p_fecha_fin    IS NULL OR DATE(i.fecha_inscripcion) <= p_fecha_fin)
  ORDER BY i.fecha_inscripcion DESC;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `__insert_inscripcion_probe` (IN `p_postulante_id` INT, IN `p_proceso_id` INT)   BEGIN
  DECLARE cols TEXT DEFAULT 'postulante_id, proceso_admision_id, fecha_inscripcion';
  DECLARE vals TEXT DEFAULT CONCAT(p_postulante_id, ',', p_proceso_id, ', NOW()');

  -- modalidad_id NOT NULL -> usa primer id de modalidad
  IF EXISTS (
      SELECT 1
      FROM INFORMATION_SCHEMA.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME   = 'inscripcion'
        AND COLUMN_NAME  = 'modalidad_id'
        AND IS_NULLABLE  = 'NO'
  ) THEN
    SET cols = CONCAT(cols, ', modalidad_id');
    SET vals = CONCAT(vals, ', (SELECT id FROM modalidad ORDER BY id LIMIT 1)');
  END IF;

  -- estado_inscripcion_id NOT NULL -> usa primer id de estado_inscripcion
  IF EXISTS (
      SELECT 1
      FROM INFORMATION_SCHEMA.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME   = 'inscripcion'
        AND COLUMN_NAME  = 'estado_inscripcion_id'
        AND IS_NULLABLE  = 'NO'
  ) THEN
    SET cols = CONCAT(cols, ', estado_inscripcion_id');
    SET vals = CONCAT(vals, ', (SELECT id FROM estado_inscripcion ORDER BY id LIMIT 1)');
  END IF;

  -- (opcionales muy comunes; si no existen o son NULL, no pasa nada)
  IF EXISTS (
      SELECT 1
      FROM INFORMATION_SCHEMA.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME   = 'inscripcion'
        AND COLUMN_NAME  = 'programa_id'
        AND IS_NULLABLE  = 'NO'
  ) THEN
    SET cols = CONCAT(cols, ', programa_id');
    SET vals = CONCAT(vals, ', (SELECT id FROM programa ORDER BY id LIMIT 1)');
  END IF;

  IF EXISTS (
      SELECT 1
      FROM INFORMATION_SCHEMA.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME   = 'inscripcion'
        AND COLUMN_NAME  = 'sede_id'
        AND IS_NULLABLE  = 'NO'
  ) THEN
    SET cols = CONCAT(cols, ', sede_id');
    SET vals = CONCAT(vals, ', (SELECT id FROM sede ORDER BY id LIMIT 1)');
  END IF;

  -- Ejecutar INSERT armado
  SET @sql = CONCAT('INSERT INTO inscripcion (', cols, ') VALUES (', vals, ');');
  PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `apoderado`
--

CREATE TABLE `apoderado` (
  `id` int(11) NOT NULL,
  `inscripcion_id` int(11) NOT NULL,
  `parentesco` varchar(50) NOT NULL,
  `dni` char(8) NOT NULL,
  `apellido_paterno` varchar(100) NOT NULL,
  `apellido_materno` varchar(100) NOT NULL,
  `nombres` varchar(100) NOT NULL,
  `fecha_nacimiento` date NOT NULL,
  `telefono` varchar(9) NOT NULL,
  `direccion` text NOT NULL,
  `ubigeo_id` int(11) NOT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `apoderado`
--

INSERT INTO `apoderado` (`id`, `inscripcion_id`, `parentesco`, `dni`, `apellido_paterno`, `apellido_materno`, `nombres`, `fecha_nacimiento`, `telefono`, `direccion`, `ubigeo_id`, `activo`, `created_at`, `updated_at`, `deleted_at`) VALUES
(6, 30, 'Madre', '01120560', 'Macedo Garcia', '', 'Carlota', '1971-04-09', '942243333', 'rembley rey 232', 220901, 1, '2025-10-26 04:56:19', '2025-10-26 05:06:10', NULL),
(7, 47, 'Madre', '20202020', 'Angulo Problemas', '', 'Tomas', '1978-10-31', '942243344', 'cachina 345', 20204, 1, '2025-10-29 23:29:03', '2025-10-29 23:41:57', NULL),
(8, 48, 'Padre', '21769627', 'Morales', 'Rasmussen', 'Christopher', '1992-10-20', '954370484', '4717 Scenic Way', 110108, 1, '2025-10-31 12:46:56', '2025-10-31 12:46:56', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `auditoria_general`
--

CREATE TABLE `auditoria_general` (
  `id` int(11) NOT NULL,
  `tabla` varchar(50) NOT NULL,
  `registro_id` int(11) NOT NULL,
  `usuario` varchar(100) NOT NULL,
  `fecha_hora` datetime NOT NULL DEFAULT current_timestamp(),
  `accion` enum('INSERT','UPDATE','DELETE') NOT NULL,
  `campo` varchar(100) NOT NULL,
  `valor_anterior` text DEFAULT NULL,
  `valor_nuevo` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `auditoria_general`
--

INSERT INTO `auditoria_general` (`id`, `tabla`, `registro_id`, `usuario`, `fecha_hora`, `accion`, `campo`, `valor_anterior`, `valor_nuevo`, `ip_address`, `user_agent`, `created_at`) VALUES
(2, 'inscripcion', 30, 'root@localhost', '2025-10-29 09:00:36', 'UPDATE', 'estado_inscripcion_id', '2', '1', NULL, NULL, '2025-10-29 14:00:36'),
(3, 'inscripcion', 30, 'root@localhost', '2025-10-29 09:03:05', 'UPDATE', 'estado_inscripcion_id', '1', '2', NULL, NULL, '2025-10-29 14:03:05'),
(4, 'inscripcion', 30, 'root@localhost', '2025-10-29 09:03:44', 'UPDATE', 'estado_inscripcion_id', '2', '1', NULL, NULL, '2025-10-29 14:03:44'),
(5, 'postulante', 42, 'root@localhost', '2025-10-29 09:04:01', 'UPDATE', 'estado_inscripcion_id', '2', '1', NULL, NULL, '2025-10-29 14:04:01'),
(19, 'postulante', 50, 'root@localhost', '2025-10-29 18:29:03', 'INSERT', 'all_fields', NULL, 'Nuevo postulante: 00968286', NULL, NULL, '2025-10-29 23:29:03'),
(20, 'inscripcion', 47, 'root@localhost', '2025-10-29 18:29:03', 'INSERT', 'all_fields', NULL, 'Nuevo registro: INS-2025-00002', NULL, NULL, '2025-10-29 23:29:03'),
(23, 'inscripcion', 47, 'root@localhost', '2025-10-29 18:45:43', 'UPDATE', 'estado_inscripcion_id', '1', '2', NULL, NULL, '2025-10-29 23:45:43'),
(24, 'inscripcion', 47, 'admin', '2025-10-29 18:45:43', 'UPDATE', 'estado_inscripcion_id', 'INSCRITO', 'MATRICULADO', NULL, NULL, '2025-10-29 23:45:43'),
(25, 'inscripcion', 30, 'root@localhost', '2025-10-30 05:02:59', 'UPDATE', 'estado_inscripcion_id', '1', '2', NULL, NULL, '2025-10-30 10:02:59'),
(26, 'inscripcion', 30, 'admin', '2025-10-30 05:02:59', 'UPDATE', 'estado_inscripcion_id', 'INSCRITO', 'MATRICULADO', NULL, NULL, '2025-10-30 10:02:59'),
(27, 'postulante', 51, 'root@localhost', '2025-10-31 07:46:56', 'INSERT', 'all_fields', NULL, 'Nuevo postulante: 09999907', NULL, NULL, '2025-10-31 12:46:56'),
(28, 'inscripcion', 48, 'root@localhost', '2025-10-31 07:46:56', 'INSERT', 'all_fields', NULL, 'Nuevo registro: INS-2025-00003', NULL, NULL, '2025-10-31 12:46:56'),
(29, 'postulante', 52, 'root@localhost', '2025-10-31 11:36:38', 'INSERT', 'all_fields', NULL, 'Nuevo postulante: 32956003', NULL, NULL, '2025-10-31 16:36:38'),
(30, 'inscripcion', 49, 'root@localhost', '2025-10-31 11:36:38', 'INSERT', 'all_fields', NULL, 'Nuevo registro: INS-2025-00004', NULL, NULL, '2025-10-31 16:36:38'),
(31, 'postulante', 53, 'root@localhost', '2025-10-31 12:26:01', 'INSERT', 'all_fields', NULL, 'Nuevo postulante: 56043233', NULL, NULL, '2025-10-31 17:26:01'),
(32, 'inscripcion', 50, 'root@localhost', '2025-10-31 12:26:01', 'INSERT', 'all_fields', NULL, 'Nuevo registro: INS-2025-00005', NULL, NULL, '2025-10-31 17:26:01'),
(33, 'inscripcion', 50, 'root@localhost', '2025-10-31 13:08:00', 'UPDATE', 'estado_inscripcion_id', '1', '3', NULL, NULL, '2025-10-31 18:08:00'),
(34, 'inscripcion', 50, 'admin', '2025-10-31 13:08:00', 'UPDATE', 'estado_inscripcion_id', 'INSCRITO', 'OBSERVADO', NULL, NULL, '2025-10-31 18:08:00'),
(35, 'inscripcion', 50, 'root@localhost', '2025-10-31 13:08:20', 'UPDATE', 'estado_inscripcion_id', '3', '1', NULL, NULL, '2025-10-31 18:08:20'),
(36, 'inscripcion', 50, 'root@localhost', '2025-10-31 13:08:47', 'UPDATE', 'estado_inscripcion_id', '1', '2', NULL, NULL, '2025-10-31 18:08:47'),
(37, 'inscripcion', 50, 'admin', '2025-10-31 13:08:47', 'UPDATE', 'estado_inscripcion_id', 'INSCRITO', 'MATRICULADO', NULL, NULL, '2025-10-31 18:08:47'),
(38, 'inscripcion', 49, 'root@localhost', '2025-11-04 15:42:39', 'UPDATE', 'estado_inscripcion_id', '1', '2', NULL, NULL, '2025-11-04 20:42:39'),
(39, 'inscripcion', 49, 'admin', '2025-11-04 15:42:39', 'UPDATE', 'estado_inscripcion_id', 'INSCRITO', 'MATRICULADO', NULL, NULL, '2025-11-04 20:42:39'),
(40, 'inscripcion', 48, 'root@localhost', '2025-11-04 15:43:44', 'UPDATE', 'estado_inscripcion_id', '1', '2', NULL, NULL, '2025-11-04 20:43:44'),
(41, 'inscripcion', 48, 'admin', '2025-11-04 15:43:44', 'UPDATE', 'estado_inscripcion_id', 'INSCRITO', 'MATRICULADO', NULL, NULL, '2025-11-04 20:43:44'),
(42, 'postulante', 54, 'root@localhost', '2025-11-06 08:02:29', 'INSERT', 'all_fields', NULL, 'Nuevo postulante: 73737344', NULL, NULL, '2025-11-06 13:02:29'),
(43, 'inscripcion', 51, 'root@localhost', '2025-11-06 08:02:29', 'INSERT', 'all_fields', NULL, 'Nuevo registro: INS-2025-00006', NULL, NULL, '2025-11-06 13:02:29'),
(44, 'postulante', 55, 'root@localhost', '2025-11-06 08:15:59', 'INSERT', 'all_fields', NULL, 'Nuevo postulante: 83232323', NULL, NULL, '2025-11-06 13:15:59'),
(45, 'inscripcion', 52, 'root@localhost', '2025-11-06 08:15:59', 'INSERT', 'all_fields', NULL, 'Nuevo registro: INS-2025-00007', NULL, NULL, '2025-11-06 13:15:59');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `configuracion`
--

CREATE TABLE `configuracion` (
  `id` int(11) NOT NULL,
  `seccion` varchar(50) NOT NULL,
  `clave` varchar(100) NOT NULL,
  `valor` text NOT NULL,
  `tipo` enum('string','integer','boolean','json','text') DEFAULT 'string',
  `descripcion` text DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `config_backups`
--

CREATE TABLE `config_backups` (
  `id` int(11) NOT NULL,
  `nombre_archivo` varchar(255) NOT NULL,
  `ruta_archivo` varchar(500) NOT NULL,
  `tamaño_bytes` bigint(20) DEFAULT NULL,
  `usuario_id` int(11) NOT NULL,
  `tipo_backup` enum('completo','incremental','diferencial') DEFAULT 'completo',
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_expiracion` timestamp NULL DEFAULT NULL,
  `estado` enum('activo','expirado','eliminado') DEFAULT 'activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `documento`
--

CREATE TABLE `documento` (
  `id` int(11) NOT NULL,
  `nombre_doc` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `obligatorio` tinyint(1) DEFAULT 0,
  `activo` tinyint(1) DEFAULT 1,
  `orden` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `documento`
--

INSERT INTO `documento` (`id`, `nombre_doc`, `descripcion`, `obligatorio`, `activo`, `orden`, `created_at`, `updated_at`) VALUES
(1, 'DNI Frontal', 'Documento: DNI Frontal', 1, 1, 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(2, 'DNI Posterior', 'Documento: DNI Posterior', 1, 1, 2, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(3, 'Voucher de Pago', 'Documento: Voucher de Pago', 1, 1, 3, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(4, 'Certificado de Estudios Secundarios', 'Documento: Certificado de Estudios Secundarios', 1, 1, 4, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(5, 'Partida de Nacimiento', 'Documento: Partida de Nacimiento', 1, 1, 5, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(6, 'Documento Extra', 'Documento: Documento Extra', 0, 1, 6, '2025-10-25 11:13:27', '2025-10-25 11:13:27');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `documento_inscripcion`
--

CREATE TABLE `documento_inscripcion` (
  `inscripcion_id` int(11) NOT NULL,
  `documento_id` int(11) NOT NULL,
  `archivo_path` varchar(255) NOT NULL,
  `estado` enum('Pendiente','Aprobado','Rechazado','Observado') DEFAULT 'Pendiente',
  `observaciones` text DEFAULT NULL,
  `fecha_subida` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_revision` timestamp NULL DEFAULT NULL,
  `usuario_revisor` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `version` int(11) DEFAULT 1,
  `es_ultima_version` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `documento_inscripcion`
--

INSERT INTO `documento_inscripcion` (`inscripcion_id`, `documento_id`, `archivo_path`, `estado`, `observaciones`, `fecha_subida`, `fecha_revision`, `usuario_revisor`, `created_at`, `updated_at`, `version`, `es_ultima_version`) VALUES
(30, 1, '/uploads/documentos/11254df5118d76b743049e64cf8817b4.jpg', 'Aprobado', '', '2025-10-26 04:56:19', '2025-10-29 13:58:50', NULL, '2025-10-26 04:56:19', '2025-10-29 13:58:50', 1, 1),
(30, 2, '/uploads/documentos/cb65e4c74299ebb921fb10cc141bcd5c.jpg', 'Aprobado', '', '2025-10-26 04:56:19', '2025-10-26 05:10:09', NULL, '2025-10-26 04:56:19', '2025-10-26 05:10:09', 1, 1),
(30, 3, '/uploads/documentos/88f8948b8ae43167162c7a64e4a72462.pdf', 'Aprobado', '', '2025-10-26 04:56:19', '2025-10-26 05:10:13', NULL, '2025-10-26 04:56:19', '2025-10-26 05:10:13', 1, 1),
(30, 4, '/uploads/documentos/015d9d2b9645f3f6762998b6344852d7.pdf', 'Aprobado', '', '2025-10-26 04:56:19', '2025-10-26 05:10:21', NULL, '2025-10-26 04:56:19', '2025-10-26 05:10:21', 1, 1),
(30, 5, '/uploads/documentos/a4c3c5434a6645cf5ee8652c0224ef3c.pdf', 'Aprobado', '', '2025-10-26 04:56:19', '2025-10-29 13:58:47', NULL, '2025-10-26 04:56:19', '2025-10-29 13:58:47', 1, 1),
(47, 1, 'uploads/documentos/70ab4d141714080ff58688077d48c035.png', 'Aprobado', '', '2025-10-29 23:29:03', '2025-10-29 23:41:24', NULL, '2025-10-29 23:29:03', '2025-10-29 23:41:24', 1, 1),
(47, 2, 'uploads/documentos/e2d65cfb816c25403fb8e0283ed59581.png', 'Aprobado', '', '2025-10-29 23:29:03', '2025-10-29 23:41:29', NULL, '2025-10-29 23:29:03', '2025-10-29 23:41:29', 1, 1),
(47, 3, 'uploads/documentos/647e4b83d46da9947a60ebce95299d05.png', 'Aprobado', '', '2025-10-29 23:29:03', '2025-10-29 23:41:35', NULL, '2025-10-29 23:29:03', '2025-10-29 23:41:35', 1, 1),
(47, 4, 'uploads/documentos/86a6cfb15370711e440e6e5b9920e1ab.png', 'Aprobado', '', '2025-10-29 23:29:03', '2025-10-29 23:41:39', NULL, '2025-10-29 23:29:03', '2025-10-29 23:41:39', 1, 1),
(47, 5, 'uploads/documentos/c6023951a72bae868d36962320c18795.png', 'Aprobado', '', '2025-10-29 23:29:03', '2025-10-29 23:45:37', NULL, '2025-10-29 23:29:03', '2025-10-29 23:45:37', 1, 1),
(48, 1, 'uploads/documentos/99c80da5adeafe34c204d2979ff2c8c2.pdf', 'Aprobado', '', '2025-10-31 12:46:56', '2025-11-04 20:42:54', NULL, '2025-10-31 12:46:56', '2025-11-04 20:42:54', 1, 1),
(48, 2, 'uploads/documentos/2bd0c0b9145862ab1e1139754c35e22e.pdf', 'Aprobado', '', '2025-10-31 12:46:56', '2025-11-04 20:43:17', NULL, '2025-10-31 12:46:56', '2025-11-04 20:43:17', 1, 1),
(48, 3, 'uploads/documentos/8ca8ce568c49f8ff694b051c630af261.pdf', 'Aprobado', '', '2025-10-31 12:46:56', '2025-11-04 20:43:08', NULL, '2025-10-31 12:46:56', '2025-11-04 20:43:08', 1, 1),
(48, 4, 'uploads/documentos/3d1251c938637619affcfd280c022045.pdf', 'Aprobado', '', '2025-10-31 12:46:56', '2025-11-04 20:43:24', NULL, '2025-10-31 12:46:56', '2025-11-04 20:43:24', 1, 1),
(48, 5, 'uploads/documentos/c02aea6699990d99686bbb6e1a359fdb.pdf', 'Aprobado', '', '2025-10-31 12:46:56', '2025-11-04 20:42:45', NULL, '2025-10-31 12:46:56', '2025-11-04 20:42:45', 1, 1),
(48, 6, 'uploads/documentos/94967dd1553525095854f5b5e8a05145.pdf', 'Aprobado', '', '2025-10-31 12:46:56', '2025-11-04 20:42:57', NULL, '2025-10-31 12:46:56', '2025-11-04 20:42:57', 1, 1),
(49, 1, 'uploads/documentos/68ee38d580d0a814c48d9f067d83ca7c.pdf', 'Aprobado', '', '2025-10-31 16:36:38', '2025-11-04 20:41:06', NULL, '2025-10-31 16:36:38', '2025-11-04 20:41:06', 1, 1),
(49, 2, 'uploads/documentos/a156470a06661f36d4fcc4a05c48eec6.pdf', 'Aprobado', '', '2025-10-31 16:36:38', '2025-11-04 20:41:26', NULL, '2025-10-31 16:36:38', '2025-11-04 20:41:26', 1, 1),
(49, 3, 'uploads/documentos/d611803a3ea53e5ea5ce5c73915257f2.pdf', 'Aprobado', '', '2025-10-31 16:36:38', '2025-11-04 20:42:04', NULL, '2025-10-31 16:36:38', '2025-11-04 20:42:04', 1, 1),
(49, 4, 'uploads/documentos/6e88492c546501b8ce0b43c07c70c72b.pdf', 'Aprobado', '', '2025-10-31 16:36:38', '2025-11-04 20:41:51', NULL, '2025-10-31 16:36:38', '2025-11-04 20:41:51', 1, 1),
(49, 5, 'uploads/documentos/31af7438acd3131f147d26e685f8745b.pdf', 'Aprobado', '', '2025-10-31 16:36:38', '2025-11-04 20:41:43', NULL, '2025-10-31 16:36:38', '2025-11-04 20:41:43', 1, 1),
(49, 6, 'uploads/documentos/5a09bf2d0c49886a66b4620a0985f879.pdf', 'Aprobado', '', '2025-10-31 16:36:38', '2025-11-04 20:41:15', NULL, '2025-10-31 16:36:38', '2025-11-04 20:41:15', 1, 1),
(50, 1, 'uploads/documentos/61ae8967b4cae7aefa7303526c2b8fc6.pdf', 'Aprobado', '', '2025-10-31 17:26:01', '2025-10-31 18:08:20', NULL, '2025-10-31 17:26:01', '2025-10-31 18:08:20', 1, 1),
(50, 2, 'uploads/documentos/61b32c62c145c9a0a2e1ca022bc1c7cc.pdf', 'Aprobado', '', '2025-10-31 17:26:01', '2025-10-31 18:08:24', NULL, '2025-10-31 17:26:01', '2025-10-31 18:08:24', 1, 1),
(50, 3, 'uploads/documentos/1f504bf137fe6a5accd0f2db4e4dad8e.pdf', 'Aprobado', '', '2025-10-31 17:26:01', '2025-10-31 18:08:28', NULL, '2025-10-31 17:26:01', '2025-10-31 18:08:28', 1, 1),
(50, 4, 'uploads/documentos/6f3881c329c4d75e8c3b952a4d942cc7.pdf', 'Aprobado', '', '2025-10-31 17:26:01', '2025-10-31 18:08:33', NULL, '2025-10-31 17:26:01', '2025-10-31 18:08:33', 1, 1),
(50, 5, 'uploads/documentos/f814c1896f0ee60d25c8759a9804cbaa.pdf', 'Aprobado', '', '2025-10-31 17:26:01', '2025-10-31 18:08:38', NULL, '2025-10-31 17:26:01', '2025-10-31 18:08:38', 1, 1),
(51, 1, 'uploads/documentos/a88e58ba68b9526a0d2400232d259445.jpg', 'Aprobado', '', '2025-11-06 13:02:29', '2025-11-06 13:11:04', NULL, '2025-11-06 13:02:29', '2025-11-06 13:11:04', 1, 1),
(51, 2, 'uploads/documentos/99bc96b4dadb5d42dc052838b26eaa37.jpg', 'Pendiente', NULL, '2025-11-06 13:02:29', NULL, NULL, '2025-11-06 13:02:29', '2025-11-06 13:02:29', 1, 1),
(51, 3, 'uploads/documentos/9bca3ede109c7547d5612569daaa5738.pdf', 'Pendiente', NULL, '2025-11-06 13:02:29', NULL, NULL, '2025-11-06 13:02:29', '2025-11-06 13:02:29', 1, 1),
(51, 4, 'uploads/documentos/4d8d1428151b70b405c8716a3f734da9.pdf', 'Pendiente', NULL, '2025-11-06 13:02:29', NULL, NULL, '2025-11-06 13:02:29', '2025-11-06 13:02:29', 1, 1),
(51, 5, 'uploads/documentos/8e2d187ed7d52efdac29fe2b1c169089.pdf', 'Pendiente', NULL, '2025-11-06 13:02:29', NULL, NULL, '2025-11-06 13:02:29', '2025-11-06 13:02:29', 1, 1),
(52, 1, 'uploads/documentos/0210effab5d89f8051b331b0025bb2e7.jpg', 'Pendiente', NULL, '2025-11-06 13:15:59', NULL, NULL, '2025-11-06 13:15:59', '2025-11-06 13:15:59', 1, 1),
(52, 2, 'uploads/documentos/2d5abe7b08ec972cb8f999e7bb6f157d.jpg', 'Pendiente', NULL, '2025-11-06 13:15:59', NULL, NULL, '2025-11-06 13:15:59', '2025-11-06 13:15:59', 1, 1),
(52, 3, 'uploads/documentos/747be5fadaf4683149f9a469ede446ad.pdf', 'Pendiente', NULL, '2025-11-06 13:15:59', NULL, NULL, '2025-11-06 13:15:59', '2025-11-06 13:15:59', 1, 1),
(52, 4, 'uploads/documentos/a293e32ada972926c2c9aedafa20c6ef.pdf', 'Pendiente', NULL, '2025-11-06 13:15:59', NULL, NULL, '2025-11-06 13:15:59', '2025-11-06 13:15:59', 1, 1),
(52, 5, 'uploads/documentos/6f8a68db236c0e062333af65d0698f75.png', 'Pendiente', NULL, '2025-11-06 13:15:59', NULL, NULL, '2025-11-06 13:15:59', '2025-11-06 13:15:59', 1, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `estado_inscripcion`
--

CREATE TABLE `estado_inscripcion` (
  `id` int(11) NOT NULL,
  `nombre` varchar(50) NOT NULL,
  `descripcion` varchar(100) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `orden` int(11) DEFAULT 0,
  `color` varchar(7) DEFAULT '#007bff',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `estado_inscripcion`
--

INSERT INTO `estado_inscripcion` (`id`, `nombre`, `descripcion`, `activo`, `orden`, `color`, `created_at`, `updated_at`) VALUES
(1, 'INSCRITO', 'Inscripción aprobada', 1, 2, '#28a745', '2025-10-25 11:13:27', '2025-10-29 13:59:43'),
(2, 'MATRICULADO', 'Postulante matriculado', 1, 4, '#007bff', '2025-10-25 11:13:27', '2025-10-29 13:59:59'),
(3, 'OBSERVADO', 'Inscripción con observaciones', 1, 3, '#fd7e14', '2025-10-25 11:13:27', '2025-10-29 13:59:56');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `genero`
--

CREATE TABLE `genero` (
  `id` int(11) NOT NULL,
  `nombre` varchar(20) NOT NULL,
  `descripcion` varchar(100) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `genero`
--

INSERT INTO `genero` (`id`, `nombre`, `descripcion`, `activo`, `created_at`, `updated_at`) VALUES
(1, 'Masculino', 'Género masculino', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(2, 'Femenino', 'Género femenino', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(4, 'Otro', 'No binario', 1, '2025-10-30 00:39:02', '2025-10-30 00:39:02');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `inscripcion`
--

CREATE TABLE `inscripcion` (
  `id` int(11) NOT NULL,
  `postulante_id` int(11) NOT NULL,
  `proceso_admision_id` int(11) NOT NULL,
  `modalidad_id` int(11) NOT NULL,
  `tipo_exoneracion_id` int(11) DEFAULT NULL,
  `codigo_inscripcion` varchar(20) NOT NULL,
  `discapacidad` varchar(20) DEFAULT 'Ninguna',
  `desc_discapacidad` text DEFAULT NULL,
  `medio_difusion` varchar(50) DEFAULT 'Internet',
  `medio_otro` varchar(100) DEFAULT NULL,
  `estado_inscripcion_id` int(11) DEFAULT 1,
  `fecha_inscripcion` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_actualizacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `activo` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `inscripcion`
--

INSERT INTO `inscripcion` (`id`, `postulante_id`, `proceso_admision_id`, `modalidad_id`, `tipo_exoneracion_id`, `codigo_inscripcion`, `discapacidad`, `desc_discapacidad`, `medio_difusion`, `medio_otro`, `estado_inscripcion_id`, `fecha_inscripcion`, `fecha_actualizacion`, `activo`, `created_at`, `updated_at`, `deleted_at`) VALUES
(30, 42, 5, 1, NULL, 'INS-2025-000', 'Sí', 'ceguera 3', 'Redes Sociales', '', 2, '2025-10-26 04:56:19', '2025-10-30 10:02:59', 1, '2025-10-26 04:56:19', '2025-10-30 10:02:59', NULL),
(47, 50, 5, 1, NULL, 'INS-2025-00002', 'Ninguna', '', 'Internet', '', 2, '2025-10-29 23:29:03', '2025-10-29 23:45:43', 1, '2025-10-29 23:29:03', '2025-10-29 23:45:43', NULL),
(48, 51, 3, 2, 2, 'INS-2025-00003', 'Sí', 'ceguera 5', 'Internet', '', 2, '2025-10-31 12:46:56', '2025-11-04 20:43:44', 1, '2025-10-31 12:46:56', '2025-11-04 20:43:44', NULL),
(49, 52, 4, 2, 4, 'INS-2025-00004', 'Ninguna', '', 'Internet', '', 2, '2025-10-31 16:36:38', '2025-11-04 20:42:39', 1, '2025-10-31 16:36:38', '2025-11-04 20:42:39', NULL),
(50, 53, 5, 1, NULL, 'INS-2025-00005', 'Ninguna', '', 'Internet', '', 2, '2025-10-31 17:26:01', '2025-10-31 18:08:47', 1, '2025-10-31 17:26:01', '2025-10-31 18:08:47', NULL),
(51, 54, 4, 1, NULL, 'INS-2025-00006', 'Ninguna', '', 'Internet', '', 1, '2025-11-06 13:02:29', '2025-11-06 13:02:29', 1, '2025-11-06 13:02:29', '2025-11-06 13:02:29', NULL),
(52, 55, 4, 1, NULL, 'INS-2025-00007', 'Ninguna', '', 'Internet', '', 1, '2025-11-06 13:15:59', '2025-11-06 13:15:59', 1, '2025-11-06 13:15:59', '2025-11-06 13:15:59', NULL);

--
-- Disparadores `inscripcion`
--
DELIMITER $$
CREATE TRIGGER `tr_generar_codigo_inscripcion` BEFORE INSERT ON `inscripcion` FOR EACH ROW BEGIN
  DECLARE y INT;
  DECLARE seq INT;

  SET y = YEAR(CURDATE());

  /* Inserta el año con secuencia = 1, o incrementa atómicamente
     y fija LAST_INSERT_ID() al valor actualizado de la secuencia. */
  INSERT INTO secuencia_inscripcion (anio, contador)
  VALUES (y, LAST_INSERT_ID(1))
  ON DUPLICATE KEY UPDATE contador = LAST_INSERT_ID(contador + 1);

  /* Obtiene el valor de secuencia ya calculado de forma segura */
  SET seq = LAST_INSERT_ID();

  /* Formato INS-AAAA-00001 (5 dígitos) */
  SET NEW.codigo_inscripcion = CONCAT('INS-', y, '-', LPAD(seq, 5, '0'));
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `tr_inscripcion_audit_delete` AFTER DELETE ON `inscripcion` FOR EACH ROW BEGIN
    INSERT INTO `auditoria_general` (`tabla`, `registro_id`, `usuario`, `accion`, `campo`, `valor_anterior`)
    VALUES ('inscripcion', OLD.id, USER(), 'DELETE', 'all_fields', CONCAT('Registro eliminado: ', OLD.codigo_inscripcion));
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `tr_inscripcion_audit_insert` AFTER INSERT ON `inscripcion` FOR EACH ROW BEGIN
    INSERT INTO `auditoria_general` (`tabla`, `registro_id`, `usuario`, `accion`, `campo`, `valor_nuevo`)
    VALUES ('inscripcion', NEW.id, USER(), 'INSERT', 'all_fields', CONCAT('Nuevo registro: ', NEW.codigo_inscripcion));
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `tr_inscripcion_audit_update` AFTER UPDATE ON `inscripcion` FOR EACH ROW BEGIN
    IF (OLD.estado_inscripcion_id <=> NEW.estado_inscripcion_id) = 0 THEN
        INSERT INTO `auditoria_general` (`tabla`, `registro_id`, `usuario`, `accion`, `campo`, `valor_anterior`, `valor_nuevo`)
        VALUES ('inscripcion', NEW.id, USER(), 'UPDATE', 'estado_inscripcion_id', OLD.estado_inscripcion_id, NEW.estado_inscripcion_id);
    END IF;
    -- Agrega más campos si necesitas auditar otros
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `inscripcion_programa`
--

CREATE TABLE `inscripcion_programa` (
  `inscripcion_id` int(11) NOT NULL,
  `programa_id` int(11) NOT NULL,
  `orden` tinyint(4) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `inscripcion_programa`
--

INSERT INTO `inscripcion_programa` (`inscripcion_id`, `programa_id`, `orden`, `created_at`) VALUES
(30, 7, 1, '2025-10-26 04:56:19'),
(47, 10, 1, '2025-10-29 23:29:03'),
(48, 1, 1, '2025-10-31 12:46:56'),
(48, 9, 2, '2025-10-31 12:46:56'),
(49, 8, 1, '2025-10-31 16:36:38'),
(49, 10, 2, '2025-10-31 16:36:38'),
(50, 10, 1, '2025-10-31 17:26:01'),
(51, 9, 1, '2025-11-06 13:02:29'),
(52, 1, 1, '2025-11-06 13:15:59');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `modalidad`
--

CREATE TABLE `modalidad` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `modalidad`
--

INSERT INTO `modalidad` (`id`, `nombre`, `descripcion`, `activo`, `created_at`, `updated_at`) VALUES
(1, 'Ordinario', 'Modalidad: Ordinario', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(2, 'Exonerado', 'Modalidad: Exonerado', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `postulante`
--

CREATE TABLE `postulante` (
  `id` int(11) NOT NULL,
  `dni` char(8) NOT NULL,
  `apellido_paterno` varchar(50) NOT NULL,
  `apellido_materno` varchar(50) NOT NULL,
  `nombres` varchar(100) NOT NULL,
  `fecha_nacimiento` date NOT NULL,
  `genero_id` int(11) NOT NULL,
  `telefono` varchar(9) NOT NULL,
  `email` varchar(100) NOT NULL,
  `direccion` varchar(200) NOT NULL,
  `ubigeo_id` int(11) NOT NULL,
  `ubigeo_nacimiento_id` int(11) DEFAULT NULL,
  `ano_egreso` year(4) NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `postulante`
--

INSERT INTO `postulante` (`id`, `dni`, `apellido_paterno`, `apellido_materno`, `nombres`, `fecha_nacimiento`, `genero_id`, `telefono`, `email`, `direccion`, `ubigeo_id`, `ubigeo_nacimiento_id`, `ano_egreso`, `foto`, `activo`, `created_at`, `updated_at`, `deleted_at`) VALUES
(42, '71961590', 'Perdomo', 'Perdomo', 'Raul', '2002-04-10', 1, '985985985', 'perdomo1230@gmail.com', 'Wembley Park Boulevard 311', 230302, 150114, '2018', '71961590_1761454579.jpg', 1, '2025-10-26 04:56:19', '2025-10-29 14:04:01', NULL),
(50, '00968286', 'Vision', 'Reel', 'Simetric', '1990-12-12', 1, '999333221', 'lemoncash@gmail.com', 'carwash 320', 50304, 220907, '2018', '00968286_1761780543.jpg', 1, '2025-10-29 23:29:03', '2025-10-29 23:29:03', NULL),
(51, '09999907', 'Heckman', 'Huntington', 'Joshua', '2001-01-10', 1, '492989690', 'JoshuaYHeckman@jourrapide.com', '1281 Southern Street', 131004, 160509, '2020', '09999907_1761914816.jpg', 1, '2025-10-31 12:46:56', '2025-10-31 12:46:56', NULL),
(52, '32956003', 'Garcia', 'Goodman', 'Nicole', '2001-12-12', 2, '953422222', 'NicoleGGoodman@rhyta.com', '824 Caynor Circle', 20203, 20304, '2019', '32956003_1761928598.jpg', 1, '2025-10-31 16:36:38', '2025-10-31 16:36:38', NULL),
(53, '56043233', 'Almeida', 'Araujo', 'Caio', '1998-10-31', 1, '988232063', 'CaioAlmeidaAraujo@armyspy.com', '4419 Charack Road', 61005, 30407, '2009', '56043233_1761931561.jpg', 1, '2025-10-31 17:26:01', '2025-10-31 17:26:01', NULL),
(54, '73737344', 'Perdomo', 'Cisneros', 'Russel', '2000-04-06', 1, '987123123', 'russel2000@gmail.com', 'Jr. Cardenas Garcia 230', 220901, 220901, '2020', '73737344_1762434149.jpg', 1, '2025-11-06 13:02:29', '2025-11-06 13:02:29', NULL),
(55, '83232323', 'Ramirez', 'Alfaro', 'Brenda', '2001-04-10', 1, '983828382', 'brenda123@gmail.com', 'Wembley Park Boulevard 323', 220901, 220901, '2018', '83232323_1762434959.jpg', 1, '2025-11-06 13:15:59', '2025-11-06 13:15:59', NULL);

--
-- Disparadores `postulante`
--
DELIMITER $$
CREATE TRIGGER `tr_postulante_audit_delete` AFTER DELETE ON `postulante` FOR EACH ROW BEGIN
    INSERT INTO `auditoria_general` (`tabla`, `registro_id`, `usuario`, `accion`, `campo`, `valor_anterior`)
    VALUES ('postulante', OLD.id, USER(), 'DELETE', 'all_fields', CONCAT('Postulante eliminado: ', OLD.dni));
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `tr_postulante_audit_insert` AFTER INSERT ON `postulante` FOR EACH ROW BEGIN
    INSERT INTO `auditoria_general` (`tabla`, `registro_id`, `usuario`, `accion`, `campo`, `valor_nuevo`)
    VALUES ('postulante', NEW.id, USER(), 'INSERT', 'all_fields', CONCAT('Nuevo postulante: ', NEW.dni));
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `tr_postulante_audit_update` AFTER UPDATE ON `postulante` FOR EACH ROW BEGIN
    IF (OLD.dni <=> NEW.dni) = 0 THEN
        INSERT INTO `auditoria_general` (`tabla`, `registro_id`, `usuario`, `accion`, `campo`, `valor_anterior`, `valor_nuevo`)
        VALUES ('postulante', NEW.id, USER(), 'UPDATE', 'dni', OLD.dni, NEW.dni);
    END IF;

    IF (OLD.nombres <=> NEW.nombres) = 0 THEN
        INSERT INTO `auditoria_general` (`tabla`, `registro_id`, `usuario`, `accion`, `campo`, `valor_anterior`, `valor_nuevo`)
        VALUES ('postulante', NEW.id, USER(), 'UPDATE', 'nombres', OLD.nombres, NEW.nombres);
    END IF;
    -- Agrega más campos si aplica
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `proceso_admision`
--

CREATE TABLE `proceso_admision` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `fecha_inicio` date DEFAULT NULL,
  `fecha_fin` date DEFAULT NULL,
  `estado` tinyint(1) DEFAULT 1,
  `activo` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `proceso_admision`
--

INSERT INTO `proceso_admision` (`id`, `nombre`, `descripcion`, `fecha_inicio`, `fecha_fin`, `estado`, `activo`, `created_at`, `updated_at`) VALUES
(1, '2023-I', 'Proceso de admisión: 2023-I', NULL, NULL, 1, 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(2, '2024-I', 'Proceso de admisión: 2024-I', NULL, NULL, 1, 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(3, '2025-I', 'Proceso de admisión: 2025-I', NULL, NULL, 1, 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(4, '2026-I', 'Proceso de admisión: 2026-I', NULL, NULL, 1, 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(5, '2027-I', 'Proceso de admisión: 2027-I', NULL, NULL, 1, 1, '2025-10-25 11:13:27', '2025-10-30 00:37:44');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `programa`
--

CREATE TABLE `programa` (
  `id` int(11) NOT NULL,
  `nombre_programa` varchar(200) NOT NULL,
  `codigo` varchar(20) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `facultad` varchar(100) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `programa`
--

INSERT INTO `programa` (`id`, `nombre_programa`, `codigo`, `descripcion`, `facultad`, `activo`, `created_at`, `updated_at`) VALUES
(1, 'Manejo Forestal', 'PROG-001', NULL, 'Facultad por definir', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(2, 'Administración de Centros de Computo', 'PROG-002', NULL, 'Facultad por definir', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(3, 'Construcción Civil', 'PROG-003', NULL, 'Facultad por definir', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(4, 'Contabilidad', 'PROG-004', NULL, 'Facultad por definir', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(5, 'Electricidad Industrial', 'PROG-005', NULL, 'Facultad por definir', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(6, 'Electrónica Industrial', 'PROG-006', NULL, 'Facultad por definir', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(7, 'Mantenimiento de Maquinaria', 'PROG-007', NULL, 'Facultad por definir', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(8, 'Mecatrónica Automotriz', 'PROG-008', NULL, 'Facultad por definir', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(9, 'Mecánica de Producción Industrial', 'PROG-009', NULL, 'Facultad por definir', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10, 'Producción Agropecuaria', 'PROG-010', NULL, 'Facultad por definir', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `secuencia_inscripcion`
--

CREATE TABLE `secuencia_inscripcion` (
  `anio` year(4) NOT NULL,
  `contador` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `secuencia_inscripcion`
--

INSERT INTO `secuencia_inscripcion` (`anio`, `contador`) VALUES
('2025', 7);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `system_logs`
--

CREATE TABLE `system_logs` (
  `id` int(11) NOT NULL,
  `nivel` enum('DEBUG','INFO','WARNING','ERROR','CRITICAL') NOT NULL,
  `mensaje` text NOT NULL,
  `contexto` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`contexto`)),
  `usuario_id` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tipo_exoneracion`
--

CREATE TABLE `tipo_exoneracion` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `descuento_porcentaje` decimal(5,2) DEFAULT 0.00,
  `activo` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `tipo_exoneracion`
--

INSERT INTO `tipo_exoneracion` (`id`, `nombre`, `descripcion`, `descuento_porcentaje`, `activo`, `created_at`, `updated_at`) VALUES
(1, 'Primeros Puestos', 'Tipo de exoneración: Primeros Puestos', 0.00, 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(2, 'Discapacidad', 'Tipo de exoneración: Discapacidad', 0.00, 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(3, 'PIR', 'Tipo de exoneración: PIR', 0.00, 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(4, 'Deportistas Calificados', 'Tipo de exoneración: Deportistas Calificados', 0.00, 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(5, 'Servicio Militar', 'Tipo de exoneración: Servicio Militar', 0.00, 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(6, 'CEPRE', 'Tipo de exoneración: CEPRE', 0.00, 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ubigeo`
--

CREATE TABLE `ubigeo` (
  `id` int(11) NOT NULL,
  `codigo` varchar(6) NOT NULL,
  `departamento` varchar(100) NOT NULL,
  `provincia` varchar(100) NOT NULL,
  `distrito` varchar(100) NOT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `ubigeo`
--

INSERT INTO `ubigeo` (`id`, `codigo`, `departamento`, `provincia`, `distrito`, `activo`, `created_at`, `updated_at`) VALUES
(10101, '010101', 'AMAZONAS', 'CHACHAPOYAS', 'CHACHAPOYAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10102, '010102', 'AMAZONAS', 'CHACHAPOYAS', 'ASUNCION', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10103, '010103', 'AMAZONAS', 'CHACHAPOYAS', 'BALSAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10104, '010104', 'AMAZONAS', 'CHACHAPOYAS', 'CHETO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10105, '010105', 'AMAZONAS', 'CHACHAPOYAS', 'CHILIQUIN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10106, '010106', 'AMAZONAS', 'CHACHAPOYAS', 'CHUQUIBAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10107, '010107', 'AMAZONAS', 'CHACHAPOYAS', 'GRANADA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10108, '010108', 'AMAZONAS', 'CHACHAPOYAS', 'HUANCAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10109, '010109', 'AMAZONAS', 'CHACHAPOYAS', 'LA JALCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10110, '010110', 'AMAZONAS', 'CHACHAPOYAS', 'LEIMEBAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10111, '010111', 'AMAZONAS', 'CHACHAPOYAS', 'LEVANTO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10112, '010112', 'AMAZONAS', 'CHACHAPOYAS', 'MAGDALENA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10113, '010113', 'AMAZONAS', 'CHACHAPOYAS', 'MARISCAL CASTILLA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10114, '010114', 'AMAZONAS', 'CHACHAPOYAS', 'MOLINOPAMPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10115, '010115', 'AMAZONAS', 'CHACHAPOYAS', 'MONTEVIDEO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10116, '010116', 'AMAZONAS', 'CHACHAPOYAS', 'OLLEROS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10117, '010117', 'AMAZONAS', 'CHACHAPOYAS', 'QUINJALCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10118, '010118', 'AMAZONAS', 'CHACHAPOYAS', 'SAN FRANCISCO DE DAGUAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10119, '010119', 'AMAZONAS', 'CHACHAPOYAS', 'SAN ISIDRO DE MAINO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10120, '010120', 'AMAZONAS', 'CHACHAPOYAS', 'SOLOCO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10121, '010121', 'AMAZONAS', 'CHACHAPOYAS', 'SONCHE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10201, '010201', 'AMAZONAS', 'BAGUA', 'BAGUA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10202, '010202', 'AMAZONAS', 'BAGUA', 'ARAMANGO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10203, '010203', 'AMAZONAS', 'BAGUA', 'COPALLIN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10204, '010204', 'AMAZONAS', 'BAGUA', 'EL PARCO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10205, '010205', 'AMAZONAS', 'BAGUA', 'IMAZA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10206, '010206', 'AMAZONAS', 'BAGUA', 'LA PECA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10301, '010301', 'AMAZONAS', 'BONGARA', 'JUMBILLA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10302, '010302', 'AMAZONAS', 'BONGARA', 'CHISQUILLA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10303, '010303', 'AMAZONAS', 'BONGARA', 'CHURUJA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10304, '010304', 'AMAZONAS', 'BONGARA', 'COROSHA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10305, '010305', 'AMAZONAS', 'BONGARA', 'CUISPES', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10306, '010306', 'AMAZONAS', 'BONGARA', 'FLORIDA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10307, '010307', 'AMAZONAS', 'BONGARA', 'JAZAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10308, '010308', 'AMAZONAS', 'BONGARA', 'RECTA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10309, '010309', 'AMAZONAS', 'BONGARA', 'SAN CARLOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10310, '010310', 'AMAZONAS', 'BONGARA', 'SHIPASBAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10311, '010311', 'AMAZONAS', 'BONGARA', 'VALERA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10312, '010312', 'AMAZONAS', 'BONGARA', 'YAMBRASBAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10401, '010401', 'AMAZONAS', 'CONDORCANQUI', 'NIEVA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10402, '010402', 'AMAZONAS', 'CONDORCANQUI', 'EL CENEPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10403, '010403', 'AMAZONAS', 'CONDORCANQUI', 'RIO SANTIAGO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10501, '010501', 'AMAZONAS', 'LUYA', 'LAMUD', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10502, '010502', 'AMAZONAS', 'LUYA', 'CAMPORREDONDO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10503, '010503', 'AMAZONAS', 'LUYA', 'COCABAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10504, '010504', 'AMAZONAS', 'LUYA', 'COLCAMAR', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10505, '010505', 'AMAZONAS', 'LUYA', 'CONILA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10506, '010506', 'AMAZONAS', 'LUYA', 'INGUILPATA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10507, '010507', 'AMAZONAS', 'LUYA', 'LONGUITA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10508, '010508', 'AMAZONAS', 'LUYA', 'LONYA CHICO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10509, '010509', 'AMAZONAS', 'LUYA', 'LUYA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10510, '010510', 'AMAZONAS', 'LUYA', 'LUYA VIEJO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10511, '010511', 'AMAZONAS', 'LUYA', 'MARIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10512, '010512', 'AMAZONAS', 'LUYA', 'OCALLI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10513, '010513', 'AMAZONAS', 'LUYA', 'OCUMAL', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10514, '010514', 'AMAZONAS', 'LUYA', 'PISUQUIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10515, '010515', 'AMAZONAS', 'LUYA', 'PROVIDENCIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10516, '010516', 'AMAZONAS', 'LUYA', 'SAN CRISTOBAL', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10517, '010517', 'AMAZONAS', 'LUYA', 'SAN FRANCISCO DE YESO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10518, '010518', 'AMAZONAS', 'LUYA', 'SAN JERONIMO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10519, '010519', 'AMAZONAS', 'LUYA', 'SAN JUAN DE LOPECANCHA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10520, '010520', 'AMAZONAS', 'LUYA', 'SANTA CATALINA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10521, '010521', 'AMAZONAS', 'LUYA', 'SANTO TOMAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10522, '010522', 'AMAZONAS', 'LUYA', 'TINGO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10523, '010523', 'AMAZONAS', 'LUYA', 'TRITA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10601, '010601', 'AMAZONAS', 'RODRIGUEZ DE MENDOZA', 'SAN NICOLAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10602, '010602', 'AMAZONAS', 'RODRIGUEZ DE MENDOZA', 'CHIRIMOTO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10603, '010603', 'AMAZONAS', 'RODRIGUEZ DE MENDOZA', 'COCHAMAL', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10604, '010604', 'AMAZONAS', 'RODRIGUEZ DE MENDOZA', 'HUAMBO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10605, '010605', 'AMAZONAS', 'RODRIGUEZ DE MENDOZA', 'LIMABAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10606, '010606', 'AMAZONAS', 'RODRIGUEZ DE MENDOZA', 'LONGAR', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10607, '010607', 'AMAZONAS', 'RODRIGUEZ DE MENDOZA', 'MARISCAL BENAVIDES', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10608, '010608', 'AMAZONAS', 'RODRIGUEZ DE MENDOZA', 'MILPUC', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10609, '010609', 'AMAZONAS', 'RODRIGUEZ DE MENDOZA', 'OMIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10610, '010610', 'AMAZONAS', 'RODRIGUEZ DE MENDOZA', 'SANTA ROSA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10611, '010611', 'AMAZONAS', 'RODRIGUEZ DE MENDOZA', 'TOTORA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10612, '010612', 'AMAZONAS', 'RODRIGUEZ DE MENDOZA', 'VISTA ALEGRE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10701, '010701', 'AMAZONAS', 'UTCUBAMBA', 'BAGUA GRANDE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10702, '010702', 'AMAZONAS', 'UTCUBAMBA', 'CAJARURO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10703, '010703', 'AMAZONAS', 'UTCUBAMBA', 'CUMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10704, '010704', 'AMAZONAS', 'UTCUBAMBA', 'EL MILAGRO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10705, '010705', 'AMAZONAS', 'UTCUBAMBA', 'JAMALCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10706, '010706', 'AMAZONAS', 'UTCUBAMBA', 'LONYA GRANDE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(10707, '010707', 'AMAZONAS', 'UTCUBAMBA', 'YAMON', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20101, '020101', 'ANCASH', 'HUARAZ', 'HUARAZ', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20102, '020102', 'ANCASH', 'HUARAZ', 'COCHABAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20103, '020103', 'ANCASH', 'HUARAZ', 'COLCABAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20104, '020104', 'ANCASH', 'HUARAZ', 'HUANCHAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20105, '020105', 'ANCASH', 'HUARAZ', 'INDEPENDENCIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20106, '020106', 'ANCASH', 'HUARAZ', 'JANGAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20107, '020107', 'ANCASH', 'HUARAZ', 'LA LIBERTAD', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20108, '020108', 'ANCASH', 'HUARAZ', 'OLLEROS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20109, '020109', 'ANCASH', 'HUARAZ', 'PAMPAS GRANDE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20110, '020110', 'ANCASH', 'HUARAZ', 'PARIACOTO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20111, '020111', 'ANCASH', 'HUARAZ', 'PIRA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20112, '020112', 'ANCASH', 'HUARAZ', 'TARICA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20201, '020201', 'ANCASH', 'AIJA', 'AIJA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20202, '020202', 'ANCASH', 'AIJA', 'CORIS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20203, '020203', 'ANCASH', 'AIJA', 'HUACLLAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20204, '020204', 'ANCASH', 'AIJA', 'LA MERCED', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20205, '020205', 'ANCASH', 'AIJA', 'SUCCHA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20301, '020301', 'ANCASH', 'ANTONIO RAYMONDI', 'LLAMELLIN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20302, '020302', 'ANCASH', 'ANTONIO RAYMONDI', 'ACZO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20303, '020303', 'ANCASH', 'ANTONIO RAYMONDI', 'CHACCHO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20304, '020304', 'ANCASH', 'ANTONIO RAYMONDI', 'CHINGAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20305, '020305', 'ANCASH', 'ANTONIO RAYMONDI', 'MIRGAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20306, '020306', 'ANCASH', 'ANTONIO RAYMONDI', 'SAN JUAN DE RONTOY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20401, '020401', 'ANCASH', 'ASUNCION', 'CHACAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20402, '020402', 'ANCASH', 'ASUNCION', 'ACOCHACA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20501, '020501', 'ANCASH', 'BOLOGNESI', 'CHIQUIAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20502, '020502', 'ANCASH', 'BOLOGNESI', 'ABELARDO PARDO LEZAMETA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20503, '020503', 'ANCASH', 'BOLOGNESI', 'ANTONIO RAYMONDI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20504, '020504', 'ANCASH', 'BOLOGNESI', 'AQUIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20505, '020505', 'ANCASH', 'BOLOGNESI', 'CAJACAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20506, '020506', 'ANCASH', 'BOLOGNESI', 'CANIS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20507, '020507', 'ANCASH', 'BOLOGNESI', 'COLQUIOC', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20508, '020508', 'ANCASH', 'BOLOGNESI', 'HUALLANCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20509, '020509', 'ANCASH', 'BOLOGNESI', 'HUASTA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20510, '020510', 'ANCASH', 'BOLOGNESI', 'HUAYLLACAYAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20511, '020511', 'ANCASH', 'BOLOGNESI', 'LA PRIMAVERA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20512, '020512', 'ANCASH', 'BOLOGNESI', 'MANGAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20513, '020513', 'ANCASH', 'BOLOGNESI', 'PACLLON', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20514, '020514', 'ANCASH', 'BOLOGNESI', 'SAN MIGUEL DE CORPANQUI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20515, '020515', 'ANCASH', 'BOLOGNESI', 'TICLLOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20601, '020601', 'ANCASH', 'CARHUAZ', 'CARHUAZ', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20602, '020602', 'ANCASH', 'CARHUAZ', 'ACOPAMPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20603, '020603', 'ANCASH', 'CARHUAZ', 'AMASHCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20604, '020604', 'ANCASH', 'CARHUAZ', 'ANTA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20605, '020605', 'ANCASH', 'CARHUAZ', 'ATAQUERO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20606, '020606', 'ANCASH', 'CARHUAZ', 'MARCARA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20607, '020607', 'ANCASH', 'CARHUAZ', 'PARIAHUANCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20608, '020608', 'ANCASH', 'CARHUAZ', 'SAN MIGUEL DE ACO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20609, '020609', 'ANCASH', 'CARHUAZ', 'SHILLA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20610, '020610', 'ANCASH', 'CARHUAZ', 'TINCO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20611, '020611', 'ANCASH', 'CARHUAZ', 'YUNGAR', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20701, '020701', 'ANCASH', 'CARLOS FERMIN FITZCARRALD', 'SAN LUIS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20702, '020702', 'ANCASH', 'CARLOS FERMIN FITZCARRALD', 'SAN NICOLAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20703, '020703', 'ANCASH', 'CARLOS FERMIN FITZCARRALD', 'YAUYA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20801, '020801', 'ANCASH', 'CASMA', 'CASMA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20802, '020802', 'ANCASH', 'CASMA', 'BUENA VISTA ALTA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20803, '020803', 'ANCASH', 'CASMA', 'COMANDANTE NOEL', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20804, '020804', 'ANCASH', 'CASMA', 'YAUTAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20901, '020901', 'ANCASH', 'CORONGO', 'CORONGO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20902, '020902', 'ANCASH', 'CORONGO', 'ACO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20903, '020903', 'ANCASH', 'CORONGO', 'BAMBAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20904, '020904', 'ANCASH', 'CORONGO', 'CUSCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20905, '020905', 'ANCASH', 'CORONGO', 'LA PAMPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20906, '020906', 'ANCASH', 'CORONGO', 'YANAC', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(20907, '020907', 'ANCASH', 'CORONGO', 'YUPAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21001, '021001', 'ANCASH', 'HUARI', 'HUARI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21002, '021002', 'ANCASH', 'HUARI', 'ANRA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21003, '021003', 'ANCASH', 'HUARI', 'CAJAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21004, '021004', 'ANCASH', 'HUARI', 'CHAVIN DE HUANTAR', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21005, '021005', 'ANCASH', 'HUARI', 'HUACACHI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21006, '021006', 'ANCASH', 'HUARI', 'HUACCHIS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21007, '021007', 'ANCASH', 'HUARI', 'HUACHIS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21008, '021008', 'ANCASH', 'HUARI', 'HUANTAR', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21009, '021009', 'ANCASH', 'HUARI', 'MASIN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21010, '021010', 'ANCASH', 'HUARI', 'PAUCAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21011, '021011', 'ANCASH', 'HUARI', 'PONTO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21012, '021012', 'ANCASH', 'HUARI', 'RAHUAPAMPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21013, '021013', 'ANCASH', 'HUARI', 'RAPAYAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21014, '021014', 'ANCASH', 'HUARI', 'SAN MARCOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21015, '021015', 'ANCASH', 'HUARI', 'SAN PEDRO DE CHANA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21016, '021016', 'ANCASH', 'HUARI', 'UCO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21101, '021101', 'ANCASH', 'HUARMEY', 'HUARMEY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21102, '021102', 'ANCASH', 'HUARMEY', 'COCHAPETI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21103, '021103', 'ANCASH', 'HUARMEY', 'CULEBRAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21104, '021104', 'ANCASH', 'HUARMEY', 'HUAYAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21105, '021105', 'ANCASH', 'HUARMEY', 'MALVAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21201, '021201', 'ANCASH', 'HUAYLAS', 'CARAZ', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21202, '021202', 'ANCASH', 'HUAYLAS', 'HUALLANCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21203, '021203', 'ANCASH', 'HUAYLAS', 'HUATA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21204, '021204', 'ANCASH', 'HUAYLAS', 'HUAYLAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21205, '021205', 'ANCASH', 'HUAYLAS', 'MATO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21206, '021206', 'ANCASH', 'HUAYLAS', 'PAMPAROMAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21207, '021207', 'ANCASH', 'HUAYLAS', 'PUEBLO LIBRE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21208, '021208', 'ANCASH', 'HUAYLAS', 'SANTA CRUZ', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21209, '021209', 'ANCASH', 'HUAYLAS', 'SANTO TORIBIO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21210, '021210', 'ANCASH', 'HUAYLAS', 'YURACMARCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21301, '021301', 'ANCASH', 'MARISCAL LUZURIAGA', 'PISCOBAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21302, '021302', 'ANCASH', 'MARISCAL LUZURIAGA', 'CASCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21303, '021303', 'ANCASH', 'MARISCAL LUZURIAGA', 'ELEAZAR GUZMAN BARRON', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21304, '021304', 'ANCASH', 'MARISCAL LUZURIAGA', 'FIDEL OLIVAS ESCUDERO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21305, '021305', 'ANCASH', 'MARISCAL LUZURIAGA', 'LLAMA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21306, '021306', 'ANCASH', 'MARISCAL LUZURIAGA', 'LLUMPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21307, '021307', 'ANCASH', 'MARISCAL LUZURIAGA', 'LUCMA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21308, '021308', 'ANCASH', 'MARISCAL LUZURIAGA', 'MUSGA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21401, '021401', 'ANCASH', 'OCROS', 'OCROS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21402, '021402', 'ANCASH', 'OCROS', 'ACAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21403, '021403', 'ANCASH', 'OCROS', 'CAJAMARQUILLA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21404, '021404', 'ANCASH', 'OCROS', 'CARHUAPAMPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21405, '021405', 'ANCASH', 'OCROS', 'COCHAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21406, '021406', 'ANCASH', 'OCROS', 'CONGAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21407, '021407', 'ANCASH', 'OCROS', 'LLIPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21408, '021408', 'ANCASH', 'OCROS', 'SAN CRISTOBAL DE RAJAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21409, '021409', 'ANCASH', 'OCROS', 'SAN PEDRO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21410, '021410', 'ANCASH', 'OCROS', 'SANTIAGO DE CHILCAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21501, '021501', 'ANCASH', 'PALLASCA', 'CABANA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21502, '021502', 'ANCASH', 'PALLASCA', 'BOLOGNESI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21503, '021503', 'ANCASH', 'PALLASCA', 'CONCHUCOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21504, '021504', 'ANCASH', 'PALLASCA', 'HUACASCHUQUE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21505, '021505', 'ANCASH', 'PALLASCA', 'HUANDOVAL', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21506, '021506', 'ANCASH', 'PALLASCA', 'LACABAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21507, '021507', 'ANCASH', 'PALLASCA', 'LLAPO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21508, '021508', 'ANCASH', 'PALLASCA', 'PALLASCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21509, '021509', 'ANCASH', 'PALLASCA', 'PAMPAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21510, '021510', 'ANCASH', 'PALLASCA', 'SANTA ROSA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21511, '021511', 'ANCASH', 'PALLASCA', 'TAUCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21601, '021601', 'ANCASH', 'POMABAMBA', 'POMABAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21602, '021602', 'ANCASH', 'POMABAMBA', 'HUAYLLAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21603, '021603', 'ANCASH', 'POMABAMBA', 'PAROBAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21604, '021604', 'ANCASH', 'POMABAMBA', 'QUINUABAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21701, '021701', 'ANCASH', 'RECUAY', 'RECUAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21702, '021702', 'ANCASH', 'RECUAY', 'CATAC', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21703, '021703', 'ANCASH', 'RECUAY', 'COTAPARACO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21704, '021704', 'ANCASH', 'RECUAY', 'HUAYLLAPAMPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21705, '021705', 'ANCASH', 'RECUAY', 'LLACLLIN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21706, '021706', 'ANCASH', 'RECUAY', 'MARCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21707, '021707', 'ANCASH', 'RECUAY', 'PAMPAS CHICO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21708, '021708', 'ANCASH', 'RECUAY', 'PARARIN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21709, '021709', 'ANCASH', 'RECUAY', 'TAPACOCHA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21710, '021710', 'ANCASH', 'RECUAY', 'TICAPAMPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21801, '021801', 'ANCASH', 'SANTA', 'CHIMBOTE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21802, '021802', 'ANCASH', 'SANTA', 'CACERES DEL PERU', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21803, '021803', 'ANCASH', 'SANTA', 'COISHCO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21804, '021804', 'ANCASH', 'SANTA', 'MACATE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21805, '021805', 'ANCASH', 'SANTA', 'MORO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21806, '021806', 'ANCASH', 'SANTA', 'NEPEÑA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21807, '021807', 'ANCASH', 'SANTA', 'SAMANCO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21808, '021808', 'ANCASH', 'SANTA', 'SANTA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21809, '021809', 'ANCASH', 'SANTA', 'NUEVO CHIMBOTE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21901, '021901', 'ANCASH', 'SIHUAS', 'SIHUAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21902, '021902', 'ANCASH', 'SIHUAS', 'ACOBAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21903, '021903', 'ANCASH', 'SIHUAS', 'ALFONSO UGARTE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21904, '021904', 'ANCASH', 'SIHUAS', 'CASHAPAMPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21905, '021905', 'ANCASH', 'SIHUAS', 'CHINGALPO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21906, '021906', 'ANCASH', 'SIHUAS', 'HUAYLLABAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21907, '021907', 'ANCASH', 'SIHUAS', 'QUICHES', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21908, '021908', 'ANCASH', 'SIHUAS', 'RAGASH', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21909, '021909', 'ANCASH', 'SIHUAS', 'SAN JUAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(21910, '021910', 'ANCASH', 'SIHUAS', 'SICSIBAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(22001, '022001', 'ANCASH', 'YUNGAY', 'YUNGAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(22002, '022002', 'ANCASH', 'YUNGAY', 'CASCAPARA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(22003, '022003', 'ANCASH', 'YUNGAY', 'MANCOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(22004, '022004', 'ANCASH', 'YUNGAY', 'MATACOTO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(22005, '022005', 'ANCASH', 'YUNGAY', 'QUILLO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(22006, '022006', 'ANCASH', 'YUNGAY', 'RANRAHIRCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(22007, '022007', 'ANCASH', 'YUNGAY', 'SHUPLUY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(22008, '022008', 'ANCASH', 'YUNGAY', 'YANAMA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30101, '030101', 'APURIMAC', 'ABANCAY', 'ABANCAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30102, '030102', 'APURIMAC', 'ABANCAY', 'CHACOCHE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30103, '030103', 'APURIMAC', 'ABANCAY', 'CIRCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30104, '030104', 'APURIMAC', 'ABANCAY', 'CURAHUASI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30105, '030105', 'APURIMAC', 'ABANCAY', 'HUANIPACA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30106, '030106', 'APURIMAC', 'ABANCAY', 'LAMBRAMA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30107, '030107', 'APURIMAC', 'ABANCAY', 'PICHIRHUA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30108, '030108', 'APURIMAC', 'ABANCAY', 'SAN PEDRO DE CACHORA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30109, '030109', 'APURIMAC', 'ABANCAY', 'TAMBURCO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30201, '030201', 'APURIMAC', 'ANDAHUAYLAS', 'ANDAHUAYLAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30202, '030202', 'APURIMAC', 'ANDAHUAYLAS', 'ANDARAPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30203, '030203', 'APURIMAC', 'ANDAHUAYLAS', 'CHIARA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30204, '030204', 'APURIMAC', 'ANDAHUAYLAS', 'HUANCARAMA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30205, '030205', 'APURIMAC', 'ANDAHUAYLAS', 'HUANCARAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30206, '030206', 'APURIMAC', 'ANDAHUAYLAS', 'HUAYANA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30207, '030207', 'APURIMAC', 'ANDAHUAYLAS', 'KISHUARA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30208, '030208', 'APURIMAC', 'ANDAHUAYLAS', 'PACOBAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30209, '030209', 'APURIMAC', 'ANDAHUAYLAS', 'PACUCHA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30210, '030210', 'APURIMAC', 'ANDAHUAYLAS', 'PAMPACHIRI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30211, '030211', 'APURIMAC', 'ANDAHUAYLAS', 'POMACOCHA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30212, '030212', 'APURIMAC', 'ANDAHUAYLAS', 'SAN ANTONIO DE CACHI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30213, '030213', 'APURIMAC', 'ANDAHUAYLAS', 'SAN JERONIMO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30214, '030214', 'APURIMAC', 'ANDAHUAYLAS', 'SAN MIGUEL DE CHACCRAMPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30215, '030215', 'APURIMAC', 'ANDAHUAYLAS', 'SANTA MARIA DE CHICMO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30216, '030216', 'APURIMAC', 'ANDAHUAYLAS', 'TALAVERA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30217, '030217', 'APURIMAC', 'ANDAHUAYLAS', 'TUMAY HUARACA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30218, '030218', 'APURIMAC', 'ANDAHUAYLAS', 'TURPO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30219, '030219', 'APURIMAC', 'ANDAHUAYLAS', 'KAQUIABAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30220, '030220', 'APURIMAC', 'ANDAHUAYLAS', 'JOSE MARIA ARGUEDAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30301, '030301', 'APURIMAC', 'ANTABAMBA', 'ANTABAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30302, '030302', 'APURIMAC', 'ANTABAMBA', 'EL ORO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30303, '030303', 'APURIMAC', 'ANTABAMBA', 'HUAQUIRCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30304, '030304', 'APURIMAC', 'ANTABAMBA', 'JUAN ESPINOZA MEDRANO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30305, '030305', 'APURIMAC', 'ANTABAMBA', 'OROPESA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30306, '030306', 'APURIMAC', 'ANTABAMBA', 'PACHACONAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30307, '030307', 'APURIMAC', 'ANTABAMBA', 'SABAINO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30401, '030401', 'APURIMAC', 'AYMARAES', 'CHALHUANCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30402, '030402', 'APURIMAC', 'AYMARAES', 'CAPAYA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30403, '030403', 'APURIMAC', 'AYMARAES', 'CARAYBAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30404, '030404', 'APURIMAC', 'AYMARAES', 'CHAPIMARCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30405, '030405', 'APURIMAC', 'AYMARAES', 'COLCABAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30406, '030406', 'APURIMAC', 'AYMARAES', 'COTARUSE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30407, '030407', 'APURIMAC', 'AYMARAES', 'IHUAYLLO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30408, '030408', 'APURIMAC', 'AYMARAES', 'JUSTO APU SAHUARAURA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30409, '030409', 'APURIMAC', 'AYMARAES', 'LUCRE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30410, '030410', 'APURIMAC', 'AYMARAES', 'POCOHUANCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30411, '030411', 'APURIMAC', 'AYMARAES', 'SAN JUAN DE CHACÑA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30412, '030412', 'APURIMAC', 'AYMARAES', 'SAÑAYCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30413, '030413', 'APURIMAC', 'AYMARAES', 'SORAYA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30414, '030414', 'APURIMAC', 'AYMARAES', 'TAPAIRIHUA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30415, '030415', 'APURIMAC', 'AYMARAES', 'TINTAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30416, '030416', 'APURIMAC', 'AYMARAES', 'TORAYA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30417, '030417', 'APURIMAC', 'AYMARAES', 'YANACA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30501, '030501', 'APURIMAC', 'COTABAMBAS', 'TAMBOBAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30502, '030502', 'APURIMAC', 'COTABAMBAS', 'COTABAMBAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30503, '030503', 'APURIMAC', 'COTABAMBAS', 'COYLLURQUI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30504, '030504', 'APURIMAC', 'COTABAMBAS', 'HAQUIRA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30505, '030505', 'APURIMAC', 'COTABAMBAS', 'MARA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30506, '030506', 'APURIMAC', 'COTABAMBAS', 'CHALLHUAHUACHO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30601, '030601', 'APURIMAC', 'CHINCHEROS', 'CHINCHEROS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30602, '030602', 'APURIMAC', 'CHINCHEROS', 'ANCO_HUALLO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30603, '030603', 'APURIMAC', 'CHINCHEROS', 'COCHARCAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30604, '030604', 'APURIMAC', 'CHINCHEROS', 'HUACCANA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30605, '030605', 'APURIMAC', 'CHINCHEROS', 'OCOBAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30606, '030606', 'APURIMAC', 'CHINCHEROS', 'ONGOY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30607, '030607', 'APURIMAC', 'CHINCHEROS', 'URANMARCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30608, '030608', 'APURIMAC', 'CHINCHEROS', 'RANRACANCHA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30609, '030609', 'APURIMAC', 'CHINCHEROS', 'ROCCHACC', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30610, '030610', 'APURIMAC', 'CHINCHEROS', 'EL PORVENIR', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30611, '030611', 'APURIMAC', 'CHINCHEROS', 'LOS CHANKAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30701, '030701', 'APURIMAC', 'GRAU', 'CHUQUIBAMBILLA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30702, '030702', 'APURIMAC', 'GRAU', 'CURPAHUASI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30703, '030703', 'APURIMAC', 'GRAU', 'GAMARRA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30704, '030704', 'APURIMAC', 'GRAU', 'HUAYLLATI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30705, '030705', 'APURIMAC', 'GRAU', 'MAMARA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30706, '030706', 'APURIMAC', 'GRAU', 'MICAELA BASTIDAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30707, '030707', 'APURIMAC', 'GRAU', 'PATAYPAMPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30708, '030708', 'APURIMAC', 'GRAU', 'PROGRESO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30709, '030709', 'APURIMAC', 'GRAU', 'SAN ANTONIO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30710, '030710', 'APURIMAC', 'GRAU', 'SANTA ROSA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30711, '030711', 'APURIMAC', 'GRAU', 'TURPAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30712, '030712', 'APURIMAC', 'GRAU', 'VILCABAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30713, '030713', 'APURIMAC', 'GRAU', 'VIRUNDO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(30714, '030714', 'APURIMAC', 'GRAU', 'CURASCO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40101, '040101', 'AREQUIPA', 'AREQUIPA', 'AREQUIPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40102, '040102', 'AREQUIPA', 'AREQUIPA', 'ALTO SELVA ALEGRE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40103, '040103', 'AREQUIPA', 'AREQUIPA', 'CAYMA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40104, '040104', 'AREQUIPA', 'AREQUIPA', 'CERRO COLORADO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40105, '040105', 'AREQUIPA', 'AREQUIPA', 'CHARACATO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40106, '040106', 'AREQUIPA', 'AREQUIPA', 'CHIGUATA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40107, '040107', 'AREQUIPA', 'AREQUIPA', 'JACOBO HUNTER', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40108, '040108', 'AREQUIPA', 'AREQUIPA', 'LA JOYA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40109, '040109', 'AREQUIPA', 'AREQUIPA', 'MARIANO MELGAR', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40110, '040110', 'AREQUIPA', 'AREQUIPA', 'MIRAFLORES', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40111, '040111', 'AREQUIPA', 'AREQUIPA', 'MOLLEBAYA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40112, '040112', 'AREQUIPA', 'AREQUIPA', 'PAUCARPATA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40113, '040113', 'AREQUIPA', 'AREQUIPA', 'POCSI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40114, '040114', 'AREQUIPA', 'AREQUIPA', 'POLOBAYA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40115, '040115', 'AREQUIPA', 'AREQUIPA', 'QUEQUEÑA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40116, '040116', 'AREQUIPA', 'AREQUIPA', 'SABANDIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40117, '040117', 'AREQUIPA', 'AREQUIPA', 'SACHACA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40118, '040118', 'AREQUIPA', 'AREQUIPA', 'SAN JUAN DE SIGUAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40119, '040119', 'AREQUIPA', 'AREQUIPA', 'SAN JUAN DE TARUCANI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40120, '040120', 'AREQUIPA', 'AREQUIPA', 'SANTA ISABEL DE SIGUAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40121, '040121', 'AREQUIPA', 'AREQUIPA', 'SANTA RITA DE SIGUAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40122, '040122', 'AREQUIPA', 'AREQUIPA', 'SOCABAYA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40123, '040123', 'AREQUIPA', 'AREQUIPA', 'TIABAYA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40124, '040124', 'AREQUIPA', 'AREQUIPA', 'UCHUMAYO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40125, '040125', 'AREQUIPA', 'AREQUIPA', 'VITOR', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40126, '040126', 'AREQUIPA', 'AREQUIPA', 'YANAHUARA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40127, '040127', 'AREQUIPA', 'AREQUIPA', 'YARABAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40128, '040128', 'AREQUIPA', 'AREQUIPA', 'YURA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40129, '040129', 'AREQUIPA', 'AREQUIPA', 'JOSE LUIS BUSTAMANTE Y RIVERO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40201, '040201', 'AREQUIPA', 'CAMANA', 'CAMANA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40202, '040202', 'AREQUIPA', 'CAMANA', 'JOSE MARIA QUIMPER', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40203, '040203', 'AREQUIPA', 'CAMANA', 'MARIANO NICOLAS VALCARCEL', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40204, '040204', 'AREQUIPA', 'CAMANA', 'MARISCAL CACERES', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40205, '040205', 'AREQUIPA', 'CAMANA', 'NICOLAS DE PIEROLA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40206, '040206', 'AREQUIPA', 'CAMANA', 'OCOÑA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40207, '040207', 'AREQUIPA', 'CAMANA', 'QUILCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40208, '040208', 'AREQUIPA', 'CAMANA', 'SAMUEL PASTOR', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40301, '040301', 'AREQUIPA', 'CARAVELI', 'CARAVELI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40302, '040302', 'AREQUIPA', 'CARAVELI', 'ACARI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40303, '040303', 'AREQUIPA', 'CARAVELI', 'ATICO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40304, '040304', 'AREQUIPA', 'CARAVELI', 'ATIQUIPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40305, '040305', 'AREQUIPA', 'CARAVELI', 'BELLA UNION', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40306, '040306', 'AREQUIPA', 'CARAVELI', 'CAHUACHO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40307, '040307', 'AREQUIPA', 'CARAVELI', 'CHALA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40308, '040308', 'AREQUIPA', 'CARAVELI', 'CHAPARRA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40309, '040309', 'AREQUIPA', 'CARAVELI', 'HUANUHUANU', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40310, '040310', 'AREQUIPA', 'CARAVELI', 'JAQUI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40311, '040311', 'AREQUIPA', 'CARAVELI', 'LOMAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40312, '040312', 'AREQUIPA', 'CARAVELI', 'QUICACHA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40313, '040313', 'AREQUIPA', 'CARAVELI', 'YAUCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40401, '040401', 'AREQUIPA', 'CASTILLA', 'APLAO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40402, '040402', 'AREQUIPA', 'CASTILLA', 'ANDAGUA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40403, '040403', 'AREQUIPA', 'CASTILLA', 'AYO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40404, '040404', 'AREQUIPA', 'CASTILLA', 'CHACHAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40405, '040405', 'AREQUIPA', 'CASTILLA', 'CHILCAYMARCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40406, '040406', 'AREQUIPA', 'CASTILLA', 'CHOCO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40407, '040407', 'AREQUIPA', 'CASTILLA', 'HUANCARQUI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40408, '040408', 'AREQUIPA', 'CASTILLA', 'MACHAGUAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40409, '040409', 'AREQUIPA', 'CASTILLA', 'ORCOPAMPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40410, '040410', 'AREQUIPA', 'CASTILLA', 'PAMPACOLCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40411, '040411', 'AREQUIPA', 'CASTILLA', 'TIPAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40412, '040412', 'AREQUIPA', 'CASTILLA', 'UÑON', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40413, '040413', 'AREQUIPA', 'CASTILLA', 'URACA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40414, '040414', 'AREQUIPA', 'CASTILLA', 'VIRACO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40501, '040501', 'AREQUIPA', 'CAYLLOMA', 'CHIVAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40502, '040502', 'AREQUIPA', 'CAYLLOMA', 'ACHOMA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40503, '040503', 'AREQUIPA', 'CAYLLOMA', 'CABANACONDE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40504, '040504', 'AREQUIPA', 'CAYLLOMA', 'CALLALLI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40505, '040505', 'AREQUIPA', 'CAYLLOMA', 'CAYLLOMA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40506, '040506', 'AREQUIPA', 'CAYLLOMA', 'COPORAQUE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40507, '040507', 'AREQUIPA', 'CAYLLOMA', 'HUAMBO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40508, '040508', 'AREQUIPA', 'CAYLLOMA', 'HUANCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40509, '040509', 'AREQUIPA', 'CAYLLOMA', 'ICHUPAMPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40510, '040510', 'AREQUIPA', 'CAYLLOMA', 'LARI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40511, '040511', 'AREQUIPA', 'CAYLLOMA', 'LLUTA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40512, '040512', 'AREQUIPA', 'CAYLLOMA', 'MACA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40513, '040513', 'AREQUIPA', 'CAYLLOMA', 'MADRIGAL', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40514, '040514', 'AREQUIPA', 'CAYLLOMA', 'SAN ANTONIO DE CHUCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40515, '040515', 'AREQUIPA', 'CAYLLOMA', 'SIBAYO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40516, '040516', 'AREQUIPA', 'CAYLLOMA', 'TAPAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40517, '040517', 'AREQUIPA', 'CAYLLOMA', 'TISCO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40518, '040518', 'AREQUIPA', 'CAYLLOMA', 'TUTI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40519, '040519', 'AREQUIPA', 'CAYLLOMA', 'YANQUE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40520, '040520', 'AREQUIPA', 'CAYLLOMA', 'MAJES', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40601, '040601', 'AREQUIPA', 'CONDESUYOS', 'CHUQUIBAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40602, '040602', 'AREQUIPA', 'CONDESUYOS', 'ANDARAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40603, '040603', 'AREQUIPA', 'CONDESUYOS', 'CAYARANI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40604, '040604', 'AREQUIPA', 'CONDESUYOS', 'CHICHAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40605, '040605', 'AREQUIPA', 'CONDESUYOS', 'IRAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40606, '040606', 'AREQUIPA', 'CONDESUYOS', 'RIO GRANDE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40607, '040607', 'AREQUIPA', 'CONDESUYOS', 'SALAMANCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40608, '040608', 'AREQUIPA', 'CONDESUYOS', 'YANAQUIHUA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40701, '040701', 'AREQUIPA', 'ISLAY', 'MOLLENDO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40702, '040702', 'AREQUIPA', 'ISLAY', 'COCACHACRA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40703, '040703', 'AREQUIPA', 'ISLAY', 'DEAN VALDIVIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40704, '040704', 'AREQUIPA', 'ISLAY', 'ISLAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40705, '040705', 'AREQUIPA', 'ISLAY', 'MEJIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40706, '040706', 'AREQUIPA', 'ISLAY', 'PUNTA DE BOMBON', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40801, '040801', 'AREQUIPA', 'LA UNIÒN', 'COTAHUASI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40802, '040802', 'AREQUIPA', 'LA UNIÒN', 'ALCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40803, '040803', 'AREQUIPA', 'LA UNIÒN', 'CHARCANA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40804, '040804', 'AREQUIPA', 'LA UNIÒN', 'HUAYNACOTAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40805, '040805', 'AREQUIPA', 'LA UNIÒN', 'PAMPAMARCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40806, '040806', 'AREQUIPA', 'LA UNIÒN', 'PUYCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40807, '040807', 'AREQUIPA', 'LA UNIÒN', 'QUECHUALLA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40808, '040808', 'AREQUIPA', 'LA UNIÒN', 'SAYLA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40809, '040809', 'AREQUIPA', 'LA UNIÒN', 'TAURIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40810, '040810', 'AREQUIPA', 'LA UNIÒN', 'TOMEPAMPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(40811, '040811', 'AREQUIPA', 'LA UNIÒN', 'TORO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50101, '050101', 'AYACUCHO', 'HUAMANGA', 'AYACUCHO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50102, '050102', 'AYACUCHO', 'HUAMANGA', 'ACOCRO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50103, '050103', 'AYACUCHO', 'HUAMANGA', 'ACOS VINCHOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50104, '050104', 'AYACUCHO', 'HUAMANGA', 'CARMEN ALTO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50105, '050105', 'AYACUCHO', 'HUAMANGA', 'CHIARA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50106, '050106', 'AYACUCHO', 'HUAMANGA', 'OCROS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50107, '050107', 'AYACUCHO', 'HUAMANGA', 'PACAYCASA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50108, '050108', 'AYACUCHO', 'HUAMANGA', 'QUINUA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50109, '050109', 'AYACUCHO', 'HUAMANGA', 'SAN JOSE DE TICLLAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50110, '050110', 'AYACUCHO', 'HUAMANGA', 'SAN JUAN BAUTISTA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50111, '050111', 'AYACUCHO', 'HUAMANGA', 'SANTIAGO DE PISCHA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50112, '050112', 'AYACUCHO', 'HUAMANGA', 'SOCOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50113, '050113', 'AYACUCHO', 'HUAMANGA', 'TAMBILLO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50114, '050114', 'AYACUCHO', 'HUAMANGA', 'VINCHOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50115, '050115', 'AYACUCHO', 'HUAMANGA', 'JESUS NAZARENO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50116, '050116', 'AYACUCHO', 'HUAMANGA', 'ANDRES AVELINO CACERES DORREGARAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50201, '050201', 'AYACUCHO', 'CANGALLO', 'CANGALLO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50202, '050202', 'AYACUCHO', 'CANGALLO', 'CHUSCHI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50203, '050203', 'AYACUCHO', 'CANGALLO', 'LOS MOROCHUCOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50204, '050204', 'AYACUCHO', 'CANGALLO', 'MARIA PARADO DE BELLIDO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50205, '050205', 'AYACUCHO', 'CANGALLO', 'PARAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50206, '050206', 'AYACUCHO', 'CANGALLO', 'TOTOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50301, '050301', 'AYACUCHO', 'HUANCA SANCOS', 'SANCOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50302, '050302', 'AYACUCHO', 'HUANCA SANCOS', 'CARAPO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50303, '050303', 'AYACUCHO', 'HUANCA SANCOS', 'SACSAMARCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50304, '050304', 'AYACUCHO', 'HUANCA SANCOS', 'SANTIAGO DE LUCANAMARCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50401, '050401', 'AYACUCHO', 'HUANTA', 'HUANTA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50402, '050402', 'AYACUCHO', 'HUANTA', 'AYAHUANCO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50403, '050403', 'AYACUCHO', 'HUANTA', 'HUAMANGUILLA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50404, '050404', 'AYACUCHO', 'HUANTA', 'IGUAIN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50405, '050405', 'AYACUCHO', 'HUANTA', 'LURICOCHA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50406, '050406', 'AYACUCHO', 'HUANTA', 'SANTILLANA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50407, '050407', 'AYACUCHO', 'HUANTA', 'SIVIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50408, '050408', 'AYACUCHO', 'HUANTA', 'LLOCHEGUA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50409, '050409', 'AYACUCHO', 'HUANTA', 'CANAYRE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50410, '050410', 'AYACUCHO', 'HUANTA', 'UCHURACCAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50411, '050411', 'AYACUCHO', 'HUANTA', 'PUCACOLPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50412, '050412', 'AYACUCHO', 'HUANTA', 'CHACA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50501, '050501', 'AYACUCHO', 'LA MAR', 'SAN MIGUEL', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50502, '050502', 'AYACUCHO', 'LA MAR', 'ANCO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50503, '050503', 'AYACUCHO', 'LA MAR', 'AYNA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50504, '050504', 'AYACUCHO', 'LA MAR', 'CHILCAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50505, '050505', 'AYACUCHO', 'LA MAR', 'CHUNGUI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50506, '050506', 'AYACUCHO', 'LA MAR', 'LUIS CARRANZA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27');
INSERT INTO `ubigeo` (`id`, `codigo`, `departamento`, `provincia`, `distrito`, `activo`, `created_at`, `updated_at`) VALUES
(50507, '050507', 'AYACUCHO', 'LA MAR', 'SANTA ROSA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50508, '050508', 'AYACUCHO', 'LA MAR', 'TAMBO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50509, '050509', 'AYACUCHO', 'LA MAR', 'SAMUGARI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50510, '050510', 'AYACUCHO', 'LA MAR', 'ANCHIHUAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50511, '050511', 'AYACUCHO', 'LA MAR', 'ORONCCOY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50601, '050601', 'AYACUCHO', 'LUCANAS', 'PUQUIO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50602, '050602', 'AYACUCHO', 'LUCANAS', 'AUCARA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50603, '050603', 'AYACUCHO', 'LUCANAS', 'CABANA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50604, '050604', 'AYACUCHO', 'LUCANAS', 'CARMEN SALCEDO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50605, '050605', 'AYACUCHO', 'LUCANAS', 'CHAVIÑA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50606, '050606', 'AYACUCHO', 'LUCANAS', 'CHIPAO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50607, '050607', 'AYACUCHO', 'LUCANAS', 'HUAC-HUAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50608, '050608', 'AYACUCHO', 'LUCANAS', 'LARAMATE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50609, '050609', 'AYACUCHO', 'LUCANAS', 'LEONCIO PRADO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50610, '050610', 'AYACUCHO', 'LUCANAS', 'LLAUTA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50611, '050611', 'AYACUCHO', 'LUCANAS', 'LUCANAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50612, '050612', 'AYACUCHO', 'LUCANAS', 'OCAÑA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50613, '050613', 'AYACUCHO', 'LUCANAS', 'OTOCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50614, '050614', 'AYACUCHO', 'LUCANAS', 'SAISA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50615, '050615', 'AYACUCHO', 'LUCANAS', 'SAN CRISTOBAL', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50616, '050616', 'AYACUCHO', 'LUCANAS', 'SAN JUAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50617, '050617', 'AYACUCHO', 'LUCANAS', 'SAN PEDRO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50618, '050618', 'AYACUCHO', 'LUCANAS', 'SAN PEDRO DE PALCO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50619, '050619', 'AYACUCHO', 'LUCANAS', 'SANCOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50620, '050620', 'AYACUCHO', 'LUCANAS', 'SANTA ANA DE HUAYCAHUACHO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50621, '050621', 'AYACUCHO', 'LUCANAS', 'SANTA LUCIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50701, '050701', 'AYACUCHO', 'PARINACOCHAS', 'CORACORA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50702, '050702', 'AYACUCHO', 'PARINACOCHAS', 'CHUMPI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50703, '050703', 'AYACUCHO', 'PARINACOCHAS', 'CORONEL CASTAÑEDA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50704, '050704', 'AYACUCHO', 'PARINACOCHAS', 'PACAPAUSA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50705, '050705', 'AYACUCHO', 'PARINACOCHAS', 'PULLO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50706, '050706', 'AYACUCHO', 'PARINACOCHAS', 'PUYUSCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50707, '050707', 'AYACUCHO', 'PARINACOCHAS', 'SAN FRANCISCO DE RAVACAYCO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50708, '050708', 'AYACUCHO', 'PARINACOCHAS', 'UPAHUACHO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50801, '050801', 'AYACUCHO', 'PÀUCAR DEL SARA SARA', 'PAUSA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50802, '050802', 'AYACUCHO', 'PÀUCAR DEL SARA SARA', 'COLTA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50803, '050803', 'AYACUCHO', 'PÀUCAR DEL SARA SARA', 'CORCULLA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50804, '050804', 'AYACUCHO', 'PÀUCAR DEL SARA SARA', 'LAMPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50805, '050805', 'AYACUCHO', 'PÀUCAR DEL SARA SARA', 'MARCABAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50806, '050806', 'AYACUCHO', 'PÀUCAR DEL SARA SARA', 'OYOLO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50807, '050807', 'AYACUCHO', 'PÀUCAR DEL SARA SARA', 'PARARCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50808, '050808', 'AYACUCHO', 'PÀUCAR DEL SARA SARA', 'SAN JAVIER DE ALPABAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50809, '050809', 'AYACUCHO', 'PÀUCAR DEL SARA SARA', 'SAN JOSE DE USHUA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50810, '050810', 'AYACUCHO', 'PÀUCAR DEL SARA SARA', 'SARA SARA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50901, '050901', 'AYACUCHO', 'SUCRE', 'QUEROBAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50902, '050902', 'AYACUCHO', 'SUCRE', 'BELEN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50903, '050903', 'AYACUCHO', 'SUCRE', 'CHALCOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50904, '050904', 'AYACUCHO', 'SUCRE', 'CHILCAYOC', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50905, '050905', 'AYACUCHO', 'SUCRE', 'HUACAÑA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50906, '050906', 'AYACUCHO', 'SUCRE', 'MORCOLLA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50907, '050907', 'AYACUCHO', 'SUCRE', 'PAICO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50908, '050908', 'AYACUCHO', 'SUCRE', 'SAN PEDRO DE LARCAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50909, '050909', 'AYACUCHO', 'SUCRE', 'SAN SALVADOR DE QUIJE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50910, '050910', 'AYACUCHO', 'SUCRE', 'SANTIAGO DE PAUCARAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(50911, '050911', 'AYACUCHO', 'SUCRE', 'SORAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(51001, '051001', 'AYACUCHO', 'VICTOR FAJARDO', 'HUANCAPI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(51002, '051002', 'AYACUCHO', 'VICTOR FAJARDO', 'ALCAMENCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(51003, '051003', 'AYACUCHO', 'VICTOR FAJARDO', 'APONGO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(51004, '051004', 'AYACUCHO', 'VICTOR FAJARDO', 'ASQUIPATA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(51005, '051005', 'AYACUCHO', 'VICTOR FAJARDO', 'CANARIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(51006, '051006', 'AYACUCHO', 'VICTOR FAJARDO', 'CAYARA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(51007, '051007', 'AYACUCHO', 'VICTOR FAJARDO', 'COLCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(51008, '051008', 'AYACUCHO', 'VICTOR FAJARDO', 'HUAMANQUIQUIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(51009, '051009', 'AYACUCHO', 'VICTOR FAJARDO', 'HUANCARAYLLA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(51010, '051010', 'AYACUCHO', 'VICTOR FAJARDO', 'HUAYA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(51011, '051011', 'AYACUCHO', 'VICTOR FAJARDO', 'SARHUA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(51012, '051012', 'AYACUCHO', 'VICTOR FAJARDO', 'VILCANCHOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(51101, '051101', 'AYACUCHO', 'VILCAS HUAMAN', 'VILCAS HUAMAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(51102, '051102', 'AYACUCHO', 'VILCAS HUAMAN', 'ACCOMARCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(51103, '051103', 'AYACUCHO', 'VILCAS HUAMAN', 'CARHUANCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(51104, '051104', 'AYACUCHO', 'VILCAS HUAMAN', 'CONCEPCION', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(51105, '051105', 'AYACUCHO', 'VILCAS HUAMAN', 'HUAMBALPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(51106, '051106', 'AYACUCHO', 'VILCAS HUAMAN', 'INDEPENDENCIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(51107, '051107', 'AYACUCHO', 'VILCAS HUAMAN', 'SAURAMA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(51108, '051108', 'AYACUCHO', 'VILCAS HUAMAN', 'VISCHONGO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60101, '060101', 'CAJAMARCA', 'CAJAMARCA', 'CAJAMARCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60102, '060102', 'CAJAMARCA', 'CAJAMARCA', 'ASUNCION', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60103, '060103', 'CAJAMARCA', 'CAJAMARCA', 'CHETILLA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60104, '060104', 'CAJAMARCA', 'CAJAMARCA', 'COSPAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60105, '060105', 'CAJAMARCA', 'CAJAMARCA', 'ENCAÑADA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60106, '060106', 'CAJAMARCA', 'CAJAMARCA', 'JESUS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60107, '060107', 'CAJAMARCA', 'CAJAMARCA', 'LLACANORA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60108, '060108', 'CAJAMARCA', 'CAJAMARCA', 'LOS BAÑOS DEL INCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60109, '060109', 'CAJAMARCA', 'CAJAMARCA', 'MAGDALENA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60110, '060110', 'CAJAMARCA', 'CAJAMARCA', 'MATARA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60111, '060111', 'CAJAMARCA', 'CAJAMARCA', 'NAMORA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60112, '060112', 'CAJAMARCA', 'CAJAMARCA', 'SAN JUAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60201, '060201', 'CAJAMARCA', 'CAJABAMBA', 'CAJABAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60202, '060202', 'CAJAMARCA', 'CAJABAMBA', 'CACHACHI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60203, '060203', 'CAJAMARCA', 'CAJABAMBA', 'CONDEBAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60204, '060204', 'CAJAMARCA', 'CAJABAMBA', 'SITACOCHA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60301, '060301', 'CAJAMARCA', 'CELENDIN', 'CELENDIN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60302, '060302', 'CAJAMARCA', 'CELENDIN', 'CHUMUCH', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60303, '060303', 'CAJAMARCA', 'CELENDIN', 'CORTEGANA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60304, '060304', 'CAJAMARCA', 'CELENDIN', 'HUASMIN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60305, '060305', 'CAJAMARCA', 'CELENDIN', 'JORGE CHAVEZ', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60306, '060306', 'CAJAMARCA', 'CELENDIN', 'JOSE GALVEZ', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60307, '060307', 'CAJAMARCA', 'CELENDIN', 'MIGUEL IGLESIAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60308, '060308', 'CAJAMARCA', 'CELENDIN', 'OXAMARCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60309, '060309', 'CAJAMARCA', 'CELENDIN', 'SOROCHUCO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60310, '060310', 'CAJAMARCA', 'CELENDIN', 'SUCRE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60311, '060311', 'CAJAMARCA', 'CELENDIN', 'UTCO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60312, '060312', 'CAJAMARCA', 'CELENDIN', 'LA LIBERTAD DE PALLAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60401, '060401', 'CAJAMARCA', 'CHOTA', 'CHOTA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60402, '060402', 'CAJAMARCA', 'CHOTA', 'ANGUIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60403, '060403', 'CAJAMARCA', 'CHOTA', 'CHADIN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60404, '060404', 'CAJAMARCA', 'CHOTA', 'CHIGUIRIP', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60405, '060405', 'CAJAMARCA', 'CHOTA', 'CHIMBAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60406, '060406', 'CAJAMARCA', 'CHOTA', 'CHOROPAMPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60407, '060407', 'CAJAMARCA', 'CHOTA', 'COCHABAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60408, '060408', 'CAJAMARCA', 'CHOTA', 'CONCHAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60409, '060409', 'CAJAMARCA', 'CHOTA', 'HUAMBOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60410, '060410', 'CAJAMARCA', 'CHOTA', 'LAJAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60411, '060411', 'CAJAMARCA', 'CHOTA', 'LLAMA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60412, '060412', 'CAJAMARCA', 'CHOTA', 'MIRACOSTA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60413, '060413', 'CAJAMARCA', 'CHOTA', 'PACCHA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60414, '060414', 'CAJAMARCA', 'CHOTA', 'PION', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60415, '060415', 'CAJAMARCA', 'CHOTA', 'QUEROCOTO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60416, '060416', 'CAJAMARCA', 'CHOTA', 'SAN JUAN DE LICUPIS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60417, '060417', 'CAJAMARCA', 'CHOTA', 'TACABAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60418, '060418', 'CAJAMARCA', 'CHOTA', 'TOCMOCHE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60419, '060419', 'CAJAMARCA', 'CHOTA', 'CHALAMARCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60501, '060501', 'CAJAMARCA', 'CONTUMAZA', 'CONTUMAZA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60502, '060502', 'CAJAMARCA', 'CONTUMAZA', 'CHILETE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60503, '060503', 'CAJAMARCA', 'CONTUMAZA', 'CUPISNIQUE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60504, '060504', 'CAJAMARCA', 'CONTUMAZA', 'GUZMANGO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60505, '060505', 'CAJAMARCA', 'CONTUMAZA', 'SAN BENITO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60506, '060506', 'CAJAMARCA', 'CONTUMAZA', 'SANTA CRUZ DE TOLEDO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60507, '060507', 'CAJAMARCA', 'CONTUMAZA', 'TANTARICA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60508, '060508', 'CAJAMARCA', 'CONTUMAZA', 'YONAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60601, '060601', 'CAJAMARCA', 'CUTERVO', 'CUTERVO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60602, '060602', 'CAJAMARCA', 'CUTERVO', 'CALLAYUC', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60603, '060603', 'CAJAMARCA', 'CUTERVO', 'CHOROS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60604, '060604', 'CAJAMARCA', 'CUTERVO', 'CUJILLO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60605, '060605', 'CAJAMARCA', 'CUTERVO', 'LA RAMADA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60606, '060606', 'CAJAMARCA', 'CUTERVO', 'PIMPINGOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60607, '060607', 'CAJAMARCA', 'CUTERVO', 'QUEROCOTILLO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60608, '060608', 'CAJAMARCA', 'CUTERVO', 'SAN ANDRES DE CUTERVO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60609, '060609', 'CAJAMARCA', 'CUTERVO', 'SAN JUAN DE CUTERVO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60610, '060610', 'CAJAMARCA', 'CUTERVO', 'SAN LUIS DE LUCMA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60611, '060611', 'CAJAMARCA', 'CUTERVO', 'SANTA CRUZ', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60612, '060612', 'CAJAMARCA', 'CUTERVO', 'SANTO DOMINGO DE LA CAPILLA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60613, '060613', 'CAJAMARCA', 'CUTERVO', 'SANTO TOMAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60614, '060614', 'CAJAMARCA', 'CUTERVO', 'SOCOTA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60615, '060615', 'CAJAMARCA', 'CUTERVO', 'TORIBIO CASANOVA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60701, '060701', 'CAJAMARCA', 'HUALGAYOC', 'BAMBAMARCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60702, '060702', 'CAJAMARCA', 'HUALGAYOC', 'CHUGUR', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60703, '060703', 'CAJAMARCA', 'HUALGAYOC', 'HUALGAYOC', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60801, '060801', 'CAJAMARCA', 'JAEN', 'JAEN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60802, '060802', 'CAJAMARCA', 'JAEN', 'BELLAVISTA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60803, '060803', 'CAJAMARCA', 'JAEN', 'CHONTALI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60804, '060804', 'CAJAMARCA', 'JAEN', 'COLASAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60805, '060805', 'CAJAMARCA', 'JAEN', 'HUABAL', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60806, '060806', 'CAJAMARCA', 'JAEN', 'LAS PIRIAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60807, '060807', 'CAJAMARCA', 'JAEN', 'POMAHUACA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60808, '060808', 'CAJAMARCA', 'JAEN', 'PUCARA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60809, '060809', 'CAJAMARCA', 'JAEN', 'SALLIQUE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60810, '060810', 'CAJAMARCA', 'JAEN', 'SAN FELIPE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60811, '060811', 'CAJAMARCA', 'JAEN', 'SAN JOSE DEL ALTO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60812, '060812', 'CAJAMARCA', 'JAEN', 'SANTA ROSA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60901, '060901', 'CAJAMARCA', 'SAN IGNACIO', 'SAN IGNACIO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60902, '060902', 'CAJAMARCA', 'SAN IGNACIO', 'CHIRINOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60903, '060903', 'CAJAMARCA', 'SAN IGNACIO', 'HUARANGO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60904, '060904', 'CAJAMARCA', 'SAN IGNACIO', 'LA COIPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60905, '060905', 'CAJAMARCA', 'SAN IGNACIO', 'NAMBALLE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60906, '060906', 'CAJAMARCA', 'SAN IGNACIO', 'SAN JOSE DE LOURDES', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(60907, '060907', 'CAJAMARCA', 'SAN IGNACIO', 'TABACONAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(61001, '061001', 'CAJAMARCA', 'SAN MARCOS', 'PEDRO GALVEZ', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(61002, '061002', 'CAJAMARCA', 'SAN MARCOS', 'CHANCAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(61003, '061003', 'CAJAMARCA', 'SAN MARCOS', 'EDUARDO VILLANUEVA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(61004, '061004', 'CAJAMARCA', 'SAN MARCOS', 'GREGORIO PITA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(61005, '061005', 'CAJAMARCA', 'SAN MARCOS', 'ICHOCAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(61006, '061006', 'CAJAMARCA', 'SAN MARCOS', 'JOSE MANUEL QUIROZ', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(61007, '061007', 'CAJAMARCA', 'SAN MARCOS', 'JOSE SABOGAL', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(61101, '061101', 'CAJAMARCA', 'SAN MIGUEL', 'SAN MIGUEL', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(61102, '061102', 'CAJAMARCA', 'SAN MIGUEL', 'BOLIVAR', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(61103, '061103', 'CAJAMARCA', 'SAN MIGUEL', 'CALQUIS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(61104, '061104', 'CAJAMARCA', 'SAN MIGUEL', 'CATILLUC', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(61105, '061105', 'CAJAMARCA', 'SAN MIGUEL', 'EL PRADO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(61106, '061106', 'CAJAMARCA', 'SAN MIGUEL', 'LA FLORIDA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(61107, '061107', 'CAJAMARCA', 'SAN MIGUEL', 'LLAPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(61108, '061108', 'CAJAMARCA', 'SAN MIGUEL', 'NANCHOC', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(61109, '061109', 'CAJAMARCA', 'SAN MIGUEL', 'NIEPOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(61110, '061110', 'CAJAMARCA', 'SAN MIGUEL', 'SAN GREGORIO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(61111, '061111', 'CAJAMARCA', 'SAN MIGUEL', 'SAN SILVESTRE DE COCHAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(61112, '061112', 'CAJAMARCA', 'SAN MIGUEL', 'TONGOD', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(61113, '061113', 'CAJAMARCA', 'SAN MIGUEL', 'UNION AGUA BLANCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(61201, '061201', 'CAJAMARCA', 'SAN PABLO', 'SAN PABLO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(61202, '061202', 'CAJAMARCA', 'SAN PABLO', 'SAN BERNARDINO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(61203, '061203', 'CAJAMARCA', 'SAN PABLO', 'SAN LUIS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(61204, '061204', 'CAJAMARCA', 'SAN PABLO', 'TUMBADEN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(61301, '061301', 'CAJAMARCA', 'SANTA CRUZ', 'SANTA CRUZ', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(61302, '061302', 'CAJAMARCA', 'SANTA CRUZ', 'ANDABAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(61303, '061303', 'CAJAMARCA', 'SANTA CRUZ', 'CATACHE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(61304, '061304', 'CAJAMARCA', 'SANTA CRUZ', 'CHANCAYBAÑOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(61305, '061305', 'CAJAMARCA', 'SANTA CRUZ', 'LA ESPERANZA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(61306, '061306', 'CAJAMARCA', 'SANTA CRUZ', 'NINABAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(61307, '061307', 'CAJAMARCA', 'SANTA CRUZ', 'PULAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(61308, '061308', 'CAJAMARCA', 'SANTA CRUZ', 'SAUCEPAMPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(61309, '061309', 'CAJAMARCA', 'SANTA CRUZ', 'SEXI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(61310, '061310', 'CAJAMARCA', 'SANTA CRUZ', 'UTICYACU', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(61311, '061311', 'CAJAMARCA', 'SANTA CRUZ', 'YAUYUCAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(70101, '070101', 'CALLAO', 'PROV. CONST. DEL CALLAO', 'CALLAO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(70102, '070102', 'CALLAO', 'PROV. CONST. DEL CALLAO', 'BELLAVISTA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(70103, '070103', 'CALLAO', 'PROV. CONST. DEL CALLAO', 'CARMEN DE LA LEGUA REYNOSO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(70104, '070104', 'CALLAO', 'PROV. CONST. DEL CALLAO', 'LA PERLA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(70105, '070105', 'CALLAO', 'PROV. CONST. DEL CALLAO', 'LA PUNTA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(70106, '070106', 'CALLAO', 'PROV. CONST. DEL CALLAO', 'VENTANILLA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(70107, '070107', 'CALLAO', 'PROV. CONST. DEL CALLAO', 'MI PERU', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80101, '080101', 'CUSCO', 'CUSCO', 'CUSCO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80102, '080102', 'CUSCO', 'CUSCO', 'CCORCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80103, '080103', 'CUSCO', 'CUSCO', 'POROY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80104, '080104', 'CUSCO', 'CUSCO', 'SAN JERONIMO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80105, '080105', 'CUSCO', 'CUSCO', 'SAN SEBASTIAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80106, '080106', 'CUSCO', 'CUSCO', 'SANTIAGO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80107, '080107', 'CUSCO', 'CUSCO', 'SAYLLA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80108, '080108', 'CUSCO', 'CUSCO', 'WANCHAQ', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80201, '080201', 'CUSCO', 'ACOMAYO', 'ACOMAYO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80202, '080202', 'CUSCO', 'ACOMAYO', 'ACOPIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80203, '080203', 'CUSCO', 'ACOMAYO', 'ACOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80204, '080204', 'CUSCO', 'ACOMAYO', 'MOSOC LLACTA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80205, '080205', 'CUSCO', 'ACOMAYO', 'POMACANCHI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80206, '080206', 'CUSCO', 'ACOMAYO', 'RONDOCAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80207, '080207', 'CUSCO', 'ACOMAYO', 'SANGARARA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80301, '080301', 'CUSCO', 'ANTA', 'ANTA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80302, '080302', 'CUSCO', 'ANTA', 'ANCAHUASI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80303, '080303', 'CUSCO', 'ANTA', 'CACHIMAYO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80304, '080304', 'CUSCO', 'ANTA', 'CHINCHAYPUJIO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80305, '080305', 'CUSCO', 'ANTA', 'HUAROCONDO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80306, '080306', 'CUSCO', 'ANTA', 'LIMATAMBO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80307, '080307', 'CUSCO', 'ANTA', 'MOLLEPATA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80308, '080308', 'CUSCO', 'ANTA', 'PUCYURA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80309, '080309', 'CUSCO', 'ANTA', 'ZURITE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80401, '080401', 'CUSCO', 'CALCA', 'CALCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80402, '080402', 'CUSCO', 'CALCA', 'COYA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80403, '080403', 'CUSCO', 'CALCA', 'LAMAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80404, '080404', 'CUSCO', 'CALCA', 'LARES', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80405, '080405', 'CUSCO', 'CALCA', 'PISAC', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80406, '080406', 'CUSCO', 'CALCA', 'SAN SALVADOR', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80407, '080407', 'CUSCO', 'CALCA', 'TARAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80408, '080408', 'CUSCO', 'CALCA', 'YANATILE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80501, '080501', 'CUSCO', 'CANAS', 'YANAOCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80502, '080502', 'CUSCO', 'CANAS', 'CHECCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80503, '080503', 'CUSCO', 'CANAS', 'KUNTURKANKI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80504, '080504', 'CUSCO', 'CANAS', 'LANGUI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80505, '080505', 'CUSCO', 'CANAS', 'LAYO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80506, '080506', 'CUSCO', 'CANAS', 'PAMPAMARCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80507, '080507', 'CUSCO', 'CANAS', 'QUEHUE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80508, '080508', 'CUSCO', 'CANAS', 'TUPAC AMARU', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80601, '080601', 'CUSCO', 'CANCHIS', 'SICUANI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80602, '080602', 'CUSCO', 'CANCHIS', 'CHECACUPE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80603, '080603', 'CUSCO', 'CANCHIS', 'COMBAPATA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80604, '080604', 'CUSCO', 'CANCHIS', 'MARANGANI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80605, '080605', 'CUSCO', 'CANCHIS', 'PITUMARCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80606, '080606', 'CUSCO', 'CANCHIS', 'SAN PABLO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80607, '080607', 'CUSCO', 'CANCHIS', 'SAN PEDRO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80608, '080608', 'CUSCO', 'CANCHIS', 'TINTA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80701, '080701', 'CUSCO', 'CHUMBIVILCAS', 'SANTO TOMAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80702, '080702', 'CUSCO', 'CHUMBIVILCAS', 'CAPACMARCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80703, '080703', 'CUSCO', 'CHUMBIVILCAS', 'CHAMACA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80704, '080704', 'CUSCO', 'CHUMBIVILCAS', 'COLQUEMARCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80705, '080705', 'CUSCO', 'CHUMBIVILCAS', 'LIVITACA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80706, '080706', 'CUSCO', 'CHUMBIVILCAS', 'LLUSCO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80707, '080707', 'CUSCO', 'CHUMBIVILCAS', 'QUIÑOTA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80708, '080708', 'CUSCO', 'CHUMBIVILCAS', 'VELILLE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80801, '080801', 'CUSCO', 'ESPINAR', 'ESPINAR', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80802, '080802', 'CUSCO', 'ESPINAR', 'CONDOROMA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80803, '080803', 'CUSCO', 'ESPINAR', 'COPORAQUE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80804, '080804', 'CUSCO', 'ESPINAR', 'OCORURO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80805, '080805', 'CUSCO', 'ESPINAR', 'PALLPATA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80806, '080806', 'CUSCO', 'ESPINAR', 'PICHIGUA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80807, '080807', 'CUSCO', 'ESPINAR', 'SUYCKUTAMBO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80808, '080808', 'CUSCO', 'ESPINAR', 'ALTO PICHIGUA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80901, '080901', 'CUSCO', 'LA CONVENCION', 'SANTA ANA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80902, '080902', 'CUSCO', 'LA CONVENCION', 'ECHARATE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80903, '080903', 'CUSCO', 'LA CONVENCION', 'HUAYOPATA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80904, '080904', 'CUSCO', 'LA CONVENCION', 'MARANURA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80905, '080905', 'CUSCO', 'LA CONVENCION', 'OCOBAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80906, '080906', 'CUSCO', 'LA CONVENCION', 'QUELLOUNO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80907, '080907', 'CUSCO', 'LA CONVENCION', 'KIMBIRI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80908, '080908', 'CUSCO', 'LA CONVENCION', 'SANTA TERESA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80909, '080909', 'CUSCO', 'LA CONVENCION', 'VILCABAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80910, '080910', 'CUSCO', 'LA CONVENCION', 'PICHARI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80911, '080911', 'CUSCO', 'LA CONVENCION', 'INKAWASI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80912, '080912', 'CUSCO', 'LA CONVENCION', 'VILLA VIRGEN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80913, '080913', 'CUSCO', 'LA CONVENCION', 'VILLA KINTIARINA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(80914, '080914', 'CUSCO', 'LA CONVENCION', 'MEGANTONI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(81001, '081001', 'CUSCO', 'PARURO', 'PARURO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(81002, '081002', 'CUSCO', 'PARURO', 'ACCHA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(81003, '081003', 'CUSCO', 'PARURO', 'CCAPI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(81004, '081004', 'CUSCO', 'PARURO', 'COLCHA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(81005, '081005', 'CUSCO', 'PARURO', 'HUANOQUITE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(81006, '081006', 'CUSCO', 'PARURO', 'OMACHA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(81007, '081007', 'CUSCO', 'PARURO', 'PACCARITAMBO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(81008, '081008', 'CUSCO', 'PARURO', 'PILLPINTO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(81009, '081009', 'CUSCO', 'PARURO', 'YAURISQUE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(81101, '081101', 'CUSCO', 'PAUCARTAMBO', 'PAUCARTAMBO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(81102, '081102', 'CUSCO', 'PAUCARTAMBO', 'CAICAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(81103, '081103', 'CUSCO', 'PAUCARTAMBO', 'CHALLABAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(81104, '081104', 'CUSCO', 'PAUCARTAMBO', 'COLQUEPATA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(81105, '081105', 'CUSCO', 'PAUCARTAMBO', 'HUANCARANI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(81106, '081106', 'CUSCO', 'PAUCARTAMBO', 'KOSÑIPATA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(81201, '081201', 'CUSCO', 'QUISPICANCHI', 'URCOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(81202, '081202', 'CUSCO', 'QUISPICANCHI', 'ANDAHUAYLILLAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(81203, '081203', 'CUSCO', 'QUISPICANCHI', 'CAMANTI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(81204, '081204', 'CUSCO', 'QUISPICANCHI', 'CCARHUAYO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(81205, '081205', 'CUSCO', 'QUISPICANCHI', 'CCATCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(81206, '081206', 'CUSCO', 'QUISPICANCHI', 'CUSIPATA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(81207, '081207', 'CUSCO', 'QUISPICANCHI', 'HUARO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(81208, '081208', 'CUSCO', 'QUISPICANCHI', 'LUCRE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(81209, '081209', 'CUSCO', 'QUISPICANCHI', 'MARCAPATA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(81210, '081210', 'CUSCO', 'QUISPICANCHI', 'OCONGATE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(81211, '081211', 'CUSCO', 'QUISPICANCHI', 'OROPESA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(81212, '081212', 'CUSCO', 'QUISPICANCHI', 'QUIQUIJANA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(81301, '081301', 'CUSCO', 'URUBAMBA', 'URUBAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(81302, '081302', 'CUSCO', 'URUBAMBA', 'CHINCHERO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(81303, '081303', 'CUSCO', 'URUBAMBA', 'HUAYLLABAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(81304, '081304', 'CUSCO', 'URUBAMBA', 'MACHUPICCHU', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(81305, '081305', 'CUSCO', 'URUBAMBA', 'MARAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(81306, '081306', 'CUSCO', 'URUBAMBA', 'OLLANTAYTAMBO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(81307, '081307', 'CUSCO', 'URUBAMBA', 'YUCAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90101, '090101', 'HUANCAVELICA', 'HUANCAVELICA', 'HUANCAVELICA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90102, '090102', 'HUANCAVELICA', 'HUANCAVELICA', 'ACOBAMBILLA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90103, '090103', 'HUANCAVELICA', 'HUANCAVELICA', 'ACORIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90104, '090104', 'HUANCAVELICA', 'HUANCAVELICA', 'CONAYCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90105, '090105', 'HUANCAVELICA', 'HUANCAVELICA', 'CUENCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90106, '090106', 'HUANCAVELICA', 'HUANCAVELICA', 'HUACHOCOLPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90107, '090107', 'HUANCAVELICA', 'HUANCAVELICA', 'HUAYLLAHUARA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90108, '090108', 'HUANCAVELICA', 'HUANCAVELICA', 'IZCUCHACA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90109, '090109', 'HUANCAVELICA', 'HUANCAVELICA', 'LARIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90110, '090110', 'HUANCAVELICA', 'HUANCAVELICA', 'MANTA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90111, '090111', 'HUANCAVELICA', 'HUANCAVELICA', 'MARISCAL CACERES', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90112, '090112', 'HUANCAVELICA', 'HUANCAVELICA', 'MOYA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90113, '090113', 'HUANCAVELICA', 'HUANCAVELICA', 'NUEVO OCCORO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90114, '090114', 'HUANCAVELICA', 'HUANCAVELICA', 'PALCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90115, '090115', 'HUANCAVELICA', 'HUANCAVELICA', 'PILCHACA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90116, '090116', 'HUANCAVELICA', 'HUANCAVELICA', 'VILCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90117, '090117', 'HUANCAVELICA', 'HUANCAVELICA', 'YAULI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90118, '090118', 'HUANCAVELICA', 'HUANCAVELICA', 'ASCENSION', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90119, '090119', 'HUANCAVELICA', 'HUANCAVELICA', 'HUANDO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90201, '090201', 'HUANCAVELICA', 'ACOBAMBA', 'ACOBAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90202, '090202', 'HUANCAVELICA', 'ACOBAMBA', 'ANDABAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90203, '090203', 'HUANCAVELICA', 'ACOBAMBA', 'ANTA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90204, '090204', 'HUANCAVELICA', 'ACOBAMBA', 'CAJA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90205, '090205', 'HUANCAVELICA', 'ACOBAMBA', 'MARCAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90206, '090206', 'HUANCAVELICA', 'ACOBAMBA', 'PAUCARA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90207, '090207', 'HUANCAVELICA', 'ACOBAMBA', 'POMACOCHA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90208, '090208', 'HUANCAVELICA', 'ACOBAMBA', 'ROSARIO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90301, '090301', 'HUANCAVELICA', 'ANGARAES', 'LIRCAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90302, '090302', 'HUANCAVELICA', 'ANGARAES', 'ANCHONGA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90303, '090303', 'HUANCAVELICA', 'ANGARAES', 'CALLANMARCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90304, '090304', 'HUANCAVELICA', 'ANGARAES', 'CCOCHACCASA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90305, '090305', 'HUANCAVELICA', 'ANGARAES', 'CHINCHO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90306, '090306', 'HUANCAVELICA', 'ANGARAES', 'CONGALLA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90307, '090307', 'HUANCAVELICA', 'ANGARAES', 'HUANCA-HUANCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90308, '090308', 'HUANCAVELICA', 'ANGARAES', 'HUAYLLAY GRANDE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90309, '090309', 'HUANCAVELICA', 'ANGARAES', 'JULCAMARCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90310, '090310', 'HUANCAVELICA', 'ANGARAES', 'SAN ANTONIO DE ANTAPARCO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90311, '090311', 'HUANCAVELICA', 'ANGARAES', 'SANTO TOMAS DE PATA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90312, '090312', 'HUANCAVELICA', 'ANGARAES', 'SECCLLA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90401, '090401', 'HUANCAVELICA', 'CASTROVIRREYNA', 'CASTROVIRREYNA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90402, '090402', 'HUANCAVELICA', 'CASTROVIRREYNA', 'ARMA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90403, '090403', 'HUANCAVELICA', 'CASTROVIRREYNA', 'AURAHUA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90404, '090404', 'HUANCAVELICA', 'CASTROVIRREYNA', 'CAPILLAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90405, '090405', 'HUANCAVELICA', 'CASTROVIRREYNA', 'CHUPAMARCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90406, '090406', 'HUANCAVELICA', 'CASTROVIRREYNA', 'COCAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90407, '090407', 'HUANCAVELICA', 'CASTROVIRREYNA', 'HUACHOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90408, '090408', 'HUANCAVELICA', 'CASTROVIRREYNA', 'HUAMATAMBO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90409, '090409', 'HUANCAVELICA', 'CASTROVIRREYNA', 'MOLLEPAMPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90410, '090410', 'HUANCAVELICA', 'CASTROVIRREYNA', 'SAN JUAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90411, '090411', 'HUANCAVELICA', 'CASTROVIRREYNA', 'SANTA ANA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90412, '090412', 'HUANCAVELICA', 'CASTROVIRREYNA', 'TANTARA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90413, '090413', 'HUANCAVELICA', 'CASTROVIRREYNA', 'TICRAPO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90501, '090501', 'HUANCAVELICA', 'CHURCAMPA', 'CHURCAMPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90502, '090502', 'HUANCAVELICA', 'CHURCAMPA', 'ANCO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90503, '090503', 'HUANCAVELICA', 'CHURCAMPA', 'CHINCHIHUASI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90504, '090504', 'HUANCAVELICA', 'CHURCAMPA', 'EL CARMEN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90505, '090505', 'HUANCAVELICA', 'CHURCAMPA', 'LA MERCED', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90506, '090506', 'HUANCAVELICA', 'CHURCAMPA', 'LOCROJA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90507, '090507', 'HUANCAVELICA', 'CHURCAMPA', 'PAUCARBAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90508, '090508', 'HUANCAVELICA', 'CHURCAMPA', 'SAN MIGUEL DE MAYOCC', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90509, '090509', 'HUANCAVELICA', 'CHURCAMPA', 'SAN PEDRO DE CORIS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90510, '090510', 'HUANCAVELICA', 'CHURCAMPA', 'PACHAMARCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90511, '090511', 'HUANCAVELICA', 'CHURCAMPA', 'COSME', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90601, '090601', 'HUANCAVELICA', 'HUAYTARA', 'HUAYTARA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90602, '090602', 'HUANCAVELICA', 'HUAYTARA', 'AYAVI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90603, '090603', 'HUANCAVELICA', 'HUAYTARA', 'CORDOVA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90604, '090604', 'HUANCAVELICA', 'HUAYTARA', 'HUAYACUNDO ARMA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90605, '090605', 'HUANCAVELICA', 'HUAYTARA', 'LARAMARCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90606, '090606', 'HUANCAVELICA', 'HUAYTARA', 'OCOYO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90607, '090607', 'HUANCAVELICA', 'HUAYTARA', 'PILPICHACA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90608, '090608', 'HUANCAVELICA', 'HUAYTARA', 'QUERCO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90609, '090609', 'HUANCAVELICA', 'HUAYTARA', 'QUITO-ARMA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90610, '090610', 'HUANCAVELICA', 'HUAYTARA', 'SAN ANTONIO DE CUSICANCHA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90611, '090611', 'HUANCAVELICA', 'HUAYTARA', 'SAN FRANCISCO DE SANGAYAICO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90612, '090612', 'HUANCAVELICA', 'HUAYTARA', 'SAN ISIDRO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90613, '090613', 'HUANCAVELICA', 'HUAYTARA', 'SANTIAGO DE CHOCORVOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90614, '090614', 'HUANCAVELICA', 'HUAYTARA', 'SANTIAGO DE QUIRAHUARA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90615, '090615', 'HUANCAVELICA', 'HUAYTARA', 'SANTO DOMINGO DE CAPILLAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90616, '090616', 'HUANCAVELICA', 'HUAYTARA', 'TAMBO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90701, '090701', 'HUANCAVELICA', 'TAYACAJA', 'PAMPAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90702, '090702', 'HUANCAVELICA', 'TAYACAJA', 'ACOSTAMBO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90703, '090703', 'HUANCAVELICA', 'TAYACAJA', 'ACRAQUIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90704, '090704', 'HUANCAVELICA', 'TAYACAJA', 'AHUAYCHA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90705, '090705', 'HUANCAVELICA', 'TAYACAJA', 'COLCABAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90706, '090706', 'HUANCAVELICA', 'TAYACAJA', 'DANIEL HERNANDEZ', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90707, '090707', 'HUANCAVELICA', 'TAYACAJA', 'HUACHOCOLPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90708, '090708', 'HUANCAVELICA', 'TAYACAJA', 'HUARIBAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90709, '090709', 'HUANCAVELICA', 'TAYACAJA', 'ÑAHUIMPUQUIO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90710, '090710', 'HUANCAVELICA', 'TAYACAJA', 'PAZOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90711, '090711', 'HUANCAVELICA', 'TAYACAJA', 'QUISHUAR', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90712, '090712', 'HUANCAVELICA', 'TAYACAJA', 'SALCABAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90713, '090713', 'HUANCAVELICA', 'TAYACAJA', 'SALCAHUASI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90714, '090714', 'HUANCAVELICA', 'TAYACAJA', 'SAN MARCOS DE ROCCHAC', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90715, '090715', 'HUANCAVELICA', 'TAYACAJA', 'SURCUBAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90716, '090716', 'HUANCAVELICA', 'TAYACAJA', 'TINTAY PUNCU', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90717, '090717', 'HUANCAVELICA', 'TAYACAJA', 'QUICHUAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90718, '090718', 'HUANCAVELICA', 'TAYACAJA', 'ANDAYMARCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90719, '090719', 'HUANCAVELICA', 'TAYACAJA', 'ROBLE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90720, '090720', 'HUANCAVELICA', 'TAYACAJA', 'PICHOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(90721, '090721', 'HUANCAVELICA', 'TAYACAJA', 'SANTIAGO DE TUCUMA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100101, '100101', 'HUANUCO', 'HUANUCO', 'HUANUCO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100102, '100102', 'HUANUCO', 'HUANUCO', 'AMARILIS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100103, '100103', 'HUANUCO', 'HUANUCO', 'CHINCHAO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100104, '100104', 'HUANUCO', 'HUANUCO', 'CHURUBAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100105, '100105', 'HUANUCO', 'HUANUCO', 'MARGOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100106, '100106', 'HUANUCO', 'HUANUCO', 'QUISQUI (KICHKI)', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100107, '100107', 'HUANUCO', 'HUANUCO', 'SAN FRANCISCO DE CAYRAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100108, '100108', 'HUANUCO', 'HUANUCO', 'SAN PEDRO DE CHAULAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100109, '100109', 'HUANUCO', 'HUANUCO', 'SANTA MARIA DEL VALLE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100110, '100110', 'HUANUCO', 'HUANUCO', 'YARUMAYO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100111, '100111', 'HUANUCO', 'HUANUCO', 'PILLCO MARCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100112, '100112', 'HUANUCO', 'HUANUCO', 'YACUS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100113, '100113', 'HUANUCO', 'HUANUCO', 'SAN PABLO DE PILLAO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100201, '100201', 'HUANUCO', 'AMBO', 'AMBO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100202, '100202', 'HUANUCO', 'AMBO', 'CAYNA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100203, '100203', 'HUANUCO', 'AMBO', 'COLPAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100204, '100204', 'HUANUCO', 'AMBO', 'CONCHAMARCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100205, '100205', 'HUANUCO', 'AMBO', 'HUACAR', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100206, '100206', 'HUANUCO', 'AMBO', 'SAN FRANCISCO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100207, '100207', 'HUANUCO', 'AMBO', 'SAN RAFAEL', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100208, '100208', 'HUANUCO', 'AMBO', 'TOMAY KICHWA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100301, '100301', 'HUANUCO', 'DOS DE MAYO', 'LA UNION', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100307, '100307', 'HUANUCO', 'DOS DE MAYO', 'CHUQUIS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100311, '100311', 'HUANUCO', 'DOS DE MAYO', 'MARIAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100313, '100313', 'HUANUCO', 'DOS DE MAYO', 'PACHAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100316, '100316', 'HUANUCO', 'DOS DE MAYO', 'QUIVILLA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100317, '100317', 'HUANUCO', 'DOS DE MAYO', 'RIPAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100321, '100321', 'HUANUCO', 'DOS DE MAYO', 'SHUNQUI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100322, '100322', 'HUANUCO', 'DOS DE MAYO', 'SILLAPATA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100323, '100323', 'HUANUCO', 'DOS DE MAYO', 'YANAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100401, '100401', 'HUANUCO', 'HUACAYBAMBA', 'HUACAYBAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100402, '100402', 'HUANUCO', 'HUACAYBAMBA', 'CANCHABAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100403, '100403', 'HUANUCO', 'HUACAYBAMBA', 'COCHABAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100404, '100404', 'HUANUCO', 'HUACAYBAMBA', 'PINRA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100501, '100501', 'HUANUCO', 'HUAMALIES', 'LLATA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100502, '100502', 'HUANUCO', 'HUAMALIES', 'ARANCAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100503, '100503', 'HUANUCO', 'HUAMALIES', 'CHAVIN DE PARIARCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100504, '100504', 'HUANUCO', 'HUAMALIES', 'JACAS GRANDE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100505, '100505', 'HUANUCO', 'HUAMALIES', 'JIRCAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100506, '100506', 'HUANUCO', 'HUAMALIES', 'MIRAFLORES', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100507, '100507', 'HUANUCO', 'HUAMALIES', 'MONZON', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100508, '100508', 'HUANUCO', 'HUAMALIES', 'PUNCHAO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100509, '100509', 'HUANUCO', 'HUAMALIES', 'PUÑOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100510, '100510', 'HUANUCO', 'HUAMALIES', 'SINGA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100511, '100511', 'HUANUCO', 'HUAMALIES', 'TANTAMAYO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100601, '100601', 'HUANUCO', 'LEONCIO PRADO', 'RUPA-RUPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100602, '100602', 'HUANUCO', 'LEONCIO PRADO', 'DANIEL ALOMIA ROBLES', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100603, '100603', 'HUANUCO', 'LEONCIO PRADO', 'HERMILIO VALDIZAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100604, '100604', 'HUANUCO', 'LEONCIO PRADO', 'JOSE CRESPO Y CASTILLO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100605, '100605', 'HUANUCO', 'LEONCIO PRADO', 'LUYANDO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100606, '100606', 'HUANUCO', 'LEONCIO PRADO', 'MARIANO DAMASO BERAUN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100607, '100607', 'HUANUCO', 'LEONCIO PRADO', 'PUCAYACU', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100608, '100608', 'HUANUCO', 'LEONCIO PRADO', 'CASTILLO GRANDE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100609, '100609', 'HUANUCO', 'LEONCIO PRADO', 'PUEBLO NUEVO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27');
INSERT INTO `ubigeo` (`id`, `codigo`, `departamento`, `provincia`, `distrito`, `activo`, `created_at`, `updated_at`) VALUES
(100610, '100610', 'HUANUCO', 'LEONCIO PRADO', 'SANTO DOMINGO DE ANDA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100701, '100701', 'HUANUCO', 'MARAÑON', 'HUACRACHUCO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100702, '100702', 'HUANUCO', 'MARAÑON', 'CHOLON', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100703, '100703', 'HUANUCO', 'MARAÑON', 'SAN BUENAVENTURA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100704, '100704', 'HUANUCO', 'MARAÑON', 'LA MORADA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100705, '100705', 'HUANUCO', 'MARAÑON', 'SANTA ROSA DE ALTO YANAJANCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100801, '100801', 'HUANUCO', 'PACHITEA', 'PANAO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100802, '100802', 'HUANUCO', 'PACHITEA', 'CHAGLLA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100803, '100803', 'HUANUCO', 'PACHITEA', 'MOLINO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100804, '100804', 'HUANUCO', 'PACHITEA', 'UMARI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100901, '100901', 'HUANUCO', 'PUERTO INCA', 'PUERTO INCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100902, '100902', 'HUANUCO', 'PUERTO INCA', 'CODO DEL POZUZO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100903, '100903', 'HUANUCO', 'PUERTO INCA', 'HONORIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100904, '100904', 'HUANUCO', 'PUERTO INCA', 'TOURNAVISTA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(100905, '100905', 'HUANUCO', 'PUERTO INCA', 'YUYAPICHIS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(101001, '101001', 'HUANUCO', 'LAURICOCHA', 'JESUS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(101002, '101002', 'HUANUCO', 'LAURICOCHA', 'BAÑOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(101003, '101003', 'HUANUCO', 'LAURICOCHA', 'JIVIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(101004, '101004', 'HUANUCO', 'LAURICOCHA', 'QUEROPALCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(101005, '101005', 'HUANUCO', 'LAURICOCHA', 'RONDOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(101006, '101006', 'HUANUCO', 'LAURICOCHA', 'SAN FRANCISCO DE ASIS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(101007, '101007', 'HUANUCO', 'LAURICOCHA', 'SAN MIGUEL DE CAURI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(101101, '101101', 'HUANUCO', 'YAROWILCA', 'CHAVINILLO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(101102, '101102', 'HUANUCO', 'YAROWILCA', 'CAHUAC', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(101103, '101103', 'HUANUCO', 'YAROWILCA', 'CHACABAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(101104, '101104', 'HUANUCO', 'YAROWILCA', 'APARICIO POMARES', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(101105, '101105', 'HUANUCO', 'YAROWILCA', 'JACAS CHICO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(101106, '101106', 'HUANUCO', 'YAROWILCA', 'OBAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(101107, '101107', 'HUANUCO', 'YAROWILCA', 'PAMPAMARCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(101108, '101108', 'HUANUCO', 'YAROWILCA', 'CHORAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110101, '110101', 'ICA', 'ICA', 'ICA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110102, '110102', 'ICA', 'ICA', 'LA TINGUIÑA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110103, '110103', 'ICA', 'ICA', 'LOS AQUIJES', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110104, '110104', 'ICA', 'ICA', 'OCUCAJE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110105, '110105', 'ICA', 'ICA', 'PACHACUTEC', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110106, '110106', 'ICA', 'ICA', 'PARCONA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110107, '110107', 'ICA', 'ICA', 'PUEBLO NUEVO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110108, '110108', 'ICA', 'ICA', 'SALAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110109, '110109', 'ICA', 'ICA', 'SAN JOSE DE LOS MOLINOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110110, '110110', 'ICA', 'ICA', 'SAN JUAN BAUTISTA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110111, '110111', 'ICA', 'ICA', 'SANTIAGO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110112, '110112', 'ICA', 'ICA', 'SUBTANJALLA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110113, '110113', 'ICA', 'ICA', 'TATE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110114, '110114', 'ICA', 'ICA', 'YAUCA DEL ROSARIO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110201, '110201', 'ICA', 'CHINCHA', 'CHINCHA ALTA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110202, '110202', 'ICA', 'CHINCHA', 'ALTO LARAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110203, '110203', 'ICA', 'CHINCHA', 'CHAVIN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110204, '110204', 'ICA', 'CHINCHA', 'CHINCHA BAJA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110205, '110205', 'ICA', 'CHINCHA', 'EL CARMEN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110206, '110206', 'ICA', 'CHINCHA', 'GROCIO PRADO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110207, '110207', 'ICA', 'CHINCHA', 'PUEBLO NUEVO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110208, '110208', 'ICA', 'CHINCHA', 'SAN JUAN DE YANAC', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110209, '110209', 'ICA', 'CHINCHA', 'SAN PEDRO DE HUACARPANA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110210, '110210', 'ICA', 'CHINCHA', 'SUNAMPE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110211, '110211', 'ICA', 'CHINCHA', 'TAMBO DE MORA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110301, '110301', 'ICA', 'NASCA', 'NASCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110302, '110302', 'ICA', 'NASCA', 'CHANGUILLO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110303, '110303', 'ICA', 'NASCA', 'EL INGENIO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110304, '110304', 'ICA', 'NASCA', 'MARCONA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110305, '110305', 'ICA', 'NASCA', 'VISTA ALEGRE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110401, '110401', 'ICA', 'PALPA', 'PALPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110402, '110402', 'ICA', 'PALPA', 'LLIPATA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110403, '110403', 'ICA', 'PALPA', 'RIO GRANDE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110404, '110404', 'ICA', 'PALPA', 'SANTA CRUZ', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110405, '110405', 'ICA', 'PALPA', 'TIBILLO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110501, '110501', 'ICA', 'PISCO', 'PISCO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110502, '110502', 'ICA', 'PISCO', 'HUANCANO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110503, '110503', 'ICA', 'PISCO', 'HUMAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110504, '110504', 'ICA', 'PISCO', 'INDEPENDENCIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110505, '110505', 'ICA', 'PISCO', 'PARACAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110506, '110506', 'ICA', 'PISCO', 'SAN ANDRES', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110507, '110507', 'ICA', 'PISCO', 'SAN CLEMENTE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(110508, '110508', 'ICA', 'PISCO', 'TUPAC AMARU INCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120101, '120101', 'JUNIN', 'HUANCAYO', 'HUANCAYO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120104, '120104', 'JUNIN', 'HUANCAYO', 'CARHUACALLANGA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120105, '120105', 'JUNIN', 'HUANCAYO', 'CHACAPAMPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120106, '120106', 'JUNIN', 'HUANCAYO', 'CHICCHE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120107, '120107', 'JUNIN', 'HUANCAYO', 'CHILCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120108, '120108', 'JUNIN', 'HUANCAYO', 'CHONGOS ALTO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120111, '120111', 'JUNIN', 'HUANCAYO', 'CHUPURO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120112, '120112', 'JUNIN', 'HUANCAYO', 'COLCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120113, '120113', 'JUNIN', 'HUANCAYO', 'CULLHUAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120114, '120114', 'JUNIN', 'HUANCAYO', 'EL TAMBO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120116, '120116', 'JUNIN', 'HUANCAYO', 'HUACRAPUQUIO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120117, '120117', 'JUNIN', 'HUANCAYO', 'HUALHUAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120119, '120119', 'JUNIN', 'HUANCAYO', 'HUANCAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120120, '120120', 'JUNIN', 'HUANCAYO', 'HUASICANCHA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120121, '120121', 'JUNIN', 'HUANCAYO', 'HUAYUCACHI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120122, '120122', 'JUNIN', 'HUANCAYO', 'INGENIO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120124, '120124', 'JUNIN', 'HUANCAYO', 'PARIAHUANCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120125, '120125', 'JUNIN', 'HUANCAYO', 'PILCOMAYO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120126, '120126', 'JUNIN', 'HUANCAYO', 'PUCARA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120127, '120127', 'JUNIN', 'HUANCAYO', 'QUICHUAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120128, '120128', 'JUNIN', 'HUANCAYO', 'QUILCAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120129, '120129', 'JUNIN', 'HUANCAYO', 'SAN AGUSTIN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120130, '120130', 'JUNIN', 'HUANCAYO', 'SAN JERONIMO DE TUNAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120132, '120132', 'JUNIN', 'HUANCAYO', 'SAÑO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120133, '120133', 'JUNIN', 'HUANCAYO', 'SAPALLANGA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120134, '120134', 'JUNIN', 'HUANCAYO', 'SICAYA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120135, '120135', 'JUNIN', 'HUANCAYO', 'SANTO DOMINGO DE ACOBAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120136, '120136', 'JUNIN', 'HUANCAYO', 'VIQUES', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120201, '120201', 'JUNIN', 'CONCEPCION', 'CONCEPCION', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120202, '120202', 'JUNIN', 'CONCEPCION', 'ACO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120203, '120203', 'JUNIN', 'CONCEPCION', 'ANDAMARCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120204, '120204', 'JUNIN', 'CONCEPCION', 'CHAMBARA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120205, '120205', 'JUNIN', 'CONCEPCION', 'COCHAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120206, '120206', 'JUNIN', 'CONCEPCION', 'COMAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120207, '120207', 'JUNIN', 'CONCEPCION', 'HEROINAS TOLEDO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120208, '120208', 'JUNIN', 'CONCEPCION', 'MANZANARES', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120209, '120209', 'JUNIN', 'CONCEPCION', 'MARISCAL CASTILLA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120210, '120210', 'JUNIN', 'CONCEPCION', 'MATAHUASI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120211, '120211', 'JUNIN', 'CONCEPCION', 'MITO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120212, '120212', 'JUNIN', 'CONCEPCION', 'NUEVE DE JULIO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120213, '120213', 'JUNIN', 'CONCEPCION', 'ORCOTUNA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120214, '120214', 'JUNIN', 'CONCEPCION', 'SAN JOSE DE QUERO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120215, '120215', 'JUNIN', 'CONCEPCION', 'SANTA ROSA DE OCOPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120301, '120301', 'JUNIN', 'CHANCHAMAYO', 'CHANCHAMAYO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120302, '120302', 'JUNIN', 'CHANCHAMAYO', 'PERENE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120303, '120303', 'JUNIN', 'CHANCHAMAYO', 'PICHANAQUI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120304, '120304', 'JUNIN', 'CHANCHAMAYO', 'SAN LUIS DE SHUARO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120305, '120305', 'JUNIN', 'CHANCHAMAYO', 'SAN RAMON', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120306, '120306', 'JUNIN', 'CHANCHAMAYO', 'VITOC', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120401, '120401', 'JUNIN', 'JAUJA', 'JAUJA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120402, '120402', 'JUNIN', 'JAUJA', 'ACOLLA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120403, '120403', 'JUNIN', 'JAUJA', 'APATA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120404, '120404', 'JUNIN', 'JAUJA', 'ATAURA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120405, '120405', 'JUNIN', 'JAUJA', 'CANCHAYLLO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120406, '120406', 'JUNIN', 'JAUJA', 'CURICACA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120407, '120407', 'JUNIN', 'JAUJA', 'EL MANTARO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120408, '120408', 'JUNIN', 'JAUJA', 'HUAMALI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120409, '120409', 'JUNIN', 'JAUJA', 'HUARIPAMPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120410, '120410', 'JUNIN', 'JAUJA', 'HUERTAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120411, '120411', 'JUNIN', 'JAUJA', 'JANJAILLO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120412, '120412', 'JUNIN', 'JAUJA', 'JULCAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120413, '120413', 'JUNIN', 'JAUJA', 'LEONOR ORDOÑEZ', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120414, '120414', 'JUNIN', 'JAUJA', 'LLOCLLAPAMPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120415, '120415', 'JUNIN', 'JAUJA', 'MARCO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120416, '120416', 'JUNIN', 'JAUJA', 'MASMA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120417, '120417', 'JUNIN', 'JAUJA', 'MASMA CHICCHE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120418, '120418', 'JUNIN', 'JAUJA', 'MOLINOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120419, '120419', 'JUNIN', 'JAUJA', 'MONOBAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120420, '120420', 'JUNIN', 'JAUJA', 'MUQUI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120421, '120421', 'JUNIN', 'JAUJA', 'MUQUIYAUYO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120422, '120422', 'JUNIN', 'JAUJA', 'PACA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120423, '120423', 'JUNIN', 'JAUJA', 'PACCHA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120424, '120424', 'JUNIN', 'JAUJA', 'PANCAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120425, '120425', 'JUNIN', 'JAUJA', 'PARCO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120426, '120426', 'JUNIN', 'JAUJA', 'POMACANCHA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120427, '120427', 'JUNIN', 'JAUJA', 'RICRAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120428, '120428', 'JUNIN', 'JAUJA', 'SAN LORENZO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120429, '120429', 'JUNIN', 'JAUJA', 'SAN PEDRO DE CHUNAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120430, '120430', 'JUNIN', 'JAUJA', 'SAUSA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120431, '120431', 'JUNIN', 'JAUJA', 'SINCOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120432, '120432', 'JUNIN', 'JAUJA', 'TUNAN MARCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120433, '120433', 'JUNIN', 'JAUJA', 'YAULI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120434, '120434', 'JUNIN', 'JAUJA', 'YAUYOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120501, '120501', 'JUNIN', 'JUNIN', 'JUNIN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120502, '120502', 'JUNIN', 'JUNIN', 'CARHUAMAYO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120503, '120503', 'JUNIN', 'JUNIN', 'ONDORES', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120504, '120504', 'JUNIN', 'JUNIN', 'ULCUMAYO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120601, '120601', 'JUNIN', 'SATIPO', 'SATIPO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120602, '120602', 'JUNIN', 'SATIPO', 'COVIRIALI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120603, '120603', 'JUNIN', 'SATIPO', 'LLAYLLA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120604, '120604', 'JUNIN', 'SATIPO', 'MAZAMARI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120605, '120605', 'JUNIN', 'SATIPO', 'PAMPA HERMOSA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120606, '120606', 'JUNIN', 'SATIPO', 'PANGOA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120607, '120607', 'JUNIN', 'SATIPO', 'RIO NEGRO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120608, '120608', 'JUNIN', 'SATIPO', 'RIO TAMBO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120609, '120609', 'JUNIN', 'SATIPO', 'VIZCATAN DEL ENE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120701, '120701', 'JUNIN', 'TARMA', 'TARMA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120702, '120702', 'JUNIN', 'TARMA', 'ACOBAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120703, '120703', 'JUNIN', 'TARMA', 'HUARICOLCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120704, '120704', 'JUNIN', 'TARMA', 'HUASAHUASI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120705, '120705', 'JUNIN', 'TARMA', 'LA UNION', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120706, '120706', 'JUNIN', 'TARMA', 'PALCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120707, '120707', 'JUNIN', 'TARMA', 'PALCAMAYO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120708, '120708', 'JUNIN', 'TARMA', 'SAN PEDRO DE CAJAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120709, '120709', 'JUNIN', 'TARMA', 'TAPO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120801, '120801', 'JUNIN', 'YAULI', 'LA OROYA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120802, '120802', 'JUNIN', 'YAULI', 'CHACAPALPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120803, '120803', 'JUNIN', 'YAULI', 'HUAY-HUAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120804, '120804', 'JUNIN', 'YAULI', 'MARCAPOMACOCHA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120805, '120805', 'JUNIN', 'YAULI', 'MOROCOCHA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120806, '120806', 'JUNIN', 'YAULI', 'PACCHA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120807, '120807', 'JUNIN', 'YAULI', 'SANTA BARBARA DE CARHUACAYAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120808, '120808', 'JUNIN', 'YAULI', 'SANTA ROSA DE SACCO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120809, '120809', 'JUNIN', 'YAULI', 'SUITUCANCHA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120810, '120810', 'JUNIN', 'YAULI', 'YAULI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120901, '120901', 'JUNIN', 'CHUPACA', 'CHUPACA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120902, '120902', 'JUNIN', 'CHUPACA', 'AHUAC', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120903, '120903', 'JUNIN', 'CHUPACA', 'CHONGOS BAJO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120904, '120904', 'JUNIN', 'CHUPACA', 'HUACHAC', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120905, '120905', 'JUNIN', 'CHUPACA', 'HUAMANCACA CHICO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120906, '120906', 'JUNIN', 'CHUPACA', 'SAN JUAN DE ISCOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120907, '120907', 'JUNIN', 'CHUPACA', 'SAN JUAN DE JARPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120908, '120908', 'JUNIN', 'CHUPACA', 'TRES DE DICIEMBRE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(120909, '120909', 'JUNIN', 'CHUPACA', 'YANACANCHA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130101, '130101', 'LA LIBERTAD', 'TRUJILLO', 'TRUJILLO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130102, '130102', 'LA LIBERTAD', 'TRUJILLO', 'EL PORVENIR', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130103, '130103', 'LA LIBERTAD', 'TRUJILLO', 'FLORENCIA DE MORA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130104, '130104', 'LA LIBERTAD', 'TRUJILLO', 'HUANCHACO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130105, '130105', 'LA LIBERTAD', 'TRUJILLO', 'LA ESPERANZA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130106, '130106', 'LA LIBERTAD', 'TRUJILLO', 'LAREDO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130107, '130107', 'LA LIBERTAD', 'TRUJILLO', 'MOCHE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130108, '130108', 'LA LIBERTAD', 'TRUJILLO', 'POROTO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130109, '130109', 'LA LIBERTAD', 'TRUJILLO', 'SALAVERRY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130110, '130110', 'LA LIBERTAD', 'TRUJILLO', 'SIMBAL', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130111, '130111', 'LA LIBERTAD', 'TRUJILLO', 'VICTOR LARCO HERRERA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130201, '130201', 'LA LIBERTAD', 'ASCOPE', 'ASCOPE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130202, '130202', 'LA LIBERTAD', 'ASCOPE', 'CHICAMA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130203, '130203', 'LA LIBERTAD', 'ASCOPE', 'CHOCOPE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130204, '130204', 'LA LIBERTAD', 'ASCOPE', 'MAGDALENA DE CAO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130205, '130205', 'LA LIBERTAD', 'ASCOPE', 'PAIJAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130206, '130206', 'LA LIBERTAD', 'ASCOPE', 'RAZURI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130207, '130207', 'LA LIBERTAD', 'ASCOPE', 'SANTIAGO DE CAO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130208, '130208', 'LA LIBERTAD', 'ASCOPE', 'CASA GRANDE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130301, '130301', 'LA LIBERTAD', 'BOLIVAR', 'BOLIVAR', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130302, '130302', 'LA LIBERTAD', 'BOLIVAR', 'BAMBAMARCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130303, '130303', 'LA LIBERTAD', 'BOLIVAR', 'CONDORMARCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130304, '130304', 'LA LIBERTAD', 'BOLIVAR', 'LONGOTEA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130305, '130305', 'LA LIBERTAD', 'BOLIVAR', 'UCHUMARCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130306, '130306', 'LA LIBERTAD', 'BOLIVAR', 'UCUNCHA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130401, '130401', 'LA LIBERTAD', 'CHEPEN', 'CHEPEN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130402, '130402', 'LA LIBERTAD', 'CHEPEN', 'PACANGA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130403, '130403', 'LA LIBERTAD', 'CHEPEN', 'PUEBLO NUEVO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130501, '130501', 'LA LIBERTAD', 'JULCAN', 'JULCAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130502, '130502', 'LA LIBERTAD', 'JULCAN', 'CALAMARCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130503, '130503', 'LA LIBERTAD', 'JULCAN', 'CARABAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130504, '130504', 'LA LIBERTAD', 'JULCAN', 'HUASO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130601, '130601', 'LA LIBERTAD', 'OTUZCO', 'OTUZCO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130602, '130602', 'LA LIBERTAD', 'OTUZCO', 'AGALLPAMPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130604, '130604', 'LA LIBERTAD', 'OTUZCO', 'CHARAT', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130605, '130605', 'LA LIBERTAD', 'OTUZCO', 'HUARANCHAL', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130606, '130606', 'LA LIBERTAD', 'OTUZCO', 'LA CUESTA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130608, '130608', 'LA LIBERTAD', 'OTUZCO', 'MACHE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130610, '130610', 'LA LIBERTAD', 'OTUZCO', 'PARANDAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130611, '130611', 'LA LIBERTAD', 'OTUZCO', 'SALPO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130613, '130613', 'LA LIBERTAD', 'OTUZCO', 'SINSICAP', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130614, '130614', 'LA LIBERTAD', 'OTUZCO', 'USQUIL', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130701, '130701', 'LA LIBERTAD', 'PACASMAYO', 'SAN PEDRO DE LLOC', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130702, '130702', 'LA LIBERTAD', 'PACASMAYO', 'GUADALUPE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130703, '130703', 'LA LIBERTAD', 'PACASMAYO', 'JEQUETEPEQUE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130704, '130704', 'LA LIBERTAD', 'PACASMAYO', 'PACASMAYO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130705, '130705', 'LA LIBERTAD', 'PACASMAYO', 'SAN JOSE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130801, '130801', 'LA LIBERTAD', 'PATAZ', 'TAYABAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130802, '130802', 'LA LIBERTAD', 'PATAZ', 'BULDIBUYO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130803, '130803', 'LA LIBERTAD', 'PATAZ', 'CHILLIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130804, '130804', 'LA LIBERTAD', 'PATAZ', 'HUANCASPATA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130805, '130805', 'LA LIBERTAD', 'PATAZ', 'HUAYLILLAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130806, '130806', 'LA LIBERTAD', 'PATAZ', 'HUAYO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130807, '130807', 'LA LIBERTAD', 'PATAZ', 'ONGON', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130808, '130808', 'LA LIBERTAD', 'PATAZ', 'PARCOY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130809, '130809', 'LA LIBERTAD', 'PATAZ', 'PATAZ', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130810, '130810', 'LA LIBERTAD', 'PATAZ', 'PIAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130811, '130811', 'LA LIBERTAD', 'PATAZ', 'SANTIAGO DE CHALLAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130812, '130812', 'LA LIBERTAD', 'PATAZ', 'TAURIJA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130813, '130813', 'LA LIBERTAD', 'PATAZ', 'URPAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130901, '130901', 'LA LIBERTAD', 'SANCHEZ CARRION', 'HUAMACHUCO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130902, '130902', 'LA LIBERTAD', 'SANCHEZ CARRION', 'CHUGAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130903, '130903', 'LA LIBERTAD', 'SANCHEZ CARRION', 'COCHORCO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130904, '130904', 'LA LIBERTAD', 'SANCHEZ CARRION', 'CURGOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130905, '130905', 'LA LIBERTAD', 'SANCHEZ CARRION', 'MARCABAL', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130906, '130906', 'LA LIBERTAD', 'SANCHEZ CARRION', 'SANAGORAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130907, '130907', 'LA LIBERTAD', 'SANCHEZ CARRION', 'SARIN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(130908, '130908', 'LA LIBERTAD', 'SANCHEZ CARRION', 'SARTIMBAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(131001, '131001', 'LA LIBERTAD', 'SANTIAGO DE CHUCO', 'SANTIAGO DE CHUCO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(131002, '131002', 'LA LIBERTAD', 'SANTIAGO DE CHUCO', 'ANGASMARCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(131003, '131003', 'LA LIBERTAD', 'SANTIAGO DE CHUCO', 'CACHICADAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(131004, '131004', 'LA LIBERTAD', 'SANTIAGO DE CHUCO', 'MOLLEBAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(131005, '131005', 'LA LIBERTAD', 'SANTIAGO DE CHUCO', 'MOLLEPATA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(131006, '131006', 'LA LIBERTAD', 'SANTIAGO DE CHUCO', 'QUIRUVILCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(131007, '131007', 'LA LIBERTAD', 'SANTIAGO DE CHUCO', 'SANTA CRUZ DE CHUCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(131008, '131008', 'LA LIBERTAD', 'SANTIAGO DE CHUCO', 'SITABAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(131101, '131101', 'LA LIBERTAD', 'GRAN CHIMU', 'CASCAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(131102, '131102', 'LA LIBERTAD', 'GRAN CHIMU', 'LUCMA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(131103, '131103', 'LA LIBERTAD', 'GRAN CHIMU', 'MARMOT', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(131104, '131104', 'LA LIBERTAD', 'GRAN CHIMU', 'SAYAPULLO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(131201, '131201', 'LA LIBERTAD', 'VIRU', 'VIRU', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(131202, '131202', 'LA LIBERTAD', 'VIRU', 'CHAO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(131203, '131203', 'LA LIBERTAD', 'VIRU', 'GUADALUPITO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(140101, '140101', 'LAMBAYEQUE', 'CHICLAYO', 'CHICLAYO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(140102, '140102', 'LAMBAYEQUE', 'CHICLAYO', 'CHONGOYAPE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(140103, '140103', 'LAMBAYEQUE', 'CHICLAYO', 'ETEN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(140104, '140104', 'LAMBAYEQUE', 'CHICLAYO', 'ETEN PUERTO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(140105, '140105', 'LAMBAYEQUE', 'CHICLAYO', 'JOSE LEONARDO ORTIZ', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(140106, '140106', 'LAMBAYEQUE', 'CHICLAYO', 'LA VICTORIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(140107, '140107', 'LAMBAYEQUE', 'CHICLAYO', 'LAGUNAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(140108, '140108', 'LAMBAYEQUE', 'CHICLAYO', 'MONSEFU', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(140109, '140109', 'LAMBAYEQUE', 'CHICLAYO', 'NUEVA ARICA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(140110, '140110', 'LAMBAYEQUE', 'CHICLAYO', 'OYOTUN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(140111, '140111', 'LAMBAYEQUE', 'CHICLAYO', 'PICSI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(140112, '140112', 'LAMBAYEQUE', 'CHICLAYO', 'PIMENTEL', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(140113, '140113', 'LAMBAYEQUE', 'CHICLAYO', 'REQUE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(140114, '140114', 'LAMBAYEQUE', 'CHICLAYO', 'SANTA ROSA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(140115, '140115', 'LAMBAYEQUE', 'CHICLAYO', 'SAÑA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(140116, '140116', 'LAMBAYEQUE', 'CHICLAYO', 'CAYALTI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(140117, '140117', 'LAMBAYEQUE', 'CHICLAYO', 'PATAPO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(140118, '140118', 'LAMBAYEQUE', 'CHICLAYO', 'POMALCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(140119, '140119', 'LAMBAYEQUE', 'CHICLAYO', 'PUCALA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(140120, '140120', 'LAMBAYEQUE', 'CHICLAYO', 'TUMAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(140201, '140201', 'LAMBAYEQUE', 'FERREÑAFE', 'FERREÑAFE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(140202, '140202', 'LAMBAYEQUE', 'FERREÑAFE', 'CAÑARIS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(140203, '140203', 'LAMBAYEQUE', 'FERREÑAFE', 'INCAHUASI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(140204, '140204', 'LAMBAYEQUE', 'FERREÑAFE', 'MANUEL ANTONIO MESONES MURO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(140205, '140205', 'LAMBAYEQUE', 'FERREÑAFE', 'PITIPO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(140206, '140206', 'LAMBAYEQUE', 'FERREÑAFE', 'PUEBLO NUEVO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(140301, '140301', 'LAMBAYEQUE', 'LAMBAYEQUE', 'LAMBAYEQUE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(140302, '140302', 'LAMBAYEQUE', 'LAMBAYEQUE', 'CHOCHOPE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(140303, '140303', 'LAMBAYEQUE', 'LAMBAYEQUE', 'ILLIMO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(140304, '140304', 'LAMBAYEQUE', 'LAMBAYEQUE', 'JAYANCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(140305, '140305', 'LAMBAYEQUE', 'LAMBAYEQUE', 'MOCHUMI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(140306, '140306', 'LAMBAYEQUE', 'LAMBAYEQUE', 'MORROPE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(140307, '140307', 'LAMBAYEQUE', 'LAMBAYEQUE', 'MOTUPE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(140308, '140308', 'LAMBAYEQUE', 'LAMBAYEQUE', 'OLMOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(140309, '140309', 'LAMBAYEQUE', 'LAMBAYEQUE', 'PACORA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(140310, '140310', 'LAMBAYEQUE', 'LAMBAYEQUE', 'SALAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(140311, '140311', 'LAMBAYEQUE', 'LAMBAYEQUE', 'SAN JOSE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(140312, '140312', 'LAMBAYEQUE', 'LAMBAYEQUE', 'TUCUME', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150101, '150101', 'LIMA', 'LIMA', 'LIMA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150102, '150102', 'LIMA', 'LIMA', 'ANCON', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150103, '150103', 'LIMA', 'LIMA', 'ATE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150104, '150104', 'LIMA', 'LIMA', 'BARRANCO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150105, '150105', 'LIMA', 'LIMA', 'BREÑA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150106, '150106', 'LIMA', 'LIMA', 'CARABAYLLO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150107, '150107', 'LIMA', 'LIMA', 'CHACLACAYO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150108, '150108', 'LIMA', 'LIMA', 'CHORRILLOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150109, '150109', 'LIMA', 'LIMA', 'CIENEGUILLA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150110, '150110', 'LIMA', 'LIMA', 'COMAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150111, '150111', 'LIMA', 'LIMA', 'EL AGUSTINO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150112, '150112', 'LIMA', 'LIMA', 'INDEPENDENCIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150113, '150113', 'LIMA', 'LIMA', 'JESUS MARIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150114, '150114', 'LIMA', 'LIMA', 'LA MOLINA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150115, '150115', 'LIMA', 'LIMA', 'LA VICTORIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150116, '150116', 'LIMA', 'LIMA', 'LINCE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150117, '150117', 'LIMA', 'LIMA', 'LOS OLIVOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150118, '150118', 'LIMA', 'LIMA', 'LURIGANCHO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150119, '150119', 'LIMA', 'LIMA', 'LURIN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150120, '150120', 'LIMA', 'LIMA', 'MAGDALENA DEL MAR', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150121, '150121', 'LIMA', 'LIMA', 'PUEBLO LIBRE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150122, '150122', 'LIMA', 'LIMA', 'MIRAFLORES', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150123, '150123', 'LIMA', 'LIMA', 'PACHACAMAC', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150124, '150124', 'LIMA', 'LIMA', 'PUCUSANA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150125, '150125', 'LIMA', 'LIMA', 'PUENTE PIEDRA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150126, '150126', 'LIMA', 'LIMA', 'PUNTA HERMOSA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150127, '150127', 'LIMA', 'LIMA', 'PUNTA NEGRA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150128, '150128', 'LIMA', 'LIMA', 'RIMAC', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150129, '150129', 'LIMA', 'LIMA', 'SAN BARTOLO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150130, '150130', 'LIMA', 'LIMA', 'SAN BORJA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150131, '150131', 'LIMA', 'LIMA', 'SAN ISIDRO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150132, '150132', 'LIMA', 'LIMA', 'SAN JUAN DE LURIGANCHO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150133, '150133', 'LIMA', 'LIMA', 'SAN JUAN DE MIRAFLORES', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150134, '150134', 'LIMA', 'LIMA', 'SAN LUIS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150135, '150135', 'LIMA', 'LIMA', 'SAN MARTIN DE PORRES', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150136, '150136', 'LIMA', 'LIMA', 'SAN MIGUEL', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150137, '150137', 'LIMA', 'LIMA', 'SANTA ANITA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150138, '150138', 'LIMA', 'LIMA', 'SANTA MARIA DEL MAR', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150139, '150139', 'LIMA', 'LIMA', 'SANTA ROSA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150140, '150140', 'LIMA', 'LIMA', 'SANTIAGO DE SURCO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150141, '150141', 'LIMA', 'LIMA', 'SURQUILLO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150142, '150142', 'LIMA', 'LIMA', 'VILLA EL SALVADOR', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150143, '150143', 'LIMA', 'LIMA', 'VILLA MARIA DEL TRIUNFO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150201, '150201', 'LIMA', 'BARRANCA', 'BARRANCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150202, '150202', 'LIMA', 'BARRANCA', 'PARAMONGA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150203, '150203', 'LIMA', 'BARRANCA', 'PATIVILCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150204, '150204', 'LIMA', 'BARRANCA', 'SUPE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150205, '150205', 'LIMA', 'BARRANCA', 'SUPE PUERTO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150301, '150301', 'LIMA', 'CAJATAMBO', 'CAJATAMBO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150302, '150302', 'LIMA', 'CAJATAMBO', 'COPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150303, '150303', 'LIMA', 'CAJATAMBO', 'GORGOR', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150304, '150304', 'LIMA', 'CAJATAMBO', 'HUANCAPON', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150305, '150305', 'LIMA', 'CAJATAMBO', 'MANAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150401, '150401', 'LIMA', 'CANTA', 'CANTA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150402, '150402', 'LIMA', 'CANTA', 'ARAHUAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150403, '150403', 'LIMA', 'CANTA', 'HUAMANTANGA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150404, '150404', 'LIMA', 'CANTA', 'HUAROS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150405, '150405', 'LIMA', 'CANTA', 'LACHAQUI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150406, '150406', 'LIMA', 'CANTA', 'SAN BUENAVENTURA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150407, '150407', 'LIMA', 'CANTA', 'SANTA ROSA DE QUIVES', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150501, '150501', 'LIMA', 'CAÑETE', 'SAN VICENTE DE CAÑETE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150502, '150502', 'LIMA', 'CAÑETE', 'ASIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150503, '150503', 'LIMA', 'CAÑETE', 'CALANGO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150504, '150504', 'LIMA', 'CAÑETE', 'CERRO AZUL', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150505, '150505', 'LIMA', 'CAÑETE', 'CHILCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150506, '150506', 'LIMA', 'CAÑETE', 'COAYLLO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150507, '150507', 'LIMA', 'CAÑETE', 'IMPERIAL', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150508, '150508', 'LIMA', 'CAÑETE', 'LUNAHUANA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150509, '150509', 'LIMA', 'CAÑETE', 'MALA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150510, '150510', 'LIMA', 'CAÑETE', 'NUEVO IMPERIAL', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150511, '150511', 'LIMA', 'CAÑETE', 'PACARAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150512, '150512', 'LIMA', 'CAÑETE', 'QUILMANA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150513, '150513', 'LIMA', 'CAÑETE', 'SAN ANTONIO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150514, '150514', 'LIMA', 'CAÑETE', 'SAN LUIS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150515, '150515', 'LIMA', 'CAÑETE', 'SANTA CRUZ DE FLORES', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150516, '150516', 'LIMA', 'CAÑETE', 'ZUÑIGA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150601, '150601', 'LIMA', 'HUARAL', 'HUARAL', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150602, '150602', 'LIMA', 'HUARAL', 'ATAVILLOS ALTO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150603, '150603', 'LIMA', 'HUARAL', 'ATAVILLOS BAJO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150604, '150604', 'LIMA', 'HUARAL', 'AUCALLAMA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150605, '150605', 'LIMA', 'HUARAL', 'CHANCAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150606, '150606', 'LIMA', 'HUARAL', 'IHUARI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150607, '150607', 'LIMA', 'HUARAL', 'LAMPIAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150608, '150608', 'LIMA', 'HUARAL', 'PACARAOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150609, '150609', 'LIMA', 'HUARAL', 'SAN MIGUEL DE ACOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150610, '150610', 'LIMA', 'HUARAL', 'SANTA CRUZ DE ANDAMARCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150611, '150611', 'LIMA', 'HUARAL', 'SUMBILCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150612, '150612', 'LIMA', 'HUARAL', 'VEINTISIETE DE NOVIEMBRE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150701, '150701', 'LIMA', 'HUAROCHIRI', 'MATUCANA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150702, '150702', 'LIMA', 'HUAROCHIRI', 'ANTIOQUIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150703, '150703', 'LIMA', 'HUAROCHIRI', 'CALLAHUANCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150704, '150704', 'LIMA', 'HUAROCHIRI', 'CARAMPOMA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150705, '150705', 'LIMA', 'HUAROCHIRI', 'CHICLA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150706, '150706', 'LIMA', 'HUAROCHIRI', 'CUENCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150707, '150707', 'LIMA', 'HUAROCHIRI', 'HUACHUPAMPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150708, '150708', 'LIMA', 'HUAROCHIRI', 'HUANZA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150709, '150709', 'LIMA', 'HUAROCHIRI', 'HUAROCHIRI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150710, '150710', 'LIMA', 'HUAROCHIRI', 'LAHUAYTAMBO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150711, '150711', 'LIMA', 'HUAROCHIRI', 'LANGA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150712, '150712', 'LIMA', 'HUAROCHIRI', 'LARAOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150713, '150713', 'LIMA', 'HUAROCHIRI', 'MARIATANA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150714, '150714', 'LIMA', 'HUAROCHIRI', 'RICARDO PALMA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150715, '150715', 'LIMA', 'HUAROCHIRI', 'SAN ANDRES DE TUPICOCHA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150716, '150716', 'LIMA', 'HUAROCHIRI', 'SAN ANTONIO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150717, '150717', 'LIMA', 'HUAROCHIRI', 'SAN BARTOLOME', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150718, '150718', 'LIMA', 'HUAROCHIRI', 'SAN DAMIAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150719, '150719', 'LIMA', 'HUAROCHIRI', 'SAN JUAN DE IRIS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150720, '150720', 'LIMA', 'HUAROCHIRI', 'SAN JUAN DE TANTARANCHE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150721, '150721', 'LIMA', 'HUAROCHIRI', 'SAN LORENZO DE QUINTI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150722, '150722', 'LIMA', 'HUAROCHIRI', 'SAN MATEO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150723, '150723', 'LIMA', 'HUAROCHIRI', 'SAN MATEO DE OTAO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150724, '150724', 'LIMA', 'HUAROCHIRI', 'SAN PEDRO DE CASTA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150725, '150725', 'LIMA', 'HUAROCHIRI', 'SAN PEDRO DE HUANCAYRE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150726, '150726', 'LIMA', 'HUAROCHIRI', 'SANGALLAYA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150727, '150727', 'LIMA', 'HUAROCHIRI', 'SANTA CRUZ DE COCACHACRA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150728, '150728', 'LIMA', 'HUAROCHIRI', 'SANTA EULALIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150729, '150729', 'LIMA', 'HUAROCHIRI', 'SANTIAGO DE ANCHUCAYA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150730, '150730', 'LIMA', 'HUAROCHIRI', 'SANTIAGO DE TUNA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150731, '150731', 'LIMA', 'HUAROCHIRI', 'SANTO DOMINGO DE LOS OLLEROS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150732, '150732', 'LIMA', 'HUAROCHIRI', 'SURCO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150801, '150801', 'LIMA', 'HUAURA', 'HUACHO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150802, '150802', 'LIMA', 'HUAURA', 'AMBAR', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150803, '150803', 'LIMA', 'HUAURA', 'CALETA DE CARQUIN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150804, '150804', 'LIMA', 'HUAURA', 'CHECRAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150805, '150805', 'LIMA', 'HUAURA', 'HUALMAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150806, '150806', 'LIMA', 'HUAURA', 'HUAURA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150807, '150807', 'LIMA', 'HUAURA', 'LEONCIO PRADO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150808, '150808', 'LIMA', 'HUAURA', 'PACCHO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150809, '150809', 'LIMA', 'HUAURA', 'SANTA LEONOR', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150810, '150810', 'LIMA', 'HUAURA', 'SANTA MARIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150811, '150811', 'LIMA', 'HUAURA', 'SAYAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150812, '150812', 'LIMA', 'HUAURA', 'VEGUETA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150901, '150901', 'LIMA', 'OYON', 'OYON', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150902, '150902', 'LIMA', 'OYON', 'ANDAJES', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150903, '150903', 'LIMA', 'OYON', 'CAUJUL', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150904, '150904', 'LIMA', 'OYON', 'COCHAMARCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150905, '150905', 'LIMA', 'OYON', 'NAVAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(150906, '150906', 'LIMA', 'OYON', 'PACHANGARA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(151001, '151001', 'LIMA', 'YAUYOS', 'YAUYOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(151002, '151002', 'LIMA', 'YAUYOS', 'ALIS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(151003, '151003', 'LIMA', 'YAUYOS', 'ALLAUCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(151004, '151004', 'LIMA', 'YAUYOS', 'AYAVIRI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(151005, '151005', 'LIMA', 'YAUYOS', 'AZANGARO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(151006, '151006', 'LIMA', 'YAUYOS', 'CACRA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(151007, '151007', 'LIMA', 'YAUYOS', 'CARANIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(151008, '151008', 'LIMA', 'YAUYOS', 'CATAHUASI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(151009, '151009', 'LIMA', 'YAUYOS', 'CHOCOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(151010, '151010', 'LIMA', 'YAUYOS', 'COCHAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(151011, '151011', 'LIMA', 'YAUYOS', 'COLONIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(151012, '151012', 'LIMA', 'YAUYOS', 'HONGOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(151013, '151013', 'LIMA', 'YAUYOS', 'HUAMPARA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(151014, '151014', 'LIMA', 'YAUYOS', 'HUANCAYA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(151015, '151015', 'LIMA', 'YAUYOS', 'HUANGASCAR', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(151016, '151016', 'LIMA', 'YAUYOS', 'HUANTAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(151017, '151017', 'LIMA', 'YAUYOS', 'HUAÑEC', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(151018, '151018', 'LIMA', 'YAUYOS', 'LARAOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(151019, '151019', 'LIMA', 'YAUYOS', 'LINCHA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(151020, '151020', 'LIMA', 'YAUYOS', 'MADEAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(151021, '151021', 'LIMA', 'YAUYOS', 'MIRAFLORES', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(151022, '151022', 'LIMA', 'YAUYOS', 'OMAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(151023, '151023', 'LIMA', 'YAUYOS', 'PUTINZA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(151024, '151024', 'LIMA', 'YAUYOS', 'QUINCHES', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(151025, '151025', 'LIMA', 'YAUYOS', 'QUINOCAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(151026, '151026', 'LIMA', 'YAUYOS', 'SAN JOAQUIN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(151027, '151027', 'LIMA', 'YAUYOS', 'SAN PEDRO DE PILAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(151028, '151028', 'LIMA', 'YAUYOS', 'TANTA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(151029, '151029', 'LIMA', 'YAUYOS', 'TAURIPAMPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(151030, '151030', 'LIMA', 'YAUYOS', 'TOMAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(151031, '151031', 'LIMA', 'YAUYOS', 'TUPE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(151032, '151032', 'LIMA', 'YAUYOS', 'VIÑAC', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(151033, '151033', 'LIMA', 'YAUYOS', 'VITIS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160101, '160101', 'LORETO', 'MAYNAS', 'IQUITOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160102, '160102', 'LORETO', 'MAYNAS', 'ALTO NANAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27');
INSERT INTO `ubigeo` (`id`, `codigo`, `departamento`, `provincia`, `distrito`, `activo`, `created_at`, `updated_at`) VALUES
(160103, '160103', 'LORETO', 'MAYNAS', 'FERNANDO LORES', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160104, '160104', 'LORETO', 'MAYNAS', 'INDIANA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160105, '160105', 'LORETO', 'MAYNAS', 'LAS AMAZONAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160106, '160106', 'LORETO', 'MAYNAS', 'MAZAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160107, '160107', 'LORETO', 'MAYNAS', 'NAPO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160108, '160108', 'LORETO', 'MAYNAS', 'PUNCHANA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160110, '160110', 'LORETO', 'MAYNAS', 'TORRES CAUSANA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160112, '160112', 'LORETO', 'MAYNAS', 'BELEN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160113, '160113', 'LORETO', 'MAYNAS', 'SAN JUAN BAUTISTA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160201, '160201', 'LORETO', 'ALTO AMAZONAS', 'YURIMAGUAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160202, '160202', 'LORETO', 'ALTO AMAZONAS', 'BALSAPUERTO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160205, '160205', 'LORETO', 'ALTO AMAZONAS', 'JEBEROS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160206, '160206', 'LORETO', 'ALTO AMAZONAS', 'LAGUNAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160210, '160210', 'LORETO', 'ALTO AMAZONAS', 'SANTA CRUZ', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160211, '160211', 'LORETO', 'ALTO AMAZONAS', 'TENIENTE CESAR LOPEZ ROJAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160301, '160301', 'LORETO', 'LORETO', 'NAUTA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160302, '160302', 'LORETO', 'LORETO', 'PARINARI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160303, '160303', 'LORETO', 'LORETO', 'TIGRE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160304, '160304', 'LORETO', 'LORETO', 'TROMPETEROS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160305, '160305', 'LORETO', 'LORETO', 'URARINAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160401, '160401', 'LORETO', 'MARISCAL RAMON CASTILLA', 'RAMON CASTILLA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160402, '160402', 'LORETO', 'MARISCAL RAMON CASTILLA', 'PEBAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160403, '160403', 'LORETO', 'MARISCAL RAMON CASTILLA', 'YAVARI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160404, '160404', 'LORETO', 'MARISCAL RAMON CASTILLA', 'SAN PABLO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160501, '160501', 'LORETO', 'REQUENA', 'REQUENA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160502, '160502', 'LORETO', 'REQUENA', 'ALTO TAPICHE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160503, '160503', 'LORETO', 'REQUENA', 'CAPELO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160504, '160504', 'LORETO', 'REQUENA', 'EMILIO SAN MARTIN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160505, '160505', 'LORETO', 'REQUENA', 'MAQUIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160506, '160506', 'LORETO', 'REQUENA', 'PUINAHUA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160507, '160507', 'LORETO', 'REQUENA', 'SAQUENA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160508, '160508', 'LORETO', 'REQUENA', 'SOPLIN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160509, '160509', 'LORETO', 'REQUENA', 'TAPICHE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160510, '160510', 'LORETO', 'REQUENA', 'JENARO HERRERA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160511, '160511', 'LORETO', 'REQUENA', 'YAQUERANA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160601, '160601', 'LORETO', 'UCAYALI', 'CONTAMANA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160602, '160602', 'LORETO', 'UCAYALI', 'INAHUAYA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160603, '160603', 'LORETO', 'UCAYALI', 'PADRE MARQUEZ', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160604, '160604', 'LORETO', 'UCAYALI', 'PAMPA HERMOSA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160605, '160605', 'LORETO', 'UCAYALI', 'SARAYACU', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160606, '160606', 'LORETO', 'UCAYALI', 'VARGAS GUERRA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160701, '160701', 'LORETO', 'DATEM DEL MARAÑON', 'BARRANCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160702, '160702', 'LORETO', 'DATEM DEL MARAÑON', 'CAHUAPANAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160703, '160703', 'LORETO', 'DATEM DEL MARAÑON', 'MANSERICHE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160704, '160704', 'LORETO', 'DATEM DEL MARAÑON', 'MORONA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160705, '160705', 'LORETO', 'DATEM DEL MARAÑON', 'PASTAZA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160706, '160706', 'LORETO', 'DATEM DEL MARAÑON', 'ANDOAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160801, '160801', 'LORETO', 'PUTUMAYO', 'PUTUMAYO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160802, '160802', 'LORETO', 'PUTUMAYO', 'ROSA PANDURO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160803, '160803', 'LORETO', 'PUTUMAYO', 'TENIENTE MANUEL CLAVERO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(160804, '160804', 'LORETO', 'PUTUMAYO', 'YAGUAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(170101, '170101', 'MADRE DE DIOS', 'TAMBOPATA', 'TAMBOPATA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(170102, '170102', 'MADRE DE DIOS', 'TAMBOPATA', 'INAMBARI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(170103, '170103', 'MADRE DE DIOS', 'TAMBOPATA', 'LAS PIEDRAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(170104, '170104', 'MADRE DE DIOS', 'TAMBOPATA', 'LABERINTO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(170201, '170201', 'MADRE DE DIOS', 'MANU', 'MANU', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(170202, '170202', 'MADRE DE DIOS', 'MANU', 'FITZCARRALD', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(170203, '170203', 'MADRE DE DIOS', 'MANU', 'MADRE DE DIOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(170204, '170204', 'MADRE DE DIOS', 'MANU', 'HUEPETUHE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(170301, '170301', 'MADRE DE DIOS', 'TAHUAMANU', 'IÑAPARI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(170302, '170302', 'MADRE DE DIOS', 'TAHUAMANU', 'IBERIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(170303, '170303', 'MADRE DE DIOS', 'TAHUAMANU', 'TAHUAMANU', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(180101, '180101', 'MOQUEGUA', 'MARISCAL NIETO', 'MOQUEGUA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(180102, '180102', 'MOQUEGUA', 'MARISCAL NIETO', 'CARUMAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(180103, '180103', 'MOQUEGUA', 'MARISCAL NIETO', 'CUCHUMBAYA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(180104, '180104', 'MOQUEGUA', 'MARISCAL NIETO', 'SAMEGUA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(180105, '180105', 'MOQUEGUA', 'MARISCAL NIETO', 'SAN CRISTOBAL', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(180106, '180106', 'MOQUEGUA', 'MARISCAL NIETO', 'TORATA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(180201, '180201', 'MOQUEGUA', 'GENERAL SANCHEZ CERRO', 'OMATE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(180202, '180202', 'MOQUEGUA', 'GENERAL SANCHEZ CERRO', 'CHOJATA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(180203, '180203', 'MOQUEGUA', 'GENERAL SANCHEZ CERRO', 'COALAQUE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(180204, '180204', 'MOQUEGUA', 'GENERAL SANCHEZ CERRO', 'ICHUÑA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(180205, '180205', 'MOQUEGUA', 'GENERAL SANCHEZ CERRO', 'LA CAPILLA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(180206, '180206', 'MOQUEGUA', 'GENERAL SANCHEZ CERRO', 'LLOQUE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(180207, '180207', 'MOQUEGUA', 'GENERAL SANCHEZ CERRO', 'MATALAQUE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(180208, '180208', 'MOQUEGUA', 'GENERAL SANCHEZ CERRO', 'PUQUINA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(180209, '180209', 'MOQUEGUA', 'GENERAL SANCHEZ CERRO', 'QUINISTAQUILLAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(180210, '180210', 'MOQUEGUA', 'GENERAL SANCHEZ CERRO', 'UBINAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(180211, '180211', 'MOQUEGUA', 'GENERAL SANCHEZ CERRO', 'YUNGA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(180301, '180301', 'MOQUEGUA', 'ILO', 'ILO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(180302, '180302', 'MOQUEGUA', 'ILO', 'EL ALGARROBAL', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(180303, '180303', 'MOQUEGUA', 'ILO', 'PACOCHA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(190101, '190101', 'PASCO', 'PASCO', 'CHAUPIMARCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(190102, '190102', 'PASCO', 'PASCO', 'HUACHON', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(190103, '190103', 'PASCO', 'PASCO', 'HUARIACA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(190104, '190104', 'PASCO', 'PASCO', 'HUAYLLAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(190105, '190105', 'PASCO', 'PASCO', 'NINACACA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(190106, '190106', 'PASCO', 'PASCO', 'PALLANCHACRA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(190107, '190107', 'PASCO', 'PASCO', 'PAUCARTAMBO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(190108, '190108', 'PASCO', 'PASCO', 'SAN FRANCISCO DE ASIS DE YARUSYACAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(190109, '190109', 'PASCO', 'PASCO', 'SIMON BOLIVAR', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(190110, '190110', 'PASCO', 'PASCO', 'TICLACAYAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(190111, '190111', 'PASCO', 'PASCO', 'TINYAHUARCO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(190112, '190112', 'PASCO', 'PASCO', 'VICCO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(190113, '190113', 'PASCO', 'PASCO', 'YANACANCHA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(190201, '190201', 'PASCO', 'DANIEL ALCIDES CARRION', 'YANAHUANCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(190202, '190202', 'PASCO', 'DANIEL ALCIDES CARRION', 'CHACAYAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(190203, '190203', 'PASCO', 'DANIEL ALCIDES CARRION', 'GOYLLARISQUIZGA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(190204, '190204', 'PASCO', 'DANIEL ALCIDES CARRION', 'PAUCAR', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(190205, '190205', 'PASCO', 'DANIEL ALCIDES CARRION', 'SAN PEDRO DE PILLAO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(190206, '190206', 'PASCO', 'DANIEL ALCIDES CARRION', 'SANTA ANA DE TUSI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(190207, '190207', 'PASCO', 'DANIEL ALCIDES CARRION', 'TAPUC', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(190208, '190208', 'PASCO', 'DANIEL ALCIDES CARRION', 'VILCABAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(190301, '190301', 'PASCO', 'OXAPAMPA', 'OXAPAMPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(190302, '190302', 'PASCO', 'OXAPAMPA', 'CHONTABAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(190303, '190303', 'PASCO', 'OXAPAMPA', 'HUANCABAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(190304, '190304', 'PASCO', 'OXAPAMPA', 'PALCAZU', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(190305, '190305', 'PASCO', 'OXAPAMPA', 'POZUZO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(190306, '190306', 'PASCO', 'OXAPAMPA', 'PUERTO BERMUDEZ', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(190307, '190307', 'PASCO', 'OXAPAMPA', 'VILLA RICA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(190308, '190308', 'PASCO', 'OXAPAMPA', 'CONSTITUCION', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200101, '200101', 'PIURA', 'PIURA', 'PIURA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200104, '200104', 'PIURA', 'PIURA', 'CASTILLA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200105, '200105', 'PIURA', 'PIURA', 'CATACAOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200107, '200107', 'PIURA', 'PIURA', 'CURA MORI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200108, '200108', 'PIURA', 'PIURA', 'EL TALLAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200109, '200109', 'PIURA', 'PIURA', 'LA ARENA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200110, '200110', 'PIURA', 'PIURA', 'LA UNION', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200111, '200111', 'PIURA', 'PIURA', 'LAS LOMAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200114, '200114', 'PIURA', 'PIURA', 'TAMBO GRANDE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200115, '200115', 'PIURA', 'PIURA', 'VEINTISEIS DE OCTUBRE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200201, '200201', 'PIURA', 'AYABACA', 'AYABACA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200202, '200202', 'PIURA', 'AYABACA', 'FRIAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200203, '200203', 'PIURA', 'AYABACA', 'JILILI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200204, '200204', 'PIURA', 'AYABACA', 'LAGUNAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200205, '200205', 'PIURA', 'AYABACA', 'MONTERO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200206, '200206', 'PIURA', 'AYABACA', 'PACAIPAMPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200207, '200207', 'PIURA', 'AYABACA', 'PAIMAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200208, '200208', 'PIURA', 'AYABACA', 'SAPILLICA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200209, '200209', 'PIURA', 'AYABACA', 'SICCHEZ', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200210, '200210', 'PIURA', 'AYABACA', 'SUYO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200301, '200301', 'PIURA', 'HUANCABAMBA', 'HUANCABAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200302, '200302', 'PIURA', 'HUANCABAMBA', 'CANCHAQUE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200303, '200303', 'PIURA', 'HUANCABAMBA', 'EL CARMEN DE LA FRONTERA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200304, '200304', 'PIURA', 'HUANCABAMBA', 'HUARMACA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200305, '200305', 'PIURA', 'HUANCABAMBA', 'LALAQUIZ', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200306, '200306', 'PIURA', 'HUANCABAMBA', 'SAN MIGUEL DE EL FAIQUE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200307, '200307', 'PIURA', 'HUANCABAMBA', 'SONDOR', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200308, '200308', 'PIURA', 'HUANCABAMBA', 'SONDORILLO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200401, '200401', 'PIURA', 'MORROPON', 'CHULUCANAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200402, '200402', 'PIURA', 'MORROPON', 'BUENOS AIRES', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200403, '200403', 'PIURA', 'MORROPON', 'CHALACO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200404, '200404', 'PIURA', 'MORROPON', 'LA MATANZA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200405, '200405', 'PIURA', 'MORROPON', 'MORROPON', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200406, '200406', 'PIURA', 'MORROPON', 'SALITRAL', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200407, '200407', 'PIURA', 'MORROPON', 'SAN JUAN DE BIGOTE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200408, '200408', 'PIURA', 'MORROPON', 'SANTA CATALINA DE MOSSA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200409, '200409', 'PIURA', 'MORROPON', 'SANTO DOMINGO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200410, '200410', 'PIURA', 'MORROPON', 'YAMANGO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200501, '200501', 'PIURA', 'PAITA', 'PAITA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200502, '200502', 'PIURA', 'PAITA', 'AMOTAPE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200503, '200503', 'PIURA', 'PAITA', 'ARENAL', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200504, '200504', 'PIURA', 'PAITA', 'COLAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200505, '200505', 'PIURA', 'PAITA', 'LA HUACA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200506, '200506', 'PIURA', 'PAITA', 'TAMARINDO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200507, '200507', 'PIURA', 'PAITA', 'VICHAYAL', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200601, '200601', 'PIURA', 'SULLANA', 'SULLANA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200602, '200602', 'PIURA', 'SULLANA', 'BELLAVISTA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200603, '200603', 'PIURA', 'SULLANA', 'IGNACIO ESCUDERO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200604, '200604', 'PIURA', 'SULLANA', 'LANCONES', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200605, '200605', 'PIURA', 'SULLANA', 'MARCAVELICA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200606, '200606', 'PIURA', 'SULLANA', 'MIGUEL CHECA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200607, '200607', 'PIURA', 'SULLANA', 'QUERECOTILLO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200608, '200608', 'PIURA', 'SULLANA', 'SALITRAL', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200701, '200701', 'PIURA', 'TALARA', 'PARIÑAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200702, '200702', 'PIURA', 'TALARA', 'EL ALTO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200703, '200703', 'PIURA', 'TALARA', 'LA BREA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200704, '200704', 'PIURA', 'TALARA', 'LOBITOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200705, '200705', 'PIURA', 'TALARA', 'LOS ORGANOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200706, '200706', 'PIURA', 'TALARA', 'MANCORA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200801, '200801', 'PIURA', 'SECHURA', 'SECHURA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200802, '200802', 'PIURA', 'SECHURA', 'BELLAVISTA DE LA UNION', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200803, '200803', 'PIURA', 'SECHURA', 'BERNAL', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200804, '200804', 'PIURA', 'SECHURA', 'CRISTO NOS VALGA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200805, '200805', 'PIURA', 'SECHURA', 'VICE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(200806, '200806', 'PIURA', 'SECHURA', 'RINCONADA LLICUAR', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210101, '210101', 'PUNO', 'PUNO', 'PUNO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210102, '210102', 'PUNO', 'PUNO', 'ACORA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210103, '210103', 'PUNO', 'PUNO', 'AMANTANI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210104, '210104', 'PUNO', 'PUNO', 'ATUNCOLLA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210105, '210105', 'PUNO', 'PUNO', 'CAPACHICA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210106, '210106', 'PUNO', 'PUNO', 'CHUCUITO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210107, '210107', 'PUNO', 'PUNO', 'COATA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210108, '210108', 'PUNO', 'PUNO', 'HUATA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210109, '210109', 'PUNO', 'PUNO', 'MAÑAZO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210110, '210110', 'PUNO', 'PUNO', 'PAUCARCOLLA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210111, '210111', 'PUNO', 'PUNO', 'PICHACANI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210112, '210112', 'PUNO', 'PUNO', 'PLATERIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210113, '210113', 'PUNO', 'PUNO', 'SAN ANTONIO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210114, '210114', 'PUNO', 'PUNO', 'TIQUILLACA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210115, '210115', 'PUNO', 'PUNO', 'VILQUE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210201, '210201', 'PUNO', 'AZANGARO', 'AZANGARO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210202, '210202', 'PUNO', 'AZANGARO', 'ACHAYA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210203, '210203', 'PUNO', 'AZANGARO', 'ARAPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210204, '210204', 'PUNO', 'AZANGARO', 'ASILLO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210205, '210205', 'PUNO', 'AZANGARO', 'CAMINACA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210206, '210206', 'PUNO', 'AZANGARO', 'CHUPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210207, '210207', 'PUNO', 'AZANGARO', 'JOSE DOMINGO CHOQUEHUANCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210208, '210208', 'PUNO', 'AZANGARO', 'MUÑANI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210209, '210209', 'PUNO', 'AZANGARO', 'POTONI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210210, '210210', 'PUNO', 'AZANGARO', 'SAMAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210211, '210211', 'PUNO', 'AZANGARO', 'SAN ANTON', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210212, '210212', 'PUNO', 'AZANGARO', 'SAN JOSE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210213, '210213', 'PUNO', 'AZANGARO', 'SAN JUAN DE SALINAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210214, '210214', 'PUNO', 'AZANGARO', 'SANTIAGO DE PUPUJA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210215, '210215', 'PUNO', 'AZANGARO', 'TIRAPATA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210301, '210301', 'PUNO', 'CARABAYA', 'MACUSANI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210302, '210302', 'PUNO', 'CARABAYA', 'AJOYANI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210303, '210303', 'PUNO', 'CARABAYA', 'AYAPATA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210304, '210304', 'PUNO', 'CARABAYA', 'COASA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210305, '210305', 'PUNO', 'CARABAYA', 'CORANI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210306, '210306', 'PUNO', 'CARABAYA', 'CRUCERO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210307, '210307', 'PUNO', 'CARABAYA', 'ITUATA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210308, '210308', 'PUNO', 'CARABAYA', 'OLLACHEA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210309, '210309', 'PUNO', 'CARABAYA', 'SAN GABAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210310, '210310', 'PUNO', 'CARABAYA', 'USICAYOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210401, '210401', 'PUNO', 'CHUCUITO', 'JULI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210402, '210402', 'PUNO', 'CHUCUITO', 'DESAGUADERO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210403, '210403', 'PUNO', 'CHUCUITO', 'HUACULLANI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210404, '210404', 'PUNO', 'CHUCUITO', 'KELLUYO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210405, '210405', 'PUNO', 'CHUCUITO', 'PISACOMA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210406, '210406', 'PUNO', 'CHUCUITO', 'POMATA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210407, '210407', 'PUNO', 'CHUCUITO', 'ZEPITA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210501, '210501', 'PUNO', 'EL COLLAO', 'ILAVE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210502, '210502', 'PUNO', 'EL COLLAO', 'CAPAZO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210503, '210503', 'PUNO', 'EL COLLAO', 'PILCUYO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210504, '210504', 'PUNO', 'EL COLLAO', 'SANTA ROSA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210505, '210505', 'PUNO', 'EL COLLAO', 'CONDURIRI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210601, '210601', 'PUNO', 'HUANCANE', 'HUANCANE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210602, '210602', 'PUNO', 'HUANCANE', 'COJATA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210603, '210603', 'PUNO', 'HUANCANE', 'HUATASANI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210604, '210604', 'PUNO', 'HUANCANE', 'INCHUPALLA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210605, '210605', 'PUNO', 'HUANCANE', 'PUSI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210606, '210606', 'PUNO', 'HUANCANE', 'ROSASPATA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210607, '210607', 'PUNO', 'HUANCANE', 'TARACO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210608, '210608', 'PUNO', 'HUANCANE', 'VILQUE CHICO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210701, '210701', 'PUNO', 'LAMPA', 'LAMPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210702, '210702', 'PUNO', 'LAMPA', 'CABANILLA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210703, '210703', 'PUNO', 'LAMPA', 'CALAPUJA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210704, '210704', 'PUNO', 'LAMPA', 'NICASIO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210705, '210705', 'PUNO', 'LAMPA', 'OCUVIRI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210706, '210706', 'PUNO', 'LAMPA', 'PALCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210707, '210707', 'PUNO', 'LAMPA', 'PARATIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210708, '210708', 'PUNO', 'LAMPA', 'PUCARA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210709, '210709', 'PUNO', 'LAMPA', 'SANTA LUCIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210710, '210710', 'PUNO', 'LAMPA', 'VILAVILA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210801, '210801', 'PUNO', 'MELGAR', 'AYAVIRI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210802, '210802', 'PUNO', 'MELGAR', 'ANTAUTA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210803, '210803', 'PUNO', 'MELGAR', 'CUPI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210804, '210804', 'PUNO', 'MELGAR', 'LLALLI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210805, '210805', 'PUNO', 'MELGAR', 'MACARI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210806, '210806', 'PUNO', 'MELGAR', 'NUÑOA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210807, '210807', 'PUNO', 'MELGAR', 'ORURILLO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210808, '210808', 'PUNO', 'MELGAR', 'SANTA ROSA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210809, '210809', 'PUNO', 'MELGAR', 'UMACHIRI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210901, '210901', 'PUNO', 'MOHO', 'MOHO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210902, '210902', 'PUNO', 'MOHO', 'CONIMA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210903, '210903', 'PUNO', 'MOHO', 'HUAYRAPATA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(210904, '210904', 'PUNO', 'MOHO', 'TILALI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(211001, '211001', 'PUNO', 'SAN ANTONIO DE PUTINA', 'PUTINA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(211002, '211002', 'PUNO', 'SAN ANTONIO DE PUTINA', 'ANANEA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(211003, '211003', 'PUNO', 'SAN ANTONIO DE PUTINA', 'PEDRO VILCA APAZA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(211004, '211004', 'PUNO', 'SAN ANTONIO DE PUTINA', 'QUILCAPUNCU', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(211005, '211005', 'PUNO', 'SAN ANTONIO DE PUTINA', 'SINA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(211101, '211101', 'PUNO', 'SAN ROMAN', 'JULIACA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(211102, '211102', 'PUNO', 'SAN ROMAN', 'CABANA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(211103, '211103', 'PUNO', 'SAN ROMAN', 'CABANILLAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(211104, '211104', 'PUNO', 'SAN ROMAN', 'CARACOTO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(211105, '211105', 'PUNO', 'SAN ROMAN', 'SAN MIGUEL', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(211201, '211201', 'PUNO', 'SANDIA', 'SANDIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(211202, '211202', 'PUNO', 'SANDIA', 'CUYOCUYO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(211203, '211203', 'PUNO', 'SANDIA', 'LIMBANI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(211204, '211204', 'PUNO', 'SANDIA', 'PATAMBUCO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(211205, '211205', 'PUNO', 'SANDIA', 'PHARA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(211206, '211206', 'PUNO', 'SANDIA', 'QUIACA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(211207, '211207', 'PUNO', 'SANDIA', 'SAN JUAN DEL ORO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(211208, '211208', 'PUNO', 'SANDIA', 'YANAHUAYA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(211209, '211209', 'PUNO', 'SANDIA', 'ALTO INAMBARI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(211210, '211210', 'PUNO', 'SANDIA', 'SAN PEDRO DE PUTINA PUNCO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(211301, '211301', 'PUNO', 'YUNGUYO', 'YUNGUYO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(211302, '211302', 'PUNO', 'YUNGUYO', 'ANAPIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(211303, '211303', 'PUNO', 'YUNGUYO', 'COPANI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(211304, '211304', 'PUNO', 'YUNGUYO', 'CUTURAPI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(211305, '211305', 'PUNO', 'YUNGUYO', 'OLLARAYA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(211306, '211306', 'PUNO', 'YUNGUYO', 'TINICACHI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(211307, '211307', 'PUNO', 'YUNGUYO', 'UNICACHI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220101, '220101', 'SAN MARTIN', 'MOYOBAMBA', 'MOYOBAMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220102, '220102', 'SAN MARTIN', 'MOYOBAMBA', 'CALZADA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220103, '220103', 'SAN MARTIN', 'MOYOBAMBA', 'HABANA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220104, '220104', 'SAN MARTIN', 'MOYOBAMBA', 'JEPELACIO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220105, '220105', 'SAN MARTIN', 'MOYOBAMBA', 'SORITOR', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220106, '220106', 'SAN MARTIN', 'MOYOBAMBA', 'YANTALO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220201, '220201', 'SAN MARTIN', 'BELLAVISTA', 'BELLAVISTA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220202, '220202', 'SAN MARTIN', 'BELLAVISTA', 'ALTO BIAVO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220203, '220203', 'SAN MARTIN', 'BELLAVISTA', 'BAJO BIAVO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220204, '220204', 'SAN MARTIN', 'BELLAVISTA', 'HUALLAGA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220205, '220205', 'SAN MARTIN', 'BELLAVISTA', 'SAN PABLO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220206, '220206', 'SAN MARTIN', 'BELLAVISTA', 'SAN RAFAEL', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220301, '220301', 'SAN MARTIN', 'EL DORADO', 'SAN JOSE DE SISA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220302, '220302', 'SAN MARTIN', 'EL DORADO', 'AGUA BLANCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220303, '220303', 'SAN MARTIN', 'EL DORADO', 'SAN MARTIN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220304, '220304', 'SAN MARTIN', 'EL DORADO', 'SANTA ROSA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220305, '220305', 'SAN MARTIN', 'EL DORADO', 'SHATOJA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220401, '220401', 'SAN MARTIN', 'HUALLAGA', 'SAPOSOA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220402, '220402', 'SAN MARTIN', 'HUALLAGA', 'ALTO SAPOSOA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220403, '220403', 'SAN MARTIN', 'HUALLAGA', 'EL ESLABON', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220404, '220404', 'SAN MARTIN', 'HUALLAGA', 'PISCOYACU', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220405, '220405', 'SAN MARTIN', 'HUALLAGA', 'SACANCHE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220406, '220406', 'SAN MARTIN', 'HUALLAGA', 'TINGO DE SAPOSOA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220501, '220501', 'SAN MARTIN', 'LAMAS', 'LAMAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220502, '220502', 'SAN MARTIN', 'LAMAS', 'ALONSO DE ALVARADO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220503, '220503', 'SAN MARTIN', 'LAMAS', 'BARRANQUITA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220504, '220504', 'SAN MARTIN', 'LAMAS', 'CAYNARACHI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220505, '220505', 'SAN MARTIN', 'LAMAS', 'CUÑUMBUQUI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220506, '220506', 'SAN MARTIN', 'LAMAS', 'PINTO RECODO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220507, '220507', 'SAN MARTIN', 'LAMAS', 'RUMISAPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220508, '220508', 'SAN MARTIN', 'LAMAS', 'SAN ROQUE DE CUMBAZA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220509, '220509', 'SAN MARTIN', 'LAMAS', 'SHANAO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220510, '220510', 'SAN MARTIN', 'LAMAS', 'TABALOSOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220511, '220511', 'SAN MARTIN', 'LAMAS', 'ZAPATERO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220601, '220601', 'SAN MARTIN', 'MARISCAL CACERES', 'JUANJUI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220602, '220602', 'SAN MARTIN', 'MARISCAL CACERES', 'CAMPANILLA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220603, '220603', 'SAN MARTIN', 'MARISCAL CACERES', 'HUICUNGO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220604, '220604', 'SAN MARTIN', 'MARISCAL CACERES', 'PACHIZA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220605, '220605', 'SAN MARTIN', 'MARISCAL CACERES', 'PAJARILLO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220701, '220701', 'SAN MARTIN', 'PICOTA', 'PICOTA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220702, '220702', 'SAN MARTIN', 'PICOTA', 'BUENOS AIRES', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220703, '220703', 'SAN MARTIN', 'PICOTA', 'CASPISAPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220704, '220704', 'SAN MARTIN', 'PICOTA', 'PILLUANA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220705, '220705', 'SAN MARTIN', 'PICOTA', 'PUCACACA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220706, '220706', 'SAN MARTIN', 'PICOTA', 'SAN CRISTOBAL', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220707, '220707', 'SAN MARTIN', 'PICOTA', 'SAN HILARION', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220708, '220708', 'SAN MARTIN', 'PICOTA', 'SHAMBOYACU', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220709, '220709', 'SAN MARTIN', 'PICOTA', 'TINGO DE PONASA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220710, '220710', 'SAN MARTIN', 'PICOTA', 'TRES UNIDOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220801, '220801', 'SAN MARTIN', 'RIOJA', 'RIOJA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220802, '220802', 'SAN MARTIN', 'RIOJA', 'AWAJUN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220803, '220803', 'SAN MARTIN', 'RIOJA', 'ELIAS SOPLIN VARGAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220804, '220804', 'SAN MARTIN', 'RIOJA', 'NUEVA CAJAMARCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220805, '220805', 'SAN MARTIN', 'RIOJA', 'PARDO MIGUEL', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220806, '220806', 'SAN MARTIN', 'RIOJA', 'POSIC', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220807, '220807', 'SAN MARTIN', 'RIOJA', 'SAN FERNANDO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220808, '220808', 'SAN MARTIN', 'RIOJA', 'YORONGOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220809, '220809', 'SAN MARTIN', 'RIOJA', 'YURACYACU', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220901, '220901', 'SAN MARTIN', 'SAN MARTIN', 'TARAPOTO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220902, '220902', 'SAN MARTIN', 'SAN MARTIN', 'ALBERTO LEVEAU', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220903, '220903', 'SAN MARTIN', 'SAN MARTIN', 'CACATACHI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220904, '220904', 'SAN MARTIN', 'SAN MARTIN', 'CHAZUTA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220905, '220905', 'SAN MARTIN', 'SAN MARTIN', 'CHIPURANA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220906, '220906', 'SAN MARTIN', 'SAN MARTIN', 'EL PORVENIR', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220907, '220907', 'SAN MARTIN', 'SAN MARTIN', 'HUIMBAYOC', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220908, '220908', 'SAN MARTIN', 'SAN MARTIN', 'JUAN GUERRA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220909, '220909', 'SAN MARTIN', 'SAN MARTIN', 'LA BANDA DE SHILCAYO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220910, '220910', 'SAN MARTIN', 'SAN MARTIN', 'MORALES', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220911, '220911', 'SAN MARTIN', 'SAN MARTIN', 'PAPAPLAYA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220912, '220912', 'SAN MARTIN', 'SAN MARTIN', 'SAN ANTONIO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220913, '220913', 'SAN MARTIN', 'SAN MARTIN', 'SAUCE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(220914, '220914', 'SAN MARTIN', 'SAN MARTIN', 'SHAPAJA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(221001, '221001', 'SAN MARTIN', 'TOCACHE', 'TOCACHE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(221002, '221002', 'SAN MARTIN', 'TOCACHE', 'NUEVO PROGRESO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(221003, '221003', 'SAN MARTIN', 'TOCACHE', 'POLVORA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(221004, '221004', 'SAN MARTIN', 'TOCACHE', 'SHUNTE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(221005, '221005', 'SAN MARTIN', 'TOCACHE', 'UCHIZA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(230101, '230101', 'TACNA', 'TACNA', 'TACNA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(230102, '230102', 'TACNA', 'TACNA', 'ALTO DE LA ALIANZA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(230103, '230103', 'TACNA', 'TACNA', 'CALANA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(230104, '230104', 'TACNA', 'TACNA', 'CIUDAD NUEVA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(230105, '230105', 'TACNA', 'TACNA', 'INCLAN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(230106, '230106', 'TACNA', 'TACNA', 'PACHIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(230107, '230107', 'TACNA', 'TACNA', 'PALCA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(230108, '230108', 'TACNA', 'TACNA', 'POCOLLAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(230109, '230109', 'TACNA', 'TACNA', 'SAMA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(230110, '230110', 'TACNA', 'TACNA', 'CORONEL GREGORIO ALBARRACIN LANCHIPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(230111, '230111', 'TACNA', 'TACNA', 'LA YARADA LOS PALOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(230201, '230201', 'TACNA', 'CANDARAVE', 'CANDARAVE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(230202, '230202', 'TACNA', 'CANDARAVE', 'CAIRANI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(230203, '230203', 'TACNA', 'CANDARAVE', 'CAMILACA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(230204, '230204', 'TACNA', 'CANDARAVE', 'CURIBAYA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(230205, '230205', 'TACNA', 'CANDARAVE', 'HUANUARA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(230206, '230206', 'TACNA', 'CANDARAVE', 'QUILAHUANI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(230301, '230301', 'TACNA', 'JORGE BASADRE', 'LOCUMBA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(230302, '230302', 'TACNA', 'JORGE BASADRE', 'ILABAYA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(230303, '230303', 'TACNA', 'JORGE BASADRE', 'ITE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(230401, '230401', 'TACNA', 'TARATA', 'TARATA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(230402, '230402', 'TACNA', 'TARATA', 'HEROES ALBARRACIN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(230403, '230403', 'TACNA', 'TARATA', 'ESTIQUE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(230404, '230404', 'TACNA', 'TARATA', 'ESTIQUE-PAMPA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(230405, '230405', 'TACNA', 'TARATA', 'SITAJARA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(230406, '230406', 'TACNA', 'TARATA', 'SUSAPAYA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(230407, '230407', 'TACNA', 'TARATA', 'TARUCACHI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(230408, '230408', 'TACNA', 'TARATA', 'TICACO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(240101, '240101', 'TUMBES', 'TUMBES', 'TUMBES', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(240102, '240102', 'TUMBES', 'TUMBES', 'CORRALES', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(240103, '240103', 'TUMBES', 'TUMBES', 'LA CRUZ', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(240104, '240104', 'TUMBES', 'TUMBES', 'PAMPAS DE HOSPITAL', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(240105, '240105', 'TUMBES', 'TUMBES', 'SAN JACINTO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(240106, '240106', 'TUMBES', 'TUMBES', 'SAN JUAN DE LA VIRGEN', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(240201, '240201', 'TUMBES', 'CONTRALMIRANTE VILLAR', 'ZORRITOS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(240202, '240202', 'TUMBES', 'CONTRALMIRANTE VILLAR', 'CASITAS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(240203, '240203', 'TUMBES', 'CONTRALMIRANTE VILLAR', 'CANOAS DE PUNTA SAL', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(240301, '240301', 'TUMBES', 'ZARUMILLA', 'ZARUMILLA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(240302, '240302', 'TUMBES', 'ZARUMILLA', 'AGUAS VERDES', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(240303, '240303', 'TUMBES', 'ZARUMILLA', 'MATAPALO', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(240304, '240304', 'TUMBES', 'ZARUMILLA', 'PAPAYAL', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(250101, '250101', 'UCAYALI', 'CORONEL PORTILLO', 'CALLERIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(250102, '250102', 'UCAYALI', 'CORONEL PORTILLO', 'CAMPOVERDE', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(250103, '250103', 'UCAYALI', 'CORONEL PORTILLO', 'IPARIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(250104, '250104', 'UCAYALI', 'CORONEL PORTILLO', 'MASISEA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(250105, '250105', 'UCAYALI', 'CORONEL PORTILLO', 'YARINACOCHA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(250106, '250106', 'UCAYALI', 'CORONEL PORTILLO', 'NUEVA REQUENA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(250107, '250107', 'UCAYALI', 'CORONEL PORTILLO', 'MANANTAY', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(250201, '250201', 'UCAYALI', 'ATALAYA', 'RAYMONDI', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(250202, '250202', 'UCAYALI', 'ATALAYA', 'SEPAHUA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(250203, '250203', 'UCAYALI', 'ATALAYA', 'TAHUANIA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(250204, '250204', 'UCAYALI', 'ATALAYA', 'YURUA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(250301, '250301', 'UCAYALI', 'PADRE ABAD', 'PADRE ABAD', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(250302, '250302', 'UCAYALI', 'PADRE ABAD', 'IRAZOLA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(250303, '250303', 'UCAYALI', 'PADRE ABAD', 'CURIMANA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(250304, '250304', 'UCAYALI', 'PADRE ABAD', 'NESHUYA', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(250305, '250305', 'UCAYALI', 'PADRE ABAD', 'ALEXANDER VON HUMBOLDT', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(250401, '250401', 'UCAYALI', 'PURUS', 'PURUS', 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id_usuario` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `nombres` varchar(100) NOT NULL,
  `apellidos` varchar(100) NOT NULL,
  `rol` enum('admin','secretario','revisor','consultor') NOT NULL DEFAULT 'consultor',
  `estado` tinyint(1) DEFAULT 1,
  `activo` tinyint(1) DEFAULT 1,
  `ultimo_acceso` timestamp NULL DEFAULT NULL,
  `intentos_fallidos` int(11) DEFAULT 0,
  `bloqueado_hasta` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id_usuario`, `username`, `email`, `password_hash`, `nombres`, `apellidos`, `rol`, `estado`, `activo`, `ultimo_acceso`, `intentos_fallidos`, `bloqueado_hasta`, `created_at`, `updated_at`) VALUES
(2, 'admin', 'admin@universidad.edu.pe', '$2y$10$3vcdxvop4pR2.qCLvuNy4umMfd1RP6VEJ3GAwDYkXXqU0NJKxf5tu', 'Administrador', 'del Sistema', 'admin', 1, 1, NULL, 0, NULL, '2025-10-25 13:33:00', '2025-10-25 15:13:27'),
(3, 'secretaria', 'secretaria@universidad.edu.pe', '$2y$10$Tgn48AfxVmPsYowgrLehAup6vTGwJ2M3nWxwzoHrYy9yydqHtaxua', 'Secretaria', 'General', 'secretario', 1, 1, NULL, 0, NULL, '2025-10-25 13:33:00', '2025-10-25 15:13:27');

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `v_documentos_inscripcion`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `v_documentos_inscripcion` (
`inscripcion_id` int(11)
,`codigo_inscripcion` varchar(20)
,`nombre_doc` varchar(100)
,`obligatorio` tinyint(1)
,`estado` enum('Pendiente','Aprobado','Rechazado','Observado')
,`observaciones` text
,`fecha_subida` timestamp
,`fecha_revision` timestamp
,`usuario_revisor` varchar(100)
,`postulante_nombre` varchar(203)
,`postulante_dni` char(8)
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `v_inscripciones_completas`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `v_inscripciones_completas` (
`id` int(11)
,`codigo_inscripcion` varchar(20)
,`postulante_id` int(11)
,`dni` char(8)
,`nombre_completo` varchar(203)
,`modalidad` varchar(100)
,`proceso_admision` varchar(100)
,`proceso_fecha_inicio` date
,`proceso_fecha_fin` date
,`tipo_exoneracion` varchar(100)
,`descuento_porcentaje` decimal(5,2)
,`discapacidad` varchar(20)
,`desc_discapacidad` text
,`medio_difusion` varchar(50)
,`medio_otro` varchar(100)
,`estado_inscripcion` varchar(50)
,`estado_color` varchar(7)
,`fecha_inscripcion` timestamp
,`fecha_actualizacion` timestamp
,`activo` tinyint(1)
,`created_at` timestamp
,`updated_at` timestamp
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `v_inscripciones_pendientes`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `v_inscripciones_pendientes` (
`inscripcion_id` int(11)
,`codigo_inscripcion` varchar(20)
,`postulante_nombre` varchar(203)
,`postulante_dni` char(8)
,`documento_id` int(11)
,`nombre_doc` varchar(100)
,`estado` enum('Pendiente','Aprobado','Rechazado','Observado')
,`fecha_subida` timestamp
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `v_postulantes_completos`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `v_postulantes_completos` (
`id` int(11)
,`dni` char(8)
,`apellido_paterno` varchar(50)
,`apellido_materno` varchar(50)
,`nombres` varchar(100)
,`nombre_completo` varchar(203)
,`fecha_nacimiento` date
,`edad` bigint(21)
,`genero` varchar(20)
,`telefono` varchar(9)
,`email` varchar(100)
,`direccion` varchar(200)
,`departamento` varchar(100)
,`provincia` varchar(100)
,`distrito` varchar(100)
,`ubicacion_completa` varchar(306)
,`nacimiento_departamento` varchar(100)
,`nacimiento_provincia` varchar(100)
,`nacimiento_distrito` varchar(100)
,`ano_egreso` year(4)
,`estado_inscripcion` varchar(50)
,`estado_color` varchar(7)
,`foto` varchar(255)
,`activo` tinyint(1)
,`created_at` timestamp
,`updated_at` timestamp
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `v_programas_inscripcion`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `v_programas_inscripcion` (
`inscripcion_id` int(11)
,`orden` tinyint(4)
,`nombre_programa` varchar(200)
,`programa_codigo` varchar(20)
,`facultad` varchar(100)
,`codigo_inscripcion` varchar(20)
,`postulante_nombre` varchar(203)
,`postulante_dni` char(8)
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `v_stats_programas`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `v_stats_programas` (
`nombre_programa` varchar(200)
,`total_inscripciones` bigint(21)
);

-- --------------------------------------------------------

--
-- Estructura para la vista `v_documentos_inscripcion`
--
DROP TABLE IF EXISTS `v_documentos_inscripcion`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_documentos_inscripcion`  AS SELECT `di`.`inscripcion_id` AS `inscripcion_id`, `i`.`codigo_inscripcion` AS `codigo_inscripcion`, `d`.`nombre_doc` AS `nombre_doc`, `d`.`obligatorio` AS `obligatorio`, `di`.`estado` AS `estado`, `di`.`observaciones` AS `observaciones`, `di`.`fecha_subida` AS `fecha_subida`, `di`.`fecha_revision` AS `fecha_revision`, `di`.`usuario_revisor` AS `usuario_revisor`, concat(`po`.`apellido_paterno`,' ',`po`.`apellido_materno`,', ',`po`.`nombres`) AS `postulante_nombre`, `po`.`dni` AS `postulante_dni` FROM (((`documento_inscripcion` `di` left join `documento` `d` on(`di`.`documento_id` = `d`.`id`)) left join `inscripcion` `i` on(`di`.`inscripcion_id` = `i`.`id`)) left join `postulante` `po` on(`i`.`postulante_id` = `po`.`id`)) ;

-- --------------------------------------------------------

--
-- Estructura para la vista `v_inscripciones_completas`
--
DROP TABLE IF EXISTS `v_inscripciones_completas`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_inscripciones_completas`  AS SELECT `i`.`id` AS `id`, `i`.`codigo_inscripcion` AS `codigo_inscripcion`, `i`.`postulante_id` AS `postulante_id`, `p`.`dni` AS `dni`, concat(`p`.`apellido_paterno`,' ',`p`.`apellido_materno`,', ',`p`.`nombres`) AS `nombre_completo`, `m`.`nombre` AS `modalidad`, `pa`.`nombre` AS `proceso_admision`, `pa`.`fecha_inicio` AS `proceso_fecha_inicio`, `pa`.`fecha_fin` AS `proceso_fecha_fin`, `te`.`nombre` AS `tipo_exoneracion`, `te`.`descuento_porcentaje` AS `descuento_porcentaje`, `i`.`discapacidad` AS `discapacidad`, `i`.`desc_discapacidad` AS `desc_discapacidad`, `i`.`medio_difusion` AS `medio_difusion`, `i`.`medio_otro` AS `medio_otro`, `ei`.`nombre` AS `estado_inscripcion`, `ei`.`color` AS `estado_color`, `i`.`fecha_inscripcion` AS `fecha_inscripcion`, `i`.`fecha_actualizacion` AS `fecha_actualizacion`, `i`.`activo` AS `activo`, `i`.`created_at` AS `created_at`, `i`.`updated_at` AS `updated_at` FROM (((((`inscripcion` `i` left join `postulante` `p` on(`i`.`postulante_id` = `p`.`id`)) left join `modalidad` `m` on(`i`.`modalidad_id` = `m`.`id`)) left join `proceso_admision` `pa` on(`i`.`proceso_admision_id` = `pa`.`id`)) left join `tipo_exoneracion` `te` on(`i`.`tipo_exoneracion_id` = `te`.`id`)) left join `estado_inscripcion` `ei` on(`i`.`estado_inscripcion_id` = `ei`.`id`)) ;

-- --------------------------------------------------------

--
-- Estructura para la vista `v_inscripciones_pendientes`
--
DROP TABLE IF EXISTS `v_inscripciones_pendientes`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_inscripciones_pendientes`  AS SELECT `i`.`id` AS `inscripcion_id`, `i`.`codigo_inscripcion` AS `codigo_inscripcion`, concat(`po`.`apellido_paterno`,' ',`po`.`apellido_materno`,', ',`po`.`nombres`) AS `postulante_nombre`, `po`.`dni` AS `postulante_dni`, `di`.`documento_id` AS `documento_id`, `d`.`nombre_doc` AS `nombre_doc`, `di`.`estado` AS `estado`, `di`.`fecha_subida` AS `fecha_subida` FROM (((`inscripcion` `i` join `postulante` `po` on(`i`.`postulante_id` = `po`.`id`)) join `documento_inscripcion` `di` on(`i`.`id` = `di`.`inscripcion_id`)) join `documento` `d` on(`di`.`documento_id` = `d`.`id`)) WHERE `di`.`estado` = 'Pendiente' ;

-- --------------------------------------------------------

--
-- Estructura para la vista `v_postulantes_completos`
--
DROP TABLE IF EXISTS `v_postulantes_completos`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_postulantes_completos`  AS SELECT `p`.`id` AS `id`, `p`.`dni` AS `dni`, `p`.`apellido_paterno` AS `apellido_paterno`, `p`.`apellido_materno` AS `apellido_materno`, `p`.`nombres` AS `nombres`, concat(`p`.`apellido_paterno`,' ',`p`.`apellido_materno`,', ',`p`.`nombres`) AS `nombre_completo`, `p`.`fecha_nacimiento` AS `fecha_nacimiento`, timestampdiff(YEAR,`p`.`fecha_nacimiento`,curdate()) AS `edad`, `g`.`nombre` AS `genero`, `p`.`telefono` AS `telefono`, `p`.`email` AS `email`, `p`.`direccion` AS `direccion`, `u`.`departamento` AS `departamento`, `u`.`provincia` AS `provincia`, `u`.`distrito` AS `distrito`, concat(`u`.`departamento`,' - ',`u`.`provincia`,' - ',`u`.`distrito`) AS `ubicacion_completa`, `un`.`departamento` AS `nacimiento_departamento`, `un`.`provincia` AS `nacimiento_provincia`, `un`.`distrito` AS `nacimiento_distrito`, `p`.`ano_egreso` AS `ano_egreso`, `ei`.`nombre` AS `estado_inscripcion`, `ei`.`color` AS `estado_color`, `p`.`foto` AS `foto`, `p`.`activo` AS `activo`, `p`.`created_at` AS `created_at`, `p`.`updated_at` AS `updated_at` FROM (((((`postulante` `p` left join `genero` `g` on(`p`.`genero_id` = `g`.`id`)) left join `ubigeo` `u` on(`p`.`ubigeo_id` = `u`.`id`)) left join `ubigeo` `un` on(`p`.`ubigeo_nacimiento_id` = `un`.`id`)) left join `inscripcion` `i` on(`p`.`id` = `i`.`postulante_id`)) left join `estado_inscripcion` `ei` on(`i`.`estado_inscripcion_id` = `ei`.`id`)) ;

-- --------------------------------------------------------

--
-- Estructura para la vista `v_programas_inscripcion`
--
DROP TABLE IF EXISTS `v_programas_inscripcion`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_programas_inscripcion`  AS SELECT `ip`.`inscripcion_id` AS `inscripcion_id`, `ip`.`orden` AS `orden`, `p`.`nombre_programa` AS `nombre_programa`, `p`.`codigo` AS `programa_codigo`, `p`.`facultad` AS `facultad`, `i`.`codigo_inscripcion` AS `codigo_inscripcion`, concat(`po`.`apellido_paterno`,' ',`po`.`apellido_materno`,', ',`po`.`nombres`) AS `postulante_nombre`, `po`.`dni` AS `postulante_dni` FROM (((`inscripcion_programa` `ip` left join `programa` `p` on(`ip`.`programa_id` = `p`.`id`)) left join `inscripcion` `i` on(`ip`.`inscripcion_id` = `i`.`id`)) left join `postulante` `po` on(`i`.`postulante_id` = `po`.`id`)) ;

-- --------------------------------------------------------

--
-- Estructura para la vista `v_stats_programas`
--
DROP TABLE IF EXISTS `v_stats_programas`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_stats_programas`  AS SELECT `p`.`nombre_programa` AS `nombre_programa`, count(`ip`.`inscripcion_id`) AS `total_inscripciones` FROM (`programa` `p` left join `inscripcion_programa` `ip` on(`p`.`id` = `ip`.`programa_id`)) GROUP BY `p`.`id` ORDER BY count(`ip`.`inscripcion_id`) DESC ;

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `apoderado`
--
ALTER TABLE `apoderado`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_apoderado_inscripcion` (`inscripcion_id`),
  ADD KEY `fk_apoderado_ubigeo` (`ubigeo_id`),
  ADD KEY `idx_dni` (`dni`),
  ADD KEY `idx_activo` (`activo`);

--
-- Indices de la tabla `auditoria_general`
--
ALTER TABLE `auditoria_general`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tabla_registro` (`tabla`,`registro_id`),
  ADD KEY `idx_usuario_fecha` (`usuario`,`fecha_hora`),
  ADD KEY `idx_fecha` (`fecha_hora`),
  ADD KEY `idx_accion` (`accion`),
  ADD KEY `idx_auditoria_tabla_fecha` (`tabla`,`fecha_hora`),
  ADD KEY `idx_fecha_accion` (`fecha_hora`,`accion`),
  ADD KEY `idx_auditoria_tabla_registro_fecha` (`tabla`,`registro_id`,`fecha_hora`);

--
-- Indices de la tabla `configuracion`
--
ALTER TABLE `configuracion`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_config` (`seccion`,`clave`),
  ADD KEY `idx_seccion` (`seccion`),
  ADD KEY `idx_activo` (`activo`);

--
-- Indices de la tabla `config_backups`
--
ALTER TABLE `config_backups`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_fecha` (`fecha_creacion`),
  ADD KEY `idx_usuario` (`usuario_id`),
  ADD KEY `idx_estado` (`estado`),
  ADD KEY `idx_tipo` (`tipo_backup`);

--
-- Indices de la tabla `documento`
--
ALTER TABLE `documento`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nombre_doc` (`nombre_doc`),
  ADD KEY `idx_activo_obligatorio` (`activo`,`obligatorio`),
  ADD KEY `idx_orden` (`orden`);

--
-- Indices de la tabla `documento_inscripcion`
--
ALTER TABLE `documento_inscripcion`
  ADD PRIMARY KEY (`inscripcion_id`,`documento_id`),
  ADD KEY `fk_documento_inscripcion_documento` (`documento_id`),
  ADD KEY `idx_estado` (`estado`),
  ADD KEY `idx_fecha_subida` (`fecha_subida`),
  ADD KEY `idx_documento_inscripcion_estado` (`estado`,`fecha_subida`),
  ADD KEY `idx_revision_pendiente` (`estado`,`fecha_revision`);

--
-- Indices de la tabla `estado_inscripcion`
--
ALTER TABLE `estado_inscripcion`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nombre` (`nombre`),
  ADD KEY `idx_activo_orden` (`activo`,`orden`);

--
-- Indices de la tabla `genero`
--
ALTER TABLE `genero`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nombre` (`nombre`),
  ADD KEY `idx_activo` (`activo`);

--
-- Indices de la tabla `inscripcion`
--
ALTER TABLE `inscripcion`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `codigo_inscripcion` (`codigo_inscripcion`),
  ADD UNIQUE KEY `uq_inscripcion_codigo` (`codigo_inscripcion`),
  ADD KEY `fk_inscripcion_postulante` (`postulante_id`),
  ADD KEY `fk_inscripcion_proceso` (`proceso_admision_id`),
  ADD KEY `fk_inscripcion_modalidad` (`modalidad_id`),
  ADD KEY `fk_inscripcion_tipo_exoneracion` (`tipo_exoneracion_id`),
  ADD KEY `fk_inscripcion_estado` (`estado_inscripcion_id`),
  ADD KEY `idx_proceso_modalidad` (`proceso_admision_id`,`modalidad_id`),
  ADD KEY `idx_fecha_inscripcion` (`fecha_inscripcion`),
  ADD KEY `idx_activo` (`activo`),
  ADD KEY `idx_inscripcion_fecha_estado` (`fecha_inscripcion`,`estado_inscripcion_id`),
  ADD KEY `idx_proceso_fecha` (`proceso_admision_id`,`fecha_inscripcion`),
  ADD KEY `idx_inscripcion_estado_fecha` (`estado_inscripcion_id`,`fecha_inscripcion`);

--
-- Indices de la tabla `inscripcion_programa`
--
ALTER TABLE `inscripcion_programa`
  ADD PRIMARY KEY (`inscripcion_id`,`programa_id`),
  ADD KEY `fk_inscripcion_programa_programa` (`programa_id`),
  ADD KEY `idx_orden` (`orden`);

--
-- Indices de la tabla `modalidad`
--
ALTER TABLE `modalidad`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nombre` (`nombre`),
  ADD KEY `idx_activo` (`activo`);

--
-- Indices de la tabla `postulante`
--
ALTER TABLE `postulante`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `dni` (`dni`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `fk_postulante_genero` (`genero_id`),
  ADD KEY `fk_postulante_ubigeo` (`ubigeo_id`),
  ADD KEY `fk_postulante_ubigeo_nacimiento` (`ubigeo_nacimiento_id`),
  ADD KEY `idx_busqueda` (`apellido_paterno`,`apellido_materno`,`nombres`),
  ADD KEY `idx_estado_fecha` (`created_at`),
  ADD KEY `idx_activo` (`activo`),
  ADD KEY `idx_postulante_estado_activo` (`activo`);
ALTER TABLE `postulante` ADD FULLTEXT KEY `idx_postulante_busqueda_texto` (`nombres`,`apellido_paterno`,`apellido_materno`);

--
-- Indices de la tabla `proceso_admision`
--
ALTER TABLE `proceso_admision`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nombre` (`nombre`),
  ADD KEY `idx_activo_estado` (`activo`,`estado`),
  ADD KEY `idx_fechas` (`fecha_inicio`,`fecha_fin`);

--
-- Indices de la tabla `programa`
--
ALTER TABLE `programa`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nombre_programa` (`nombre_programa`),
  ADD UNIQUE KEY `codigo` (`codigo`),
  ADD KEY `idx_activo` (`activo`),
  ADD KEY `idx_facultad` (`facultad`);

--
-- Indices de la tabla `secuencia_inscripcion`
--
ALTER TABLE `secuencia_inscripcion`
  ADD PRIMARY KEY (`anio`),
  ADD UNIQUE KEY `uq_secuencia_inscripcion_anio` (`anio`);

--
-- Indices de la tabla `system_logs`
--
ALTER TABLE `system_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_nivel` (`nivel`),
  ADD KEY `idx_fecha` (`fecha_creacion`),
  ADD KEY `idx_usuario` (`usuario_id`);

--
-- Indices de la tabla `tipo_exoneracion`
--
ALTER TABLE `tipo_exoneracion`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nombre` (`nombre`),
  ADD KEY `idx_activo` (`activo`);

--
-- Indices de la tabla `ubigeo`
--
ALTER TABLE `ubigeo`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `codigo` (`codigo`),
  ADD UNIQUE KEY `departamento_provincia_distrito` (`departamento`,`provincia`,`distrito`),
  ADD KEY `idx_departamento` (`departamento`),
  ADD KEY `idx_provincia` (`provincia`),
  ADD KEY `idx_activo` (`activo`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_rol` (`rol`),
  ADD KEY `idx_activo` (`activo`),
  ADD KEY `idx_ultimo_acceso` (`ultimo_acceso`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `apoderado`
--
ALTER TABLE `apoderado`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de la tabla `auditoria_general`
--
ALTER TABLE `auditoria_general`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- AUTO_INCREMENT de la tabla `configuracion`
--
ALTER TABLE `configuracion`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT de la tabla `config_backups`
--
ALTER TABLE `config_backups`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `documento`
--
ALTER TABLE `documento`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de la tabla `estado_inscripcion`
--
ALTER TABLE `estado_inscripcion`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT de la tabla `genero`
--
ALTER TABLE `genero`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `inscripcion`
--
ALTER TABLE `inscripcion`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=53;

--
-- AUTO_INCREMENT de la tabla `modalidad`
--
ALTER TABLE `modalidad`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `postulante`
--
ALTER TABLE `postulante`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=56;

--
-- AUTO_INCREMENT de la tabla `proceso_admision`
--
ALTER TABLE `proceso_admision`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `programa`
--
ALTER TABLE `programa`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de la tabla `system_logs`
--
ALTER TABLE `system_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `tipo_exoneracion`
--
ALTER TABLE `tipo_exoneracion`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `ubigeo`
--
ALTER TABLE `ubigeo`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=250403;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id_usuario` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `apoderado`
--
ALTER TABLE `apoderado`
  ADD CONSTRAINT `fk_apoderado_inscripcion` FOREIGN KEY (`inscripcion_id`) REFERENCES `inscripcion` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_apoderado_ubigeo` FOREIGN KEY (`ubigeo_id`) REFERENCES `ubigeo` (`id`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `documento_inscripcion`
--
ALTER TABLE `documento_inscripcion`
  ADD CONSTRAINT `fk_documento_inscripcion_documento` FOREIGN KEY (`documento_id`) REFERENCES `documento` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_documento_inscripcion_inscripcion` FOREIGN KEY (`inscripcion_id`) REFERENCES `inscripcion` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `inscripcion`
--
ALTER TABLE `inscripcion`
  ADD CONSTRAINT `fk_inscripcion_estado` FOREIGN KEY (`estado_inscripcion_id`) REFERENCES `estado_inscripcion` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_inscripcion_modalidad` FOREIGN KEY (`modalidad_id`) REFERENCES `modalidad` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_inscripcion_postulante` FOREIGN KEY (`postulante_id`) REFERENCES `postulante` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_inscripcion_proceso` FOREIGN KEY (`proceso_admision_id`) REFERENCES `proceso_admision` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_inscripcion_tipo_exoneracion` FOREIGN KEY (`tipo_exoneracion_id`) REFERENCES `tipo_exoneracion` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `inscripcion_programa`
--
ALTER TABLE `inscripcion_programa`
  ADD CONSTRAINT `fk_inscripcion_programa_inscripcion` FOREIGN KEY (`inscripcion_id`) REFERENCES `inscripcion` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_inscripcion_programa_programa` FOREIGN KEY (`programa_id`) REFERENCES `programa` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `postulante`
--
ALTER TABLE `postulante`
  ADD CONSTRAINT `fk_postulante_genero` FOREIGN KEY (`genero_id`) REFERENCES `genero` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_postulante_ubigeo` FOREIGN KEY (`ubigeo_id`) REFERENCES `ubigeo` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_postulante_ubigeo_nacimiento` FOREIGN KEY (`ubigeo_nacimiento_id`) REFERENCES `ubigeo` (`id`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `system_logs`
--
ALTER TABLE `system_logs`
  ADD CONSTRAINT `fk_system_logs_usuario_id` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id_usuario`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
