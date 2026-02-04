-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 21-12-2025 a las 23:42:06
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

--
-- Volcado de datos para la tabla `apoderado`
--

INSERT INTO `apoderado` (`id`, `inscripcion_id`, `parentesco`, `dni`, `apellido_paterno`, `apellido_materno`, `nombres`, `fecha_nacimiento`, `telefono`, `direccion`, `ubigeo_id`, `activo`, `created_at`, `updated_at`, `deleted_at`) VALUES
(6, 30, 'Madre', '01120560', 'Macedo Garcia', '', 'Carlota', '1971-04-09', '942243333', 'rembley rey 232', 220901, 1, '2025-10-26 04:56:19', '2025-10-26 05:06:10', NULL),
(7, 47, 'Madre', '20202020', 'Angulo Problemas', '', 'Tomas', '1978-10-31', '942243344', 'cachina 345', 20204, 1, '2025-10-29 23:29:03', '2025-10-29 23:41:57', NULL),
(8, 48, 'Padre', '21769627', 'Morales', 'Rasmussen', 'Christopher', '1992-10-20', '954370484', '4717 Scenic Way', 110108, 1, '2025-10-31 12:46:56', '2025-10-31 12:46:56', NULL),
(12, 62, 'Madre', '02045332', 'Garcia', 'Garcia', 'Emma', '1985-11-30', '999992111', 'Jr, Los Bos 240', 220913, 1, '2025-12-10 12:43:16', '2025-12-10 12:43:16', NULL);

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
(45, 'inscripcion', 52, 'root@localhost', '2025-11-06 08:15:59', 'INSERT', 'all_fields', NULL, 'Nuevo registro: INS-2025-00007', NULL, NULL, '2025-11-06 13:15:59'),
(46, 'inscripcion', 52, 'root@localhost', '2025-11-20 00:24:40', 'UPDATE', 'estado_inscripcion_id', '1', '3', NULL, NULL, '2025-11-20 05:24:40'),
(47, 'inscripcion', 52, 'admin', '2025-11-20 00:24:40', 'UPDATE', 'estado_inscripcion_id', 'INSCRITO', 'OBSERVADO', NULL, NULL, '2025-11-20 05:24:40'),
(48, 'inscripcion', 52, 'root@localhost', '2025-11-20 00:24:54', 'UPDATE', 'estado_inscripcion_id', '3', '1', NULL, NULL, '2025-11-20 05:24:54'),
(49, 'inscripcion', 52, 'root@localhost', '2025-11-20 00:25:34', 'UPDATE', 'estado_inscripcion_id', '1', '2', NULL, NULL, '2025-11-20 05:25:34'),
(50, 'inscripcion', 52, 'admin', '2025-11-20 00:25:34', 'UPDATE', 'estado_inscripcion_id', 'INSCRITO', 'MATRICULADO', NULL, NULL, '2025-11-20 05:25:34'),
(51, 'inscripcion', 52, 'root@localhost', '2025-11-20 00:34:25', 'UPDATE', 'estado_inscripcion_id', '2', '3', NULL, NULL, '2025-11-20 05:34:25'),
(52, 'inscripcion', 52, 'admin', '2025-11-20 00:34:25', 'UPDATE', 'estado_inscripcion_id', 'MATRICULADO', 'OBSERVADO', NULL, NULL, '2025-11-20 05:34:25'),
(53, 'inscripcion', 52, 'root@localhost', '2025-11-20 00:38:08', 'UPDATE', 'estado_inscripcion_id', '3', '1', NULL, NULL, '2025-11-20 05:38:08'),
(54, 'inscripcion', 52, 'root@localhost', '2025-11-20 01:13:29', 'UPDATE', 'estado_inscripcion_id', '1', '3', NULL, NULL, '2025-11-20 06:13:29'),
(55, 'inscripcion', 52, 'admin', '2025-11-20 01:14:20', 'UPDATE', 'estado_inscripcion_id', 'OBSERVADO', 'OBSERVADO', NULL, NULL, '2025-11-20 06:14:20'),
(56, 'inscripcion', 52, 'root@localhost', '2025-11-20 01:16:08', 'UPDATE', 'estado_inscripcion_id', '3', '1', NULL, NULL, '2025-11-20 06:16:08'),
(57, 'inscripcion', 52, 'admin', '2025-11-20 01:16:08', 'UPDATE', 'estado_inscripcion_id', 'OBSERVADO', 'INSCRITO', NULL, NULL, '2025-11-20 06:16:08'),
(58, 'inscripcion', 52, 'root@localhost', '2025-11-20 01:16:33', 'UPDATE', 'estado_inscripcion_id', '1', '2', NULL, NULL, '2025-11-20 06:16:33'),
(59, 'inscripcion', 52, 'admin', '2025-11-20 01:16:33', 'UPDATE', 'estado_inscripcion_id', 'INSCRITO', 'MATRICULADO', NULL, NULL, '2025-11-20 06:16:33'),
(60, 'postulante', 54, 'root@localhost', '2025-11-28 00:49:47', 'UPDATE', 'nombres', 'Russel', 'Ruso', NULL, NULL, '2025-11-28 05:49:47'),
(61, 'postulante', 54, 'admin', '2025-11-28 00:49:47', 'UPDATE', 'nombres', 'Russel', 'Ruso', NULL, NULL, '2025-11-28 05:49:47'),
(62, 'inscripcion', 51, 'root@localhost', '2025-11-28 01:08:19', 'UPDATE', 'estado_inscripcion_id', '1', '2', NULL, NULL, '2025-11-28 06:08:19'),
(63, 'inscripcion', 51, 'admin', '2025-11-28 01:08:19', 'UPDATE', 'estado_inscripcion_id', 'INSCRITO', 'MATRICULADO', NULL, NULL, '2025-11-28 06:08:19'),
(64, 'postulante', 56, 'root@localhost', '2025-11-29 23:55:04', 'INSERT', 'all_fields', NULL, 'Nuevo postulante: 15111151', NULL, NULL, '2025-11-30 04:55:04'),
(65, 'inscripcion', 53, 'root@localhost', '2025-11-29 23:55:04', 'INSERT', 'all_fields', NULL, 'Nuevo registro: INS-2025-00008', NULL, NULL, '2025-11-30 04:55:04'),
(66, 'postulante', 57, 'root@localhost', '2025-12-01 01:18:44', 'INSERT', 'all_fields', NULL, 'Nuevo postulante: 11321312', NULL, NULL, '2025-12-01 06:18:44'),
(67, 'inscripcion', 54, 'root@localhost', '2025-12-01 01:18:44', 'INSERT', 'all_fields', NULL, 'Nuevo registro: INS-2025-00009', NULL, NULL, '2025-12-01 06:18:44'),
(68, 'postulante', 58, 'root@localhost', '2025-12-01 11:17:09', 'INSERT', 'all_fields', NULL, 'Nuevo postulante: 72727272', NULL, NULL, '2025-12-01 16:17:09'),
(69, 'inscripcion', 55, 'root@localhost', '2025-12-01 11:17:09', 'INSERT', 'all_fields', NULL, 'Nuevo registro: INS-2025-00010', NULL, NULL, '2025-12-01 16:17:09'),
(72, 'postulante', 60, 'root@localhost', '2025-12-01 11:38:05', 'INSERT', 'all_fields', NULL, 'Nuevo postulante: 28138123', NULL, NULL, '2025-12-01 16:38:05'),
(73, 'inscripcion', 57, 'root@localhost', '2025-12-01 11:38:05', 'INSERT', 'all_fields', NULL, 'Nuevo registro: INS-2025-00011', NULL, NULL, '2025-12-01 16:38:05'),
(74, 'postulante', 61, 'root@localhost', '2025-12-01 17:41:08', 'INSERT', 'all_fields', NULL, 'Nuevo postulante: 42343243', NULL, NULL, '2025-12-01 22:41:08'),
(75, 'inscripcion', 58, 'root@localhost', '2025-12-01 17:41:08', 'INSERT', 'all_fields', NULL, 'Nuevo registro: INS-2025-00012', NULL, NULL, '2025-12-01 22:41:08'),
(76, 'inscripcion', 58, 'root@localhost', '2025-12-01 17:47:06', 'UPDATE', 'estado_inscripcion_id', '1', '3', NULL, NULL, '2025-12-01 22:47:06'),
(77, 'inscripcion', 58, 'admin', '2025-12-01 17:47:06', 'UPDATE', 'estado_inscripcion_id', 'INSCRITO', 'OBSERVADO', NULL, NULL, '2025-12-01 22:47:06'),
(78, 'inscripcion', 58, 'root@localhost', '2025-12-01 18:14:01', 'UPDATE', 'estado_inscripcion_id', '3', '1', NULL, NULL, '2025-12-01 23:14:01'),
(79, 'inscripcion', 58, 'root@localhost', '2025-12-01 18:19:52', 'UPDATE', 'estado_inscripcion_id', '1', '2', NULL, NULL, '2025-12-01 23:19:52'),
(80, 'inscripcion', 58, 'admin', '2025-12-01 18:19:52', 'UPDATE', 'estado_inscripcion_id', 'INSCRITO', 'MATRICULADO', NULL, NULL, '2025-12-01 23:19:52'),
(81, 'inscripcion', 57, 'root@localhost', '2025-12-02 12:25:30', 'UPDATE', 'estado_inscripcion_id', '1', '2', NULL, NULL, '2025-12-02 17:25:30'),
(82, 'inscripcion', 57, 'admin', '2025-12-02 12:25:30', 'UPDATE', 'estado_inscripcion_id', 'INSCRITO', 'MATRICULADO', NULL, NULL, '2025-12-02 17:25:30'),
(83, 'inscripcion', 55, 'root@localhost', '2025-12-02 13:23:10', 'UPDATE', 'estado_inscripcion_id', '1', '3', NULL, NULL, '2025-12-02 18:23:10'),
(84, 'inscripcion', 55, 'admin', '2025-12-02 13:23:10', 'UPDATE', 'estado_inscripcion_id', 'INSCRITO', 'OBSERVADO', NULL, NULL, '2025-12-02 18:23:10'),
(85, 'inscripcion', 55, 'root@localhost', '2025-12-02 14:33:30', 'UPDATE', 'estado_inscripcion_id', '3', '1', NULL, NULL, '2025-12-02 19:33:30'),
(86, 'inscripcion', 55, 'root@localhost', '2025-12-02 14:37:02', 'UPDATE', 'estado_inscripcion_id', '1', '3', NULL, NULL, '2025-12-02 19:37:02'),
(87, 'inscripcion', 55, 'admin', '2025-12-02 14:37:02', 'UPDATE', 'estado_inscripcion_id', 'INSCRITO', 'OBSERVADO', NULL, NULL, '2025-12-02 19:37:02'),
(88, 'inscripcion', 54, 'root@localhost', '2025-12-02 14:37:17', 'UPDATE', 'estado_inscripcion_id', '1', '3', NULL, NULL, '2025-12-02 19:37:17'),
(89, 'inscripcion', 54, 'admin', '2025-12-02 14:37:17', 'UPDATE', 'estado_inscripcion_id', 'INSCRITO', 'OBSERVADO', NULL, NULL, '2025-12-02 19:37:17'),
(90, 'inscripcion', 55, 'root@localhost', '2025-12-02 14:37:32', 'UPDATE', 'estado_inscripcion_id', '3', '1', NULL, NULL, '2025-12-02 19:37:32'),
(91, 'inscripcion', 55, 'root@localhost', '2025-12-02 14:48:10', 'UPDATE', 'estado_inscripcion_id', '1', '3', NULL, NULL, '2025-12-02 19:48:10'),
(92, 'inscripcion', 55, 'admin', '2025-12-02 14:48:10', 'UPDATE', 'estado_inscripcion_id', 'INSCRITO', 'OBSERVADO', NULL, NULL, '2025-12-02 19:48:10'),
(93, 'inscripcion', 55, 'root@localhost', '2025-12-02 15:22:43', 'UPDATE', 'estado_inscripcion_id', '3', '1', NULL, NULL, '2025-12-02 20:22:43'),
(94, 'inscripcion', 55, 'admin', '2025-12-02 15:22:43', 'UPDATE', 'estado_inscripcion_id', 'OBSERVADO', 'INSCRITO', NULL, NULL, '2025-12-02 20:22:43'),
(95, 'inscripcion', 55, 'root@localhost', '2025-12-02 15:24:05', 'UPDATE', 'estado_inscripcion_id', '1', '3', NULL, NULL, '2025-12-02 20:24:05'),
(96, 'inscripcion', 54, 'root@localhost', '2025-12-02 15:24:36', 'UPDATE', 'estado_inscripcion_id', '3', '1', NULL, NULL, '2025-12-02 20:24:36'),
(97, 'inscripcion', 54, 'root@localhost', '2025-12-02 15:25:12', 'UPDATE', 'estado_inscripcion_id', '1', '3', NULL, NULL, '2025-12-02 20:25:12'),
(98, 'inscripcion', 54, 'root@localhost', '2025-12-02 15:25:37', 'UPDATE', 'estado_inscripcion_id', '3', '1', NULL, NULL, '2025-12-02 20:25:37'),
(99, 'inscripcion', 55, 'root@localhost', '2025-12-02 16:10:40', 'UPDATE', 'estado_inscripcion_id', '3', '1', NULL, NULL, '2025-12-02 21:10:40'),
(100, 'inscripcion', 55, 'root@localhost', '2025-12-02 16:11:57', 'UPDATE', 'estado_inscripcion_id', '1', '2', NULL, NULL, '2025-12-02 21:11:57'),
(101, 'inscripcion', 55, 'admin', '2025-12-02 16:11:57', 'UPDATE', 'estado_inscripcion_id', 'INSCRITO', 'MATRICULADO', NULL, NULL, '2025-12-02 21:11:57'),
(102, 'inscripcion', 54, 'root@localhost', '2025-12-02 16:12:50', 'UPDATE', 'estado_inscripcion_id', '1', '3', NULL, NULL, '2025-12-02 21:12:50'),
(103, 'inscripcion', 54, 'admin', '2025-12-02 16:12:50', 'UPDATE', 'estado_inscripcion_id', 'INSCRITO', 'OBSERVADO', NULL, NULL, '2025-12-02 21:12:50'),
(104, 'inscripcion', 54, 'root@localhost', '2025-12-02 16:13:04', 'UPDATE', 'estado_inscripcion_id', '3', '1', NULL, NULL, '2025-12-02 21:13:04'),
(105, 'inscripcion', 54, 'admin', '2025-12-02 16:13:04', 'UPDATE', 'estado_inscripcion_id', 'OBSERVADO', 'INSCRITO', NULL, NULL, '2025-12-02 21:13:04'),
(106, 'inscripcion', 54, 'root@localhost', '2025-12-02 16:13:17', 'UPDATE', 'estado_inscripcion_id', '1', '2', NULL, NULL, '2025-12-02 21:13:17'),
(107, 'inscripcion', 54, 'admin', '2025-12-02 16:13:17', 'UPDATE', 'estado_inscripcion_id', 'INSCRITO', 'MATRICULADO', NULL, NULL, '2025-12-02 21:13:17'),
(108, 'inscripcion', 53, 'root@localhost', '2025-12-02 17:52:15', 'UPDATE', 'estado_inscripcion_id', '1', '2', NULL, NULL, '2025-12-02 22:52:15'),
(109, 'inscripcion', 53, 'admin', '2025-12-02 17:52:15', 'UPDATE', 'estado_inscripcion_id', 'INSCRITO', 'MATRICULADO', NULL, NULL, '2025-12-02 22:52:15'),
(110, 'inscripcion', 54, 'root@localhost', '2025-12-02 18:23:33', 'UPDATE', 'estado_inscripcion_id', '2', '1', NULL, NULL, '2025-12-02 23:23:33'),
(111, 'inscripcion', 54, 'root@localhost', '2025-12-02 18:24:53', 'UPDATE', 'estado_inscripcion_id', '1', '2', NULL, NULL, '2025-12-02 23:24:53'),
(112, 'inscripcion', 54, 'admin', '2025-12-02 18:24:53', 'UPDATE', 'estado_inscripcion_id', 'INSCRITO', 'MATRICULADO', NULL, NULL, '2025-12-02 23:24:53'),
(113, 'inscripcion', 30, 'root@localhost', '2025-12-03 05:42:51', 'UPDATE', 'estado_inscripcion_id', '2', '1', NULL, NULL, '2025-12-03 10:42:51'),
(114, 'postulante', 42, 'admin', '2025-12-04 15:38:34', 'UPDATE', 'proceso_admision_id', '5', '4', NULL, NULL, '2025-12-04 20:38:34'),
(121, 'postulante', 65, 'root@localhost', '2025-12-10 07:43:16', 'INSERT', 'all_fields', NULL, 'Nuevo postulante: 60198241', NULL, NULL, '2025-12-10 12:43:16'),
(122, 'inscripcion', 62, 'root@localhost', '2025-12-10 07:43:16', 'INSERT', 'all_fields', NULL, 'Nuevo registro: INS-2025-00013', NULL, NULL, '2025-12-10 12:43:16'),
(123, 'inscripcion', 62, 'root@localhost', '2025-12-10 07:55:16', 'UPDATE', 'estado_inscripcion_id', '1', '2', NULL, NULL, '2025-12-10 12:55:16'),
(124, 'inscripcion', 62, 'admin', '2025-12-10 07:55:16', 'UPDATE', 'estado_inscripcion_id', 'INSCRITO', 'MATRICULADO', NULL, NULL, '2025-12-10 12:55:16');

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
(5, 'Partida de Nacimiento', 'Documento: Partida de Nacimiento', 1, 1, 5, '2025-10-25 11:13:27', '2025-11-28 07:56:56'),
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
(51, 1, 'uploads/documentos/a88e58ba68b9526a0d2400232d259445.jpg', 'Aprobado', '', '2025-11-06 13:02:29', '2025-11-26 16:33:25', NULL, '2025-11-06 13:02:29', '2025-11-26 16:33:25', 1, 1),
(51, 2, 'uploads/documentos/99bc96b4dadb5d42dc052838b26eaa37.jpg', 'Aprobado', '', '2025-11-06 13:02:29', '2025-11-26 04:17:41', NULL, '2025-11-06 13:02:29', '2025-11-26 04:17:41', 1, 1),
(51, 3, 'uploads/documentos/9bca3ede109c7547d5612569daaa5738.pdf', 'Aprobado', '', '2025-11-06 13:02:29', '2025-11-21 20:58:15', NULL, '2025-11-06 13:02:29', '2025-11-21 20:58:15', 1, 1),
(51, 4, 'uploads/documentos/4d8d1428151b70b405c8716a3f734da9.pdf', 'Aprobado', '', '2025-11-06 13:02:29', '2025-11-28 05:05:45', NULL, '2025-11-06 13:02:29', '2025-11-28 05:05:45', 1, 1),
(51, 5, 'uploads/documentos/8e2d187ed7d52efdac29fe2b1c169089.pdf', 'Aprobado', '', '2025-11-06 13:02:29', '2025-11-28 05:06:05', NULL, '2025-11-06 13:02:29', '2025-11-28 05:06:05', 1, 1),
(52, 1, 'uploads/documentos/0210effab5d89f8051b331b0025bb2e7.jpg', 'Aprobado', '', '2025-11-06 13:15:59', '2025-11-20 05:24:54', NULL, '2025-11-06 13:15:59', '2025-11-20 05:24:54', 1, 1),
(52, 2, 'uploads/documentos/2d5abe7b08ec972cb8f999e7bb6f157d.jpg', 'Aprobado', 'aea', '2025-11-06 13:15:59', '2025-11-20 06:16:25', NULL, '2025-11-06 13:15:59', '2025-11-20 06:16:25', 1, 1),
(52, 3, 'uploads/documentos/747be5fadaf4683149f9a469ede446ad.pdf', 'Aprobado', '', '2025-11-06 13:15:59', '2025-11-20 05:25:06', NULL, '2025-11-06 13:15:59', '2025-11-20 05:25:06', 1, 1),
(52, 4, 'uploads/documentos/a293e32ada972926c2c9aedafa20c6ef.pdf', 'Aprobado', '', '2025-11-06 13:15:59', '2025-11-20 05:25:01', NULL, '2025-11-06 13:15:59', '2025-11-20 05:25:01', 1, 1),
(52, 5, 'uploads/documentos/6f8a68db236c0e062333af65d0698f75.png', 'Aprobado', '', '2025-11-06 13:15:59', '2025-11-20 05:38:08', NULL, '2025-11-06 13:15:59', '2025-11-20 05:38:08', 1, 1),
(53, 1, 'uploads/documentos/b514df23b3e82a5102741341e8af9436.jpg', 'Aprobado', '', '2025-11-30 04:55:04', '2025-12-02 19:48:58', NULL, '2025-11-30 04:55:04', '2025-12-02 19:48:58', 1, 1),
(53, 2, 'uploads/documentos/aa2109301ccba0a0143f5d23dface922.pdf', 'Aprobado', '', '2025-11-30 04:55:04', '2025-12-02 19:49:20', NULL, '2025-11-30 04:55:04', '2025-12-02 19:49:20', 1, 1),
(53, 3, 'uploads/documentos/86f6e00ecaed881a233040b004cb8853.pdf', 'Aprobado', '', '2025-11-30 04:55:04', '2025-12-02 19:49:14', NULL, '2025-11-30 04:55:04', '2025-12-02 19:49:14', 1, 1),
(53, 4, 'uploads/documentos/d9a8c47839b902a209731b75572d767c.pdf', 'Aprobado', '', '2025-11-30 04:55:04', '2025-12-02 19:49:17', NULL, '2025-11-30 04:55:04', '2025-12-02 19:49:17', 1, 1),
(53, 5, 'uploads/documentos/b483586b12c263fa3061c5b0e74a8aae.pdf', 'Aprobado', '', '2025-11-30 04:55:04', '2025-12-02 19:49:05', NULL, '2025-11-30 04:55:04', '2025-12-02 19:49:05', 1, 1),
(54, 1, 'uploads/documentos/a8c2b95d76b06c420bfe3fbc169b6789.jpg', 'Aprobado', '', '2025-12-01 06:18:44', '2025-12-02 20:24:38', NULL, '2025-12-01 06:18:44', '2025-12-02 20:24:38', 1, 1),
(54, 2, 'uploads/documentos/136a56fcea507d3ba316fdc2cd5fb546.jpg', 'Aprobado', '', '2025-12-01 06:18:44', '2025-12-02 20:25:50', NULL, '2025-12-01 06:18:44', '2025-12-02 20:25:50', 1, 1),
(54, 3, 'uploads/documentos/202425c242621af9a81f724f3ce6a35a.jpg', 'Aprobado', '', '2025-12-01 06:18:44', '2025-12-02 20:25:02', NULL, '2025-12-01 06:18:44', '2025-12-02 20:25:02', 1, 1),
(54, 4, 'uploads/documentos/8b55be6b4f65825dec94935b9722ebe7.jpg', 'Aprobado', '', '2025-12-01 06:18:44', '2025-12-02 20:25:37', NULL, '2025-12-01 06:18:44', '2025-12-02 20:25:37', 1, 1),
(54, 5, 'uploads/documentos/dfa4ff3af6e077e758787105f9a257e5.jpg', 'Aprobado', '', '2025-12-01 06:18:44', '2025-12-02 20:24:40', NULL, '2025-12-01 06:18:44', '2025-12-02 20:24:40', 1, 1),
(55, 1, 'uploads/documentos/6d705f4513718d11f83c0cded6e9213e.jpg', 'Aprobado', '', '2025-12-01 16:17:09', '2025-12-02 19:37:32', NULL, '2025-12-01 16:17:09', '2025-12-02 19:37:32', 1, 1),
(55, 2, 'uploads/documentos/ac9d5fec51ad3a55d439dc548f4191f5.jpg', 'Aprobado', '', '2025-12-01 16:17:09', '2025-12-02 19:33:37', NULL, '2025-12-01 16:17:09', '2025-12-02 19:33:37', 1, 1),
(55, 3, 'uploads/documentos/e0386a596f41cc105a8a02497752fc30.jpg', 'Aprobado', '', '2025-12-01 16:17:09', '2025-12-02 21:10:40', NULL, '2025-12-01 16:17:09', '2025-12-02 21:10:40', 1, 1),
(55, 4, 'uploads/documentos/ab3f4ff58aeaa98426f86a4edd80b36d.jpg', 'Aprobado', '', '2025-12-01 16:17:09', '2025-12-02 19:33:34', NULL, '2025-12-01 16:17:09', '2025-12-02 19:33:34', 1, 1),
(55, 5, 'uploads/documentos/c5bfc3df44918b79413ad2ca012fd14b.jpg', 'Aprobado', '', '2025-12-01 16:17:09', '2025-12-02 19:33:33', NULL, '2025-12-01 16:17:09', '2025-12-02 19:33:33', 1, 1),
(55, 6, 'uploads/documentos/192fe5ce4a0ea9c4b6fe67e47611a049.jpg', 'Observado', 'aea', '2025-12-01 16:17:09', '2025-12-02 20:22:34', NULL, '2025-12-01 16:17:09', '2025-12-02 20:22:34', 1, 1),
(57, 1, 'uploads/documentos/75a57f24137b7551cea14e85432e028c.jpg', 'Aprobado', '', '2025-12-01 16:38:05', '2025-12-02 06:54:56', NULL, '2025-12-01 16:38:05', '2025-12-02 06:54:56', 1, 1),
(57, 2, 'uploads/documentos/21bc8a38fa200071df7b26eb157dfcc9.jpg', 'Aprobado', '', '2025-12-01 16:38:05', '2025-12-02 17:23:51', NULL, '2025-12-01 16:38:05', '2025-12-02 17:23:51', 1, 1),
(57, 3, 'uploads/documentos/a57de39769b7cd702a113fa45292a50e.png', 'Aprobado', '', '2025-12-01 16:38:05', '2025-12-02 17:24:00', NULL, '2025-12-01 16:38:05', '2025-12-02 17:24:00', 1, 1),
(57, 4, 'uploads/documentos/7464dea2a0894afc980e2c5aa8ef98da.pdf', 'Aprobado', '', '2025-12-01 16:38:05', '2025-12-02 17:23:58', NULL, '2025-12-01 16:38:05', '2025-12-02 17:23:58', 1, 1),
(57, 5, 'uploads/documentos/d293171bf99e20c21f966bb6a3da2c97.pdf', 'Aprobado', '', '2025-12-01 16:38:05', '2025-12-02 17:23:56', NULL, '2025-12-01 16:38:05', '2025-12-02 17:23:56', 1, 1),
(58, 1, 'uploads/documentos/a01777158e1bc64d2d3faf311c6a1ac0.pdf', 'Aprobado', '', '2025-12-01 22:41:08', '2025-12-01 23:18:54', NULL, '2025-12-01 22:41:08', '2025-12-01 23:18:54', 1, 1),
(58, 2, 'uploads/documentos/8f83e3db01378579e575caf103a27feb.png', 'Aprobado', '', '2025-12-01 22:41:08', '2025-12-01 23:19:15', NULL, '2025-12-01 22:41:08', '2025-12-01 23:19:15', 1, 1),
(58, 3, 'uploads/documentos/d92b41bf62f369ab9fd1014b5b3cb522.png', 'Aprobado', '', '2025-12-01 22:41:08', '2025-12-01 23:19:13', NULL, '2025-12-01 22:41:08', '2025-12-01 23:19:13', 1, 1),
(58, 4, 'uploads/documentos/9775ad637c7b38d33464cb29d3a8cbd1.pdf', 'Aprobado', '', '2025-12-01 22:41:08', '2025-12-01 23:19:11', NULL, '2025-12-01 22:41:08', '2025-12-01 23:19:11', 1, 1),
(58, 5, 'uploads/documentos/6643e5c35bc3c08d6586983b05ced757.pdf', 'Aprobado', '', '2025-12-01 22:41:08', '2025-12-01 23:19:09', NULL, '2025-12-01 22:41:08', '2025-12-01 23:19:09', 1, 1),
(62, 1, 'uploads/documentos/decd13d72ee730c6109b49ad74c00519.jpg', 'Aprobado', '', '2025-12-10 12:43:16', '2025-12-10 12:51:34', NULL, '2025-12-10 12:43:16', '2025-12-10 12:51:34', 1, 1),
(62, 2, 'uploads/documentos/2e231e5fd1012a1158daac8909ce4c62.jpg', 'Aprobado', '', '2025-12-10 12:43:16', '2025-12-10 12:53:07', NULL, '2025-12-10 12:43:16', '2025-12-10 12:53:07', 1, 1),
(62, 3, 'uploads/documentos/1b787edc6487c0e7ad387398b01161ae.pdf', 'Aprobado', '', '2025-12-10 12:43:16', '2025-12-10 12:53:02', NULL, '2025-12-10 12:43:16', '2025-12-10 12:53:02', 1, 1),
(62, 4, 'uploads/documentos/e4db6e8cdc31127b97be81567e7da5ef.png', 'Aprobado', '', '2025-12-10 12:43:16', '2025-12-10 12:52:51', NULL, '2025-12-10 12:43:16', '2025-12-10 12:52:51', 1, 1),
(62, 5, 'uploads/documentos/52214360ae397326dad24d653f9ec211.png', 'Aprobado', '', '2025-12-10 12:43:16', '2025-12-10 12:51:40', NULL, '2025-12-10 12:43:16', '2025-12-10 12:51:40', 1, 1);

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
(1, 'INSCRITO', 'Inscripción aprobada', 1, 2, '#28a745', '2025-10-25 11:13:27', '2025-11-27 21:57:05'),
(2, 'MATRICULADO', 'Postulante matriculado', 1, 4, '#007bff', '2025-10-25 11:13:27', '2025-11-28 07:56:43'),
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
(4, 'Otro', 'No binario\r\n', 1, '2025-10-30 00:39:02', '2025-11-28 07:57:07');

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

--
-- Volcado de datos para la tabla `historial_accesos`
--

INSERT INTO `historial_accesos` (`id`, `usuario_id`, `username`, `evento`, `ip_address`, `user_agent`, `fecha_hora`) VALUES
(1, 2, 'admin', 'LOGIN', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-03 14:14:59'),
(2, 2, 'admin', 'LOGIN', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 00:06:09'),
(3, 4, 'secretaria1', 'LOGIN', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 00:11:30'),
(4, 2, 'admin', 'LOGOUT', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 00:37:23'),
(5, 2, 'admin', 'LOGIN', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 00:37:29'),
(6, 2, 'admin', 'LOGOUT', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 02:25:41'),
(7, 2, 'admin', 'LOGIN', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 03:16:07'),
(8, 2, 'admin', 'LOGOUT', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 03:16:12'),
(9, 4, 'secretaria1', 'LOGIN', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 03:16:36'),
(10, 4, 'secretaria1', 'LOGOUT', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 03:16:39'),
(11, 2, 'admin', 'LOGIN', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 03:31:53'),
(12, 2, 'admin', 'LOGOUT', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 03:32:49'),
(13, 4, 'secretaria1', 'LOGIN', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 03:33:04'),
(14, 4, 'secretaria1', 'LOGOUT', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 03:36:45'),
(15, 2, 'admin', 'LOGIN', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 12:10:52'),
(16, 2, 'admin', 'LOGOUT', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 12:11:04'),
(17, 2, 'admin', 'LOGIN', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 12:11:47'),
(18, 2, 'admin', 'LOGOUT', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 12:11:58'),
(19, 2, 'admin', 'LOGIN', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-04 14:51:36'),
(20, 2, 'admin', 'LOGIN', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-10 07:46:13'),
(21, 2, 'admin', 'LOGIN', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-11 21:42:34'),
(22, 2, 'admin', 'LOGOUT', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-12 00:17:43'),
(23, 5, 'revisor', 'LOGIN', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-12 00:17:47'),
(24, 5, 'revisor', 'LOGOUT', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-12 00:18:17'),
(25, 2, 'admin', 'LOGIN', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-12 00:18:36'),
(26, 2, 'admin', 'LOGOUT', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-12 00:18:51'),
(27, 2, 'admin', 'LOGIN', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-12 00:19:05'),
(28, 2, 'admin', 'LOGOUT', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-12 00:19:44'),
(29, 6, 'Consultor', 'LOGIN', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-12 00:19:48'),
(30, 2, 'admin', 'LOGIN', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-12 00:20:15'),
(31, 2, 'admin', 'LOGIN', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-12 02:32:39'),
(32, 2, 'admin', 'LOGOUT', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-12 03:46:06'),
(33, 2, 'admin', 'LOGIN', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-12 10:53:35'),
(34, 2, 'admin', 'LOGIN', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-13 01:34:35');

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
(30, 42, 4, 1, NULL, 'INS-2025-000', 'Sí', 'ceguera 3', 'Redes Sociales', '', 1, '2025-10-26 04:56:19', '2025-12-04 20:38:34', 1, '2025-10-26 04:56:19', '2025-12-04 20:38:34', NULL),
(47, 50, 5, 1, NULL, 'INS-2025-00002', 'Ninguna', '', 'Internet', '', 2, '2025-10-29 23:29:03', '2025-10-29 23:45:43', 1, '2025-10-29 23:29:03', '2025-10-29 23:45:43', NULL),
(48, 51, 3, 2, 2, 'INS-2025-00003', 'Sí', 'ceguera 5', 'Internet', '', 2, '2025-10-31 12:46:56', '2025-11-04 20:43:44', 1, '2025-10-31 12:46:56', '2025-11-04 20:43:44', NULL),
(49, 52, 4, 2, 4, 'INS-2025-00004', 'Ninguna', '', 'Internet', '', 2, '2025-10-31 16:36:38', '2025-11-04 20:42:39', 1, '2025-10-31 16:36:38', '2025-11-04 20:42:39', NULL),
(50, 53, 5, 1, NULL, 'INS-2025-00005', 'Ninguna', '', 'Internet', '', 2, '2025-10-31 17:26:01', '2025-10-31 18:08:47', 1, '2025-10-31 17:26:01', '2025-10-31 18:08:47', NULL),
(51, 54, 4, 1, NULL, 'INS-2025-00006', 'Ninguna', '', 'Internet', '', 2, '2025-11-06 13:02:29', '2025-11-28 06:08:19', 1, '2025-11-06 13:02:29', '2025-11-28 06:08:19', NULL),
(52, 55, 4, 1, NULL, 'INS-2025-00007', 'Ninguna', '', 'Internet', '', 2, '2025-11-06 13:15:59', '2025-11-20 06:16:33', 1, '2025-11-06 13:15:59', '2025-11-20 06:16:33', NULL),
(53, 56, 4, 1, NULL, 'INS-2025-00008', 'Ninguna', '', 'Internet', '', 2, '2025-11-30 04:55:04', '2025-12-02 22:52:15', 1, '2025-11-30 04:55:04', '2025-12-02 22:52:15', NULL),
(54, 57, 4, 1, NULL, 'INS-2025-00009', 'Ninguna', '', 'Internet', '', 2, '2025-12-01 06:18:44', '2025-12-02 23:24:53', 1, '2025-12-01 06:18:44', '2025-12-02 23:24:53', NULL),
(55, 58, 4, 2, 4, 'INS-2025-00010', 'Ninguna', '', 'Internet', '', 2, '2025-12-01 16:17:09', '2025-12-02 21:11:57', 1, '2025-12-01 16:17:09', '2025-12-02 21:11:57', NULL),
(57, 60, 4, 1, NULL, 'INS-2025-00011', 'Ninguna', '', 'Internet', '', 2, '2025-12-01 16:38:05', '2025-12-02 17:25:30', 1, '2025-12-01 16:38:05', '2025-12-02 17:25:30', NULL),
(58, 61, 4, 1, NULL, 'INS-2025-00012', 'Ninguna', '', 'Internet', '', 2, '2025-12-01 22:41:08', '2025-12-01 23:19:52', 1, '2025-12-01 22:41:08', '2025-12-01 23:19:52', NULL),
(62, 65, 4, 1, NULL, 'INS-2025-00013', 'Ninguna', '', 'Internet', '', 2, '2025-12-10 12:43:16', '2025-12-10 12:55:16', 1, '2025-12-10 12:43:16', '2025-12-10 12:55:16', NULL);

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
(52, 1, 1, '2025-11-06 13:15:59'),
(53, 8, 2, '2025-11-30 04:55:04'),
(53, 10, 1, '2025-11-30 04:55:04'),
(54, 8, 1, '2025-12-01 06:18:44'),
(55, 8, 2, '2025-12-01 16:17:09'),
(55, 10, 1, '2025-12-01 16:17:09'),
(57, 9, 1, '2025-12-01 16:38:05'),
(58, 9, 1, '2025-12-01 22:41:08'),
(62, 9, 1, '2025-12-10 12:43:16');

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

--
-- Volcado de datos para la tabla `modalidad`
--

INSERT INTO `modalidad` (`id`, `nombre`, `descripcion`, `activo`, `created_at`, `updated_at`) VALUES
(1, 'Ordinario', 'Modalidad: Ordinario', 1, '2025-10-25 11:13:27', '2025-11-28 07:55:11'),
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
(54, '73737344', 'Perdomo', 'Cisneros', 'Ruso', '2000-04-06', 1, '987123123', 'russel2000@gmail.com', 'Jr. Cardenas Garcia 230', 220901, 220901, '2020', '73737344_1762434149.jpg', 1, '2025-11-06 13:02:29', '2025-11-28 05:49:47', NULL),
(55, '83232323', 'Ramirez', 'Alfaro', 'Brenda', '2001-04-10', 1, '983828382', 'brenda123@gmail.com', 'Wembley Park Boulevard 323', 220901, 220901, '2018', '83232323_1762434959.jpg', 1, '2025-11-06 13:15:59', '2025-11-06 13:15:59', NULL),
(56, '15111151', 'Farris', 'Lopez', 'Lynn', '2000-09-04', 2, '993447057', 'perdomopaul10@gmail.com', 'Turkey Pen Lane 324', 20304, 220901, '2019', '15111151_1764478504.jpg', 1, '2025-11-30 04:55:04', '2025-11-30 04:55:04', NULL),
(57, '11321312', 'Piña', 'Nájera', 'Thiago', '1981-11-11', 1, '999211111', 'unionpay@gmail.com', 'Plaza Bolivar S/N', 20305, 10201, '2019', '11321312_1764569924.jpg', 1, '2025-12-01 06:18:44', '2025-12-01 06:18:44', NULL),
(58, '72727272', 'Rodriguez', 'Grandez', 'Sarai', '1997-03-12', 2, '956765765', 'sarai2010@gmail.com', 'Jose Olaya 420', 20401, 30304, '2020', '72727272_1764605829.jpg', 1, '2025-12-01 16:17:09', '2025-12-01 16:17:09', NULL),
(60, '28138123', 'Salinas', 'Rojas', 'Rodrigo', '1980-12-12', 1, '942322222', 'rodrigosali@gmail.com', 'Ricardo Palma 340', 20304, 30304, '2019', '28138123_1764607085.jpg', 1, '2025-12-01 16:38:05', '2025-12-01 16:38:05', NULL),
(61, '42343243', 'Ronsoco', 'Capibara', 'Paula', '2000-07-08', 1, '919343333', 'chazutina32@gmail.com', 'Chazuta 320', 30404, 120701, '2020', '42343243_1764628868.jpg', 1, '2025-12-01 22:41:08', '2025-12-01 22:41:08', NULL),
(65, '60198241', 'Garcia', 'Garcia', 'Angel Jose', '2007-01-09', 1, '992221111', 'angelgarcia@gmail.com', 'Jr, Los Bosques 240', 220901, 220913, '2024', '60198241_1765370596.jpg', 1, '2025-12-10 12:43:16', '2025-12-10 12:43:16', NULL);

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
(1, '2023-I', 'Proceso de admisión: 2023-I', NULL, NULL, 0, 1, '2025-10-25 11:13:27', '2025-11-28 03:50:30'),
(2, '2024-I', 'Proceso de admisión: 2024-I', NULL, NULL, 0, 1, '2025-10-25 11:13:27', '2025-11-28 03:50:26'),
(3, '2025-I', 'Proceso de admisión: 2025-I', NULL, NULL, 0, 1, '2025-10-25 11:13:27', '2025-11-28 03:50:21'),
(4, '2026-I', 'Proceso de admisión: 2026-I', NULL, NULL, 1, 1, '2025-10-25 11:13:27', '2025-10-25 11:13:27'),
(5, '2027-I', 'Proceso de admisión: 2027-I', NULL, NULL, 0, 1, '2025-10-25 11:13:27', '2025-11-28 03:50:13');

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
(10, 'Producción Agropecuaria', 'PROG-010', NULL, 'Facultad por definir', 1, '2025-10-25 11:13:27', '2025-11-28 07:58:33');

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
('2025', 13);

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
(2, 'admin', 'admin@universidad.edu.pe', '$2y$10$W17/GwBiqaRXevEZ5/VS8egr6Q9GfzhS7AbSY9VPnGBA5TI8SAoqW', 'Administrador', 'del Sistema', 'admin', 1, 1, NULL, 0, NULL, '2025-10-25 13:33:00', '2025-12-03 11:16:06'),
(3, 'secretaria', 'secretaria@universidad.edu.pe', '$2y$10$hsTezOzU6FXLvVIC1vQXKuDylKqy9xRXKJ8CxN4utwK7C8eQKiDKK', 'Secretaria', 'General', 'secretario', 1, 1, NULL, 0, NULL, '2025-10-25 13:33:00', '2025-12-03 04:00:45'),
(4, 'secretaria1', 'secretaria1@gmail.com', '$2y$10$u.mFTk8K1vOyEo8Y0KiQruA/1kZ6txmmQuwTg5sQqbto4E7CLeXMe', 'Laser', 'Kretaria', 'secretario', 1, 1, NULL, 0, NULL, '2025-12-03 04:03:50', '2025-12-04 05:12:08'),
(5, 'revisor', 'revisor@gmail.com', '$2y$10$3mGvd.tWuNeDEWK1lDRAKuiA.S2BTMqtPbnY9LQOJJZDsvZ01bBSO', 'Elre', 'Visor', 'revisor', 1, 1, NULL, 0, NULL, '2025-12-12 05:17:06', '2025-12-12 05:17:06'),
(6, 'Consultor', 'consultor@gmail.com', '$2y$10$kynHi3y9NaPVbh5HDzbOTee7W1.O762eJWUdL1TGfoQBaeL.vV6t2', 'Elcon', 'Sultor', 'consultor', 1, 1, NULL, 0, NULL, '2025-12-12 05:17:40', '2025-12-12 05:19:28');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `vacantes`
--

CREATE TABLE `vacantes` (
  `id` int(11) NOT NULL,
  `programa_id` int(11) NOT NULL,
  `vacantes_ordinarios` int(11) NOT NULL DEFAULT 20,
  `vacantes_exonerados` int(11) NOT NULL DEFAULT 10,
  `icono` varchar(50) DEFAULT 'bi-mortarboard',
  `proceso_admision_id` int(11) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `vacantes`
--

INSERT INTO `vacantes` (`id`, `programa_id`, `vacantes_ordinarios`, `vacantes_exonerados`, `icono`, `proceso_admision_id`, `activo`, `created_at`, `updated_at`) VALUES
(1, 1, 17, 13, 'bi-tree', NULL, 1, '2025-12-12 03:04:09', '2025-12-12 03:44:28'),
(2, 2, 17, 13, 'bi-pc-display', NULL, 1, '2025-12-12 03:04:09', '2025-12-12 03:44:28'),
(3, 3, 17, 13, 'bi-building', NULL, 1, '2025-12-12 03:04:09', '2025-12-12 03:44:28'),
(4, 4, 17, 13, 'bi-cash-coin', NULL, 1, '2025-12-12 03:04:09', '2025-12-12 03:44:28'),
(5, 5, 17, 13, 'bi-lightning-charge', NULL, 1, '2025-12-12 03:04:09', '2025-12-12 03:44:28'),
(6, 6, 17, 13, 'bi-cpu', NULL, 1, '2025-12-12 03:04:09', '2025-12-12 03:44:28'),
(7, 7, 17, 13, 'bi-wrench', NULL, 1, '2025-12-12 03:04:09', '2025-12-12 03:44:28'),
(8, 8, 17, 13, 'bi-car-front', NULL, 1, '2025-12-12 03:04:09', '2025-12-12 03:44:28'),
(9, 9, 17, 13, 'bi-tools', NULL, 1, '2025-12-12 03:04:09', '2025-12-12 03:44:28'),
(10, 10, 17, 13, 'bi-flower2', NULL, 1, '2025-12-12 03:04:09', '2025-12-12 03:44:28');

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
-- Indices de la tabla `vacantes`
--
ALTER TABLE `vacantes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_vacante_programa` (`programa_id`,`proceso_admision_id`),
  ADD KEY `proceso_admision_id` (`proceso_admision_id`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `apoderado`
--
ALTER TABLE `apoderado`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT de la tabla `auditoria_general`
--
ALTER TABLE `auditoria_general`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=125;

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
-- AUTO_INCREMENT de la tabla `historial_accesos`
--
ALTER TABLE `historial_accesos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT de la tabla `inscripcion`
--
ALTER TABLE `inscripcion`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=63;

--
-- AUTO_INCREMENT de la tabla `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `modalidad`
--
ALTER TABLE `modalidad`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `postulante`
--
ALTER TABLE `postulante`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=66;

--
-- AUTO_INCREMENT de la tabla `proceso_admision`
--
ALTER TABLE `proceso_admision`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `programa`
--
ALTER TABLE `programa`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT de la tabla `system_logs`
--
ALTER TABLE `system_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `tipo_exoneracion`
--
ALTER TABLE `tipo_exoneracion`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de la tabla `ubigeo`
--
ALTER TABLE `ubigeo`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id_usuario` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `vacantes`
--
ALTER TABLE `vacantes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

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

--
-- Filtros para la tabla `vacantes`
--
ALTER TABLE `vacantes`
  ADD CONSTRAINT `vacantes_ibfk_1` FOREIGN KEY (`programa_id`) REFERENCES `programa` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `vacantes_ibfk_2` FOREIGN KEY (`proceso_admision_id`) REFERENCES `proceso_admision` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
