-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 02-03-2026 a las 06:25:05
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
-- Base de datos: `luz_y_vida_db`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `chatbot_preguntas`
--

CREATE TABLE `chatbot_preguntas` (
  `id_pregunta` int(11) NOT NULL,
  `pregunta_clave` varchar(255) NOT NULL,
  `respuesta` text NOT NULL,
  `categoria` varchar(50) DEFAULT 'General'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `chatbot_preguntas`
--

INSERT INTO `chatbot_preguntas` (`id_pregunta`, `pregunta_clave`, `respuesta`, `categoria`) VALUES
(1, 'horarios', 'Atendemos de Lunes a Viernes de 08:00 AM a 17:00 PM. Los sábados de 09:00 AM a 12:00 PM.', 'General'),
(2, 'agendar', 'Para agendar una cita, ve a la sección \"Agendar Cita\", elige tu médico, selecciona la fecha disponible y confirma tus datos.', 'Citas'),
(3, 'requisitos', 'Para tu primera consulta, necesitas traer tu cédula de identidad y llegar 10 minutos antes.', 'Pacientes'),
(4, 'costo', 'El valor de la consulta general es de $30. Especialidades pueden variar.', 'Pagos'),
(5, 'especialidades', 'Contamos con Medicina General, Pediatría, Ginecología y Odontología.', 'General'),
(6, 'ubicación', 'Estamos ubicados en el Centro Médico Luz y Vida, Calle Principal y Av. Central.', 'General'),
(7, 'quiero una cita', 'Primero tienes que registrarte ', 'Aprendizaje'),
(8, 'deseas', 'Explícame Bien', 'Aprendizaje');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `chatbot_valoraciones`
--

CREATE TABLE `chatbot_valoraciones` (
  `id_valoracion` int(11) NOT NULL,
  `id_paciente` int(11) DEFAULT NULL,
  `puntuacion` int(11) DEFAULT NULL CHECK (`puntuacion` between 1 and 5),
  `comentario` text DEFAULT NULL,
  `fecha_registro` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `citas`
--

CREATE TABLE `citas` (
  `id_cita` int(11) NOT NULL,
  `id_paciente` int(11) NOT NULL,
  `id_medico` int(11) NOT NULL,
  `id_disponibilidad` int(11) DEFAULT NULL,
  `fecha_cita` date NOT NULL,
  `hora_cita` time NOT NULL,
  `motivo` text DEFAULT NULL,
  `id_estado` int(11) NOT NULL,
  `fecha_solicitud` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Volcado de datos para la tabla `citas`
--

INSERT INTO `citas` (`id_cita`, `id_paciente`, `id_medico`, `id_disponibilidad`, `fecha_cita`, `hora_cita`, `motivo`, `id_estado`, `fecha_solicitud`) VALUES
(42, 1, 3, 14, '2026-03-02', '12:00:00', 'Dolor Barzo', 2, '2026-03-01 03:57:47');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `disponibilidad`
--

CREATE TABLE `disponibilidad` (
  `id_disponibilidad` int(11) NOT NULL,
  `id_medico` int(11) NOT NULL,
  `fecha_dia` date NOT NULL,
  `hora_inicio` time NOT NULL,
  `hora_fin` time NOT NULL,
  `confirmada_por_medico` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Volcado de datos para la tabla `disponibilidad`
--

INSERT INTO `disponibilidad` (`id_disponibilidad`, `id_medico`, `fecha_dia`, `hora_inicio`, `hora_fin`, `confirmada_por_medico`) VALUES
(14, 3, '2026-03-02', '12:00:00', '20:00:00', 1),
(15, 8, '2026-03-07', '09:00:00', '12:06:00', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `estados_cita`
--

CREATE TABLE `estados_cita` (
  `id_estado` int(11) NOT NULL,
  `nombre_estado` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Volcado de datos para la tabla `estados_cita`
--

INSERT INTO `estados_cita` (`id_estado`, `nombre_estado`) VALUES
(2, 'Cita confirmada'),
(4, 'Cita modificada'),
(3, 'Cita rechazada'),
(1, 'Pendiente de aprobación');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `historial_chatbot`
--

CREATE TABLE `historial_chatbot` (
  `id_bot` int(11) NOT NULL,
  `id_paciente` int(11) DEFAULT NULL,
  `pregunta_usuario` text DEFAULT NULL,
  `respuesta_bot` text DEFAULT NULL,
  `intencion_detectada` varchar(100) DEFAULT NULL,
  `fecha_interaccion` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `historial_chatbot`
--

INSERT INTO `historial_chatbot` (`id_bot`, `id_paciente`, `pregunta_usuario`, `respuesta_bot`, `intencion_detectada`, `fecha_interaccion`) VALUES
(16, NULL, 'medico', '<b>Nuestros especialistas:</b><br>• Dr. Juan (Medicina General)<br>• Dr. Mayra (Medicina General)<br><br>Puedes agendar en la sección de Citas.', 'listado_medicos', '2026-01-15 11:51:56'),
(17, NULL, 'desco', 'No entiendo tu consulta. ¿Deseas agendar una cita?', 'no_entendido', '2026-01-15 11:56:38'),
(18, 1, 'medico', '<b>Nuestros especialistas:</b><br>• Dr. Juan (Medicina General)<br>• Dr. Mayra (Medicina General)<br><br>Puedes agendar en la sección de Citas.', 'listado_medicos', '2026-01-15 11:58:56'),
(19, NULL, 'hola', '¡Hola! Soy tu asistente virtual. ¿En qué puedo ayudarte hoy?', 'saludo', '2026-01-15 12:33:30'),
(20, NULL, 'registrame', 'No entiendo tu consulta. ¿Deseas agendar una cita?', 'no_entendido', '2026-01-15 12:33:39'),
(21, 1, 'hola', '¡Hola! Soy tu asistente virtual. ¿En qué puedo ayudarte hoy?', 'saludo', '2026-01-15 12:34:40'),
(22, 1, 'agendar cita', 'Para agendar una cita, ve a la sección \"Agendar Cita\", elige tu médico, selecciona la fecha disponible y confirma tus datos.', 'agendar', '2026-01-15 12:34:48'),
(23, 1, 'consulta', 'No entiendo tu consulta. ¿Deseas agendar una cita?', 'no_entendido', '2026-01-15 12:40:54'),
(24, 1, 'consulta', 'No entiendo tu consulta. ¿Deseas agendar una cita?', 'no_entendido', '2026-01-15 12:41:09'),
(25, 1, 'medico', '<b>Nuestros especialistas:</b><br>• Dr. Juan (Medicina General)<br>• Dr. Mayra (Medicina General)<br><br>Puedes agendar en la sección de Citas.<br><br><b>¿Deseas realizar otra consulta? Si no, ¡Califícanos!</b> ⭐', 'listado_medicos', '2026-01-15 12:44:06'),
(26, 1, 'realizar una consulta', 'No entiendo tu consulta. ¿Deseas agendar una cita?', 'no_entendido', '2026-01-15 12:44:19'),
(27, 1, 'agendar una cita', 'Para agendar una cita, ve a la sección \"Agendar Cita\", elige tu médico, selecciona la fecha disponible y confirma tus datos.<br><br><b>¿Deseas realizar otra consulta? Si no, ¡Califícanos!</b> ⭐', 'agendar', '2026-01-15 12:44:28'),
(28, 1, 'emergencia', '⚠️ <b>¡ATENCIÓN!</b><br>Si es una emergencia, contacta de inmediato:<br><br><a href=\'tel:+593900000000\'>???? LLAMAR A EMERGENCIAS</a>', 'alerta_emergencia', '2026-01-15 12:44:47'),
(29, NULL, 'cita', 'No entiendo tu consulta. ¿Deseas agendar una cita?', 'no_entendido', '2026-01-21 20:42:45'),
(30, NULL, 'agendar una cita', 'Para agendar una cita, ve a la sección \"Agendar Cita\", elige tu médico, selecciona la fecha disponible y confirma tus datos.<br><br><b>¿Deseas realizar otra consulta? Si no, ¡Califícanos!</b> ⭐', 'agendar', '2026-01-21 20:42:52'),
(31, NULL, 'cita', 'No entiendo tu consulta. ¿Deseas agendar una cita?', 'no_entendido', '2026-01-21 20:55:12'),
(32, NULL, 'agendar cita', 'Para agendar una cita, ve a la sección \"Agendar Cita\", elige tu médico, selecciona la fecha disponible y confirma tus datos.<br><br><b>¿Deseas realizar otra consulta? Si no, ¡Califícanos!</b> ⭐', 'agendar', '2026-01-21 20:55:19'),
(33, NULL, 'me duele', 'No entiendo tu consulta. ¿Deseas agendar una cita?', 'no_entendido', '2026-02-23 14:37:07'),
(34, NULL, 'si', 'No entiendo tu consulta. ¿Deseas agendar una cita?', 'no_entendido', '2026-02-23 14:37:14'),
(35, NULL, 'agendar una cita', 'Para agendar una cita, ve a la sección \"Agendar Cita\", elige tu médico, selecciona la fecha disponible y confirma tus datos.<br><br><b>¿Deseas realizar otra consulta? Si no, ¡Califícanos!</b> ⭐', 'agendar', '2026-02-23 14:37:20'),
(36, NULL, 'registarse ', 'No entiendo tu consulta. ¿Deseas agendar una cita?', 'no_entendido', '2026-02-23 14:37:48'),
(37, NULL, 'registro', 'No entiendo tu consulta. ¿Deseas agendar una cita?', 'no_entendido', '2026-02-23 14:37:52'),
(38, NULL, 'registro', 'No entiendo tu consulta. ¿Deseas agendar una cita?', 'no_entendido', '2026-02-23 14:37:56'),
(39, NULL, 'me duele', 'No entiendo tu consulta. ¿Deseas agendar una cita?', 'no_entendido', '2026-02-25 10:27:00'),
(40, NULL, 'registrase', 'No entiendo tu consulta. ¿Deseas agendar una cita?', 'no_entendido', '2026-02-25 10:27:13'),
(41, NULL, 'registro', 'No entiendo tu consulta. ¿Deseas agendar una cita?', 'no_entendido', '2026-02-25 10:27:18'),
(42, NULL, 'cita', 'No entiendo tu consulta. ¿Deseas agendar una cita?', 'no_entendido', '2026-02-25 21:05:25'),
(43, NULL, 'agendar', 'Para agendar una cita, ve a la sección \"Agendar Cita\", elige tu médico, selecciona la fecha disponible y confirma tus datos.<br><br><b>¿Deseas realizar otra consulta? Si no, ¡Califícanos!</b> ⭐', 'agendar', '2026-02-25 21:05:32'),
(44, NULL, 'cita', 'No entiendo tu consulta. ¿Deseas agendar una cita?', 'no_entendido', '2026-02-25 21:10:18'),
(45, NULL, 'agendar', 'Para agendar una cita, ve a la sección \"Agendar Cita\", elige tu médico, selecciona la fecha disponible y confirma tus datos.<br><br><b>¿Deseas realizar otra consulta? Si no, ¡Califícanos!</b> ⭐', 'agendar', '2026-02-25 21:10:21'),
(46, NULL, 'hola', '¡Hola! Soy tu asistente virtual. ¿En qué puedo ayudarte hoy?', 'saludo', '2026-02-28 21:08:42'),
(47, NULL, 'me duele', 'No entiendo tu consulta. ¿Deseas agendar una cita?', 'no_entendido', '2026-02-28 21:08:50'),
(48, NULL, 'agendar', 'Para agendar una cita, ve a la sección \"Agendar Cita\", elige tu médico, selecciona la fecha disponible y confirma tus datos.<br><br><b>¿Deseas realizar otra consulta? Si no, ¡Califícanos!</b> ⭐', 'agendar', '2026-02-28 21:09:14'),
(49, NULL, 'medico', '<b>Nuestros especialistas:</b><br>• Dr. Juan (Medicina General)<br>• Dr. Mayra (Medicina General)<br><br>Puedes agendar en la sección de Citas.<br><br><b>¿Deseas realizar otra consulta? Si no, ¡Califícanos!</b> ⭐', 'listado_medicos', '2026-02-28 21:09:29'),
(50, NULL, 'duele', 'No entiendo tu consulta. ¿Deseas agendar una cita?', 'no_entendido', '2026-02-28 21:10:43'),
(51, NULL, 'quiero una cita', 'No entiendo tu consulta. ¿Deseas agendar una cita?', 'entrenado', '2026-02-28 21:11:16'),
(52, 1, 'quiero una cita', 'Primero tienes que registrarte <br><br><b>¿Deseas realizar otra consulta? Si no, ¡Califícanos!</b> ⭐', 'quiero una cita', '2026-02-28 21:14:18'),
(53, NULL, 'Fernando', 'No entiendo tu consulta. ¿Deseas agendar una cita?', 'no_entendido', '2026-02-28 22:28:04'),
(54, NULL, 'agendar', 'Para agendar una cita, ve a la sección \"Agendar Cita\", elige tu médico, selecciona la fecha disponible y confirma tus datos.<br><br><b>¿Deseas realizar otra consulta? Si no, ¡Califícanos!</b> ⭐', 'agendar', '2026-02-28 22:28:26'),
(55, NULL, 'si', 'No entiendo tu consulta. ¿Deseas agendar una cita?', 'no_entendido', '2026-02-28 22:29:02'),
(56, NULL, 'deseas', 'No entiendo tu consulta. ¿Deseas agendar una cita?', 'entrenado', '2026-02-28 22:29:39'),
(57, NULL, 'deseas', 'Explícame Bien<br><br><b>¿Deseas realizar otra consulta? Si no, ¡Califícanos!</b> ⭐', 'deseas', '2026-02-28 22:31:09');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `historial_citas`
--

CREATE TABLE `historial_citas` (
  `id_historial` int(11) NOT NULL,
  `id_cita` int(11) NOT NULL,
  `id_usuario_accion` int(11) NOT NULL,
  `tipo_usuario` enum('medico','paciente') NOT NULL,
  `accion` enum('CREADA','MODIFICADA','CANCELADA') NOT NULL,
  `motivo` text DEFAULT NULL,
  `fecha_registro` datetime DEFAULT current_timestamp(),
  `id_paciente` int(11) DEFAULT NULL,
  `id_medico` int(11) DEFAULT NULL,
  `fecha_cita` date DEFAULT NULL,
  `hora_cita` time DEFAULT NULL,
  `motivo_cita` text DEFAULT NULL,
  `motivo_accion` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `historial_citas`
--

INSERT INTO `historial_citas` (`id_historial`, `id_cita`, `id_usuario_accion`, `tipo_usuario`, `accion`, `motivo`, `fecha_registro`, `id_paciente`, `id_medico`, `fecha_cita`, `hora_cita`, `motivo_cita`, `motivo_accion`) VALUES
(7, 18, 3, 'medico', 'CANCELADA', NULL, '2026-01-09 10:59:59', 1, 3, '2026-01-10', '10:00:00', 'muela', 'ya no desea'),
(8, 19, 1, 'paciente', 'CREADA', NULL, '2026-01-09 11:22:51', 1, 3, '2026-01-10', '07:00:00', 'muela', 'Cita creada.'),
(9, 20, 1, 'paciente', 'CREADA', NULL, '2026-01-09 11:26:42', 1, 3, '2026-01-10', '08:30:00', 'nariz', 'Cita creada.'),
(10, 20, 3, 'medico', 'CANCELADA', NULL, '2026-01-09 11:28:17', 1, 3, '2026-01-10', '08:30:00', 'nariz', 'no desea'),
(11, 14, 1, 'paciente', 'MODIFICADA', NULL, '2026-01-09 12:17:32', 1, 3, '2026-01-10', '11:00:00', 'dolor', 'personal'),
(12, 21, 1, 'paciente', 'CREADA', NULL, '2026-01-14 22:55:41', 1, 3, '2026-01-18', '15:00:00', 'dolor cabeza', 'Cita creada.'),
(13, 22, 1, 'paciente', 'CREADA', NULL, '2026-01-14 23:15:46', 1, 1, '2026-01-17', '08:00:00', 'dolor', 'Cita creada.'),
(14, 23, 1, 'paciente', 'CREADA', NULL, '2026-01-14 23:33:14', 1, 3, '2026-01-17', '08:00:00', 'repetido', 'Cita creada.'),
(15, 23, 1, 'paciente', 'CANCELADA', NULL, '2026-01-14 23:33:35', 1, 3, '2026-01-17', '08:00:00', 'repetido', 'rep'),
(16, 24, 1, 'paciente', 'CREADA', NULL, '2026-01-14 23:39:40', 1, 3, '2026-01-17', '08:30:00', 'repetida', 'Cita creada.'),
(17, 24, 1, 'paciente', '', NULL, '2026-01-14 23:39:53', 1, 3, '2026-01-17', '08:30:00', 'repetida', 'no quiere'),
(18, 25, 3, 'paciente', 'CREADA', NULL, '2026-01-14 23:56:05', 3, 3, '2026-01-17', '08:00:00', 'rutina', 'Cita creada.'),
(19, 25, 3, 'paciente', '', NULL, '2026-01-15 00:00:31', 3, 3, '2026-01-17', '08:00:00', 'rutina', 'rep'),
(20, 26, 3, 'paciente', 'CREADA', NULL, '2026-01-15 00:04:47', 3, 3, '2026-01-17', '08:00:00', 'muela', 'Cita creada.'),
(21, 26, 3, 'paciente', '', NULL, '2026-01-15 00:06:00', 3, 3, '2026-01-17', '08:00:00', 'muela', 'duplicado'),
(22, 27, 3, 'paciente', 'CREADA', NULL, '2026-01-15 00:11:20', 3, 3, '2026-01-17', '08:00:00', 'muela', 'Cita creada.'),
(23, 27, 3, 'paciente', '', NULL, '2026-01-15 00:11:55', 3, 3, '2026-01-17', '08:00:00', 'muela', 'dupli'),
(24, 28, 3, 'paciente', 'CREADA', NULL, '2026-01-15 00:20:48', 3, 3, '2026-01-17', '08:00:00', 'diente', 'Cita creada.'),
(25, 28, 3, 'paciente', 'CANCELADA', NULL, '2026-01-15 00:23:28', 3, 3, '2026-01-17', '08:00:00', 'diente', 'no quiere'),
(26, 29, 3, 'paciente', 'CREADA', NULL, '2026-01-15 00:24:04', 3, 3, '2026-01-17', '08:00:00', 'dien', 'Cita creada.'),
(27, 29, 3, 'paciente', 'CANCELADA', NULL, '2026-01-15 00:26:27', 3, 3, '2026-01-17', '08:00:00', 'dien', '22'),
(28, 30, 3, 'paciente', 'CREADA', NULL, '2026-01-15 00:26:40', 3, 3, '2026-01-17', '08:00:00', 'xx', 'Cita creada.'),
(29, 30, 3, 'paciente', 'CANCELADA', NULL, '2026-01-15 00:29:08', 3, 3, '2026-01-17', '08:00:00', 'xx', '22'),
(30, 31, 3, 'paciente', 'CREADA', NULL, '2026-01-15 00:29:20', 3, 3, '2026-01-17', '08:00:00', 'xxx', 'Cita creada.'),
(31, 31, 3, 'paciente', 'CANCELADA', NULL, '2026-01-15 00:32:04', 3, 3, '2026-01-17', '08:00:00', 'xxx', '333'),
(32, 32, 3, 'paciente', 'CREADA', NULL, '2026-01-15 00:32:31', 3, 3, '2026-01-17', '08:00:00', 'xxxa', 'Cita creada.'),
(33, 32, 3, 'paciente', 'CANCELADA', NULL, '2026-01-15 00:34:22', 3, 3, '2026-01-17', '08:00:00', 'xxxa', 'aaa'),
(34, 33, 3, 'paciente', 'CREADA', NULL, '2026-01-15 00:34:48', 3, 3, '2026-01-17', '08:00:00', 'www', 'Cita creada.'),
(35, 33, 3, 'paciente', 'CANCELADA', NULL, '2026-01-15 00:38:35', 3, 3, '2026-01-17', '08:00:00', 'www', '2233'),
(36, 34, 3, 'paciente', 'CREADA', NULL, '2026-01-15 00:39:31', 3, 3, '2026-01-17', '08:00:00', '999', 'Cita creada.'),
(37, 34, 3, 'paciente', 'CANCELADA', NULL, '2026-01-15 00:44:13', 3, 3, '2026-01-17', '08:00:00', '999', '555'),
(38, 35, 3, 'paciente', 'CREADA', NULL, '2026-01-15 00:44:59', 3, 3, '2026-01-17', '08:00:00', 'zzz', 'Cita creada.'),
(39, 35, 3, 'paciente', 'CANCELADA', NULL, '2026-01-15 00:56:05', 3, 3, '2026-01-17', '08:00:00', 'zzz', 'revisar'),
(40, 36, 3, 'paciente', 'CREADA', NULL, '2026-01-15 01:04:34', 3, 1, '2026-01-17', '08:30:00', 'xxx', 'Cita creada.'),
(41, 37, 3, 'paciente', 'CREADA', NULL, '2026-01-15 01:07:33', 3, 1, '2026-01-17', '09:00:00', 'ggg', 'Cita creada.'),
(42, 38, 3, 'paciente', 'CREADA', NULL, '2026-01-15 01:11:39', 3, 3, '2026-01-18', '07:00:00', 'ii', 'Cita creada.'),
(43, 39, 3, 'paciente', 'CREADA', NULL, '2026-01-15 01:22:17', 3, 3, '2026-01-17', '07:30:00', 'rrr', 'Cita creada.'),
(44, 39, 3, 'paciente', 'CANCELADA', 'rrr', '2026-01-15 01:30:40', 3, 3, '2026-01-17', '07:30:00', 'rrr', 'no'),
(45, 40, 1, 'paciente', 'CREADA', 'dolor', '2026-01-21 21:01:10', 1, 3, '2026-01-24', '07:00:00', 'dolor', 'Cita creada.'),
(46, 41, 1, 'paciente', 'CREADA', 'duele el dedo', '2026-02-28 21:59:47', 1, 3, '2026-03-01', '08:00:00', 'duele el dedo', 'Cita creada.'),
(47, 41, 1, 'paciente', 'MODIFICADA', 'duele el dedo', '2026-02-28 22:06:27', 1, 3, '2026-03-01', '10:00:00', 'duele el dedo', 'problemas personales'),
(48, 41, 3, 'medico', 'MODIFICADA', NULL, '2026-02-28 22:07:17', 1, 3, '2026-03-01', '09:00:00', 'duele el dedo', 'por otras citas por confirmar'),
(49, 42, 1, 'paciente', 'CREADA', 'Dolor Barzo', '2026-02-28 22:57:47', 1, 3, '2026-03-02', '12:00:00', 'Dolor Barzo', 'Cita creada.');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `historial_disponibilidad`
--

CREATE TABLE `historial_disponibilidad` (
  `id_historial` int(11) NOT NULL,
  `id_disponibilidad_original` int(11) DEFAULT NULL,
  `id_medico` int(11) DEFAULT NULL,
  `fecha_dia` date DEFAULT NULL,
  `hora_inicio` time DEFAULT NULL,
  `hora_fin` time DEFAULT NULL,
  `confirmada_por_medico` tinyint(4) DEFAULT NULL,
  `fecha_archivado` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `historial_disponibilidad`
--

INSERT INTO `historial_disponibilidad` (`id_historial`, `id_disponibilidad_original`, `id_medico`, `fecha_dia`, `hora_inicio`, `hora_fin`, `confirmada_por_medico`, `fecha_archivado`) VALUES
(1, 2, 3, '2025-12-13', '07:00:00', '17:00:00', 1, '2026-01-09 17:04:17'),
(2, 4, 3, '2026-01-10', '07:00:00', '12:00:00', 1, '2026-01-14 22:18:07'),
(3, 5, 3, '2026-01-17', '07:00:00', '18:00:00', 1, '2026-01-21 20:40:10'),
(4, 6, 3, '2026-01-18', '07:00:00', '16:00:00', 1, '2026-01-21 20:40:10'),
(5, 11, 1, '2026-01-17', '08:00:00', '12:00:00', 1, '2026-01-21 20:40:10'),
(6, 12, 3, '2026-01-24', '07:00:00', '12:00:00', 1, '2026-02-09 22:07:30'),
(7, 13, 3, '2026-03-01', '08:00:00', '12:00:00', 1, '2026-03-02 00:02:37');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `historial_telemedicina`
--

CREATE TABLE `historial_telemedicina` (
  `id_telemedicina` int(11) NOT NULL,
  `id_paciente` int(11) DEFAULT NULL,
  `id_medico` int(11) DEFAULT NULL,
  `fecha_consulta` datetime DEFAULT current_timestamp(),
  `tipo_comunicacion` enum('video','chat','audio') DEFAULT 'chat',
  `pregunta_paciente` text DEFAULT NULL,
  `respuesta_medico` text DEFAULT NULL,
  `archivo_adjunto` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `historial_telemedicina`
--

INSERT INTO `historial_telemedicina` (`id_telemedicina`, `id_paciente`, `id_medico`, `fecha_consulta`, `tipo_comunicacion`, `pregunta_paciente`, `respuesta_medico`, `archivo_adjunto`) VALUES
(1, 1, 3, '2026-01-15 12:02:00', 'chat', 'dolor', NULL, NULL),
(2, 1, 1, '2026-01-15 12:14:07', 'chat', 'xxx', NULL, NULL),
(3, 1, 5, '2026-02-28 22:11:22', 'chat', 'hola', NULL, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `medicos`
--

CREATE TABLE `medicos` (
  `id_medico` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `nombres` varchar(100) NOT NULL,
  `apellidos` varchar(100) NOT NULL,
  `especialidad` varchar(100) NOT NULL,
  `telefono` varchar(15) DEFAULT NULL,
  `cedula_profesional` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Volcado de datos para la tabla `medicos`
--

INSERT INTO `medicos` (`id_medico`, `id_usuario`, `nombres`, `apellidos`, `especialidad`, `telefono`, `cedula_profesional`) VALUES
(1, 2, 'Juan', 'Perez', 'Medicina General', NULL, '0000000001'),
(3, 3, 'Mayra', 'Navarrete', 'Medicina General', '0987462952', '1716279995'),
(5, 4, 'Pepe', 'Morales', 'Cardiologia', '0969787034', '1704449592'),
(7, 6, 'Antonio', 'Perez', 'Otorrino', '02222222', '1716279999'),
(8, 7, 'mauricio', 'gonzalez', 'xxx', '0999999999', '1716279991');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `mensajes_telemedicina`
--

CREATE TABLE `mensajes_telemedicina` (
  `id_mensaje` int(11) NOT NULL,
  `id_paciente` int(11) NOT NULL,
  `id_medico` int(11) NOT NULL,
  `mensaje_paciente` text NOT NULL,
  `respuesta_medico` text DEFAULT NULL,
  `fecha_envio` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_respuesta` datetime DEFAULT NULL,
  `estado` enum('pendiente','respondido') DEFAULT 'pendiente'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `mensajes_telemedicina`
--

INSERT INTO `mensajes_telemedicina` (`id_mensaje`, `id_paciente`, `id_medico`, `mensaje_paciente`, `respuesta_medico`, `fecha_envio`, `fecha_respuesta`, `estado`) VALUES
(1, 1, 3, 'me tomo', 'tome una cita', '2026-01-10 02:30:53', '2026-01-09 21:39:18', 'respondido'),
(2, 1, 3, 'Tomado', 'ok', '2026-01-10 02:50:05', '2026-01-15 12:20:52', 'respondido'),
(3, 3, 1, 'dolor', 'consultorio', '2026-01-15 06:32:44', '2026-01-15 01:33:53', 'respondido'),
(4, 1, 3, 'dolor', 'ir al consultorio', '2026-01-15 17:02:00', '2026-01-15 12:21:08', 'respondido'),
(5, 1, 1, 'xxx', NULL, '2026-01-15 17:14:07', NULL, 'pendiente'),
(6, 1, 5, 'hola', 'valla al consultorio', '2026-03-01 03:11:22', '2026-02-28 22:13:26', 'respondido');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pacientes`
--

CREATE TABLE `pacientes` (
  `id_paciente` int(11) NOT NULL,
  `cedula` varchar(10) NOT NULL,
  `nombres` varchar(100) NOT NULL,
  `apellidos` varchar(100) NOT NULL,
  `fecha_nacimiento` date NOT NULL,
  `telefono` varchar(15) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `direccion` varchar(255) DEFAULT NULL,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Volcado de datos para la tabla `pacientes`
--

INSERT INTO `pacientes` (`id_paciente`, `cedula`, `nombres`, `apellidos`, `fecha_nacimiento`, `telefono`, `email`, `direccion`, `fecha_registro`) VALUES
(1, '0910243229', 'Christian', 'Morales', '1981-08-12', '0969787085', 'cgmorales1280@gmail.com', 'Calderon', '2025-12-10 14:21:46'),
(2, '464564', 'dfgdf', 'dfgd', '2025-12-12', '3645', 'gfdgd', 'sdgfdfgd', '2025-12-10 14:31:13'),
(3, '1704449592', 'Mateo', 'Navarrete', '1997-01-12', '022400174', '1704449592@gmail.com', 'inca', '2026-01-15 04:54:26');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `roles`
--

CREATE TABLE `roles` (
  `id_rol` int(11) NOT NULL,
  `nombre_rol` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Volcado de datos para la tabla `roles`
--

INSERT INTO `roles` (`id_rol`, `nombre_rol`) VALUES
(2, 'Medico'),
(1, 'Sistema');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id_usuario` int(11) NOT NULL,
  `usuario` varchar(50) NOT NULL,
  `clave` varchar(255) NOT NULL,
  `id_rol` int(11) NOT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id_usuario`, `usuario`, `clave`, `id_rol`, `fecha_creacion`) VALUES
(1, 'admin', '123', 1, '2025-12-05 20:17:09'),
(2, 'perez', '123', 2, '2025-12-05 20:17:09'),
(3, 'mayra', '123', 2, '2025-12-10 17:03:42'),
(4, 'pepe', '123', 2, '2026-03-01 02:29:28'),
(6, 'antonio', '456', 2, '2026-03-02 04:57:51'),
(7, 'mauri', '123', 2, '2026-03-02 05:03:42');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `chatbot_preguntas`
--
ALTER TABLE `chatbot_preguntas`
  ADD PRIMARY KEY (`id_pregunta`);

--
-- Indices de la tabla `chatbot_valoraciones`
--
ALTER TABLE `chatbot_valoraciones`
  ADD PRIMARY KEY (`id_valoracion`),
  ADD KEY `id_paciente` (`id_paciente`);

--
-- Indices de la tabla `citas`
--
ALTER TABLE `citas`
  ADD PRIMARY KEY (`id_cita`),
  ADD UNIQUE KEY `idx_cita_unica` (`id_medico`,`fecha_cita`,`hora_cita`),
  ADD KEY `id_paciente` (`id_paciente`),
  ADD KEY `id_estado` (`id_estado`),
  ADD KEY `id_disponibilidad` (`id_disponibilidad`);

--
-- Indices de la tabla `disponibilidad`
--
ALTER TABLE `disponibilidad`
  ADD PRIMARY KEY (`id_disponibilidad`),
  ADD UNIQUE KEY `idx_medico_fecha_hora` (`id_medico`,`fecha_dia`,`hora_inicio`);

--
-- Indices de la tabla `estados_cita`
--
ALTER TABLE `estados_cita`
  ADD PRIMARY KEY (`id_estado`),
  ADD UNIQUE KEY `nombre_estado` (`nombre_estado`);

--
-- Indices de la tabla `historial_chatbot`
--
ALTER TABLE `historial_chatbot`
  ADD PRIMARY KEY (`id_bot`),
  ADD KEY `id_paciente` (`id_paciente`);

--
-- Indices de la tabla `historial_citas`
--
ALTER TABLE `historial_citas`
  ADD PRIMARY KEY (`id_historial`),
  ADD KEY `id_cita` (`id_cita`);

--
-- Indices de la tabla `historial_disponibilidad`
--
ALTER TABLE `historial_disponibilidad`
  ADD PRIMARY KEY (`id_historial`);

--
-- Indices de la tabla `historial_telemedicina`
--
ALTER TABLE `historial_telemedicina`
  ADD PRIMARY KEY (`id_telemedicina`),
  ADD KEY `id_paciente` (`id_paciente`),
  ADD KEY `id_medico` (`id_medico`);

--
-- Indices de la tabla `medicos`
--
ALTER TABLE `medicos`
  ADD PRIMARY KEY (`id_medico`),
  ADD UNIQUE KEY `id_usuario` (`id_usuario`),
  ADD UNIQUE KEY `cedula_profesional` (`cedula_profesional`);

--
-- Indices de la tabla `mensajes_telemedicina`
--
ALTER TABLE `mensajes_telemedicina`
  ADD PRIMARY KEY (`id_mensaje`),
  ADD KEY `id_medico` (`id_medico`);

--
-- Indices de la tabla `pacientes`
--
ALTER TABLE `pacientes`
  ADD PRIMARY KEY (`id_paciente`),
  ADD UNIQUE KEY `cedula` (`cedula`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indices de la tabla `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id_rol`),
  ADD UNIQUE KEY `nombre_rol` (`nombre_rol`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `usuario` (`usuario`),
  ADD KEY `id_rol` (`id_rol`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `chatbot_preguntas`
--
ALTER TABLE `chatbot_preguntas`
  MODIFY `id_pregunta` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de la tabla `chatbot_valoraciones`
--
ALTER TABLE `chatbot_valoraciones`
  MODIFY `id_valoracion` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `citas`
--
ALTER TABLE `citas`
  MODIFY `id_cita` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=43;

--
-- AUTO_INCREMENT de la tabla `disponibilidad`
--
ALTER TABLE `disponibilidad`
  MODIFY `id_disponibilidad` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT de la tabla `estados_cita`
--
ALTER TABLE `estados_cita`
  MODIFY `id_estado` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `historial_chatbot`
--
ALTER TABLE `historial_chatbot`
  MODIFY `id_bot` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=58;

--
-- AUTO_INCREMENT de la tabla `historial_citas`
--
ALTER TABLE `historial_citas`
  MODIFY `id_historial` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=50;

--
-- AUTO_INCREMENT de la tabla `historial_disponibilidad`
--
ALTER TABLE `historial_disponibilidad`
  MODIFY `id_historial` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `historial_telemedicina`
--
ALTER TABLE `historial_telemedicina`
  MODIFY `id_telemedicina` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `medicos`
--
ALTER TABLE `medicos`
  MODIFY `id_medico` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de la tabla `mensajes_telemedicina`
--
ALTER TABLE `mensajes_telemedicina`
  MODIFY `id_mensaje` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `pacientes`
--
ALTER TABLE `pacientes`
  MODIFY `id_paciente` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `roles`
--
ALTER TABLE `roles`
  MODIFY `id_rol` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id_usuario` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `chatbot_valoraciones`
--
ALTER TABLE `chatbot_valoraciones`
  ADD CONSTRAINT `chatbot_valoraciones_ibfk_1` FOREIGN KEY (`id_paciente`) REFERENCES `pacientes` (`id_paciente`);

--
-- Filtros para la tabla `citas`
--
ALTER TABLE `citas`
  ADD CONSTRAINT `citas_ibfk_1` FOREIGN KEY (`id_paciente`) REFERENCES `pacientes` (`id_paciente`) ON UPDATE CASCADE,
  ADD CONSTRAINT `citas_ibfk_2` FOREIGN KEY (`id_medico`) REFERENCES `medicos` (`id_medico`) ON UPDATE CASCADE,
  ADD CONSTRAINT `citas_ibfk_3` FOREIGN KEY (`id_estado`) REFERENCES `estados_cita` (`id_estado`) ON UPDATE CASCADE,
  ADD CONSTRAINT `citas_ibfk_4` FOREIGN KEY (`id_disponibilidad`) REFERENCES `disponibilidad` (`id_disponibilidad`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `disponibilidad`
--
ALTER TABLE `disponibilidad`
  ADD CONSTRAINT `disponibilidad_ibfk_1` FOREIGN KEY (`id_medico`) REFERENCES `medicos` (`id_medico`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `historial_chatbot`
--
ALTER TABLE `historial_chatbot`
  ADD CONSTRAINT `historial_chatbot_ibfk_1` FOREIGN KEY (`id_paciente`) REFERENCES `pacientes` (`id_paciente`);

--
-- Filtros para la tabla `historial_telemedicina`
--
ALTER TABLE `historial_telemedicina`
  ADD CONSTRAINT `historial_telemedicina_ibfk_1` FOREIGN KEY (`id_paciente`) REFERENCES `pacientes` (`id_paciente`),
  ADD CONSTRAINT `historial_telemedicina_ibfk_2` FOREIGN KEY (`id_medico`) REFERENCES `medicos` (`id_medico`);

--
-- Filtros para la tabla `medicos`
--
ALTER TABLE `medicos`
  ADD CONSTRAINT `medicos_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `mensajes_telemedicina`
--
ALTER TABLE `mensajes_telemedicina`
  ADD CONSTRAINT `mensajes_telemedicina_ibfk_1` FOREIGN KEY (`id_medico`) REFERENCES `medicos` (`id_medico`) ON DELETE CASCADE;

--
-- Filtros para la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD CONSTRAINT `usuarios_ibfk_1` FOREIGN KEY (`id_rol`) REFERENCES `roles` (`id_rol`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
