-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 04-12-2025 a las 09:08:05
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

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `historial_accesos`
--

CREATE TABLE `historial_accesos` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `evento` enum('LOGIN','LOGOUT','FAILED_LOGIN') NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `fecha_hora` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `login_attempts`
--

CREATE TABLE `login_attempts` (
  `id` int(11) NOT NULL,
  `identifier` varchar(255) NOT NULL COMMENT 'IP address o username',
  `attempt_time` datetime NOT NULL DEFAULT current_timestamp(),
  `success` tinyint(1) DEFAULT 0 COMMENT '1 = éxito, 0 = fallido'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `secuencia_inscripcion`
--

CREATE TABLE `secuencia_inscripcion` (
  `anio` year(4) NOT NULL,
  `contador` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
  ADD KEY `idx_revision_pendiente` (`estado`,`fecha_revision`),
  ADD KEY `idx_documento_estado_inscripcion` (`inscripcion_id`,`estado`,`documento_id`) COMMENT 'Optimiza verificación de documentos obligatorios y aprobados';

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
-- Indices de la tabla `historial_accesos`
--
ALTER TABLE `historial_accesos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuario_id` (`usuario_id`),
  ADD KEY `fecha_hora` (`fecha_hora`);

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
  ADD KEY `idx_inscripcion_estado_fecha` (`estado_inscripcion_id`,`fecha_inscripcion`),
  ADD KEY `idx_inscripcion_postulante` (`postulante_id`),
  ADD KEY `idx_inscripcion_estado_proceso_fecha` (`estado_inscripcion_id`,`proceso_admision_id`,`fecha_inscripcion`) COMMENT 'Optimiza consultas de listado con filtros por estado y proceso';

--
-- Indices de la tabla `inscripcion_programa`
--
ALTER TABLE `inscripcion_programa`
  ADD PRIMARY KEY (`inscripcion_id`,`programa_id`),
  ADD KEY `fk_inscripcion_programa_programa` (`programa_id`),
  ADD KEY `idx_orden` (`orden`),
  ADD KEY `idx_inscripcion_programa_lookup` (`inscripcion_id`,`orden`,`programa_id`),
  ADD KEY `idx_inscripcion_programa_completo` (`inscripcion_id`,`orden`,`programa_id`) COMMENT 'Optimiza búsqueda de programas por inscripción y orden';

--
-- Indices de la tabla `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_identifier_time` (`identifier`,`attempt_time`),
  ADD KEY `idx_attempt_time` (`attempt_time`);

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `auditoria_general`
--
ALTER TABLE `auditoria_general`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `configuracion`
--
ALTER TABLE `configuracion`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `config_backups`
--
ALTER TABLE `config_backups`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `documento`
--
ALTER TABLE `documento`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `estado_inscripcion`
--
ALTER TABLE `estado_inscripcion`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `genero`
--
ALTER TABLE `genero`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `historial_accesos`
--
ALTER TABLE `historial_accesos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `inscripcion`
--
ALTER TABLE `inscripcion`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `modalidad`
--
ALTER TABLE `modalidad`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `postulante`
--
ALTER TABLE `postulante`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `proceso_admision`
--
ALTER TABLE `proceso_admision`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `programa`
--
ALTER TABLE `programa`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `system_logs`
--
ALTER TABLE `system_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `tipo_exoneracion`
--
ALTER TABLE `tipo_exoneracion`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `ubigeo`
--
ALTER TABLE `ubigeo`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id_usuario` int(11) NOT NULL AUTO_INCREMENT;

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
