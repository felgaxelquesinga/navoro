-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 28-10-2025 a las 03:04:40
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
-- Base de datos: `proyecto`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `admin`
--

CREATE TABLE `admin` (
  `id_admin` int(11) NOT NULL,
  `id_usuario` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `admin`
--

INSERT INTO `admin` (`id_admin`, `id_usuario`) VALUES
(1, 26);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cliente`
--

CREATE TABLE `cliente` (
  `id_cliente` int(11) NOT NULL,
  `id_usuario` int(11) DEFAULT NULL,
  `descripcion` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `cliente`
--

INSERT INTO `cliente` (`id_cliente`, `id_usuario`, `descripcion`) VALUES
(4, 6, NULL),
(5, 7, NULL),
(6, 9, NULL),
(7, 10, NULL),
(8, 11, NULL),
(12, 18, NULL),
(13, 19, NULL),
(15, 22, NULL),
(16, 23, 'soy el cliente nigga osi'),
(17, 25, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `conversacion`
--

CREATE TABLE `conversacion` (
  `id_conversacion` int(11) NOT NULL,
  `id_cliente` int(11) NOT NULL,
  `id_proveedor` int(11) NOT NULL,
  `id_servicio` int(11) NOT NULL,
  `id_reserva` int(11) DEFAULT NULL,
  `estado` enum('activa','cerrada') DEFAULT 'activa',
  `fecha_creacion` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `conversacion`
--

INSERT INTO `conversacion` (`id_conversacion`, `id_cliente`, `id_proveedor`, `id_servicio`, `id_reserva`, `estado`, `fecha_creacion`) VALUES
(1, 16, 7, 17, 3, 'activa', '2025-10-25 23:32:54'),
(2, 16, 7, 18, 6, 'activa', '2025-10-25 23:50:55');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `mensaje`
--

CREATE TABLE `mensaje` (
  `id_mensaje` int(11) NOT NULL,
  `id_conversacion` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `contenido` text NOT NULL,
  `fecha_envio` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `mensaje`
--

INSERT INTO `mensaje` (`id_mensaje`, `id_conversacion`, `id_usuario`, `contenido`, `fecha_envio`) VALUES
(1, 1, 24, 'holAA', '2025-10-25 23:36:14'),
(2, 1, 23, 'como estas', '2025-10-25 23:36:56'),
(3, 1, 23, 'pepe', '2025-10-25 23:37:01'),
(4, 1, 23, 'papu', '2025-10-25 23:38:22'),
(5, 1, 23, 'hola', '2025-10-25 23:40:11'),
(6, 1, 23, 'te amo', '2025-10-25 23:47:35'),
(7, 1, 23, 'hola', '2025-10-25 23:51:47'),
(8, 1, 23, 'hola', '2025-10-25 23:51:49'),
(9, 2, 23, 'holaaaa', '2025-10-26 00:01:41'),
(10, 1, 23, 'como estas?', '2025-10-26 00:04:16'),
(11, 1, 23, 'yo bien', '2025-10-26 00:04:25'),
(12, 2, 23, 'hola', '2025-10-26 00:09:52'),
(13, 1, 24, 'hola', '2025-10-26 00:15:39');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `proveedor`
--

CREATE TABLE `proveedor` (
  `id_proveedor` int(11) NOT NULL,
  `id_usuario` int(11) DEFAULT NULL,
  `descripcion_perfil` text DEFAULT NULL,
  `ubicacion` varchar(255) DEFAULT NULL,
  `calificacion` decimal(3,2) DEFAULT NULL
) ;

--
-- Volcado de datos para la tabla `proveedor`
--

INSERT INTO `proveedor` (`id_proveedor`, `id_usuario`, `descripcion_perfil`, `ubicacion`, `calificacion`) VALUES
(2, 8, NULL, NULL, NULL),
(3, 12, NULL, NULL, NULL),
(4, 13, NULL, NULL, NULL),
(5, 16, NULL, NULL, NULL),
(6, 21, NULL, NULL, NULL),
(7, 24, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reporte`
--

CREATE TABLE `reporte` (
  `id_reporte` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `descripcion` text NOT NULL,
  `estado` enum('pendiente','resuelto') DEFAULT 'pendiente',
  `fecha` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `reporte`
--

INSERT INTO `reporte` (`id_reporte`, `id_usuario`, `descripcion`, `estado`, `fecha`) VALUES
(1, 24, 'pepe', 'resuelto', '2025-10-25 11:21:41'),
(2, 23, 'la verdad que esta pagina de mierda no me anda, no enteiendo porque no me guardan los servicios que quiero, esta toda rota esa pagina de mierda', 'pendiente', '2025-10-25 11:25:19');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `resena`
--

CREATE TABLE `resena` (
  `id_resena` int(11) NOT NULL,
  `id_cliente` int(11) DEFAULT NULL,
  `id_servicio` int(11) DEFAULT NULL,
  `calificacion` int(11) DEFAULT NULL CHECK (`calificacion` between 1 and 5),
  `comentario` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reserva`
--

CREATE TABLE `reserva` (
  `id_reserva` int(11) NOT NULL,
  `id_cliente` int(11) DEFAULT NULL,
  `id_servicio` int(11) DEFAULT NULL,
  `comentario` text DEFAULT NULL,
  `estado` enum('pendiente','aceptada','rechazada','confirmada') NOT NULL DEFAULT 'pendiente',
  `precioF` decimal(10,2) DEFAULT NULL,
  `fecha_creacion` datetime NOT NULL DEFAULT current_timestamp(),
  `id_proveedor` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `reserva`
--

INSERT INTO `reserva` (`id_reserva`, `id_cliente`, `id_servicio`, `comentario`, `estado`, `precioF`, `fecha_creacion`, `id_proveedor`) VALUES
(3, 16, 17, 'Hola soy yo otra vez, me intereso realmente tu servicio, puedo?', 'aceptada', 0.00, '2025-10-22 22:18:01', 7),
(6, 16, 18, 'Me gustaria el servicio', 'aceptada', 0.00, '2025-10-25 23:50:13', 7);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `servicio`
--

CREATE TABLE `servicio` (
  `id_servicio` int(11) NOT NULL,
  `id_proveedor` int(11) DEFAULT NULL,
  `categoria` varchar(100) DEFAULT NULL,
  `titulo` varchar(150) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `archivo` varchar(255) DEFAULT NULL,
  `zona` varchar(100) DEFAULT NULL,
  `precio` decimal(10,2) DEFAULT NULL,
  `fecha_publicacion` date DEFAULT NULL,
  `Horainicio` time DEFAULT NULL,
  `Horafinal` time DEFAULT NULL,
  `departamento` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `servicio`
--

INSERT INTO `servicio` (`id_servicio`, `id_proveedor`, `categoria`, `titulo`, `descripcion`, `archivo`, `zona`, `precio`, `fecha_publicacion`, `Horainicio`, `Horafinal`, `departamento`) VALUES
(14, 6, 'limpieza', 'papu', 'feajae', 'uploads/6_2025-10-15_papu.jpeg', 'pocito', 13894.00, '2025-10-15', '08:00:00', '18:00:00', ''),
(17, 7, 'tecnologia', 'papu', 'aefafafa', '0', '-34.729093, -55.958519', 1212.00, '2025-10-21', '08:00:00', '18:00:00', 'Canelones'),
(18, 7, 'tecnologia', 'prueba', 'nada', '0', '-34.875686, -56.174126', 1000.00, '2025-10-21', '08:00:00', '18:00:00', 'Montevideo'),
(20, 7, 'electricidad', 'prueba2', 'ad', 'uploads/7_2025-10-21_proveedor_prueba2.jpeg', '-34.876866, -56.198330', 1121.00, '2025-10-21', '08:00:00', '18:00:00', 'San José'),
(21, 7, 'reparaciones', 'prueba3', 'hola', '0', '-34.879119, -56.207600', 566.00, '2025-10-21', '08:00:00', '18:00:00', 'Montevideo'),
(22, 7, 'limpieza', 'elpepe', 'ja', '0', '-34.919103, -56.160564', 100.00, '2025-10-21', '08:00:00', '18:00:00', 'Soriano'),
(24, 7, 'plomeria', 'gonza2', 'gay', 'uploads/7_2025-10-21_proveedor_gonza2.jpg', '-34.880087, -56.142197', 102.00, '2025-10-21', '08:00:00', '18:00:00', 'Rocha'),
(25, 7, 'plomeria', 'gonza3', 'gay', 'uploads/7_2025-10-21_proveedor_gonza3.jpg', '-34.880087, -56.142197', 102.00, '2025-10-21', '08:00:00', '18:00:00', 'Rocha'),
(28, 7, 'plomeria', 'holahola', 'hola', 'uploads/7_2025-10-21_proveedor_holahola.jpg', '-34.869824, -56.192837', 10.00, '2025-10-21', '08:00:00', '18:00:00', 'Rocha'),
(29, 7, 'electricidad', 'alanteamo', 'te amo', 'uploads/7_2025-10-21_proveedor_alanteamo.jpg', '-34.879401, -56.119709', 1000.00, '2025-10-21', '08:00:00', '18:00:00', 'Río Negro');

--
-- Disparadores `servicio`
--
DELIMITER $$
CREATE TRIGGER `trg_servicio_horas` BEFORE INSERT ON `servicio` FOR EACH ROW BEGIN
    -- Verificar rango de horas
    IF NEW.Horainicio NOT BETWEEN '00:00:00' AND '23:59:59' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hora de inicio inválida';
    END IF;

    IF NEW.Horafinal NOT BETWEEN '00:00:00' AND '23:59:59' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hora final inválida';
    END IF;

    -- Verificar que Horainicio < Horafinal
    IF NEW.Horainicio >= NEW.Horafinal THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hora de inicio debe ser menor que hora final';
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_servicio_horas_update` BEFORE UPDATE ON `servicio` FOR EACH ROW BEGIN
    IF NEW.Horainicio NOT BETWEEN '00:00:00' AND '23:59:59' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hora de inicio inválida';
    END IF;

    IF NEW.Horafinal NOT BETWEEN '00:00:00' AND '23:59:59' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hora final inválida';
    END IF;

    IF NEW.Horainicio >= NEW.Horafinal THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hora de inicio debe ser menor que hora final';
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuario`
--

CREATE TABLE `usuario` (
  `id_usuario` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `apellido` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `contrasena` varchar(255) NOT NULL,
  `fecha_registro` date NOT NULL,
  `telefono` char(9) NOT NULL
) ;

--
-- Volcado de datos para la tabla `usuario`
--

INSERT INTO `usuario` (`id_usuario`, `nombre`, `apellido`, `email`, `contrasena`, `fecha_registro`, `telefono`) VALUES
(6, 'gonza', 'puto', 'gonza@gmail.com', '$2y$10$PSzWjVFu3TFRb2oYA7h34.iPyFGCgotnuBJ6rtbYSQUioX8UvwSlm', '2025-09-13', '092273645'),
(7, 'janel', 'fer', 'jaferreirauru@gmail.com', '$2y$10$KpOjWVEdTSbiNPf6mZwuZuKVxWVMobb0h/cZkzfydqfUCZNTUzjg.', '2025-09-13', '093363763'),
(8, 'papu', 'agr', 'holahola@gmail.com', '$2y$10$SPFNagXlgf4.6xrcxF9Jge9qDeK5jmBNKL3UXRe0EuK3K7sW81hOy', '2025-09-14', '095574463'),
(9, 'jaeof', 'gljsn', 'papu@gmail.com', '$2y$10$zQbJd.d7anzQEZ/mLtTfp.hQ0Dl7fACMiov5sypQNse0aeHJSPs0G', '2025-09-14', '198794813'),
(10, 'eafa', 'agra', 'lauta@gmail.com', '$2y$10$WfolfBLnPm1xppSmpXP3VOHBJVWGEx18tw7odW/tm9fgmQwp9Vm0a', '2025-09-15', '928384758'),
(11, 'eafaef', 'agragrg', 'lauta2@gmail.com', '$2y$10$jSGRFrV5puyBOMmOD6mcGuyYvoCjXAmDMduceooSZ.vzONaBqJ4Gy', '2025-09-15', '928384752'),
(12, 'ian', 'eadae', 'ian@gmail.com', '$2y$10$KCY8Uc3BG2f/IJpOJzfsaudPNs6yTBW/X5nuhBOL08QK4Qi3xWpM.', '2025-09-15', '827374928'),
(13, 'ian2', 'eadae', 'ian2@gmail.com', '$2y$10$JjpIPuu1MLYcpPYDT9JYLOWyIY3s0nTEcZcEBY7o4uV4O1vNlyHMC', '2025-09-15', '827374928'),
(16, 'gonza', 'aeae', 'gonzaputo@gmail.com', '$2y$10$MwUD7Z9KXDvf/qWbdDJsEuYm1XfYeTideQsI17nz7XnkwmZPffIku', '2025-10-03', '232222222'),
(18, 'hola', 'eajfknaejk', 'hola@gmail', '$2y$10$U9IGH4bnuArLNzwjxfZ0.e6XFpapts4zEJCxnHPv88IijM5kabsZG', '2025-10-11', '452513141'),
(19, 'holahola', 'aefae', 'hola@gmail.com', '$2y$10$x8RWdeoLpo6nGYz4.FFCmuy8Up0RIuUZOZGLZfmFcGsNQRLm6Q7r6', '2025-10-11', '314319847'),
(21, 'ianputo2', 'gil', 'ianputo2@gmail.com', '$2y$10$U4seOF931elAe.60GY4Snuz.m.dt5Kbl1YTvkvO0eTVROH0Pzqdyi', '2025-10-15', '135134114'),
(22, 'eafea', 'ragar', 'janel@hola.com', '$2y$10$3dn6YYau5jHUnyO0xufyRu.0hwv5zOor4Jk7PVMHBOjohrMtvPKda', '2025-10-15', '434324234'),
(23, 'clientee', 'ferreira', 'cliente@gmail.com', '$2y$10$aZ3f53ZRdOo.FD3myp46heSKxj1Rpx/CLHItsCPk5SFDI1RqHeytC', '2025-10-21', '093847131'),
(24, 'proveedor', 'ferreira', 'proveedor@gmail.com', '$2y$10$x/A8hgcQdNHIrwb5EUbU5u/DohpXhGiQtIKpub8oJpgIKdxXHQj6C', '2025-10-21', '111111111'),
(25, 'jan', 'fe', 'holahola2@gmail.com', '$2y$10$8ERWUqOMn7bkb47kBrx59.uRo0LKS0KJWEHvyP7iN76lgowTYAaEC', '2025-10-22', '124141351'),
(26, 'Admin', 'Principal', 'adminnavoro@gmail.com', '$2y$10$qTAnlWhiKHHjch5knjvh4.FC5n7cJ6FW7smqBwziiPL3SZC6EGTf6', '2025-10-24', '099000000');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id_admin`),
  ADD UNIQUE KEY `id_usuario` (`id_usuario`);

--
-- Indices de la tabla `cliente`
--
ALTER TABLE `cliente`
  ADD PRIMARY KEY (`id_cliente`),
  ADD UNIQUE KEY `id_usuario` (`id_usuario`);

--
-- Indices de la tabla `conversacion`
--
ALTER TABLE `conversacion`
  ADD PRIMARY KEY (`id_conversacion`),
  ADD KEY `id_cliente` (`id_cliente`),
  ADD KEY `id_proveedor` (`id_proveedor`),
  ADD KEY `id_servicio` (`id_servicio`),
  ADD KEY `id_reserva` (`id_reserva`);

--
-- Indices de la tabla `mensaje`
--
ALTER TABLE `mensaje`
  ADD PRIMARY KEY (`id_mensaje`),
  ADD KEY `id_conversacion` (`id_conversacion`),
  ADD KEY `id_usuario` (`id_usuario`);

--
-- Indices de la tabla `proveedor`
--
ALTER TABLE `proveedor`
  ADD PRIMARY KEY (`id_proveedor`),
  ADD UNIQUE KEY `id_usuario` (`id_usuario`);

--
-- Indices de la tabla `reporte`
--
ALTER TABLE `reporte`
  ADD PRIMARY KEY (`id_reporte`),
  ADD KEY `id_usuario` (`id_usuario`);

--
-- Indices de la tabla `resena`
--
ALTER TABLE `resena`
  ADD PRIMARY KEY (`id_resena`),
  ADD KEY `id_cliente` (`id_cliente`),
  ADD KEY `id_servicio` (`id_servicio`);

--
-- Indices de la tabla `reserva`
--
ALTER TABLE `reserva`
  ADD PRIMARY KEY (`id_reserva`),
  ADD KEY `id_cliente` (`id_cliente`),
  ADD KEY `id_servicio` (`id_servicio`);

--
-- Indices de la tabla `servicio`
--
ALTER TABLE `servicio`
  ADD PRIMARY KEY (`id_servicio`),
  ADD KEY `id_proveedor` (`id_proveedor`);

--
-- Indices de la tabla `usuario`
--
ALTER TABLE `usuario`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `admin`
--
ALTER TABLE `admin`
  MODIFY `id_admin` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `cliente`
--
ALTER TABLE `cliente`
  MODIFY `id_cliente` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT de la tabla `conversacion`
--
ALTER TABLE `conversacion`
  MODIFY `id_conversacion` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `mensaje`
--
ALTER TABLE `mensaje`
  MODIFY `id_mensaje` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT de la tabla `proveedor`
--
ALTER TABLE `proveedor`
  MODIFY `id_proveedor` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `reporte`
--
ALTER TABLE `reporte`
  MODIFY `id_reporte` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `resena`
--
ALTER TABLE `resena`
  MODIFY `id_resena` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `reserva`
--
ALTER TABLE `reserva`
  MODIFY `id_reserva` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `servicio`
--
ALTER TABLE `servicio`
  MODIFY `id_servicio` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT de la tabla `usuario`
--
ALTER TABLE `usuario`
  MODIFY `id_usuario` int(11) NOT NULL AUTO_INCREMENT;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `admin`
--
ALTER TABLE `admin`
  ADD CONSTRAINT `admin_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`);

--
-- Filtros para la tabla `cliente`
--
ALTER TABLE `cliente`
  ADD CONSTRAINT `cliente_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`);

--
-- Filtros para la tabla `conversacion`
--
ALTER TABLE `conversacion`
  ADD CONSTRAINT `conversacion_ibfk_1` FOREIGN KEY (`id_cliente`) REFERENCES `cliente` (`id_cliente`),
  ADD CONSTRAINT `conversacion_ibfk_2` FOREIGN KEY (`id_proveedor`) REFERENCES `proveedor` (`id_proveedor`),
  ADD CONSTRAINT `conversacion_ibfk_3` FOREIGN KEY (`id_servicio`) REFERENCES `servicio` (`id_servicio`),
  ADD CONSTRAINT `conversacion_ibfk_4` FOREIGN KEY (`id_reserva`) REFERENCES `reserva` (`id_reserva`);

--
-- Filtros para la tabla `mensaje`
--
ALTER TABLE `mensaje`
  ADD CONSTRAINT `mensaje_ibfk_1` FOREIGN KEY (`id_conversacion`) REFERENCES `conversacion` (`id_conversacion`),
  ADD CONSTRAINT `mensaje_ibfk_2` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`);

--
-- Filtros para la tabla `proveedor`
--
ALTER TABLE `proveedor`
  ADD CONSTRAINT `proveedor_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`);

--
-- Filtros para la tabla `reporte`
--
ALTER TABLE `reporte`
  ADD CONSTRAINT `reporte_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`);

--
-- Filtros para la tabla `resena`
--
ALTER TABLE `resena`
  ADD CONSTRAINT `resena_ibfk_1` FOREIGN KEY (`id_cliente`) REFERENCES `cliente` (`id_cliente`),
  ADD CONSTRAINT `resena_ibfk_2` FOREIGN KEY (`id_servicio`) REFERENCES `servicio` (`id_servicio`);

--
-- Filtros para la tabla `reserva`
--
ALTER TABLE `reserva`
  ADD CONSTRAINT `reserva_ibfk_1` FOREIGN KEY (`id_cliente`) REFERENCES `cliente` (`id_cliente`),
  ADD CONSTRAINT `reserva_ibfk_2` FOREIGN KEY (`id_servicio`) REFERENCES `servicio` (`id_servicio`);

--
-- Filtros para la tabla `servicio`
--
ALTER TABLE `servicio`
  ADD CONSTRAINT `servicio_ibfk_1` FOREIGN KEY (`id_proveedor`) REFERENCES `proveedor` (`id_proveedor`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
