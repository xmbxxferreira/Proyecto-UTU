-- CLINICA VETERINARIA SIENRA - ENTREGA 29/10/2026
-- Instalacion completa: estructura actual y registros locales de demostracion.
-- IMPORTAR SOLO EN UNA BASE NUEVA Y VACIA. No borra tablas ni datos existentes.
-- Si ya existe una instalacion, hacer un respaldo antes de cualquier importacion.

CREATE DATABASE IF NOT EXISTS veterinaria_sienra CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE veterinaria_sienra;
SET NAMES utf8mb4;
SET time_zone = '-03:00';

-- Primero se crean las tablas principales; despues, las que dependen de ellas.
-- PRIMARY KEY identifica una fila. FOREIGN KEY conserva su relacion con otra tabla.
-- UNIQUE evita valores repetidos; NOT NULL exige que el dato no sea nulo.
-- DEFAULT define el valor inicial y AUTO_INCREMENT asigna identificadores nuevos.

-- producto: Catálogo general del producto. Sus existencias se obtienen de los lotes.
CREATE TABLE `producto` (
  `activo` TINYINT NOT NULL DEFAULT 1,
  `fecha_baja` DATETIME DEFAULT NULL,
  `stock_minimo` INT NOT NULL DEFAULT 5,
  `sku` varchar(40) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `precio` decimal(10,2) NOT NULL,
  `descripcion` varchar(200) DEFAULT NULL,
  `imagen` varchar(80) DEFAULT NULL,
  PRIMARY KEY (`sku`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- proveedor: Datos de contacto del proveedor; sus teléfonos se guardan por separado.
CREATE TABLE `proveedor` (
  `activo` TINYINT NOT NULL DEFAULT 1,
  `fecha_baja` DATETIME DEFAULT NULL,
  `id_proveedor` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `correo` varchar(150) NOT NULL,
  PRIMARY KEY (`id_proveedor`),
  UNIQUE KEY `correo` (`correo`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- proveedor_telefono: Un teléfono de proveedor por fila.
CREATE TABLE `proveedor_telefono` (
  `id_proveedor` int(11) NOT NULL,
  `telefono` varchar(20) NOT NULL,
  PRIMARY KEY (`id_proveedor`,`telefono`),
  CONSTRAINT `proveedor_telefono_ibfk_1` FOREIGN KEY (`id_proveedor`) REFERENCES `proveedor` (`id_proveedor`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- tipo_servicio: Servicios que se ofrecen en la agenda, con duración y sector de atención.
CREATE TABLE `tipo_servicio` (
  `id_tipo_servicio` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(60) NOT NULL,
  `descripcion` varchar(200) NOT NULL,
  `duracion_minutos` int(11) NOT NULL,
  `recurso` varchar(20) NOT NULL,
  `activo` tinyint(4) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_tipo_servicio`),
  UNIQUE KEY `nombre` (`nombre`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- usuario: Datos personales compartidos por clientes y empleados. La cédula se guarda como cadena.
CREATE TABLE `usuario` (
  `activo` TINYINT NOT NULL DEFAULT 1,
  `fecha_baja` DATETIME DEFAULT NULL,
  `calle1` VARCHAR(120) NOT NULL DEFAULT '',
  `calle2` VARCHAR(120) NOT NULL DEFAULT '',
  `version_sesion` INT NOT NULL DEFAULT 1,
  `cedula` varchar(8) NOT NULL,
  `nombre` varchar(50) NOT NULL,
  `apellido` varchar(50) NOT NULL,
  `correo` varchar(150) NOT NULL,
  `domicilio` varchar(120) NOT NULL,
  `barrio` varchar(60) NOT NULL,
  `genero` varchar(20) NOT NULL,
  PRIMARY KEY (`cedula`),
  UNIQUE KEY `correo` (`correo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- usuario_telefono: Cada fila es un teléfono de un usuario; la clave compuesta evita repetir el mismo número.
CREATE TABLE `usuario_telefono` (
  `cedula_usuario` varchar(8) NOT NULL,
  `telefono` varchar(20) NOT NULL,
  PRIMARY KEY (`cedula_usuario`,`telefono`),
  CONSTRAINT `usuario_telefono_ibfk_1` FOREIGN KEY (`cedula_usuario`) REFERENCES `usuario` (`cedula`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- vacuna: Catálogo de vacunas; no representa una aplicación a una mascota.
CREATE TABLE `vacuna` (
  `activo` TINYINT NOT NULL DEFAULT 1,
  `fecha_baja` DATETIME DEFAULT NULL,
  `id_vacuna` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_vacuna` varchar(100) NOT NULL,
  PRIMARY KEY (`id_vacuna`),
  UNIQUE KEY `nombre_vacuna` (`nombre_vacuna`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- carrito_item: Productos y cantidades separados por la cuenta que usa el carrito.
CREATE TABLE `carrito_item` (
  `cedula_usuario` varchar(8) NOT NULL,
  `sku_producto` varchar(40) NOT NULL,
  `cantidad` int(11) NOT NULL,
  PRIMARY KEY (`cedula_usuario`,`sku_producto`),
  KEY `sku_producto` (`sku_producto`),
  CONSTRAINT `carrito_item_ibfk_1` FOREIGN KEY (`cedula_usuario`) REFERENCES `usuario` (`cedula`) ON DELETE CASCADE,
  CONSTRAINT `carrito_item_ibfk_2` FOREIGN KEY (`sku_producto`) REFERENCES `producto` (`sku`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- cliente: Identifica cuáles usuarios son clientes de la clínica.
CREATE TABLE `cliente` (
  `activo` TINYINT NOT NULL DEFAULT 1,
  `fecha_baja` DATETIME DEFAULT NULL,
  `cedula_cliente` varchar(8) NOT NULL,
  `fecha_creacion` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`cedula_cliente`),
  CONSTRAINT `cliente_ibfk_1` FOREIGN KEY (`cedula_cliente`) REFERENCES `usuario` (`cedula`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- empleado: Identifica empleados, cargo, horario y permiso dentro del sistema.
CREATE TABLE `empleado` (
  `activo` TINYINT NOT NULL DEFAULT 1,
  `fecha_baja` DATETIME DEFAULT NULL,
  `cedula_empleado` varchar(8) NOT NULL,
  `cargo` varchar(50) NOT NULL,
  `permiso` varchar(30) NOT NULL,
  `horario` varchar(100) NOT NULL,
  PRIMARY KEY (`cedula_empleado`),
  CONSTRAINT `empleado_ibfk_1` FOREIGN KEY (`cedula_empleado`) REFERENCES `usuario` (`cedula`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- factura: Datos generales del comprobante y su cliente.
CREATE TABLE `factura` (
  `activo` TINYINT NOT NULL DEFAULT 1,
  `fecha_baja` DATETIME DEFAULT NULL,
  `origen` VARCHAR(25) NOT NULL DEFAULT 'Mostrador',
  `estado_pago` VARCHAR(25) NOT NULL DEFAULT 'Registrado',
  `num_factura` int(11) NOT NULL AUTO_INCREMENT,
  `cedula_cliente` varchar(8) NOT NULL,
  `nombre_veterinaria` varchar(100) NOT NULL,
  `fecha_factura` date NOT NULL,
  `rut` varchar(12) NOT NULL,
  `hora` time NOT NULL,
  `metodo_pago` varchar(30) NOT NULL,
  `cuotas` int(11) NOT NULL DEFAULT 1,
  `fecha_creacion` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`num_factura`),
  KEY `cedula_cliente` (`cedula_cliente`),
  CONSTRAINT `factura_ibfk_1` FOREIGN KEY (`cedula_cliente`) REFERENCES `cliente` (`cedula_cliente`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- login: Nombre de acceso y hash de contraseña. No se guarda la contraseña original.
CREATE TABLE `login` (
  `activo` TINYINT NOT NULL DEFAULT 1,
  `fecha_baja` DATETIME DEFAULT NULL,
  `cedula_usuario` varchar(8) NOT NULL,
  `nombre_usuario` varchar(30) NOT NULL,
  `contrasena_hash` varchar(255) NOT NULL,
  PRIMARY KEY (`cedula_usuario`),
  UNIQUE KEY `nombre_usuario` (`nombre_usuario`),
  CONSTRAINT `login_ibfk_1` FOREIGN KEY (`cedula_usuario`) REFERENCES `usuario` (`cedula`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- lote_producto: Cada partida conserva proveedor, cantidades, envío y vencimiento propios.
CREATE TABLE `lote_producto` (
  `activo` TINYINT NOT NULL DEFAULT 1,
  `fecha_baja` DATETIME DEFAULT NULL,
  `fecha_envase` DATE DEFAULT NULL,
  `id_lote_producto` int(11) NOT NULL AUTO_INCREMENT,
  `sku_producto` varchar(40) NOT NULL,
  `id_proveedor` int(11) NOT NULL,
  `numero_lote` varchar(50) NOT NULL,
  `cantidad_recibida` int(11) NOT NULL,
  `cantidad_disponible` int(11) NOT NULL,
  `fecha_envio` date NOT NULL,
  `fecha_vencimiento` date DEFAULT NULL,
  PRIMARY KEY (`id_lote_producto`),
  UNIQUE KEY `sku_producto` (`sku_producto`,`id_proveedor`,`numero_lote`),
  KEY `id_proveedor` (`id_proveedor`),
  CONSTRAINT `lote_producto_ibfk_1` FOREIGN KEY (`sku_producto`) REFERENCES `producto` (`sku`),
  CONSTRAINT `lote_producto_ibfk_2` FOREIGN KEY (`id_proveedor`) REFERENCES `proveedor` (`id_proveedor`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- lote_vacuna: Partida identificada de una vacuna, con proveedor y fecha de vencimiento.
CREATE TABLE `lote_vacuna` (
  `activo` TINYINT NOT NULL DEFAULT 1,
  `fecha_baja` DATETIME DEFAULT NULL,
  `id_lote_vacuna` int(11) NOT NULL AUTO_INCREMENT,
  `id_vacuna` int(11) NOT NULL,
  `id_proveedor` int(11) DEFAULT NULL,
  `numero_lote` varchar(50) NOT NULL,
  `fecha_vencimiento` date NOT NULL,
  PRIMARY KEY (`id_lote_vacuna`),
  UNIQUE KEY `id_vacuna` (`id_vacuna`,`numero_lote`),
  KEY `id_proveedor` (`id_proveedor`),
  CONSTRAINT `lote_vacuna_ibfk_1` FOREIGN KEY (`id_vacuna`) REFERENCES `vacuna` (`id_vacuna`),
  CONSTRAINT `lote_vacuna_ibfk_2` FOREIGN KEY (`id_proveedor`) REFERENCES `proveedor` (`id_proveedor`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- mascota: Paciente de la clínica relacionado con su cliente responsable.
CREATE TABLE `mascota` (
  `activo` TINYINT NOT NULL DEFAULT 1,
  `fecha_baja` DATETIME DEFAULT NULL,
  `id_mascota` int(11) NOT NULL AUTO_INCREMENT,
  `cedula_cliente` varchar(8) NOT NULL,
  `id_microchip` varchar(30) DEFAULT NULL,
  `nombre` varchar(50) NOT NULL,
  `raza` varchar(50) NOT NULL,
  `color` varchar(40) NOT NULL,
  `peso` decimal(6,2) NOT NULL,
  `tipo` varchar(40) NOT NULL,
  `sexo` varchar(20) NOT NULL,
  `fecha_nacimiento` date NOT NULL,
  `fecha_creacion` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id_mascota`),
  UNIQUE KEY `id_microchip` (`id_microchip`),
  KEY `cedula_cliente` (`cedula_cliente`),
  CONSTRAINT `mascota_ibfk_1` FOREIGN KEY (`cedula_cliente`) REFERENCES `cliente` (`cedula_cliente`)
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- mascota_alergia: Alergias generales del paciente, una por registro.
CREATE TABLE `mascota_alergia` (
  `activo` TINYINT NOT NULL DEFAULT 1,
  `fecha_baja` DATETIME DEFAULT NULL,
  `id_alergia` int(11) NOT NULL AUTO_INCREMENT,
  `id_mascota` int(11) NOT NULL,
  `alergia` varchar(100) NOT NULL,
  `observacion` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_alergia`),
  UNIQUE KEY `id_mascota` (`id_mascota`,`alergia`),
  CONSTRAINT `mascota_alergia_ibfk_1` FOREIGN KEY (`id_mascota`) REFERENCES `mascota` (`id_mascota`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- mascota_condicion: Condiciones o enfermedades del paciente, una por registro.
CREATE TABLE `mascota_condicion` (
  `activo` TINYINT NOT NULL DEFAULT 1,
  `fecha_baja` DATETIME DEFAULT NULL,
  `id_condicion` int(11) NOT NULL AUTO_INCREMENT,
  `id_mascota` int(11) NOT NULL,
  `condicion` varchar(100) NOT NULL,
  `observacion` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_condicion`),
  UNIQUE KEY `id_mascota` (`id_mascota`,`condicion`),
  CONSTRAINT `mascota_condicion_ibfk_1` FOREIGN KEY (`id_mascota`) REFERENCES `mascota` (`id_mascota`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- vacunacion: Aplicación de un lote a un paciente, con empleado, fecha, hora y sitio corporal.
CREATE TABLE `vacunacion` (
  `activo` TINYINT NOT NULL DEFAULT 1,
  `fecha_baja` DATETIME DEFAULT NULL,
  `id_vacunacion` int(11) NOT NULL AUTO_INCREMENT,
  `id_mascota` int(11) NOT NULL,
  `id_lote_vacuna` int(11) NOT NULL,
  `cedula_empleado` varchar(8) NOT NULL,
  `sitio_corporal` varchar(80) NOT NULL,
  `fecha_administracion` date NOT NULL,
  `hora_administracion` time NOT NULL,
  `fecha_creacion` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id_vacunacion`),
  KEY `id_mascota` (`id_mascota`),
  KEY `id_lote_vacuna` (`id_lote_vacuna`),
  KEY `cedula_empleado` (`cedula_empleado`),
  CONSTRAINT `vacunacion_ibfk_1` FOREIGN KEY (`id_mascota`) REFERENCES `mascota` (`id_mascota`),
  CONSTRAINT `vacunacion_ibfk_2` FOREIGN KEY (`id_lote_vacuna`) REFERENCES `lote_vacuna` (`id_lote_vacuna`),
  CONSTRAINT `vacunacion_ibfk_3` FOREIGN KEY (`cedula_empleado`) REFERENCES `empleado` (`cedula_empleado`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- antecedente_cirugia: Cirugías anteriores comunicadas o registradas como antecedentes.
CREATE TABLE `antecedente_cirugia` (
  `activo` TINYINT NOT NULL DEFAULT 1,
  `fecha_baja` DATETIME DEFAULT NULL,
  `id_antecedente` int(11) NOT NULL AUTO_INCREMENT,
  `id_mascota` int(11) NOT NULL,
  `tipo_cirugia` varchar(100) NOT NULL,
  `fecha_cirugia` date DEFAULT NULL,
  `observacion` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_antecedente`),
  KEY `id_mascota` (`id_mascota`),
  CONSTRAINT `antecedente_cirugia_ibfk_1` FOREIGN KEY (`id_mascota`) REFERENCES `mascota` (`id_mascota`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- cita: Reserva de un cliente para una mascota, fecha, hora y tipo de atención.
CREATE TABLE `cita` (
  `activo` TINYINT NOT NULL DEFAULT 1,
  `fecha_baja` DATETIME DEFAULT NULL,
  `cedula_profesional` VARCHAR(8) DEFAULT NULL,
  `estado_atencion` VARCHAR(25) NOT NULL DEFAULT 'Sin llegada',
  `id_cita` int(11) NOT NULL AUTO_INCREMENT,
  `cedula_cliente` varchar(8) NOT NULL,
  `id_mascota` int(11) NOT NULL,
  `fecha` date NOT NULL,
  `hora` time NOT NULL,
  `estatus` varchar(25) NOT NULL,
  `motivo` varchar(200) NOT NULL,
  `id_tipo_servicio` int(11) DEFAULT NULL,
  `duracion_minutos` int(11) NOT NULL DEFAULT 30,
  `hora_llegada` time DEFAULT NULL,
  `origen` varchar(20) NOT NULL DEFAULT 'Agenda',
  `tipo_servicio` varchar(20) NOT NULL DEFAULT 'consulta',
  `fecha_creacion` datetime DEFAULT current_timestamp(),
  -- El inicio real permite medir la espera; los registros anteriores conservan NULL.
  `fecha_inicio_atencion` datetime DEFAULT NULL,
  PRIMARY KEY (`id_cita`),
  KEY `cedula_cliente` (`cedula_cliente`),
  KEY `id_mascota` (`id_mascota`),
  KEY `id_tipo_servicio` (`id_tipo_servicio`),
  CONSTRAINT `cita_ibfk_1` FOREIGN KEY (`cedula_cliente`) REFERENCES `cliente` (`cedula_cliente`),
  CONSTRAINT `cita_ibfk_2` FOREIGN KEY (`id_mascota`) REFERENCES `mascota` (`id_mascota`),
  CONSTRAINT `cita_ibfk_3` FOREIGN KEY (`id_tipo_servicio`) REFERENCES `tipo_servicio` (`id_tipo_servicio`)
) ENGINE=InnoDB AUTO_INCREMENT=40 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- historia_clinica: Ficha principal del paciente y estado de castración.
CREATE TABLE `historia_clinica` (
  `activo` TINYINT NOT NULL DEFAULT 1,
  `fecha_baja` DATETIME DEFAULT NULL,
  `id_mascota` int(11) NOT NULL,
  `tiene_castrado` tinyint(4) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_mascota`),
  CONSTRAINT `historia_clinica_ibfk_1` FOREIGN KEY (`id_mascota`) REFERENCES `mascota` (`id_mascota`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- servicio: Atención realizada. id_cita permite NULL si el paciente llegó sin reserva.
CREATE TABLE `servicio` (
  `activo` TINYINT NOT NULL DEFAULT 1,
  `fecha_baja` DATETIME DEFAULT NULL,
  `id_servicio` int(11) NOT NULL AUTO_INCREMENT,
  `id_cita` int(11) DEFAULT NULL,
  `cedula_empleado` varchar(8) NOT NULL,
  `precio` decimal(10,2) NOT NULL,
  `fecha_realizacion` date NOT NULL,
  `duracion_minutos` int(11) NOT NULL,
  `observacion` varchar(255) DEFAULT NULL,
  `id_mascota` int(11) NOT NULL,
  `fecha_creacion` datetime DEFAULT current_timestamp(),
  `estado_servicio` varchar(20) NOT NULL DEFAULT 'Finalizado',
  PRIMARY KEY (`id_servicio`),
  KEY `id_cita` (`id_cita`),
  KEY `cedula_empleado` (`cedula_empleado`),
  KEY `id_mascota` (`id_mascota`),
  CONSTRAINT `servicio_ibfk_1` FOREIGN KEY (`id_cita`) REFERENCES `cita` (`id_cita`),
  CONSTRAINT `servicio_ibfk_2` FOREIGN KEY (`cedula_empleado`) REFERENCES `empleado` (`cedula_empleado`),
  CONSTRAINT `servicio_ibfk_3` FOREIGN KEY (`id_mascota`) REFERENCES `mascota` (`id_mascota`)
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- atencion_servicio: Atenciones de cada servicio, sin columnas numeradas de repetición.
CREATE TABLE `atencion_servicio` (
  `activo` TINYINT NOT NULL DEFAULT 1,
  `fecha_baja` DATETIME DEFAULT NULL,
  `id_atencion` int(11) NOT NULL AUTO_INCREMENT,
  `id_servicio` int(11) NOT NULL,
  `atencion_realizada` varchar(200) NOT NULL,
  PRIMARY KEY (`id_atencion`),
  UNIQUE KEY `id_servicio` (`id_servicio`,`atencion_realizada`),
  CONSTRAINT `atencion_servicio_ibfk_1` FOREIGN KEY (`id_servicio`) REFERENCES `servicio` (`id_servicio`)
) ENGINE=InnoDB AUTO_INCREMENT=67 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- detalle_factura: Líneas de factura. Cada línea contiene producto o servicio y su importe.
CREATE TABLE `detalle_factura` (
  `activo` TINYINT NOT NULL DEFAULT 1,
  `fecha_baja` DATETIME DEFAULT NULL,
  `metodo_pago` VARCHAR(30) NOT NULL DEFAULT '',
  `cuotas` INT NOT NULL DEFAULT 1,
  `id_detalle` int(11) NOT NULL AUTO_INCREMENT,
  `num_factura` int(11) NOT NULL,
  `sku_producto` varchar(40) DEFAULT NULL,
  `id_servicio` int(11) DEFAULT NULL,
  `cantidad` decimal(10,2) NOT NULL DEFAULT 1.00,
  `detalle` varchar(200) NOT NULL,
  `precio_unitario` decimal(12,4) NOT NULL,
  `iva` decimal(5,2) NOT NULL,
  `total_linea` decimal(12,2) NOT NULL,
  PRIMARY KEY (`id_detalle`),
  KEY `num_factura` (`num_factura`,`sku_producto`),
  KEY `id_servicio` (`id_servicio`),
  KEY `sku_producto` (`sku_producto`),
  CONSTRAINT `detalle_factura_ibfk_1` FOREIGN KEY (`num_factura`) REFERENCES `factura` (`num_factura`),
  CONSTRAINT `detalle_factura_ibfk_2` FOREIGN KEY (`sku_producto`) REFERENCES `producto` (`sku`),
  CONSTRAINT `detalle_factura_ibfk_3` FOREIGN KEY (`id_servicio`) REFERENCES `servicio` (`id_servicio`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- s_acicalamiento: Especialización de servicio con observaciones específicas de peluquería.
CREATE TABLE `s_acicalamiento` (
  `ansioso` TINYINT NOT NULL DEFAULT 0,
  `id_servicio` int(11) NOT NULL,
  `alergias_observadas` varchar(200) DEFAULT NULL,
  `descubrimientos` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_servicio`),
  CONSTRAINT `s_acicalamiento_ibfk_1` FOREIGN KEY (`id_servicio`) REFERENCES `servicio` (`id_servicio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- s_cirugia: Especialización de servicio con el tipo de cirugía.
CREATE TABLE `s_cirugia` (
  `id_servicio` int(11) NOT NULL,
  `tipo_cirugia` varchar(100) NOT NULL,
  PRIMARY KEY (`id_servicio`),
  CONSTRAINT `s_cirugia_ibfk_1` FOREIGN KEY (`id_servicio`) REFERENCES `servicio` (`id_servicio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- s_consulta: Especialización de servicio con el tipo de consulta.
CREATE TABLE `s_consulta` (
  `id_servicio` int(11) NOT NULL,
  `tipo_consulta` varchar(80) NOT NULL,
  PRIMARY KEY (`id_servicio`),
  CONSTRAINT `s_consulta_ibfk_1` FOREIGN KEY (`id_servicio`) REFERENCES `servicio` (`id_servicio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- s_guarderia: Especialización de servicio con ingreso, salida y datos de la estadía.
CREATE TABLE `s_guarderia` (
  `id_servicio` int(11) NOT NULL,
  `fecha_hora_ingreso` datetime NOT NULL,
  `fecha_hora_salida` datetime DEFAULT NULL,
  `estado_estadia` varchar(30) NOT NULL,
  `cantidad_animales` int(11) NOT NULL,
  `espacios_disponibles` int(11) NOT NULL,
  PRIMARY KEY (`id_servicio`),
  CONSTRAINT `s_guarderia_ibfk_1` FOREIGN KEY (`id_servicio`) REFERENCES `servicio` (`id_servicio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Funciones nuevas del documento. Las claves de usuarios se conservan al dar de baja.
CREATE TABLE IF NOT EXISTS bitacora (
    id_log BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    cedula_usuario VARCHAR(8) DEFAULT NULL,
    accion VARCHAR(60) NOT NULL,
    contenido VARCHAR(1000) NOT NULL,
    tabla_registro VARCHAR(50) DEFAULT NULL,
    id_registro VARCHAR(50) DEFAULT NULL,
    fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    url VARCHAR(512) NOT NULL,
    ip VARCHAR(45) NOT NULL,
    INDEX fecha_log (fecha), INDEX usuario_log (cedula_usuario, fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notificacion (
    id_notificacion BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    cedula_destino VARCHAR(8) NOT NULL,
    evento VARCHAR(160) NOT NULL,
    titulo VARCHAR(120) NOT NULL,
    contenido VARCHAR(500) NOT NULL,
    enlace VARCHAR(200) NOT NULL,
    fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    leida TINYINT NOT NULL DEFAULT 0,
    UNIQUE KEY aviso_unico (cedula_destino, evento),
    INDEX avisos_usuario (cedula_destino, leida, fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS recuperacion_clave (
    id_recuperacion BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    cedula_usuario VARCHAR(8) NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    vence DATETIME NOT NULL,
    usado TINYINT NOT NULL DEFAULT 0,
    creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX solicitudes_usuario (cedula_usuario, creado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS movimiento_stock (
    id_movimiento BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_lote_producto INT NOT NULL,
    id_detalle INT DEFAULT NULL,
    tipo VARCHAR(25) NOT NULL,
    cantidad INT NOT NULL,
    motivo VARCHAR(200) NOT NULL,
    cedula_usuario VARCHAR(8) DEFAULT NULL,
    fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX lote_movimientos (id_lote_producto, fecha), INDEX linea_movimientos (id_detalle),
    FOREIGN KEY (id_lote_producto) REFERENCES lote_producto(id_lote_producto),
    FOREIGN KEY (id_detalle) REFERENCES detalle_factura(id_detalle)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tarea_programada (
    nombre VARCHAR(60) NOT NULL PRIMARY KEY,
    ultima_ejecucion DATETIME DEFAULT NULL,
    ultimo_exito DATETIME DEFAULT NULL,
    estado VARCHAR(20) NOT NULL DEFAULT 'Pendiente',
    detalle VARCHAR(300) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS version_esquema (
    version INT NOT NULL PRIMARY KEY,
    aplicada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT IGNORE INTO version_esquema(version) VALUES (2),(3);









-- Datos sintéticos para la presentación académica. No son historias ni identidades reales.

-- Las fechas relativas mantienen útiles las citas y alertas al instalar en una base vacía.
START TRANSACTION;
SET @hoy = CURDATE();
SET @lunes = DATE_SUB(@hoy, INTERVAL WEEKDAY(@hoy) DAY);
SET @atencion = IF(WEEKDAY(@hoy)=6, DATE_ADD(@hoy, INTERVAL 1 DAY), @hoy);

-- Usuarios y acceso: diez empleados de siete roles y doce clientes con credenciales propias.
INSERT INTO `usuario` (`cedula`, `nombre`, `apellido`, `correo`, `domicilio`, `barrio`, `genero`, `calle1`, `calle2`) VALUES ('11111111', 'Martín', 'Sienra', 'administrador@example.com', 'Av. Artigas 1436', 'Centro', 'no_especifica', 'Rivera', 'Sarandí');
INSERT INTO `usuario_telefono` (`cedula_usuario`, `telefono`) VALUES ('11111111', '091812060');
INSERT INTO `empleado` (`cedula_empleado`, `cargo`, `permiso`, `horario`) VALUES ('11111111', 'Administrador', 'administrador', 'Lun a vie 08:30-12:30 y 15:00-19:00; sáb 09:00-13:00');
INSERT INTO `login` (`cedula_usuario`, `nombre_usuario`, `contrasena_hash`) VALUES ('11111111', 'administrador', '$2y$10$SOs5tSgWYltDrjCHPx3GiO9LZ1HlzcXKCN6oP.uzx18fzZU/cZJje');
INSERT INTO `usuario` (`cedula`, `nombre`, `apellido`, `correo`, `domicilio`, `barrio`, `genero`, `calle1`, `calle2`) VALUES ('48271635', 'Camila', 'Méndez', 'recepcionista@example.com', 'Lavalleja 582', 'Prado', 'no_especifica', 'Treinta y Tres', 'Colón');
INSERT INTO `usuario_telefono` (`cedula_usuario`, `telefono`) VALUES ('48271635', '091812431');
INSERT INTO `empleado` (`cedula_empleado`, `cargo`, `permiso`, `horario`) VALUES ('48271635', 'Recepcionista', 'recepcionista', 'Lun a vie 08:30-12:30 y 15:00-19:00; sáb 09:00-13:00');
INSERT INTO `login` (`cedula_usuario`, `nombre_usuario`, `contrasena_hash`) VALUES ('48271635', 'recepcionista', '$2y$10$2tD2QK1zD/CxecPIthTuTeHafrxL5Sr2ZChQEUvl3htxtIH9/v1kO');
INSERT INTO `usuario` (`cedula`, `nombre`, `apellido`, `correo`, `domicilio`, `barrio`, `genero`, `calle1`, `calle2`) VALUES ('51628479', 'Natalia', 'Suárez', 'recepcionista2@example.com', '18 de Julio 924', 'Centro', 'no_especifica', 'Rincón', 'Ituzaingó');
INSERT INTO `usuario_telefono` (`cedula_usuario`, `telefono`) VALUES ('51628479', '091812802');
INSERT INTO `empleado` (`cedula_empleado`, `cargo`, `permiso`, `horario`) VALUES ('51628479', 'Recepcionista', 'recepcionista', 'Lun a vie 08:30-12:30 y 15:00-19:00; sáb 09:00-13:00');
INSERT INTO `login` (`cedula_usuario`, `nombre_usuario`, `contrasena_hash`) VALUES ('51628479', 'recepcionista2', '$2y$10$2tD2QK1zD/CxecPIthTuTeHafrxL5Sr2ZChQEUvl3htxtIH9/v1kO');
INSERT INTO `usuario` (`cedula`, `nombre`, `apellido`, `correo`, `domicilio`, `barrio`, `genero`, `calle1`, `calle2`) VALUES ('43862517', 'Valentina', 'Acosta', 'veterinario1@example.com', 'Rivera 1765', 'Las Acacias', 'no_especifica', 'Zorrilla de San Martín', 'Lavalleja');
INSERT INTO `usuario_telefono` (`cedula_usuario`, `telefono`) VALUES ('43862517', '091813173');
INSERT INTO `empleado` (`cedula_empleado`, `cargo`, `permiso`, `horario`) VALUES ('43862517', 'Veterinario', 'veterinario', 'Lun a vie 08:30-12:30 y 15:00-19:00; sáb 09:00-13:00');
INSERT INTO `login` (`cedula_usuario`, `nombre_usuario`, `contrasena_hash`) VALUES ('43862517', 'veterinario1', '$2y$10$SDy6DNU66JqgMd7P5tZmEu.eN4VMupVYujbbAw9x6wQSSTp5o91bi');
INSERT INTO `usuario` (`cedula`, `nombre`, `apellido`, `correo`, `domicilio`, `barrio`, `genero`, `calle1`, `calle2`) VALUES ('46281539', 'Nicolás', 'Cabrera', 'veterinario2@example.com', 'Sarandí 715', 'La Estación', 'no_especifica', 'Florida', 'Colón');
INSERT INTO `usuario_telefono` (`cedula_usuario`, `telefono`) VALUES ('46281539', '091813544');
INSERT INTO `empleado` (`cedula_empleado`, `cargo`, `permiso`, `horario`) VALUES ('46281539', 'Veterinario', 'veterinario', 'Lun a vie 08:30-12:30 y 15:00-19:00; sáb 09:00-13:00');
INSERT INTO `login` (`cedula_usuario`, `nombre_usuario`, `contrasena_hash`) VALUES ('46281539', 'veterinario2', '$2y$10$SDy6DNU66JqgMd7P5tZmEu.eN4VMupVYujbbAw9x6wQSSTp5o91bi');
INSERT INTO `usuario` (`cedula`, `nombre`, `apellido`, `correo`, `domicilio`, `barrio`, `genero`, `calle1`, `calle2`) VALUES ('52741683', 'Florencia', 'Bentancur', 'peluquero1@example.com', 'Dr. Luis A. de Herrera 1182', 'Parque', 'no_especifica', 'Paysandú', 'Durazno');
INSERT INTO `usuario_telefono` (`cedula_usuario`, `telefono`) VALUES ('52741683', '091813915');
INSERT INTO `empleado` (`cedula_empleado`, `cargo`, `permiso`, `horario`) VALUES ('52741683', 'Peluquero', 'peluquero', 'Lun a vie 08:30-12:30 y 15:00-19:00; sáb 09:00-13:00');
INSERT INTO `login` (`cedula_usuario`, `nombre_usuario`, `contrasena_hash`) VALUES ('52741683', 'peluquero1', '$2y$10$iTVfeS5/ZkgFc2NcxzxQh.V.PMSa6T34DbX.thUgl6PCEDGytk0Gy');
INSERT INTO `usuario` (`cedula`, `nombre`, `apellido`, `correo`, `domicilio`, `barrio`, `genero`, `calle1`, `calle2`) VALUES ('53918426', 'Santiago', 'Molina', 'peluquero2@example.com', 'Av. Artigas 1436', 'Centro', 'no_especifica', 'Rivera', 'Sarandí');
INSERT INTO `usuario_telefono` (`cedula_usuario`, `telefono`) VALUES ('53918426', '091814286');
INSERT INTO `empleado` (`cedula_empleado`, `cargo`, `permiso`, `horario`) VALUES ('53918426', 'Peluquero', 'peluquero', 'Lun a vie 08:30-12:30 y 15:00-19:00; sáb 09:00-13:00');
INSERT INTO `login` (`cedula_usuario`, `nombre_usuario`, `contrasena_hash`) VALUES ('53918426', 'peluquero2', '$2y$10$iTVfeS5/ZkgFc2NcxzxQh.V.PMSa6T34DbX.thUgl6PCEDGytk0Gy');
INSERT INTO `usuario` (`cedula`, `nombre`, `apellido`, `correo`, `domicilio`, `barrio`, `genero`, `calle1`, `calle2`) VALUES ('50182746', 'Paula', 'Olivera', 'tecnico@example.com', 'Lavalleja 582', 'Prado', 'no_especifica', 'Treinta y Tres', 'Colón');
INSERT INTO `usuario_telefono` (`cedula_usuario`, `telefono`) VALUES ('50182746', '091814657');
INSERT INTO `empleado` (`cedula_empleado`, `cargo`, `permiso`, `horario`) VALUES ('50182746', 'Técnico de guardería', 'tecnico', 'Lun a vie 08:30-12:30 y 15:00-19:00; sáb 09:00-13:00');
INSERT INTO `login` (`cedula_usuario`, `nombre_usuario`, `contrasena_hash`) VALUES ('50182746', 'tecnico', '$2y$10$Fn9kCV9i.rP0ZDyDMW55ludCbXDppU3vAMejQ3hA5azNnfNPFI.86');
INSERT INTO `usuario` (`cedula`, `nombre`, `apellido`, `correo`, `domicilio`, `barrio`, `genero`, `calle1`, `calle2`) VALUES ('47621385', 'Joaquín', 'Ferreira', 'stock@example.com', '18 de Julio 924', 'Centro', 'no_especifica', 'Rincón', 'Ituzaingó');
INSERT INTO `usuario_telefono` (`cedula_usuario`, `telefono`) VALUES ('47621385', '091815028');
INSERT INTO `empleado` (`cedula_empleado`, `cargo`, `permiso`, `horario`) VALUES ('47621385', 'Encargado de stock', 'stock', 'Lun a vie 08:30-12:30 y 15:00-19:00; sáb 09:00-13:00');
INSERT INTO `login` (`cedula_usuario`, `nombre_usuario`, `contrasena_hash`) VALUES ('47621385', 'stock', '$2y$10$xpCEVfngaUBRrK.khgUKiOvhxQNVE78p5WaO0CtonnPX41H91R2G2');
INSERT INTO `usuario` (`cedula`, `nombre`, `apellido`, `correo`, `domicilio`, `barrio`, `genero`, `calle1`, `calle2`) VALUES ('48973216', 'Agustín', 'Ramos', 'soporte@example.com', 'Rivera 1765', 'Las Acacias', 'no_especifica', 'Zorrilla de San Martín', 'Lavalleja');
INSERT INTO `usuario_telefono` (`cedula_usuario`, `telefono`) VALUES ('48973216', '091815399');
INSERT INTO `empleado` (`cedula_empleado`, `cargo`, `permiso`, `horario`) VALUES ('48973216', 'Soporte técnico', 'soporte', 'Lun a vie 08:30-12:30 y 15:00-19:00; sáb 09:00-13:00');
INSERT INTO `login` (`cedula_usuario`, `nombre_usuario`, `contrasena_hash`) VALUES ('48973216', 'soporte', '$2y$10$NUlLW0A4YawsBapFX4Eu7uiFshJ8/VXHPcGuRah428/Y.n5ygN..K');
INSERT INTO `usuario` (`cedula`, `nombre`, `apellido`, `correo`, `domicilio`, `barrio`, `genero`, `calle1`, `calle2`) VALUES ('90000001', 'Lucía', 'Pereira', 'lucia@example.com', 'Sarandí 715', 'La Estación', 'no_especifica', 'Florida', 'Colón');
INSERT INTO `usuario_telefono` (`cedula_usuario`, `telefono`) VALUES ('90000001', '091815770');
INSERT INTO `cliente` (`cedula_cliente`, `fecha_creacion`) VALUES ('90000001', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -230 DAY), '09:00:00'));
INSERT INTO `login` (`cedula_usuario`, `nombre_usuario`, `contrasena_hash`) VALUES ('90000001', 'lucia', '$2y$10$zmJG8I1K3czCX421weal/.v1B6yOOctAdjapvLkg3TYY0TZmSOnjC');
INSERT INTO `usuario` (`cedula`, `nombre`, `apellido`, `correo`, `domicilio`, `barrio`, `genero`, `calle1`, `calle2`) VALUES ('90000002', 'Diego', 'Silva', 'diego@example.com', 'Dr. Luis A. de Herrera 1182', 'Parque', 'no_especifica', 'Paysandú', 'Durazno');
INSERT INTO `usuario_telefono` (`cedula_usuario`, `telefono`) VALUES ('90000002', '091816141');
INSERT INTO `cliente` (`cedula_cliente`, `fecha_creacion`) VALUES ('90000002', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -229 DAY), '09:00:00'));
INSERT INTO `login` (`cedula_usuario`, `nombre_usuario`, `contrasena_hash`) VALUES ('90000002', 'diego', '$2y$10$R32eMdxKOwGTF6JtokurgODncAxa1kFjmngqLAqoxz/xFuLotr.EO');
INSERT INTO `usuario` (`cedula`, `nombre`, `apellido`, `correo`, `domicilio`, `barrio`, `genero`, `calle1`, `calle2`) VALUES ('90000003', 'Sofía', 'Rodríguez', 'sofia@example.com', 'Av. Artigas 1436', 'Centro', 'no_especifica', 'Rivera', 'Sarandí');
INSERT INTO `usuario_telefono` (`cedula_usuario`, `telefono`) VALUES ('90000003', '091816512');
INSERT INTO `cliente` (`cedula_cliente`, `fecha_creacion`) VALUES ('90000003', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -228 DAY), '09:00:00'));
INSERT INTO `login` (`cedula_usuario`, `nombre_usuario`, `contrasena_hash`) VALUES ('90000003', 'sofia', '$2y$10$Dw39/WifTGdKRPqY8U2Fke9Wlc9gsMOLrDXIT.Fg8Q7DI6V5iONvK');
INSERT INTO `usuario` (`cedula`, `nombre`, `apellido`, `correo`, `domicilio`, `barrio`, `genero`, `calle1`, `calle2`) VALUES ('45819327', 'Gabriel', 'Fernández', 'cliente1@example.com', 'Lavalleja 582', 'Prado', 'no_especifica', 'Treinta y Tres', 'Colón');
INSERT INTO `usuario_telefono` (`cedula_usuario`, `telefono`) VALUES ('45819327', '091816883');
INSERT INTO `cliente` (`cedula_cliente`, `fecha_creacion`) VALUES ('45819327', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -227 DAY), '09:00:00'));
INSERT INTO `login` (`cedula_usuario`, `nombre_usuario`, `contrasena_hash`) VALUES ('45819327', 'cliente1', '$2y$10$nImRAsWQ4aXjTbApLt91.eGm3clu5/Qc0LEUw5G27qDGwfQkRTrFi');
INSERT INTO `usuario` (`cedula`, `nombre`, `apellido`, `correo`, `domicilio`, `barrio`, `genero`, `calle1`, `calle2`) VALUES ('49328761', 'Mariana', 'López', 'cliente2@example.com', '18 de Julio 924', 'Centro', 'no_especifica', 'Rincón', 'Ituzaingó');
INSERT INTO `usuario_telefono` (`cedula_usuario`, `telefono`) VALUES ('49328761', '091817254');
INSERT INTO `cliente` (`cedula_cliente`, `fecha_creacion`) VALUES ('49328761', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -226 DAY), '09:00:00'));
INSERT INTO `login` (`cedula_usuario`, `nombre_usuario`, `contrasena_hash`) VALUES ('49328761', 'cliente2', '$2y$10$nImRAsWQ4aXjTbApLt91.eGm3clu5/Qc0LEUw5G27qDGwfQkRTrFi');
INSERT INTO `usuario` (`cedula`, `nombre`, `apellido`, `correo`, `domicilio`, `barrio`, `genero`, `calle1`, `calle2`) VALUES ('51846329', 'Federico', 'Castro', 'cliente3@example.com', 'Rivera 1765', 'Las Acacias', 'no_especifica', 'Zorrilla de San Martín', 'Lavalleja');
INSERT INTO `usuario_telefono` (`cedula_usuario`, `telefono`) VALUES ('51846329', '091817625');
INSERT INTO `cliente` (`cedula_cliente`, `fecha_creacion`) VALUES ('51846329', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -225 DAY), '09:00:00'));
INSERT INTO `login` (`cedula_usuario`, `nombre_usuario`, `contrasena_hash`) VALUES ('51846329', 'cliente3', '$2y$10$nImRAsWQ4aXjTbApLt91.eGm3clu5/Qc0LEUw5G27qDGwfQkRTrFi');
INSERT INTO `usuario` (`cedula`, `nombre`, `apellido`, `correo`, `domicilio`, `barrio`, `genero`, `calle1`, `calle2`) VALUES ('47193825', 'Carolina', 'Duarte', 'cliente4@example.com', 'Sarandí 715', 'La Estación', 'no_especifica', 'Florida', 'Colón');
INSERT INTO `usuario_telefono` (`cedula_usuario`, `telefono`) VALUES ('47193825', '091817996');
INSERT INTO `cliente` (`cedula_cliente`, `fecha_creacion`) VALUES ('47193825', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -224 DAY), '09:00:00'));
INSERT INTO `login` (`cedula_usuario`, `nombre_usuario`, `contrasena_hash`) VALUES ('47193825', 'cliente4', '$2y$10$nImRAsWQ4aXjTbApLt91.eGm3clu5/Qc0LEUw5G27qDGwfQkRTrFi');
INSERT INTO `usuario` (`cedula`, `nombre`, `apellido`, `correo`, `domicilio`, `barrio`, `genero`, `calle1`, `calle2`) VALUES ('52617348', 'Andrés', 'Varela', 'cliente5@example.com', 'Dr. Luis A. de Herrera 1182', 'Parque', 'no_especifica', 'Paysandú', 'Durazno');
INSERT INTO `usuario_telefono` (`cedula_usuario`, `telefono`) VALUES ('52617348', '091818367');
INSERT INTO `cliente` (`cedula_cliente`, `fecha_creacion`) VALUES ('52617348', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -223 DAY), '09:00:00'));
INSERT INTO `login` (`cedula_usuario`, `nombre_usuario`, `contrasena_hash`) VALUES ('52617348', 'cliente5', '$2y$10$nImRAsWQ4aXjTbApLt91.eGm3clu5/Qc0LEUw5G27qDGwfQkRTrFi');
INSERT INTO `usuario` (`cedula`, `nombre`, `apellido`, `correo`, `domicilio`, `barrio`, `genero`, `calle1`, `calle2`) VALUES ('40958271', 'Patricia', 'Correa', 'cliente6@example.com', 'Av. Artigas 1436', 'Centro', 'no_especifica', 'Rivera', 'Sarandí');
INSERT INTO `usuario_telefono` (`cedula_usuario`, `telefono`) VALUES ('40958271', '091818738');
INSERT INTO `cliente` (`cedula_cliente`, `fecha_creacion`) VALUES ('40958271', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -222 DAY), '09:00:00'));
INSERT INTO `login` (`cedula_usuario`, `nombre_usuario`, `contrasena_hash`) VALUES ('40958271', 'cliente6', '$2y$10$nImRAsWQ4aXjTbApLt91.eGm3clu5/Qc0LEUw5G27qDGwfQkRTrFi');
INSERT INTO `usuario` (`cedula`, `nombre`, `apellido`, `correo`, `domicilio`, `barrio`, `genero`, `calle1`, `calle2`) VALUES ('48612953', 'Bruno', 'González', 'cliente7@example.com', 'Lavalleja 582', 'Prado', 'no_especifica', 'Treinta y Tres', 'Colón');
INSERT INTO `usuario_telefono` (`cedula_usuario`, `telefono`) VALUES ('48612953', '091819109');
INSERT INTO `cliente` (`cedula_cliente`, `fecha_creacion`) VALUES ('48612953', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -221 DAY), '09:00:00'));
INSERT INTO `login` (`cedula_usuario`, `nombre_usuario`, `contrasena_hash`) VALUES ('48612953', 'cliente7', '$2y$10$nImRAsWQ4aXjTbApLt91.eGm3clu5/Qc0LEUw5G27qDGwfQkRTrFi');
INSERT INTO `usuario` (`cedula`, `nombre`, `apellido`, `correo`, `domicilio`, `barrio`, `genero`, `calle1`, `calle2`) VALUES ('53271649', 'Daniela', 'Torres', 'cliente8@example.com', '18 de Julio 924', 'Centro', 'no_especifica', 'Rincón', 'Ituzaingó');
INSERT INTO `usuario_telefono` (`cedula_usuario`, `telefono`) VALUES ('53271649', '091819480');
INSERT INTO `cliente` (`cedula_cliente`, `fecha_creacion`) VALUES ('53271649', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -220 DAY), '09:00:00'));
INSERT INTO `login` (`cedula_usuario`, `nombre_usuario`, `contrasena_hash`) VALUES ('53271649', 'cliente8', '$2y$10$nImRAsWQ4aXjTbApLt91.eGm3clu5/Qc0LEUw5G27qDGwfQkRTrFi');
INSERT INTO `usuario` (`cedula`, `nombre`, `apellido`, `correo`, `domicilio`, `barrio`, `genero`, `calle1`, `calle2`) VALUES ('45729318', 'Rodrigo', 'Medina', 'cliente9@example.com', 'Rivera 1765', 'Las Acacias', 'no_especifica', 'Zorrilla de San Martín', 'Lavalleja');
INSERT INTO `usuario_telefono` (`cedula_usuario`, `telefono`) VALUES ('45729318', '091819851');
INSERT INTO `cliente` (`cedula_cliente`, `fecha_creacion`) VALUES ('45729318', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -219 DAY), '09:00:00'));
INSERT INTO `login` (`cedula_usuario`, `nombre_usuario`, `contrasena_hash`) VALUES ('45729318', 'cliente9', '$2y$10$nImRAsWQ4aXjTbApLt91.eGm3clu5/Qc0LEUw5G27qDGwfQkRTrFi');

-- Proveedores y sus teléfonos. Datos de contacto sintéticos, sin envíos de correo.
INSERT INTO `proveedor` (`id_proveedor`, `nombre`, `correo`) VALUES (1, 'Distribuidora del Este', 'ventas1@example.com');
INSERT INTO `proveedor_telefono` (`id_proveedor`, `telefono`) VALUES (1, '24712137');
INSERT INTO `proveedor` (`id_proveedor`, `nombre`, `correo`) VALUES (2, 'Nutrición Animal del Sur', 'ventas2@example.com');
INSERT INTO `proveedor_telefono` (`id_proveedor`, `telefono`) VALUES (2, '24712274');
INSERT INTO `proveedor` (`id_proveedor`, `nombre`, `correo`) VALUES (3, 'Insumos Veterinarios del Plata', 'ventas3@example.com');
INSERT INTO `proveedor_telefono` (`id_proveedor`, `telefono`) VALUES (3, '24712411');
INSERT INTO `proveedor` (`id_proveedor`, `nombre`, `correo`) VALUES (4, 'Mascotas del Litoral', 'ventas4@example.com');
INSERT INTO `proveedor_telefono` (`id_proveedor`, `telefono`) VALUES (4, '24712548');
INSERT INTO `proveedor` (`id_proveedor`, `nombre`, `correo`) VALUES (5, 'Sanidad Animal Oriental', 'ventas5@example.com');
INSERT INTO `proveedor_telefono` (`id_proveedor`, `telefono`) VALUES (5, '24712685');
INSERT INTO `proveedor` (`id_proveedor`, `nombre`, `correo`) VALUES (6, 'Accesorios Huellitas', 'ventas6@example.com');
INSERT INTO `proveedor_telefono` (`id_proveedor`, `telefono`) VALUES (6, '24712822');

-- Cinco servicios conservan los identificadores usados por la agenda.
INSERT INTO `tipo_servicio` (`id_tipo_servicio`, `nombre`, `descripcion`, `duracion_minutos`, `recurso`) VALUES (1, 'Consulta general', 'Control clínico y revisión del estado general.', 30, 'veterinario');
INSERT INTO `tipo_servicio` (`id_tipo_servicio`, `nombre`, `descripcion`, `duracion_minutos`, `recurso`) VALUES (2, 'Vacunación', 'Aplicación y registro del plan sanitario.', 20, 'veterinario');
INSERT INTO `tipo_servicio` (`id_tipo_servicio`, `nombre`, `descripcion`, `duracion_minutos`, `recurso`) VALUES (3, 'Control posoperatorio', 'Seguimiento de la recuperación y revisión de la herida.', 20, 'veterinario');
INSERT INTO `tipo_servicio` (`id_tipo_servicio`, `nombre`, `descripcion`, `duracion_minutos`, `recurso`) VALUES (4, 'Acicalamiento', 'Baño, corte e higiene según el pelaje.', 90, 'peluqueria');
INSERT INTO `tipo_servicio` (`id_tipo_servicio`, `nombre`, `descripcion`, `duracion_minutos`, `recurso`) VALUES (5, 'Cirugía', 'Intervención programada con evaluación previa.', 120, 'veterinario');

-- Catálogo e inventario. Los movimientos se insertan después de sus líneas de factura.
INSERT INTO `producto` (`sku`, `nombre`, `precio`, `descripcion`, `stock_minimo`, `activo`, `fecha_baja`) VALUES ('ALI-CAN-ADU-15', 'Alimento canino adulto 15 kg', 1890, 'Alimento seco completo para perros adultos. Bolsa de 15 kg.', 5, 1, NULL);
INSERT INTO `producto` (`sku`, `nombre`, `precio`, `descripcion`, `stock_minimo`, `activo`, `fecha_baja`) VALUES ('ALI-CAN-CACH-3', 'Alimento para cachorros 3 kg', 690, 'Alimento seco para la etapa de crecimiento. Bolsa de 3 kg.', 5, 1, NULL);
INSERT INTO `producto` (`sku`, `nombre`, `precio`, `descripcion`, `stock_minimo`, `activo`, `fecha_baja`) VALUES ('ALI-FEL-ADU-3', 'Alimento felino adulto 3 kg', 820, 'Alimento seco completo para gatos adultos. Bolsa de 3 kg.', 5, 1, NULL);
INSERT INTO `producto` (`sku`, `nombre`, `precio`, `descripcion`, `stock_minimo`, `activo`, `fecha_baja`) VALUES ('ALI-FEL-EST-3', 'Alimento felino esterilizado 3 kg', 980, 'Alimento seco para gatos adultos esterilizados. Bolsa de 3 kg.', 5, 1, NULL);
INSERT INTO `producto` (`sku`, `nombre`, `precio`, `descripcion`, `stock_minimo`, `activo`, `fecha_baja`) VALUES ('ALI-CAN-SEN-8', 'Alimento canino sénior 8 kg', 1640, 'Alimento seco para perros mayores. Bolsa de 8 kg.', 5, 1, NULL);
INSERT INTO `producto` (`sku`, `nombre`, `precio`, `descripcion`, `stock_minimo`, `activo`, `fecha_baja`) VALUES ('SNK-CAN-200', 'Bocaditos caninos 200 g', 210, 'Premios de textura crocante. Envase de 200 g.', 5, 1, NULL);
INSERT INTO `producto` (`sku`, `nombre`, `precio`, `descripcion`, `stock_minimo`, `activo`, `fecha_baja`) VALUES ('SNK-FEL-60', 'Bocaditos felinos 60 g', 180, 'Bocaditos para gatos. Envase de 60 g.', 5, 1, NULL);
INSERT INTO `producto` (`sku`, `nombre`, `precio`, `descripcion`, `stock_minimo`, `activo`, `fecha_baja`) VALUES ('ACC-COLL-M', 'Collar regulable talle M', 320, 'Collar de nylon con cierre y hebilla regulable.', 5, 1, NULL);
INSERT INTO `producto` (`sku`, `nombre`, `precio`, `descripcion`, `stock_minimo`, `activo`, `fecha_baja`) VALUES ('ACC-ARN-M', 'Arnés acolchado talle M', 790, 'Arnés de paseo con correas regulables y aro metálico.', 5, 1, NULL);
INSERT INTO `producto` (`sku`, `nombre`, `precio`, `descripcion`, `stock_minimo`, `activo`, `fecha_baja`) VALUES ('ACC-COR-120', 'Correa de paseo 1,20 m', 450, 'Correa de nylon con mosquetón metálico y asa reforzada.', 5, 1, NULL);
INSERT INTO `producto` (`sku`, `nombre`, `precio`, `descripcion`, `stock_minimo`, `activo`, `fecha_baja`) VALUES ('ACC-COM-750', 'Comedero de acero 750 ml', 360, 'Recipiente de acero inoxidable con base antideslizante.', 5, 1, NULL);
INSERT INTO `producto` (`sku`, `nombre`, `precio`, `descripcion`, `stock_minimo`, `activo`, `fecha_baja`) VALUES ('JUG-PEL-M', 'Pelota de goma mediana', 240, 'Pelota de goma flexible para juegos supervisados.', 5, 1, NULL);
INSERT INTO `producto` (`sku`, `nombre`, `precio`, `descripcion`, `stock_minimo`, `activo`, `fecha_baja`) VALUES ('JUG-SOG-30', 'Soga de algodón 30 cm', 290, 'Juguete de cuerda de algodón con nudos.', 5, 1, NULL);
INSERT INTO `producto` (`sku`, `nombre`, `precio`, `descripcion`, `stock_minimo`, `activo`, `fecha_baja`) VALUES ('HIG-SHA-250', 'Champú neutro 250 ml', 390, 'Champú de higiene para mascotas. Envase de 250 ml.', 5, 1, NULL);
INSERT INTO `producto` (`sku`, `nombre`, `precio`, `descripcion`, `stock_minimo`, `activo`, `fecha_baja`) VALUES ('HIG-CEP-M', 'Cepillo de cerdas suaves', 280, 'Cepillo manual para el cuidado habitual del pelaje.', 5, 1, NULL);
INSERT INTO `producto` (`sku`, `nombre`, `precio`, `descripcion`, `stock_minimo`, `activo`, `fecha_baja`) VALUES ('HIG-ARE-4', 'Arena sanitaria 4 kg', 340, 'Arena absorbente para bandeja sanitaria. Bolsa de 4 kg.', 5, 1, NULL);
INSERT INTO `producto` (`sku`, `nombre`, `precio`, `descripcion`, `stock_minimo`, `activo`, `fecha_baja`) VALUES ('ACC-TRA-S', 'Transportadora pequeña', 1790, 'Transportadora rígida con puerta y ventilación lateral.', 5, 1, NULL);
INSERT INTO `producto` (`sku`, `nombre`, `precio`, `descripcion`, `stock_minimo`, `activo`, `fecha_baja`) VALUES ('HIG-EMP-10', 'Empapadores 10 unidades', 420, 'Paquete de diez empapadores absorbentes.', 5, 1, NULL);
INSERT INTO `producto` (`sku`, `nombre`, `precio`, `descripcion`, `stock_minimo`, `activo`, `fecha_baja`) VALUES ('ACC-CAM-M', 'Cama lavable mediana', 1450, 'Cama de tela con almohadón removible.', 5, 1, NULL);
INSERT INTO `producto` (`sku`, `nombre`, `precio`, `descripcion`, `stock_minimo`, `activo`, `fecha_baja`) VALUES ('ACC-COLL-CU', 'Collar de cuero talle S', 490, 'Collar de cuero con hebilla. Modelo discontinuado.', 5, 0, TIMESTAMP(DATE_ADD(@hoy, INTERVAL -20 DAY), '09:00:00'));

-- Pacientes: dos mascotas por cliente, historias y antecedentes diferenciados.
INSERT INTO `mascota` (`id_mascota`, `cedula_cliente`, `id_microchip`, `nombre`, `raza`, `color`, `peso`, `tipo`, `sexo`, `fecha_nacimiento`, `fecha_creacion`) VALUES (1, '90000001', '858000000100001', 'Luna', 'Mestiza', 'Marrón', 12.4, 'perro', 'hembra', DATE_ADD(@hoy, INTERVAL -575 DAY), TIMESTAMP(DATE_ADD(@hoy, INTERVAL -189 DAY), '09:00:00'));
INSERT INTO `historia_clinica` (`id_mascota`, `tiene_castrado`) VALUES (1, 1);
INSERT INTO `mascota` (`id_mascota`, `cedula_cliente`, `id_microchip`, `nombre`, `raza`, `color`, `peso`, `tipo`, `sexo`, `fecha_nacimiento`, `fecha_creacion`) VALUES (2, '90000002', '858000000100002', 'Milo', 'Europeo', 'Gris', 4.8, 'gato', 'macho', DATE_ADD(@hoy, INTERVAL -650 DAY), TIMESTAMP(DATE_ADD(@hoy, INTERVAL -188 DAY), '09:00:00'));
INSERT INTO `historia_clinica` (`id_mascota`, `tiene_castrado`) VALUES (2, 1);
INSERT INTO `mascota` (`id_mascota`, `cedula_cliente`, `id_microchip`, `nombre`, `raza`, `color`, `peso`, `tipo`, `sexo`, `fecha_nacimiento`, `fecha_creacion`) VALUES (3, '90000003', '858000000100003', 'Kira', 'Labrador', 'Negro', 25.1, 'perro', 'hembra', DATE_ADD(@hoy, INTERVAL -725 DAY), TIMESTAMP(DATE_ADD(@hoy, INTERVAL -187 DAY), '09:00:00'));
INSERT INTO `historia_clinica` (`id_mascota`, `tiene_castrado`) VALUES (3, 1);
INSERT INTO `mascota` (`id_mascota`, `cedula_cliente`, `id_microchip`, `nombre`, `raza`, `color`, `peso`, `tipo`, `sexo`, `fecha_nacimiento`, `fecha_creacion`) VALUES (4, '45819327', '858000000100004', 'Toby', 'Caniche', 'Blanco', 6.3, 'perro', 'macho', DATE_ADD(@hoy, INTERVAL -800 DAY), TIMESTAMP(DATE_ADD(@hoy, INTERVAL -186 DAY), '09:00:00'));
INSERT INTO `historia_clinica` (`id_mascota`, `tiene_castrado`) VALUES (4, 0);
INSERT INTO `mascota` (`id_mascota`, `cedula_cliente`, `id_microchip`, `nombre`, `raza`, `color`, `peso`, `tipo`, `sexo`, `fecha_nacimiento`, `fecha_creacion`) VALUES (5, '49328761', '858000000100005', 'Nina', 'Siamés', 'Crema', 3.7, 'gato', 'hembra', DATE_ADD(@hoy, INTERVAL -875 DAY), TIMESTAMP(DATE_ADD(@hoy, INTERVAL -185 DAY), '09:00:00'));
INSERT INTO `historia_clinica` (`id_mascota`, `tiene_castrado`) VALUES (5, 1);
INSERT INTO `mascota` (`id_mascota`, `cedula_cliente`, `id_microchip`, `nombre`, `raza`, `color`, `peso`, `tipo`, `sexo`, `fecha_nacimiento`, `fecha_creacion`) VALUES (6, '51846329', '858000000100006', 'Simón', 'Mestizo', 'Atigrado', 5.2, 'gato', 'macho', DATE_ADD(@hoy, INTERVAL -950 DAY), TIMESTAMP(DATE_ADD(@hoy, INTERVAL -184 DAY), '09:00:00'));
INSERT INTO `historia_clinica` (`id_mascota`, `tiene_castrado`) VALUES (6, 1);
INSERT INTO `mascota` (`id_mascota`, `cedula_cliente`, `id_microchip`, `nombre`, `raza`, `color`, `peso`, `tipo`, `sexo`, `fecha_nacimiento`, `fecha_creacion`) VALUES (7, '47193825', '858000000100007', 'Rocky', 'Golden retriever', 'Dorado', 28.6, 'perro', 'macho', DATE_ADD(@hoy, INTERVAL -1025 DAY), TIMESTAMP(DATE_ADD(@hoy, INTERVAL -183 DAY), '09:00:00'));
INSERT INTO `historia_clinica` (`id_mascota`, `tiene_castrado`) VALUES (7, 1);
INSERT INTO `mascota` (`id_mascota`, `cedula_cliente`, `id_microchip`, `nombre`, `raza`, `color`, `peso`, `tipo`, `sexo`, `fecha_nacimiento`, `fecha_creacion`) VALUES (8, '52617348', '858000000100008', 'Olivia', 'Europeo', 'Blanco y negro', 4.1, 'gato', 'hembra', DATE_ADD(@hoy, INTERVAL -1100 DAY), TIMESTAMP(DATE_ADD(@hoy, INTERVAL -182 DAY), '09:00:00'));
INSERT INTO `historia_clinica` (`id_mascota`, `tiene_castrado`) VALUES (8, 0);
INSERT INTO `mascota` (`id_mascota`, `cedula_cliente`, `id_microchip`, `nombre`, `raza`, `color`, `peso`, `tipo`, `sexo`, `fecha_nacimiento`, `fecha_creacion`) VALUES (9, '40958271', '858000000100009', 'Coco', 'Beagle', 'Tricolor', 13.2, 'perro', 'macho', DATE_ADD(@hoy, INTERVAL -1175 DAY), TIMESTAMP(DATE_ADD(@hoy, INTERVAL -181 DAY), '09:00:00'));
INSERT INTO `historia_clinica` (`id_mascota`, `tiene_castrado`) VALUES (9, 1);
INSERT INTO `mascota` (`id_mascota`, `cedula_cliente`, `id_microchip`, `nombre`, `raza`, `color`, `peso`, `tipo`, `sexo`, `fecha_nacimiento`, `fecha_creacion`) VALUES (10, '48612953', '858000000100010', 'Mora', 'Mestiza', 'Negro', 15.9, 'perro', 'hembra', DATE_ADD(@hoy, INTERVAL -1250 DAY), TIMESTAMP(DATE_ADD(@hoy, INTERVAL -180 DAY), '09:00:00'));
INSERT INTO `historia_clinica` (`id_mascota`, `tiene_castrado`) VALUES (10, 1);
INSERT INTO `mascota` (`id_mascota`, `cedula_cliente`, `id_microchip`, `nombre`, `raza`, `color`, `peso`, `tipo`, `sexo`, `fecha_nacimiento`, `fecha_creacion`) VALUES (11, '53271649', '858000000100011', 'Felipe', 'Europeo', 'Naranja', 5.6, 'gato', 'macho', DATE_ADD(@hoy, INTERVAL -1325 DAY), TIMESTAMP(DATE_ADD(@hoy, INTERVAL -179 DAY), '09:00:00'));
INSERT INTO `historia_clinica` (`id_mascota`, `tiene_castrado`) VALUES (11, 1);
INSERT INTO `mascota` (`id_mascota`, `cedula_cliente`, `id_microchip`, `nombre`, `raza`, `color`, `peso`, `tipo`, `sexo`, `fecha_nacimiento`, `fecha_creacion`) VALUES (12, '45729318', '858000000100012', 'Frida', 'Border collie', 'Blanco y negro', 17.3, 'perro', 'hembra', DATE_ADD(@hoy, INTERVAL -1400 DAY), TIMESTAMP(DATE_ADD(@hoy, INTERVAL -178 DAY), '09:00:00'));
INSERT INTO `historia_clinica` (`id_mascota`, `tiene_castrado`) VALUES (12, 0);
INSERT INTO `mascota` (`id_mascota`, `cedula_cliente`, `id_microchip`, `nombre`, `raza`, `color`, `peso`, `tipo`, `sexo`, `fecha_nacimiento`, `fecha_creacion`) VALUES (13, '90000001', '858000000100013', 'Bongo', 'Mestizo', 'Marrón', 18.2, 'perro', 'macho', DATE_ADD(@hoy, INTERVAL -1475 DAY), TIMESTAMP(DATE_ADD(@hoy, INTERVAL -177 DAY), '09:00:00'));
INSERT INTO `historia_clinica` (`id_mascota`, `tiene_castrado`) VALUES (13, 1);
INSERT INTO `mascota` (`id_mascota`, `cedula_cliente`, `id_microchip`, `nombre`, `raza`, `color`, `peso`, `tipo`, `sexo`, `fecha_nacimiento`, `fecha_creacion`) VALUES (14, '90000002', '858000000100014', 'Lola', 'Cocker spaniel', 'Dorado', 11.4, 'perro', 'hembra', DATE_ADD(@hoy, INTERVAL -1550 DAY), TIMESTAMP(DATE_ADD(@hoy, INTERVAL -176 DAY), '09:00:00'));
INSERT INTO `historia_clinica` (`id_mascota`, `tiene_castrado`) VALUES (14, 1);
INSERT INTO `mascota` (`id_mascota`, `cedula_cliente`, `id_microchip`, `nombre`, `raza`, `color`, `peso`, `tipo`, `sexo`, `fecha_nacimiento`, `fecha_creacion`) VALUES (15, '90000003', '858000000100015', 'Tom', 'Europeo', 'Gris', 4.9, 'gato', 'macho', DATE_ADD(@hoy, INTERVAL -1625 DAY), TIMESTAMP(DATE_ADD(@hoy, INTERVAL -175 DAY), '09:00:00'));
INSERT INTO `historia_clinica` (`id_mascota`, `tiene_castrado`) VALUES (15, 1);
INSERT INTO `mascota` (`id_mascota`, `cedula_cliente`, `id_microchip`, `nombre`, `raza`, `color`, `peso`, `tipo`, `sexo`, `fecha_nacimiento`, `fecha_creacion`) VALUES (16, '45819327', '858000000100016', 'Pipa', 'Mestiza', 'Blanco', 7.8, 'perro', 'hembra', DATE_ADD(@hoy, INTERVAL -1700 DAY), TIMESTAMP(DATE_ADD(@hoy, INTERVAL -174 DAY), '09:00:00'));
INSERT INTO `historia_clinica` (`id_mascota`, `tiene_castrado`) VALUES (16, 0);
INSERT INTO `mascota` (`id_mascota`, `cedula_cliente`, `id_microchip`, `nombre`, `raza`, `color`, `peso`, `tipo`, `sexo`, `fecha_nacimiento`, `fecha_creacion`) VALUES (17, '49328761', '858000000100017', 'León', 'Europeo', 'Atigrado', 6.1, 'gato', 'macho', DATE_ADD(@hoy, INTERVAL -1775 DAY), TIMESTAMP(DATE_ADD(@hoy, INTERVAL -173 DAY), '09:00:00'));
INSERT INTO `historia_clinica` (`id_mascota`, `tiene_castrado`) VALUES (17, 1);
INSERT INTO `mascota` (`id_mascota`, `cedula_cliente`, `id_microchip`, `nombre`, `raza`, `color`, `peso`, `tipo`, `sexo`, `fecha_nacimiento`, `fecha_creacion`) VALUES (18, '51846329', '858000000100018', 'Uma', 'Caniche', 'Apricot', 4.7, 'perro', 'hembra', DATE_ADD(@hoy, INTERVAL -1850 DAY), TIMESTAMP(DATE_ADD(@hoy, INTERVAL -172 DAY), '09:00:00'));
INSERT INTO `historia_clinica` (`id_mascota`, `tiene_castrado`) VALUES (18, 1);
INSERT INTO `mascota` (`id_mascota`, `cedula_cliente`, `id_microchip`, `nombre`, `raza`, `color`, `peso`, `tipo`, `sexo`, `fecha_nacimiento`, `fecha_creacion`) VALUES (19, '47193825', '858000000100019', 'Max', 'Labrador', 'Chocolate', 30.4, 'perro', 'macho', DATE_ADD(@hoy, INTERVAL -1925 DAY), TIMESTAMP(DATE_ADD(@hoy, INTERVAL -171 DAY), '09:00:00'));
INSERT INTO `historia_clinica` (`id_mascota`, `tiene_castrado`) VALUES (19, 1);
INSERT INTO `mascota` (`id_mascota`, `cedula_cliente`, `id_microchip`, `nombre`, `raza`, `color`, `peso`, `tipo`, `sexo`, `fecha_nacimiento`, `fecha_creacion`) VALUES (20, '52617348', '858000000100020', 'Alma', 'Europeo', 'Carey', 3.9, 'gato', 'hembra', DATE_ADD(@hoy, INTERVAL -2000 DAY), TIMESTAMP(DATE_ADD(@hoy, INTERVAL -170 DAY), '09:00:00'));
INSERT INTO `historia_clinica` (`id_mascota`, `tiene_castrado`) VALUES (20, 0);
INSERT INTO `mascota` (`id_mascota`, `cedula_cliente`, `id_microchip`, `nombre`, `raza`, `color`, `peso`, `tipo`, `sexo`, `fecha_nacimiento`, `fecha_creacion`) VALUES (21, '40958271', '858000000100021', 'Rocco', 'Mestizo', 'Negro y fuego', 19.6, 'perro', 'macho', DATE_ADD(@hoy, INTERVAL -2075 DAY), TIMESTAMP(DATE_ADD(@hoy, INTERVAL -169 DAY), '09:00:00'));
INSERT INTO `historia_clinica` (`id_mascota`, `tiene_castrado`) VALUES (21, 1);
INSERT INTO `mascota` (`id_mascota`, `cedula_cliente`, `id_microchip`, `nombre`, `raza`, `color`, `peso`, `tipo`, `sexo`, `fecha_nacimiento`, `fecha_creacion`) VALUES (22, '48612953', '858000000100022', 'Chloé', 'Europeo', 'Blanco', 4.3, 'gato', 'hembra', DATE_ADD(@hoy, INTERVAL -2150 DAY), TIMESTAMP(DATE_ADD(@hoy, INTERVAL -168 DAY), '09:00:00'));
INSERT INTO `historia_clinica` (`id_mascota`, `tiene_castrado`) VALUES (22, 1);
INSERT INTO `mascota` (`id_mascota`, `cedula_cliente`, `id_microchip`, `nombre`, `raza`, `color`, `peso`, `tipo`, `sexo`, `fecha_nacimiento`, `fecha_creacion`) VALUES (23, '53271649', '858000000100023', 'Teo', 'Schnauzer', 'Sal y pimienta', 8.2, 'perro', 'macho', DATE_ADD(@hoy, INTERVAL -2225 DAY), TIMESTAMP(DATE_ADD(@hoy, INTERVAL -167 DAY), '09:00:00'));
INSERT INTO `historia_clinica` (`id_mascota`, `tiene_castrado`) VALUES (23, 1);
INSERT INTO `mascota` (`id_mascota`, `cedula_cliente`, `id_microchip`, `nombre`, `raza`, `color`, `peso`, `tipo`, `sexo`, `fecha_nacimiento`, `fecha_creacion`) VALUES (24, '45729318', '858000000100024', 'Lila', 'Mestiza', 'Canela', 9.5, 'perro', 'hembra', DATE_ADD(@hoy, INTERVAL -2300 DAY), TIMESTAMP(DATE_ADD(@hoy, INTERVAL -166 DAY), '09:00:00'));
INSERT INTO `historia_clinica` (`id_mascota`, `tiene_castrado`) VALUES (24, 0);
INSERT INTO `mascota_alergia` (`id_alergia`, `id_mascota`, `alergia`, `observacion`) VALUES (1, 1, 'Sensibilidad al champú perfumado', 'Antecedente informado por el responsable y registrado en la ficha.');
INSERT INTO `mascota_alergia` (`id_alergia`, `id_mascota`, `alergia`, `observacion`) VALUES (2, 4, 'Sensibilidad cutánea estacional', 'Antecedente informado por el responsable y registrado en la ficha.');
INSERT INTO `mascota_alergia` (`id_alergia`, `id_mascota`, `alergia`, `observacion`) VALUES (3, 9, 'Reacción a collar de nylon', 'Antecedente informado por el responsable y registrado en la ficha.');
INSERT INTO `mascota_alergia` (`id_alergia`, `id_mascota`, `alergia`, `observacion`) VALUES (4, 15, 'Sensibilidad alimentaria', 'Antecedente informado por el responsable y registrado en la ficha.');
INSERT INTO `mascota_condicion` (`id_condicion`, `id_mascota`, `condicion`, `observacion`) VALUES (1, 3, 'Sobrepeso', 'Seguimiento clínico en controles periódicos.');
INSERT INTO `mascota_condicion` (`id_condicion`, `id_mascota`, `condicion`, `observacion`) VALUES (2, 8, 'Enfermedad periodontal leve', 'Seguimiento clínico en controles periódicos.');
INSERT INTO `mascota_condicion` (`id_condicion`, `id_mascota`, `condicion`, `observacion`) VALUES (3, 19, 'Artrosis', 'Seguimiento clínico en controles periódicos.');
INSERT INTO `mascota_condicion` (`id_condicion`, `id_mascota`, `condicion`, `observacion`) VALUES (4, 22, 'Dermatitis recurrente', 'Seguimiento clínico en controles periódicos.');
INSERT INTO `antecedente_cirugia` (`id_antecedente`, `id_mascota`, `tipo_cirugia`, `fecha_cirugia`, `observacion`) VALUES (1, 2, 'Castración', DATE_ADD(@hoy, INTERVAL -275 DAY), 'Recuperación completada según el antecedente registrado.');
INSERT INTO `antecedente_cirugia` (`id_antecedente`, `id_mascota`, `tipo_cirugia`, `fecha_cirugia`, `observacion`) VALUES (2, 5, 'Castración', DATE_ADD(@hoy, INTERVAL -300 DAY), 'Recuperación completada según el antecedente registrado.');
INSERT INTO `antecedente_cirugia` (`id_antecedente`, `id_mascota`, `tipo_cirugia`, `fecha_cirugia`, `observacion`) VALUES (3, 7, 'Castración', DATE_ADD(@hoy, INTERVAL -325 DAY), 'Recuperación completada según el antecedente registrado.');
INSERT INTO `antecedente_cirugia` (`id_antecedente`, `id_mascota`, `tipo_cirugia`, `fecha_cirugia`, `observacion`) VALUES (4, 12, 'Castración', DATE_ADD(@hoy, INTERVAL -350 DAY), 'Recuperación completada según el antecedente registrado.');
INSERT INTO `antecedente_cirugia` (`id_antecedente`, `id_mascota`, `tipo_cirugia`, `fecha_cirugia`, `observacion`) VALUES (5, 18, 'Castración', DATE_ADD(@hoy, INTERVAL -375 DAY), 'Recuperación completada según el antecedente registrado.');

-- Vacunas: partidas vigentes, próximas a vencer y vencidas; aplicaciones anteriores al vencimiento.
INSERT INTO `vacuna` (`id_vacuna`, `nombre_vacuna`) VALUES (1, 'Antirrábica');
INSERT INTO `lote_vacuna` (`id_lote_vacuna`, `id_vacuna`, `id_proveedor`, `numero_lote`, `fecha_vencimiento`) VALUES (1, 1, 3, 'LV-001-1', DATE_ADD(@hoy, INTERVAL 300 DAY));
INSERT INTO `lote_vacuna` (`id_lote_vacuna`, `id_vacuna`, `id_proveedor`, `numero_lote`, `fecha_vencimiento`) VALUES (2, 1, 3, 'LV-001-2', DATE_ADD(@hoy, INTERVAL 18 DAY));
INSERT INTO `vacuna` (`id_vacuna`, `nombre_vacuna`) VALUES (2, 'Polivalente canina');
INSERT INTO `lote_vacuna` (`id_lote_vacuna`, `id_vacuna`, `id_proveedor`, `numero_lote`, `fecha_vencimiento`) VALUES (3, 2, 5, 'LV-002-1', DATE_ADD(@hoy, INTERVAL 300 DAY));
INSERT INTO `lote_vacuna` (`id_lote_vacuna`, `id_vacuna`, `id_proveedor`, `numero_lote`, `fecha_vencimiento`) VALUES (4, 2, 5, 'LV-002-2', DATE_ADD(@hoy, INTERVAL 18 DAY));
INSERT INTO `vacuna` (`id_vacuna`, `nombre_vacuna`) VALUES (3, 'Triple felina');
INSERT INTO `lote_vacuna` (`id_lote_vacuna`, `id_vacuna`, `id_proveedor`, `numero_lote`, `fecha_vencimiento`) VALUES (5, 3, 3, 'LV-003-1', DATE_ADD(@hoy, INTERVAL 300 DAY));
INSERT INTO `lote_vacuna` (`id_lote_vacuna`, `id_vacuna`, `id_proveedor`, `numero_lote`, `fecha_vencimiento`) VALUES (6, 3, 3, 'LV-003-2', DATE_ADD(@hoy, INTERVAL -8 DAY));
INSERT INTO `vacuna` (`id_vacuna`, `nombre_vacuna`) VALUES (4, 'Leucemia felina');
INSERT INTO `lote_vacuna` (`id_lote_vacuna`, `id_vacuna`, `id_proveedor`, `numero_lote`, `fecha_vencimiento`) VALUES (7, 4, 5, 'LV-004-1', DATE_ADD(@hoy, INTERVAL 300 DAY));
INSERT INTO `lote_vacuna` (`id_lote_vacuna`, `id_vacuna`, `id_proveedor`, `numero_lote`, `fecha_vencimiento`) VALUES (8, 4, 5, 'LV-004-2', DATE_ADD(@hoy, INTERVAL -8 DAY));
INSERT INTO `vacuna` (`id_vacuna`, `nombre_vacuna`) VALUES (5, 'Tos de las perreras');
INSERT INTO `lote_vacuna` (`id_lote_vacuna`, `id_vacuna`, `id_proveedor`, `numero_lote`, `fecha_vencimiento`) VALUES (9, 5, 3, 'LV-005-1', DATE_ADD(@hoy, INTERVAL 300 DAY));
INSERT INTO `lote_vacuna` (`id_lote_vacuna`, `id_vacuna`, `id_proveedor`, `numero_lote`, `fecha_vencimiento`) VALUES (10, 5, 3, 'LV-005-2', DATE_ADD(@hoy, INTERVAL -8 DAY));
INSERT INTO `vacuna` (`id_vacuna`, `nombre_vacuna`) VALUES (6, 'Leptospirosis');
INSERT INTO `lote_vacuna` (`id_lote_vacuna`, `id_vacuna`, `id_proveedor`, `numero_lote`, `fecha_vencimiento`) VALUES (11, 6, 5, 'LV-006-1', DATE_ADD(@hoy, INTERVAL 300 DAY));
INSERT INTO `lote_vacuna` (`id_lote_vacuna`, `id_vacuna`, `id_proveedor`, `numero_lote`, `fecha_vencimiento`) VALUES (12, 6, 5, 'LV-006-2', DATE_ADD(@hoy, INTERVAL -8 DAY));
INSERT INTO `vacunacion` (`id_vacunacion`, `id_mascota`, `id_lote_vacuna`, `cedula_empleado`, `sitio_corporal`, `fecha_administracion`, `hora_administracion`, `fecha_creacion`) VALUES (1, 1, 1, '46281539', 'Región escapular', DATE_ADD(@lunes, INTERVAL -28 DAY), '10:00:00', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -28 DAY), '10:00:00'));
INSERT INTO `vacunacion` (`id_vacunacion`, `id_mascota`, `id_lote_vacuna`, `cedula_empleado`, `sitio_corporal`, `fecha_administracion`, `hora_administracion`, `fecha_creacion`) VALUES (2, 2, 5, '43862517', 'Región escapular', DATE_ADD(@lunes, INTERVAL -27 DAY), '10:00:00', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -27 DAY), '10:00:00'));
INSERT INTO `vacunacion` (`id_vacunacion`, `id_mascota`, `id_lote_vacuna`, `cedula_empleado`, `sitio_corporal`, `fecha_administracion`, `hora_administracion`, `fecha_creacion`) VALUES (3, 3, 1, '46281539', 'Región escapular', DATE_ADD(@lunes, INTERVAL -26 DAY), '10:00:00', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -26 DAY), '10:00:00'));
INSERT INTO `vacunacion` (`id_vacunacion`, `id_mascota`, `id_lote_vacuna`, `cedula_empleado`, `sitio_corporal`, `fecha_administracion`, `hora_administracion`, `fecha_creacion`) VALUES (4, 4, 1, '43862517', 'Región escapular', DATE_ADD(@lunes, INTERVAL -25 DAY), '10:00:00', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -25 DAY), '10:00:00'));
INSERT INTO `vacunacion` (`id_vacunacion`, `id_mascota`, `id_lote_vacuna`, `cedula_empleado`, `sitio_corporal`, `fecha_administracion`, `hora_administracion`, `fecha_creacion`) VALUES (5, 5, 5, '46281539', 'Región escapular', DATE_ADD(@lunes, INTERVAL -24 DAY), '10:00:00', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -24 DAY), '10:00:00'));
INSERT INTO `vacunacion` (`id_vacunacion`, `id_mascota`, `id_lote_vacuna`, `cedula_empleado`, `sitio_corporal`, `fecha_administracion`, `hora_administracion`, `fecha_creacion`) VALUES (6, 6, 5, '43862517', 'Región escapular', DATE_ADD(@lunes, INTERVAL -28 DAY), '10:00:00', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -28 DAY), '10:00:00'));
INSERT INTO `vacunacion` (`id_vacunacion`, `id_mascota`, `id_lote_vacuna`, `cedula_empleado`, `sitio_corporal`, `fecha_administracion`, `hora_administracion`, `fecha_creacion`) VALUES (7, 7, 1, '46281539', 'Región escapular', DATE_ADD(@lunes, INTERVAL -27 DAY), '10:00:00', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -27 DAY), '10:00:00'));
INSERT INTO `vacunacion` (`id_vacunacion`, `id_mascota`, `id_lote_vacuna`, `cedula_empleado`, `sitio_corporal`, `fecha_administracion`, `hora_administracion`, `fecha_creacion`) VALUES (8, 8, 5, '43862517', 'Región escapular', DATE_ADD(@lunes, INTERVAL -26 DAY), '10:00:00', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -26 DAY), '10:00:00'));
INSERT INTO `vacunacion` (`id_vacunacion`, `id_mascota`, `id_lote_vacuna`, `cedula_empleado`, `sitio_corporal`, `fecha_administracion`, `hora_administracion`, `fecha_creacion`) VALUES (9, 9, 1, '46281539', 'Región escapular', DATE_ADD(@lunes, INTERVAL -25 DAY), '10:00:00', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -25 DAY), '10:00:00'));
INSERT INTO `vacunacion` (`id_vacunacion`, `id_mascota`, `id_lote_vacuna`, `cedula_empleado`, `sitio_corporal`, `fecha_administracion`, `hora_administracion`, `fecha_creacion`) VALUES (10, 10, 1, '43862517', 'Región escapular', DATE_ADD(@lunes, INTERVAL -24 DAY), '10:00:00', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -24 DAY), '10:00:00'));
INSERT INTO `vacunacion` (`id_vacunacion`, `id_mascota`, `id_lote_vacuna`, `cedula_empleado`, `sitio_corporal`, `fecha_administracion`, `hora_administracion`, `fecha_creacion`) VALUES (11, 11, 5, '46281539', 'Región escapular', DATE_ADD(@lunes, INTERVAL -28 DAY), '10:00:00', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -28 DAY), '10:00:00'));
INSERT INTO `vacunacion` (`id_vacunacion`, `id_mascota`, `id_lote_vacuna`, `cedula_empleado`, `sitio_corporal`, `fecha_administracion`, `hora_administracion`, `fecha_creacion`) VALUES (12, 12, 1, '43862517', 'Región escapular', DATE_ADD(@lunes, INTERVAL -27 DAY), '10:00:00', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -27 DAY), '10:00:00'));
INSERT INTO `vacunacion` (`id_vacunacion`, `id_mascota`, `id_lote_vacuna`, `cedula_empleado`, `sitio_corporal`, `fecha_administracion`, `hora_administracion`, `fecha_creacion`) VALUES (13, 13, 1, '46281539', 'Región escapular', DATE_ADD(@lunes, INTERVAL -26 DAY), '10:00:00', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -26 DAY), '10:00:00'));
INSERT INTO `vacunacion` (`id_vacunacion`, `id_mascota`, `id_lote_vacuna`, `cedula_empleado`, `sitio_corporal`, `fecha_administracion`, `hora_administracion`, `fecha_creacion`) VALUES (14, 14, 1, '43862517', 'Región escapular', DATE_ADD(@lunes, INTERVAL -25 DAY), '10:00:00', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -25 DAY), '10:00:00'));
INSERT INTO `vacunacion` (`id_vacunacion`, `id_mascota`, `id_lote_vacuna`, `cedula_empleado`, `sitio_corporal`, `fecha_administracion`, `hora_administracion`, `fecha_creacion`) VALUES (15, 15, 5, '46281539', 'Región escapular', DATE_ADD(@lunes, INTERVAL -24 DAY), '10:00:00', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -24 DAY), '10:00:00'));
INSERT INTO `vacunacion` (`id_vacunacion`, `id_mascota`, `id_lote_vacuna`, `cedula_empleado`, `sitio_corporal`, `fecha_administracion`, `hora_administracion`, `fecha_creacion`) VALUES (16, 16, 1, '43862517', 'Región escapular', DATE_ADD(@lunes, INTERVAL -28 DAY), '10:00:00', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -28 DAY), '10:00:00'));
INSERT INTO `vacunacion` (`id_vacunacion`, `id_mascota`, `id_lote_vacuna`, `cedula_empleado`, `sitio_corporal`, `fecha_administracion`, `hora_administracion`, `fecha_creacion`) VALUES (17, 17, 5, '46281539', 'Región escapular', DATE_ADD(@lunes, INTERVAL -27 DAY), '10:00:00', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -27 DAY), '10:00:00'));
INSERT INTO `vacunacion` (`id_vacunacion`, `id_mascota`, `id_lote_vacuna`, `cedula_empleado`, `sitio_corporal`, `fecha_administracion`, `hora_administracion`, `fecha_creacion`) VALUES (18, 18, 1, '43862517', 'Región escapular', DATE_ADD(@lunes, INTERVAL -26 DAY), '10:00:00', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -26 DAY), '10:00:00'));

-- Atenciones terminadas de las últimas cinco semanas y de todos los sectores.
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `hora_llegada`, `origen`, `tipo_servicio`, `cedula_profesional`, `estado_atencion`, `fecha_creacion`) VALUES (1, '90000001', 1, DATE_ADD(@lunes, INTERVAL -35 DAY), '09:00:00', 'Atendida', 'Control clínico general', 1, 30, '08:50:00', 'Agenda', 'consulta', '46281539', 'Finalizado', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -42 DAY), '09:00:00'));
INSERT INTO `servicio` (`id_servicio`, `id_cita`, `cedula_empleado`, `precio`, `fecha_realizacion`, `duracion_minutos`, `observacion`, `id_mascota`, `fecha_creacion`, `estado_servicio`) VALUES (1, 1, '46281539', 850, DATE_ADD(@lunes, INTERVAL -35 DAY), 30, 'Revisión de piel y pelaje. Se deja seguimiento en la historia.', 1, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -35 DAY), '11:00:00'), 'Finalizado');
INSERT INTO `atencion_servicio` (`id_atencion`, `id_servicio`, `atencion_realizada`) VALUES (1, 1, 'Examen clínico general');
INSERT INTO `s_consulta` (`id_servicio`, `tipo_consulta`) VALUES (1, 'Control general');
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `hora_llegada`, `origen`, `tipo_servicio`, `cedula_profesional`, `estado_atencion`, `fecha_creacion`) VALUES (2, '90000002', 2, DATE_ADD(@lunes, INTERVAL -34 DAY), '09:00:00', 'Atendida', 'Control clínico general', 1, 30, '08:50:00', 'Agenda', 'consulta', '43862517', 'Finalizado', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -41 DAY), '09:00:00'));
INSERT INTO `servicio` (`id_servicio`, `id_cita`, `cedula_empleado`, `precio`, `fecha_realizacion`, `duracion_minutos`, `observacion`, `id_mascota`, `fecha_creacion`, `estado_servicio`) VALUES (2, 2, '43862517', 850, DATE_ADD(@lunes, INTERVAL -34 DAY), 30, 'Control de peso y revisión clínica general.', 2, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -34 DAY), '11:00:00'), 'Finalizado');
INSERT INTO `atencion_servicio` (`id_atencion`, `id_servicio`, `atencion_realizada`) VALUES (2, 2, 'Examen clínico general');
INSERT INTO `s_consulta` (`id_servicio`, `tipo_consulta`) VALUES (2, 'Control general');
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `hora_llegada`, `origen`, `tipo_servicio`, `cedula_profesional`, `estado_atencion`, `fecha_creacion`) VALUES (3, '90000003', 3, DATE_ADD(@lunes, INTERVAL -33 DAY), '09:00:00', 'Atendida', 'Baño y corte higiénico', 4, 90, '08:50:00', 'Agenda', 'acicalamiento', '53918426', 'Finalizado', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -40 DAY), '09:00:00'));
INSERT INTO `servicio` (`id_servicio`, `id_cita`, `cedula_empleado`, `precio`, `fecha_realizacion`, `duracion_minutos`, `observacion`, `id_mascota`, `fecha_creacion`, `estado_servicio`) VALUES (3, 3, '53918426', 950, DATE_ADD(@lunes, INTERVAL -33 DAY), 90, 'Baño, secado y corte higiénico. Pelaje sin nudos al finalizar.', 3, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -33 DAY), '11:00:00'), 'Finalizado');
INSERT INTO `atencion_servicio` (`id_atencion`, `id_servicio`, `atencion_realizada`) VALUES (3, 3, 'Baño y corte higiénico');
INSERT INTO `s_acicalamiento` (`id_servicio`, `alergias_observadas`, `descubrimientos`, `ansioso`) VALUES (3, 'Sin reacción observada', 'Pelaje en buen estado al finalizar.', 1);
INSERT INTO `servicio` (`id_servicio`, `id_cita`, `cedula_empleado`, `precio`, `fecha_realizacion`, `duracion_minutos`, `observacion`, `id_mascota`, `fecha_creacion`, `estado_servicio`) VALUES (4, NULL, '50182746', 650, DATE_ADD(@lunes, INTERVAL -32 DAY), 240, 'Estadía diurna completada. Retiro por su responsable.', 4, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -32 DAY), '11:00:00'), 'Finalizado');
INSERT INTO `atencion_servicio` (`id_atencion`, `id_servicio`, `atencion_realizada`) VALUES (4, 4, 'Cuidado y supervisión durante la estadía');
INSERT INTO `s_guarderia` (`id_servicio`, `fecha_hora_ingreso`, `fecha_hora_salida`, `estado_estadia`, `cantidad_animales`, `espacios_disponibles`) VALUES (4, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -32 DAY), '09:00:00'), TIMESTAMP(DATE_ADD(@lunes, INTERVAL -32 DAY), '13:00:00'), 'Finalizada', 1, 5);
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `hora_llegada`, `origen`, `tipo_servicio`, `cedula_profesional`, `estado_atencion`, `fecha_creacion`) VALUES (4, '49328761', 5, DATE_ADD(@lunes, INTERVAL -31 DAY), '09:00:00', 'Atendida', 'Intervención programada', 5, 120, '08:50:00', 'Agenda', 'cirugia', '46281539', 'Finalizado', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -38 DAY), '09:00:00'));
INSERT INTO `servicio` (`id_servicio`, `id_cita`, `cedula_empleado`, `precio`, `fecha_realizacion`, `duracion_minutos`, `observacion`, `id_mascota`, `fecha_creacion`, `estado_servicio`) VALUES (5, 4, '46281539', 4800, DATE_ADD(@lunes, INTERVAL -31 DAY), 120, 'Procedimiento finalizado. Se registra control posoperatorio.', 5, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -31 DAY), '11:00:00'), 'Finalizado');
INSERT INTO `atencion_servicio` (`id_atencion`, `id_servicio`, `atencion_realizada`) VALUES (5, 5, 'Evaluación y procedimiento quirúrgico');
INSERT INTO `s_cirugia` (`id_servicio`, `tipo_cirugia`) VALUES (5, 'Castración');
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `hora_llegada`, `origen`, `tipo_servicio`, `cedula_profesional`, `estado_atencion`, `fecha_creacion`) VALUES (5, '51846329', 6, DATE_ADD(@lunes, INTERVAL -35 DAY), '15:00:00', 'Atendida', 'Control clínico general', 1, 30, '14:50:00', 'Agenda', 'consulta', '43862517', 'Finalizado', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -42 DAY), '09:00:00'));
INSERT INTO `servicio` (`id_servicio`, `id_cita`, `cedula_empleado`, `precio`, `fecha_realizacion`, `duracion_minutos`, `observacion`, `id_mascota`, `fecha_creacion`, `estado_servicio`) VALUES (6, 5, '43862517', 850, DATE_ADD(@lunes, INTERVAL -35 DAY), 30, 'Control general con buen estado de ánimo y apetito conservado.', 6, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -35 DAY), '11:00:00'), 'Finalizado');
INSERT INTO `atencion_servicio` (`id_atencion`, `id_servicio`, `atencion_realizada`) VALUES (6, 6, 'Examen clínico general');
INSERT INTO `s_consulta` (`id_servicio`, `tipo_consulta`) VALUES (6, 'Control general');
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `hora_llegada`, `origen`, `tipo_servicio`, `cedula_profesional`, `estado_atencion`, `fecha_creacion`) VALUES (6, '47193825', 7, DATE_ADD(@lunes, INTERVAL -27 DAY), '09:00:00', 'Atendida', 'Control clínico general', 1, 30, '08:50:00', 'Agenda', 'consulta', '46281539', 'Finalizado', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -34 DAY), '09:00:00'));
INSERT INTO `servicio` (`id_servicio`, `id_cita`, `cedula_empleado`, `precio`, `fecha_realizacion`, `duracion_minutos`, `observacion`, `id_mascota`, `fecha_creacion`, `estado_servicio`) VALUES (7, 6, '46281539', 850, DATE_ADD(@lunes, INTERVAL -27 DAY), 30, 'Revisión de piel y pelaje. Se deja seguimiento en la historia.', 7, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -27 DAY), '11:00:00'), 'Finalizado');
INSERT INTO `atencion_servicio` (`id_atencion`, `id_servicio`, `atencion_realizada`) VALUES (7, 7, 'Examen clínico general');
INSERT INTO `s_consulta` (`id_servicio`, `tipo_consulta`) VALUES (7, 'Control general');
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `hora_llegada`, `origen`, `tipo_servicio`, `cedula_profesional`, `estado_atencion`, `fecha_creacion`) VALUES (7, '52617348', 8, DATE_ADD(@lunes, INTERVAL -26 DAY), '09:00:00', 'Atendida', 'Control clínico general', 1, 30, '08:50:00', 'Agenda', 'consulta', '43862517', 'Finalizado', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -33 DAY), '09:00:00'));
INSERT INTO `servicio` (`id_servicio`, `id_cita`, `cedula_empleado`, `precio`, `fecha_realizacion`, `duracion_minutos`, `observacion`, `id_mascota`, `fecha_creacion`, `estado_servicio`) VALUES (8, 7, '43862517', 850, DATE_ADD(@lunes, INTERVAL -26 DAY), 30, 'Control de peso y revisión clínica general.', 8, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -26 DAY), '11:00:00'), 'Finalizado');
INSERT INTO `atencion_servicio` (`id_atencion`, `id_servicio`, `atencion_realizada`) VALUES (8, 8, 'Examen clínico general');
INSERT INTO `s_consulta` (`id_servicio`, `tipo_consulta`) VALUES (8, 'Control general');
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `hora_llegada`, `origen`, `tipo_servicio`, `cedula_profesional`, `estado_atencion`, `fecha_creacion`) VALUES (8, '40958271', 9, DATE_ADD(@lunes, INTERVAL -25 DAY), '09:00:00', 'Atendida', 'Baño y corte higiénico', 4, 90, '08:50:00', 'Agenda', 'acicalamiento', '53918426', 'Finalizado', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -32 DAY), '09:00:00'));
INSERT INTO `servicio` (`id_servicio`, `id_cita`, `cedula_empleado`, `precio`, `fecha_realizacion`, `duracion_minutos`, `observacion`, `id_mascota`, `fecha_creacion`, `estado_servicio`) VALUES (9, 8, '53918426', 950, DATE_ADD(@lunes, INTERVAL -25 DAY), 90, 'Baño, secado y corte higiénico. Pelaje sin nudos al finalizar.', 9, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -25 DAY), '11:00:00'), 'Finalizado');
INSERT INTO `atencion_servicio` (`id_atencion`, `id_servicio`, `atencion_realizada`) VALUES (9, 9, 'Baño y corte higiénico');
INSERT INTO `s_acicalamiento` (`id_servicio`, `alergias_observadas`, `descubrimientos`, `ansioso`) VALUES (9, 'Sin reacción observada', 'Pelaje en buen estado al finalizar.', 1);
INSERT INTO `servicio` (`id_servicio`, `id_cita`, `cedula_empleado`, `precio`, `fecha_realizacion`, `duracion_minutos`, `observacion`, `id_mascota`, `fecha_creacion`, `estado_servicio`) VALUES (10, NULL, '50182746', 650, DATE_ADD(@lunes, INTERVAL -24 DAY), 240, 'Estadía diurna completada. Retiro por su responsable.', 10, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -24 DAY), '11:00:00'), 'Finalizado');
INSERT INTO `atencion_servicio` (`id_atencion`, `id_servicio`, `atencion_realizada`) VALUES (10, 10, 'Cuidado y supervisión durante la estadía');
INSERT INTO `s_guarderia` (`id_servicio`, `fecha_hora_ingreso`, `fecha_hora_salida`, `estado_estadia`, `cantidad_animales`, `espacios_disponibles`) VALUES (10, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -24 DAY), '09:00:00'), TIMESTAMP(DATE_ADD(@lunes, INTERVAL -24 DAY), '13:00:00'), 'Finalizada', 1, 5);
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `hora_llegada`, `origen`, `tipo_servicio`, `cedula_profesional`, `estado_atencion`, `fecha_creacion`) VALUES (9, '53271649', 11, DATE_ADD(@lunes, INTERVAL -28 DAY), '09:00:00', 'Atendida', 'Intervención programada', 5, 120, '08:50:00', 'Agenda', 'cirugia', '46281539', 'Finalizado', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -35 DAY), '09:00:00'));
INSERT INTO `servicio` (`id_servicio`, `id_cita`, `cedula_empleado`, `precio`, `fecha_realizacion`, `duracion_minutos`, `observacion`, `id_mascota`, `fecha_creacion`, `estado_servicio`) VALUES (11, 9, '46281539', 4800, DATE_ADD(@lunes, INTERVAL -28 DAY), 120, 'Procedimiento finalizado. Se registra control posoperatorio.', 11, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -28 DAY), '11:00:00'), 'Finalizado');
INSERT INTO `atencion_servicio` (`id_atencion`, `id_servicio`, `atencion_realizada`) VALUES (11, 11, 'Evaluación y procedimiento quirúrgico');
INSERT INTO `s_cirugia` (`id_servicio`, `tipo_cirugia`) VALUES (11, 'Castración');
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `hora_llegada`, `origen`, `tipo_servicio`, `cedula_profesional`, `estado_atencion`, `fecha_creacion`) VALUES (10, '45729318', 12, DATE_ADD(@lunes, INTERVAL -27 DAY), '15:00:00', 'Atendida', 'Control clínico general', 1, 30, '14:50:00', 'Agenda', 'consulta', '43862517', 'Finalizado', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -34 DAY), '09:00:00'));
INSERT INTO `servicio` (`id_servicio`, `id_cita`, `cedula_empleado`, `precio`, `fecha_realizacion`, `duracion_minutos`, `observacion`, `id_mascota`, `fecha_creacion`, `estado_servicio`) VALUES (12, 10, '43862517', 850, DATE_ADD(@lunes, INTERVAL -27 DAY), 30, 'Control general con buen estado de ánimo y apetito conservado.', 12, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -27 DAY), '11:00:00'), 'Finalizado');
INSERT INTO `atencion_servicio` (`id_atencion`, `id_servicio`, `atencion_realizada`) VALUES (12, 12, 'Examen clínico general');
INSERT INTO `s_consulta` (`id_servicio`, `tipo_consulta`) VALUES (12, 'Control general');
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `hora_llegada`, `origen`, `tipo_servicio`, `cedula_profesional`, `estado_atencion`, `fecha_creacion`) VALUES (11, '90000001', 13, DATE_ADD(@lunes, INTERVAL -19 DAY), '09:00:00', 'Atendida', 'Control clínico general', 1, 30, '08:50:00', 'Agenda', 'consulta', '46281539', 'Finalizado', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -26 DAY), '09:00:00'));
INSERT INTO `servicio` (`id_servicio`, `id_cita`, `cedula_empleado`, `precio`, `fecha_realizacion`, `duracion_minutos`, `observacion`, `id_mascota`, `fecha_creacion`, `estado_servicio`) VALUES (13, 11, '46281539', 850, DATE_ADD(@lunes, INTERVAL -19 DAY), 30, 'Revisión de piel y pelaje. Se deja seguimiento en la historia.', 13, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -19 DAY), '11:00:00'), 'Finalizado');
INSERT INTO `atencion_servicio` (`id_atencion`, `id_servicio`, `atencion_realizada`) VALUES (13, 13, 'Examen clínico general');
INSERT INTO `s_consulta` (`id_servicio`, `tipo_consulta`) VALUES (13, 'Control general');
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `hora_llegada`, `origen`, `tipo_servicio`, `cedula_profesional`, `estado_atencion`, `fecha_creacion`) VALUES (12, '90000002', 14, DATE_ADD(@lunes, INTERVAL -18 DAY), '09:00:00', 'Atendida', 'Control clínico general', 1, 30, '08:50:00', 'Agenda', 'consulta', '43862517', 'Finalizado', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -25 DAY), '09:00:00'));
INSERT INTO `servicio` (`id_servicio`, `id_cita`, `cedula_empleado`, `precio`, `fecha_realizacion`, `duracion_minutos`, `observacion`, `id_mascota`, `fecha_creacion`, `estado_servicio`) VALUES (14, 12, '43862517', 850, DATE_ADD(@lunes, INTERVAL -18 DAY), 30, 'Control de peso y revisión clínica general.', 14, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -18 DAY), '11:00:00'), 'Finalizado');
INSERT INTO `atencion_servicio` (`id_atencion`, `id_servicio`, `atencion_realizada`) VALUES (14, 14, 'Examen clínico general');
INSERT INTO `s_consulta` (`id_servicio`, `tipo_consulta`) VALUES (14, 'Control general');
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `hora_llegada`, `origen`, `tipo_servicio`, `cedula_profesional`, `estado_atencion`, `fecha_creacion`) VALUES (13, '90000003', 15, DATE_ADD(@lunes, INTERVAL -17 DAY), '09:00:00', 'Atendida', 'Baño y corte higiénico', 4, 90, '08:50:00', 'Agenda', 'acicalamiento', '53918426', 'Finalizado', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -24 DAY), '09:00:00'));
INSERT INTO `servicio` (`id_servicio`, `id_cita`, `cedula_empleado`, `precio`, `fecha_realizacion`, `duracion_minutos`, `observacion`, `id_mascota`, `fecha_creacion`, `estado_servicio`) VALUES (15, 13, '53918426', 950, DATE_ADD(@lunes, INTERVAL -17 DAY), 90, 'Baño, secado y corte higiénico. Pelaje sin nudos al finalizar.', 15, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -17 DAY), '11:00:00'), 'Finalizado');
INSERT INTO `atencion_servicio` (`id_atencion`, `id_servicio`, `atencion_realizada`) VALUES (15, 15, 'Baño y corte higiénico');
INSERT INTO `s_acicalamiento` (`id_servicio`, `alergias_observadas`, `descubrimientos`, `ansioso`) VALUES (15, 'Sin reacción observada', 'Pelaje en buen estado al finalizar.', 1);
INSERT INTO `servicio` (`id_servicio`, `id_cita`, `cedula_empleado`, `precio`, `fecha_realizacion`, `duracion_minutos`, `observacion`, `id_mascota`, `fecha_creacion`, `estado_servicio`) VALUES (16, NULL, '50182746', 650, DATE_ADD(@lunes, INTERVAL -21 DAY), 240, 'Estadía diurna completada. Retiro por su responsable.', 16, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -21 DAY), '11:00:00'), 'Finalizado');
INSERT INTO `atencion_servicio` (`id_atencion`, `id_servicio`, `atencion_realizada`) VALUES (16, 16, 'Cuidado y supervisión durante la estadía');
INSERT INTO `s_guarderia` (`id_servicio`, `fecha_hora_ingreso`, `fecha_hora_salida`, `estado_estadia`, `cantidad_animales`, `espacios_disponibles`) VALUES (16, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -21 DAY), '09:00:00'), TIMESTAMP(DATE_ADD(@lunes, INTERVAL -21 DAY), '13:00:00'), 'Finalizada', 1, 5);
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `hora_llegada`, `origen`, `tipo_servicio`, `cedula_profesional`, `estado_atencion`, `fecha_creacion`) VALUES (14, '49328761', 17, DATE_ADD(@lunes, INTERVAL -20 DAY), '09:00:00', 'Atendida', 'Intervención programada', 5, 120, '08:50:00', 'Agenda', 'cirugia', '46281539', 'Finalizado', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -27 DAY), '09:00:00'));
INSERT INTO `servicio` (`id_servicio`, `id_cita`, `cedula_empleado`, `precio`, `fecha_realizacion`, `duracion_minutos`, `observacion`, `id_mascota`, `fecha_creacion`, `estado_servicio`) VALUES (17, 14, '46281539', 4800, DATE_ADD(@lunes, INTERVAL -20 DAY), 120, 'Procedimiento finalizado. Se registra control posoperatorio.', 17, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -20 DAY), '11:00:00'), 'Finalizado');
INSERT INTO `atencion_servicio` (`id_atencion`, `id_servicio`, `atencion_realizada`) VALUES (17, 17, 'Evaluación y procedimiento quirúrgico');
INSERT INTO `s_cirugia` (`id_servicio`, `tipo_cirugia`) VALUES (17, 'Castración');
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `hora_llegada`, `origen`, `tipo_servicio`, `cedula_profesional`, `estado_atencion`, `fecha_creacion`) VALUES (15, '51846329', 18, DATE_ADD(@lunes, INTERVAL -19 DAY), '15:00:00', 'Atendida', 'Control clínico general', 1, 30, '14:50:00', 'Agenda', 'consulta', '43862517', 'Finalizado', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -26 DAY), '09:00:00'));
INSERT INTO `servicio` (`id_servicio`, `id_cita`, `cedula_empleado`, `precio`, `fecha_realizacion`, `duracion_minutos`, `observacion`, `id_mascota`, `fecha_creacion`, `estado_servicio`) VALUES (18, 15, '43862517', 850, DATE_ADD(@lunes, INTERVAL -19 DAY), 30, 'Control general con buen estado de ánimo y apetito conservado.', 18, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -19 DAY), '11:00:00'), 'Finalizado');
INSERT INTO `atencion_servicio` (`id_atencion`, `id_servicio`, `atencion_realizada`) VALUES (18, 18, 'Examen clínico general');
INSERT INTO `s_consulta` (`id_servicio`, `tipo_consulta`) VALUES (18, 'Control general');
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `hora_llegada`, `origen`, `tipo_servicio`, `cedula_profesional`, `estado_atencion`, `fecha_creacion`) VALUES (16, '47193825', 19, DATE_ADD(@lunes, INTERVAL -11 DAY), '09:00:00', 'Atendida', 'Control clínico general', 1, 30, '08:50:00', 'Agenda', 'consulta', '46281539', 'Finalizado', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -18 DAY), '09:00:00'));
INSERT INTO `servicio` (`id_servicio`, `id_cita`, `cedula_empleado`, `precio`, `fecha_realizacion`, `duracion_minutos`, `observacion`, `id_mascota`, `fecha_creacion`, `estado_servicio`) VALUES (19, 16, '46281539', 850, DATE_ADD(@lunes, INTERVAL -11 DAY), 30, 'Revisión de piel y pelaje. Se deja seguimiento en la historia.', 19, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -11 DAY), '11:00:00'), 'Finalizado');
INSERT INTO `atencion_servicio` (`id_atencion`, `id_servicio`, `atencion_realizada`) VALUES (19, 19, 'Examen clínico general');
INSERT INTO `s_consulta` (`id_servicio`, `tipo_consulta`) VALUES (19, 'Control general');
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `hora_llegada`, `origen`, `tipo_servicio`, `cedula_profesional`, `estado_atencion`, `fecha_creacion`) VALUES (17, '52617348', 20, DATE_ADD(@lunes, INTERVAL -10 DAY), '09:00:00', 'Atendida', 'Control clínico general', 1, 30, '08:50:00', 'Agenda', 'consulta', '43862517', 'Finalizado', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -17 DAY), '09:00:00'));
INSERT INTO `servicio` (`id_servicio`, `id_cita`, `cedula_empleado`, `precio`, `fecha_realizacion`, `duracion_minutos`, `observacion`, `id_mascota`, `fecha_creacion`, `estado_servicio`) VALUES (20, 17, '43862517', 850, DATE_ADD(@lunes, INTERVAL -10 DAY), 30, 'Control de peso y revisión clínica general.', 20, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -10 DAY), '11:00:00'), 'Finalizado');
INSERT INTO `atencion_servicio` (`id_atencion`, `id_servicio`, `atencion_realizada`) VALUES (20, 20, 'Examen clínico general');
INSERT INTO `s_consulta` (`id_servicio`, `tipo_consulta`) VALUES (20, 'Control general');
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `hora_llegada`, `origen`, `tipo_servicio`, `cedula_profesional`, `estado_atencion`, `fecha_creacion`) VALUES (18, '40958271', 21, DATE_ADD(@lunes, INTERVAL -14 DAY), '09:00:00', 'Atendida', 'Baño y corte higiénico', 4, 90, '08:50:00', 'Agenda', 'acicalamiento', '53918426', 'Finalizado', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -21 DAY), '09:00:00'));
INSERT INTO `servicio` (`id_servicio`, `id_cita`, `cedula_empleado`, `precio`, `fecha_realizacion`, `duracion_minutos`, `observacion`, `id_mascota`, `fecha_creacion`, `estado_servicio`) VALUES (21, 18, '53918426', 950, DATE_ADD(@lunes, INTERVAL -14 DAY), 90, 'Baño, secado y corte higiénico. Pelaje sin nudos al finalizar.', 21, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -14 DAY), '11:00:00'), 'Finalizado');
INSERT INTO `atencion_servicio` (`id_atencion`, `id_servicio`, `atencion_realizada`) VALUES (21, 21, 'Baño y corte higiénico');
INSERT INTO `s_acicalamiento` (`id_servicio`, `alergias_observadas`, `descubrimientos`, `ansioso`) VALUES (21, 'Sin reacción observada', 'Pelaje en buen estado al finalizar.', 1);
INSERT INTO `servicio` (`id_servicio`, `id_cita`, `cedula_empleado`, `precio`, `fecha_realizacion`, `duracion_minutos`, `observacion`, `id_mascota`, `fecha_creacion`, `estado_servicio`) VALUES (22, NULL, '50182746', 650, DATE_ADD(@lunes, INTERVAL -13 DAY), 240, 'Estadía diurna completada. Retiro por su responsable.', 22, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -13 DAY), '11:00:00'), 'Finalizado');
INSERT INTO `atencion_servicio` (`id_atencion`, `id_servicio`, `atencion_realizada`) VALUES (22, 22, 'Cuidado y supervisión durante la estadía');
INSERT INTO `s_guarderia` (`id_servicio`, `fecha_hora_ingreso`, `fecha_hora_salida`, `estado_estadia`, `cantidad_animales`, `espacios_disponibles`) VALUES (22, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -13 DAY), '09:00:00'), TIMESTAMP(DATE_ADD(@lunes, INTERVAL -13 DAY), '13:00:00'), 'Finalizada', 1, 5);
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `hora_llegada`, `origen`, `tipo_servicio`, `cedula_profesional`, `estado_atencion`, `fecha_creacion`) VALUES (19, '53271649', 23, DATE_ADD(@lunes, INTERVAL -12 DAY), '09:00:00', 'Atendida', 'Intervención programada', 5, 120, '08:50:00', 'Agenda', 'cirugia', '46281539', 'Finalizado', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -19 DAY), '09:00:00'));
INSERT INTO `servicio` (`id_servicio`, `id_cita`, `cedula_empleado`, `precio`, `fecha_realizacion`, `duracion_minutos`, `observacion`, `id_mascota`, `fecha_creacion`, `estado_servicio`) VALUES (23, 19, '46281539', 4800, DATE_ADD(@lunes, INTERVAL -12 DAY), 120, 'Procedimiento finalizado. Se registra control posoperatorio.', 23, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -12 DAY), '11:00:00'), 'Finalizado');
INSERT INTO `atencion_servicio` (`id_atencion`, `id_servicio`, `atencion_realizada`) VALUES (23, 23, 'Evaluación y procedimiento quirúrgico');
INSERT INTO `s_cirugia` (`id_servicio`, `tipo_cirugia`) VALUES (23, 'Castración');
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `hora_llegada`, `origen`, `tipo_servicio`, `cedula_profesional`, `estado_atencion`, `fecha_creacion`) VALUES (20, '45729318', 24, DATE_ADD(@lunes, INTERVAL -11 DAY), '15:00:00', 'Atendida', 'Control clínico general', 1, 30, '14:50:00', 'Agenda', 'consulta', '43862517', 'Finalizado', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -18 DAY), '09:00:00'));
INSERT INTO `servicio` (`id_servicio`, `id_cita`, `cedula_empleado`, `precio`, `fecha_realizacion`, `duracion_minutos`, `observacion`, `id_mascota`, `fecha_creacion`, `estado_servicio`) VALUES (24, 20, '43862517', 850, DATE_ADD(@lunes, INTERVAL -11 DAY), 30, 'Control general con buen estado de ánimo y apetito conservado.', 24, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -11 DAY), '11:00:00'), 'Finalizado');
INSERT INTO `atencion_servicio` (`id_atencion`, `id_servicio`, `atencion_realizada`) VALUES (24, 24, 'Examen clínico general');
INSERT INTO `s_consulta` (`id_servicio`, `tipo_consulta`) VALUES (24, 'Control general');
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `hora_llegada`, `origen`, `tipo_servicio`, `cedula_profesional`, `estado_atencion`, `fecha_creacion`) VALUES (21, '90000001', 1, DATE_ADD(@lunes, INTERVAL -3 DAY), '09:00:00', 'Atendida', 'Control clínico general', 1, 30, '08:50:00', 'Agenda', 'consulta', '46281539', 'Finalizado', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -10 DAY), '09:00:00'));
INSERT INTO `servicio` (`id_servicio`, `id_cita`, `cedula_empleado`, `precio`, `fecha_realizacion`, `duracion_minutos`, `observacion`, `id_mascota`, `fecha_creacion`, `estado_servicio`) VALUES (25, 21, '46281539', 850, DATE_ADD(@lunes, INTERVAL -3 DAY), 30, 'Revisión de piel y pelaje. Se deja seguimiento en la historia.', 1, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -3 DAY), '11:00:00'), 'Finalizado');
INSERT INTO `atencion_servicio` (`id_atencion`, `id_servicio`, `atencion_realizada`) VALUES (25, 25, 'Examen clínico general');
INSERT INTO `s_consulta` (`id_servicio`, `tipo_consulta`) VALUES (25, 'Control general');
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `hora_llegada`, `origen`, `tipo_servicio`, `cedula_profesional`, `estado_atencion`, `fecha_creacion`) VALUES (22, '90000002', 2, DATE_ADD(@lunes, INTERVAL -7 DAY), '09:00:00', 'Atendida', 'Control clínico general', 1, 30, '08:50:00', 'Agenda', 'consulta', '43862517', 'Finalizado', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -14 DAY), '09:00:00'));
INSERT INTO `servicio` (`id_servicio`, `id_cita`, `cedula_empleado`, `precio`, `fecha_realizacion`, `duracion_minutos`, `observacion`, `id_mascota`, `fecha_creacion`, `estado_servicio`) VALUES (26, 22, '43862517', 850, DATE_ADD(@lunes, INTERVAL -7 DAY), 30, 'Control de peso y revisión clínica general.', 2, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -7 DAY), '11:00:00'), 'Finalizado');
INSERT INTO `atencion_servicio` (`id_atencion`, `id_servicio`, `atencion_realizada`) VALUES (26, 26, 'Examen clínico general');
INSERT INTO `s_consulta` (`id_servicio`, `tipo_consulta`) VALUES (26, 'Control general');
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `hora_llegada`, `origen`, `tipo_servicio`, `cedula_profesional`, `estado_atencion`, `fecha_creacion`) VALUES (23, '90000003', 3, DATE_ADD(@lunes, INTERVAL -6 DAY), '09:00:00', 'Atendida', 'Baño y corte higiénico', 4, 90, '08:50:00', 'Agenda', 'acicalamiento', '53918426', 'Finalizado', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -13 DAY), '09:00:00'));
INSERT INTO `servicio` (`id_servicio`, `id_cita`, `cedula_empleado`, `precio`, `fecha_realizacion`, `duracion_minutos`, `observacion`, `id_mascota`, `fecha_creacion`, `estado_servicio`) VALUES (27, 23, '53918426', 950, DATE_ADD(@lunes, INTERVAL -6 DAY), 90, 'Baño, secado y corte higiénico. Pelaje sin nudos al finalizar.', 3, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -6 DAY), '11:00:00'), 'Finalizado');
INSERT INTO `atencion_servicio` (`id_atencion`, `id_servicio`, `atencion_realizada`) VALUES (27, 27, 'Baño y corte higiénico');
INSERT INTO `s_acicalamiento` (`id_servicio`, `alergias_observadas`, `descubrimientos`, `ansioso`) VALUES (27, 'Sin reacción observada', 'Pelaje en buen estado al finalizar.', 1);
INSERT INTO `servicio` (`id_servicio`, `id_cita`, `cedula_empleado`, `precio`, `fecha_realizacion`, `duracion_minutos`, `observacion`, `id_mascota`, `fecha_creacion`, `estado_servicio`) VALUES (28, NULL, '50182746', 650, DATE_ADD(@lunes, INTERVAL -5 DAY), 240, 'Estadía diurna completada. Retiro por su responsable.', 4, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -5 DAY), '11:00:00'), 'Finalizado');
INSERT INTO `atencion_servicio` (`id_atencion`, `id_servicio`, `atencion_realizada`) VALUES (28, 28, 'Cuidado y supervisión durante la estadía');
INSERT INTO `s_guarderia` (`id_servicio`, `fecha_hora_ingreso`, `fecha_hora_salida`, `estado_estadia`, `cantidad_animales`, `espacios_disponibles`) VALUES (28, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -5 DAY), '09:00:00'), TIMESTAMP(DATE_ADD(@lunes, INTERVAL -5 DAY), '13:00:00'), 'Finalizada', 1, 5);
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `hora_llegada`, `origen`, `tipo_servicio`, `cedula_profesional`, `estado_atencion`, `fecha_creacion`) VALUES (24, '49328761', 5, DATE_ADD(@lunes, INTERVAL -4 DAY), '09:00:00', 'Atendida', 'Intervención programada', 5, 120, '08:50:00', 'Agenda', 'cirugia', '46281539', 'Finalizado', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -11 DAY), '09:00:00'));
INSERT INTO `servicio` (`id_servicio`, `id_cita`, `cedula_empleado`, `precio`, `fecha_realizacion`, `duracion_minutos`, `observacion`, `id_mascota`, `fecha_creacion`, `estado_servicio`) VALUES (29, 24, '46281539', 4800, DATE_ADD(@lunes, INTERVAL -4 DAY), 120, 'Procedimiento finalizado. Se registra control posoperatorio.', 5, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -4 DAY), '11:00:00'), 'Finalizado');
INSERT INTO `atencion_servicio` (`id_atencion`, `id_servicio`, `atencion_realizada`) VALUES (29, 29, 'Evaluación y procedimiento quirúrgico');
INSERT INTO `s_cirugia` (`id_servicio`, `tipo_cirugia`) VALUES (29, 'Castración');
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `hora_llegada`, `origen`, `tipo_servicio`, `cedula_profesional`, `estado_atencion`, `fecha_creacion`) VALUES (25, '51846329', 6, DATE_ADD(@lunes, INTERVAL -3 DAY), '15:00:00', 'Atendida', 'Control clínico general', 1, 30, '14:50:00', 'Agenda', 'consulta', '43862517', 'Finalizado', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -10 DAY), '09:00:00'));
INSERT INTO `servicio` (`id_servicio`, `id_cita`, `cedula_empleado`, `precio`, `fecha_realizacion`, `duracion_minutos`, `observacion`, `id_mascota`, `fecha_creacion`, `estado_servicio`) VALUES (30, 25, '43862517', 850, DATE_ADD(@lunes, INTERVAL -3 DAY), 30, 'Control general con buen estado de ánimo y apetito conservado.', 6, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -3 DAY), '11:00:00'), 'Finalizado');
INSERT INTO `atencion_servicio` (`id_atencion`, `id_servicio`, `atencion_realizada`) VALUES (30, 30, 'Examen clínico general');
INSERT INTO `s_consulta` (`id_servicio`, `tipo_consulta`) VALUES (30, 'Control general');

-- Sala de espera del día: consulta, peluquería y guardería con responsables distintos.
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `hora_llegada`, `origen`, `tipo_servicio`, `cedula_profesional`, `estado_atencion`, `fecha_creacion`) VALUES (26, '45819327', 4, @atencion, '09:00:00', 'Pendiente', 'Control y revisión clínica', 1, 30, '08:50:00', 'Agenda', 'consulta', '43862517', 'Esperando', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -2 DAY), '09:00:00'));
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `hora_llegada`, `origen`, `tipo_servicio`, `cedula_profesional`, `estado_atencion`, `fecha_creacion`) VALUES (27, '52617348', 8, @atencion, '10:00:00', 'Pendiente', 'Control y revisión clínica', 1, 30, '09:50:00', 'Agenda', 'consulta', '46281539', 'En atención', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -2 DAY), '09:00:00'));
INSERT INTO `servicio` (`id_servicio`, `id_cita`, `cedula_empleado`, `precio`, `fecha_realizacion`, `duracion_minutos`, `observacion`, `id_mascota`, `estado_servicio`) VALUES (32, 27, '46281539', 850, @atencion, 30, 'Atención iniciada; pendiente completar el registro.', 8, 'En curso');
INSERT INTO `s_consulta` (`id_servicio`, `tipo_consulta`) VALUES (32, 'Control general');
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `hora_llegada`, `origen`, `tipo_servicio`, `cedula_profesional`, `estado_atencion`, `fecha_creacion`) VALUES (28, '51846329', 18, @atencion, '09:00:00', 'Pendiente', 'Baño y corte', 4, 90, '08:55:00', 'Agenda', 'acicalamiento', '52741683', 'Esperando', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -2 DAY), '09:00:00'));
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `hora_llegada`, `origen`, `tipo_servicio`, `cedula_profesional`, `estado_atencion`, `fecha_creacion`) VALUES (29, '40958271', 21, @atencion, '09:00:00', 'Pendiente', 'Ingreso de estadía diurna', NULL, 30, '08:45:00', 'Sin turno', 'guarderia', '50182746', 'En atención', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -2 DAY), '09:00:00'));
INSERT INTO `servicio` (`id_servicio`, `id_cita`, `cedula_empleado`, `precio`, `fecha_realizacion`, `duracion_minutos`, `observacion`, `id_mascota`, `estado_servicio`) VALUES (34, 29, '50182746', 650, @atencion, 240, 'Atención iniciada; pendiente completar el registro.', 21, 'En curso');
INSERT INTO `s_guarderia` (`id_servicio`, `fecha_hora_ingreso`, `fecha_hora_salida`, `estado_estadia`, `cantidad_animales`, `espacios_disponibles`) VALUES (34, TIMESTAMP(@atencion, '09:00:00'), NULL, 'En curso', 1, 5);

-- Reservas próximas: horarios libres en ambos sectores y casos cancelados para consultar.
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `origen`, `tipo_servicio`, `estado_atencion`, `fecha_creacion`) VALUES (30, '90000001', 1, DATE_ADD(@lunes, INTERVAL 7 DAY), '09:00:00', 'Pendiente', 'Consulta general - Luna', 1, 30, 'Agenda', 'consulta', 'Sin llegada', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -1 DAY), '09:00:00'));
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `origen`, `tipo_servicio`, `estado_atencion`, `fecha_creacion`) VALUES (31, '90000002', 2, DATE_ADD(@lunes, INTERVAL 7 DAY), '10:30:00', 'Pendiente', 'Acicalamiento - Milo', 4, 90, 'Agenda', 'acicalamiento', 'Sin llegada', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -1 DAY), '09:00:00'));
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `origen`, `tipo_servicio`, `estado_atencion`, `fecha_creacion`) VALUES (32, '90000003', 3, DATE_ADD(@lunes, INTERVAL 7 DAY), '15:00:00', 'Pendiente', 'Vacunación - Kira', 2, 20, 'Agenda', 'consulta', 'Sin llegada', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -1 DAY), '09:00:00'));
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `origen`, `tipo_servicio`, `estado_atencion`, `fecha_creacion`) VALUES (33, '45819327', 4, DATE_ADD(@lunes, INTERVAL 8 DAY), '09:00:00', 'Pendiente', 'Consulta general - Toby', 1, 30, 'Agenda', 'consulta', 'Sin llegada', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -1 DAY), '09:00:00'));
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `origen`, `tipo_servicio`, `estado_atencion`, `fecha_creacion`) VALUES (34, '49328761', 5, DATE_ADD(@lunes, INTERVAL 8 DAY), '10:30:00', 'Pendiente', 'Acicalamiento - Nina', 4, 90, 'Agenda', 'acicalamiento', 'Sin llegada', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -1 DAY), '09:00:00'));
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `origen`, `tipo_servicio`, `estado_atencion`, `fecha_creacion`) VALUES (35, '51846329', 6, DATE_ADD(@lunes, INTERVAL 8 DAY), '15:00:00', 'Pendiente', 'Vacunación - Simón', 2, 20, 'Agenda', 'consulta', 'Sin llegada', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -1 DAY), '09:00:00'));
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `origen`, `tipo_servicio`, `estado_atencion`, `fecha_creacion`) VALUES (36, '47193825', 7, DATE_ADD(@lunes, INTERVAL 9 DAY), '09:00:00', 'Pendiente', 'Consulta general - Rocky', 1, 30, 'Agenda', 'consulta', 'Sin llegada', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -1 DAY), '09:00:00'));
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `origen`, `tipo_servicio`, `estado_atencion`, `fecha_creacion`) VALUES (37, '52617348', 8, DATE_ADD(@lunes, INTERVAL 9 DAY), '10:30:00', 'Pendiente', 'Acicalamiento - Olivia', 4, 90, 'Agenda', 'acicalamiento', 'Sin llegada', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -1 DAY), '09:00:00'));
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `origen`, `tipo_servicio`, `estado_atencion`, `fecha_creacion`) VALUES (38, '40958271', 9, DATE_ADD(@lunes, INTERVAL 9 DAY), '15:00:00', 'Pendiente', 'Vacunación - Coco', 2, 20, 'Agenda', 'consulta', 'Sin llegada', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -1 DAY), '09:00:00'));
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `origen`, `tipo_servicio`, `estado_atencion`, `fecha_creacion`) VALUES (39, '48612953', 10, DATE_ADD(@lunes, INTERVAL 10 DAY), '09:00:00', 'Pendiente', 'Consulta general - Mora', 1, 30, 'Agenda', 'consulta', 'Sin llegada', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -1 DAY), '09:00:00'));
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `origen`, `tipo_servicio`, `estado_atencion`, `fecha_creacion`) VALUES (40, '53271649', 11, DATE_ADD(@lunes, INTERVAL 10 DAY), '10:30:00', 'Pendiente', 'Acicalamiento - Felipe', 4, 90, 'Agenda', 'acicalamiento', 'Sin llegada', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -1 DAY), '09:00:00'));
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `origen`, `tipo_servicio`, `estado_atencion`, `fecha_creacion`) VALUES (41, '45729318', 12, DATE_ADD(@lunes, INTERVAL 10 DAY), '15:00:00', 'Pendiente', 'Vacunación - Frida', 2, 20, 'Agenda', 'consulta', 'Sin llegada', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -1 DAY), '09:00:00'));
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `tipo_servicio`, `fecha_creacion`) VALUES (42, '90000001', 1, DATE_ADD(@lunes, INTERVAL 12 DAY), '10:00:00', 'Cancelada', 'Cambio de disponibilidad del responsable.', 1, 30, 'consulta', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -3 DAY), '09:00:00'));
INSERT INTO `cita` (`id_cita`, `cedula_cliente`, `id_mascota`, `fecha`, `hora`, `estatus`, `motivo`, `id_tipo_servicio`, `duracion_minutos`, `tipo_servicio`, `fecha_creacion`) VALUES (43, '90000002', 2, DATE_ADD(@lunes, INTERVAL 12 DAY), '11:00:00', 'Cancelada', 'Cambio de disponibilidad del responsable.', 1, 30, 'consulta', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -3 DAY), '09:00:00'));

-- Facturas pagadas y pendientes. Cada salida identifica su lote y su detalle; una baja reintegra existencias.
INSERT INTO `factura` (`num_factura`, `cedula_cliente`, `nombre_veterinaria`, `fecha_factura`, `rut`, `hora`, `metodo_pago`, `cuotas`, `fecha_creacion`, `origen`, `estado_pago`) VALUES (1, '90000001', 'Clínica Veterinaria Sienra', DATE_ADD(@lunes, INTERVAL -35 DAY), '219999990019', '11:00:00', 'Efectivo', 1, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -35 DAY), '11:00:00'), 'Mostrador', 'Pagado');
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (1, 1, NULL, 1, 1, 'Consulta clínica', 696.7213, 22, 850.00, 'Efectivo', 1, 1, NULL);
INSERT INTO `factura` (`num_factura`, `cedula_cliente`, `nombre_veterinaria`, `fecha_factura`, `rut`, `hora`, `metodo_pago`, `cuotas`, `fecha_creacion`, `origen`, `estado_pago`) VALUES (2, '90000002', 'Clínica Veterinaria Sienra', DATE_ADD(@lunes, INTERVAL -34 DAY), '219999990019', '11:00:00', 'Transferencia', 1, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -34 DAY), '11:00:00'), 'Mostrador', 'Pagado');
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (2, 2, NULL, 2, 1, 'Consulta clínica', 696.7213, 22, 850.00, 'Transferencia', 1, 1, NULL);
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (3, 2, 'ALI-CAN-CACH-3', NULL, 3, 'Alimento para cachorros 3 kg', 565.5738, 22, 2070.00, 'Transferencia', 1, 1, NULL);
INSERT INTO `factura` (`num_factura`, `cedula_cliente`, `nombre_veterinaria`, `fecha_factura`, `rut`, `hora`, `metodo_pago`, `cuotas`, `fecha_creacion`, `origen`, `estado_pago`) VALUES (3, '90000003', 'Clínica Veterinaria Sienra', DATE_ADD(@lunes, INTERVAL -33 DAY), '219999990019', '11:00:00', 'Tarjeta', 1, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -33 DAY), '11:00:00'), 'Mostrador', 'Pagado');
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (4, 3, NULL, 3, 1, 'Acicalamiento', 778.6885, 22, 950.00, 'Tarjeta', 1, 1, NULL);
INSERT INTO `factura` (`num_factura`, `cedula_cliente`, `nombre_veterinaria`, `fecha_factura`, `rut`, `hora`, `metodo_pago`, `cuotas`, `fecha_creacion`, `origen`, `estado_pago`) VALUES (4, '45819327', 'Clínica Veterinaria Sienra', DATE_ADD(@lunes, INTERVAL -32 DAY), '219999990019', '11:00:00', 'Efectivo', 1, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -32 DAY), '11:00:00'), 'Mostrador', 'Pagado');
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (5, 4, NULL, 4, 1, 'Estadía diurna', 532.7869, 22, 650.00, 'Efectivo', 1, 1, NULL);
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (6, 4, 'ALI-FEL-ADU-3', NULL, 2, 'Alimento felino adulto 3 kg', 672.1311, 22, 1640.00, 'Efectivo', 1, 1, NULL);
INSERT INTO `factura` (`num_factura`, `cedula_cliente`, `nombre_veterinaria`, `fecha_factura`, `rut`, `hora`, `metodo_pago`, `cuotas`, `fecha_creacion`, `origen`, `estado_pago`) VALUES (5, '49328761', 'Clínica Veterinaria Sienra', DATE_ADD(@lunes, INTERVAL -31 DAY), '219999990019', '11:00:00', 'Transferencia', 1, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -31 DAY), '11:00:00'), 'Mostrador', 'Pagado');
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (7, 5, NULL, 5, 1, 'Intervención quirúrgica', 3934.4262, 22, 4800.00, 'Transferencia', 1, 1, NULL);
INSERT INTO `factura` (`num_factura`, `cedula_cliente`, `nombre_veterinaria`, `fecha_factura`, `rut`, `hora`, `metodo_pago`, `cuotas`, `fecha_creacion`, `origen`, `estado_pago`) VALUES (6, '51846329', 'Clínica Veterinaria Sienra', DATE_ADD(@lunes, INTERVAL -35 DAY), '219999990019', '11:00:00', 'Tarjeta', 1, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -35 DAY), '11:00:00'), 'Mostrador', 'Pagado');
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (8, 6, NULL, 6, 1, 'Consulta clínica', 696.7213, 22, 850.00, 'Tarjeta', 1, 1, NULL);
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (9, 6, 'ALI-FEL-EST-3', NULL, 1, 'Alimento felino esterilizado 3 kg', 803.2787, 22, 980.00, 'Tarjeta', 1, 1, NULL);
INSERT INTO `factura` (`num_factura`, `cedula_cliente`, `nombre_veterinaria`, `fecha_factura`, `rut`, `hora`, `metodo_pago`, `cuotas`, `fecha_creacion`, `origen`, `estado_pago`) VALUES (7, '47193825', 'Clínica Veterinaria Sienra', DATE_ADD(@lunes, INTERVAL -27 DAY), '219999990019', '11:00:00', 'Efectivo', 1, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -27 DAY), '11:00:00'), 'Mostrador', 'Pagado');
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (10, 7, NULL, 7, 1, 'Consulta clínica', 696.7213, 22, 850.00, 'Efectivo', 1, 1, NULL);
INSERT INTO `factura` (`num_factura`, `cedula_cliente`, `nombre_veterinaria`, `fecha_factura`, `rut`, `hora`, `metodo_pago`, `cuotas`, `fecha_creacion`, `origen`, `estado_pago`) VALUES (8, '52617348', 'Clínica Veterinaria Sienra', DATE_ADD(@lunes, INTERVAL -26 DAY), '219999990019', '11:00:00', 'Transferencia', 1, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -26 DAY), '11:00:00'), 'Mostrador', 'Pagado');
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (11, 8, NULL, 8, 1, 'Consulta clínica', 696.7213, 22, 850.00, 'Transferencia', 1, 1, NULL);
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (12, 8, 'ALI-CAN-SEN-8', NULL, 3, 'Alimento canino sénior 8 kg', 1344.2623, 22, 4920.00, 'Transferencia', 1, 1, NULL);
INSERT INTO `factura` (`num_factura`, `cedula_cliente`, `nombre_veterinaria`, `fecha_factura`, `rut`, `hora`, `metodo_pago`, `cuotas`, `fecha_creacion`, `origen`, `estado_pago`) VALUES (9, '40958271', 'Clínica Veterinaria Sienra', DATE_ADD(@lunes, INTERVAL -25 DAY), '219999990019', '11:00:00', 'Tarjeta', 1, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -25 DAY), '11:00:00'), 'Mostrador', 'Pagado');
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (13, 9, NULL, 9, 1, 'Acicalamiento', 778.6885, 22, 950.00, 'Tarjeta', 1, 1, NULL);
INSERT INTO `factura` (`num_factura`, `cedula_cliente`, `nombre_veterinaria`, `fecha_factura`, `rut`, `hora`, `metodo_pago`, `cuotas`, `fecha_creacion`, `origen`, `estado_pago`) VALUES (10, '48612953', 'Clínica Veterinaria Sienra', DATE_ADD(@lunes, INTERVAL -24 DAY), '219999990019', '11:00:00', 'Efectivo', 1, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -24 DAY), '11:00:00'), 'Mostrador', 'Pagado');
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (14, 10, NULL, 10, 1, 'Estadía diurna', 532.7869, 22, 650.00, 'Efectivo', 1, 1, NULL);
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (15, 10, 'SNK-CAN-200', NULL, 2, 'Bocaditos caninos 200 g', 172.1311, 22, 420.00, 'Efectivo', 1, 1, NULL);
INSERT INTO `factura` (`num_factura`, `cedula_cliente`, `nombre_veterinaria`, `fecha_factura`, `rut`, `hora`, `metodo_pago`, `cuotas`, `fecha_creacion`, `origen`, `estado_pago`) VALUES (11, '53271649', 'Clínica Veterinaria Sienra', DATE_ADD(@lunes, INTERVAL -28 DAY), '219999990019', '11:00:00', 'Transferencia', 1, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -28 DAY), '11:00:00'), 'Mostrador', 'Pagado');
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (16, 11, NULL, 11, 1, 'Intervención quirúrgica', 3934.4262, 22, 4800.00, 'Transferencia', 1, 1, NULL);
INSERT INTO `factura` (`num_factura`, `cedula_cliente`, `nombre_veterinaria`, `fecha_factura`, `rut`, `hora`, `metodo_pago`, `cuotas`, `fecha_creacion`, `origen`, `estado_pago`) VALUES (12, '45729318', 'Clínica Veterinaria Sienra', DATE_ADD(@lunes, INTERVAL -27 DAY), '219999990019', '11:00:00', 'Tarjeta', 1, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -27 DAY), '11:00:00'), 'Mostrador', 'Pagado');
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (17, 12, NULL, 12, 1, 'Consulta clínica', 696.7213, 22, 850.00, 'Tarjeta', 1, 1, NULL);
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (18, 12, 'SNK-FEL-60', NULL, 1, 'Bocaditos felinos 60 g', 147.5410, 22, 180.00, 'Tarjeta', 1, 1, NULL);
INSERT INTO `factura` (`num_factura`, `cedula_cliente`, `nombre_veterinaria`, `fecha_factura`, `rut`, `hora`, `metodo_pago`, `cuotas`, `fecha_creacion`, `origen`, `estado_pago`) VALUES (13, '90000001', 'Clínica Veterinaria Sienra', DATE_ADD(@lunes, INTERVAL -19 DAY), '219999990019', '11:00:00', 'Efectivo', 1, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -19 DAY), '11:00:00'), 'Mostrador', 'Pagado');
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (19, 13, NULL, 13, 1, 'Consulta clínica', 696.7213, 22, 850.00, 'Efectivo', 1, 1, NULL);
INSERT INTO `factura` (`num_factura`, `cedula_cliente`, `nombre_veterinaria`, `fecha_factura`, `rut`, `hora`, `metodo_pago`, `cuotas`, `fecha_creacion`, `origen`, `estado_pago`) VALUES (14, '90000002', 'Clínica Veterinaria Sienra', DATE_ADD(@lunes, INTERVAL -18 DAY), '219999990019', '11:00:00', 'Transferencia', 1, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -18 DAY), '11:00:00'), 'Mostrador', 'Pagado');
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (20, 14, NULL, 14, 1, 'Consulta clínica', 696.7213, 22, 850.00, 'Transferencia', 1, 1, NULL);
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (21, 14, 'ACC-COLL-M', NULL, 3, 'Collar regulable talle M', 262.2951, 22, 960.00, 'Transferencia', 1, 1, NULL);
INSERT INTO `factura` (`num_factura`, `cedula_cliente`, `nombre_veterinaria`, `fecha_factura`, `rut`, `hora`, `metodo_pago`, `cuotas`, `fecha_creacion`, `origen`, `estado_pago`) VALUES (15, '90000003', 'Clínica Veterinaria Sienra', DATE_ADD(@lunes, INTERVAL -17 DAY), '219999990019', '11:00:00', 'Tarjeta', 1, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -17 DAY), '11:00:00'), 'Mostrador', 'Pagado');
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (22, 15, NULL, 15, 1, 'Acicalamiento', 778.6885, 22, 950.00, 'Tarjeta', 1, 1, NULL);
INSERT INTO `factura` (`num_factura`, `cedula_cliente`, `nombre_veterinaria`, `fecha_factura`, `rut`, `hora`, `metodo_pago`, `cuotas`, `fecha_creacion`, `origen`, `estado_pago`) VALUES (16, '45819327', 'Clínica Veterinaria Sienra', DATE_ADD(@lunes, INTERVAL -21 DAY), '219999990019', '11:00:00', 'Efectivo', 1, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -21 DAY), '11:00:00'), 'Mostrador', 'Pagado');
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (23, 16, NULL, 16, 1, 'Estadía diurna', 532.7869, 22, 650.00, 'Efectivo', 1, 1, NULL);
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (24, 16, 'ACC-ARN-M', NULL, 2, 'Arnés acolchado talle M', 647.5410, 22, 1580.00, 'Efectivo', 1, 1, NULL);
INSERT INTO `factura` (`num_factura`, `cedula_cliente`, `nombre_veterinaria`, `fecha_factura`, `rut`, `hora`, `metodo_pago`, `cuotas`, `fecha_creacion`, `origen`, `estado_pago`) VALUES (17, '49328761', 'Clínica Veterinaria Sienra', DATE_ADD(@lunes, INTERVAL -20 DAY), '219999990019', '11:00:00', 'Transferencia', 1, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -20 DAY), '11:00:00'), 'Mostrador', 'Pagado');
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (25, 17, NULL, 17, 1, 'Intervención quirúrgica', 3934.4262, 22, 4800.00, 'Transferencia', 1, 1, NULL);
INSERT INTO `factura` (`num_factura`, `cedula_cliente`, `nombre_veterinaria`, `fecha_factura`, `rut`, `hora`, `metodo_pago`, `cuotas`, `fecha_creacion`, `origen`, `estado_pago`) VALUES (18, '51846329', 'Clínica Veterinaria Sienra', DATE_ADD(@lunes, INTERVAL -19 DAY), '219999990019', '11:00:00', 'Tarjeta', 1, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -19 DAY), '11:00:00'), 'Mostrador', 'Pagado');
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (26, 18, NULL, 18, 1, 'Consulta clínica', 696.7213, 22, 850.00, 'Tarjeta', 1, 1, NULL);
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (27, 18, 'ACC-COR-120', NULL, 1, 'Correa de paseo 1,20 m', 368.8525, 22, 450.00, 'Tarjeta', 1, 1, NULL);
INSERT INTO `factura` (`num_factura`, `cedula_cliente`, `nombre_veterinaria`, `fecha_factura`, `rut`, `hora`, `metodo_pago`, `cuotas`, `fecha_creacion`, `origen`, `estado_pago`) VALUES (19, '47193825', 'Clínica Veterinaria Sienra', DATE_ADD(@lunes, INTERVAL -11 DAY), '219999990019', '11:00:00', 'Efectivo', 1, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -11 DAY), '11:00:00'), 'Mostrador', 'Pagado');
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (28, 19, NULL, 19, 1, 'Consulta clínica', 696.7213, 22, 850.00, 'Efectivo', 1, 1, NULL);
INSERT INTO `factura` (`num_factura`, `cedula_cliente`, `nombre_veterinaria`, `fecha_factura`, `rut`, `hora`, `metodo_pago`, `cuotas`, `fecha_creacion`, `origen`, `estado_pago`) VALUES (20, '52617348', 'Clínica Veterinaria Sienra', DATE_ADD(@lunes, INTERVAL -10 DAY), '219999990019', '11:00:00', 'Transferencia', 1, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -10 DAY), '11:00:00'), 'Mostrador', 'Pagado');
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (29, 20, NULL, 20, 1, 'Consulta clínica', 696.7213, 22, 850.00, 'Transferencia', 1, 1, NULL);
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (30, 20, 'ACC-COM-750', NULL, 3, 'Comedero de acero 750 ml', 295.0820, 22, 1080.00, 'Transferencia', 1, 1, NULL);
INSERT INTO `factura` (`num_factura`, `cedula_cliente`, `nombre_veterinaria`, `fecha_factura`, `rut`, `hora`, `metodo_pago`, `cuotas`, `fecha_creacion`, `origen`, `estado_pago`) VALUES (21, '40958271', 'Clínica Veterinaria Sienra', DATE_ADD(@lunes, INTERVAL -14 DAY), '219999990019', '11:00:00', 'Tarjeta', 1, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -14 DAY), '11:00:00'), 'Mostrador', 'Pagado');
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (31, 21, NULL, 21, 1, 'Acicalamiento', 778.6885, 22, 950.00, 'Tarjeta', 1, 1, NULL);
INSERT INTO `factura` (`num_factura`, `cedula_cliente`, `nombre_veterinaria`, `fecha_factura`, `rut`, `hora`, `metodo_pago`, `cuotas`, `fecha_creacion`, `origen`, `estado_pago`) VALUES (22, '48612953', 'Clínica Veterinaria Sienra', DATE_ADD(@lunes, INTERVAL -13 DAY), '219999990019', '11:00:00', 'Efectivo', 1, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -13 DAY), '11:00:00'), 'Mostrador', 'Pagado');
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (32, 22, NULL, 22, 1, 'Estadía diurna', 532.7869, 22, 650.00, 'Efectivo', 1, 1, NULL);
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (33, 22, 'JUG-PEL-M', NULL, 2, 'Pelota de goma mediana', 196.7213, 22, 480.00, 'Efectivo', 1, 1, NULL);
INSERT INTO `factura` (`num_factura`, `cedula_cliente`, `nombre_veterinaria`, `fecha_factura`, `rut`, `hora`, `metodo_pago`, `cuotas`, `fecha_creacion`, `origen`, `estado_pago`) VALUES (23, '53271649', 'Clínica Veterinaria Sienra', DATE_ADD(@lunes, INTERVAL -12 DAY), '219999990019', '11:00:00', 'Transferencia', 1, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -12 DAY), '11:00:00'), 'Mostrador', 'Pagado');
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (34, 23, NULL, 23, 1, 'Intervención quirúrgica', 3934.4262, 22, 4800.00, 'Transferencia', 1, 1, NULL);
INSERT INTO `factura` (`num_factura`, `cedula_cliente`, `nombre_veterinaria`, `fecha_factura`, `rut`, `hora`, `metodo_pago`, `cuotas`, `fecha_creacion`, `origen`, `estado_pago`) VALUES (24, '45729318', 'Clínica Veterinaria Sienra', DATE_ADD(@lunes, INTERVAL -11 DAY), '219999990019', '11:00:00', 'Tarjeta', 1, TIMESTAMP(DATE_ADD(@lunes, INTERVAL -11 DAY), '11:00:00'), 'Mostrador', 'Pagado');
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (35, 24, NULL, 24, 1, 'Consulta clínica', 696.7213, 22, 850.00, 'Tarjeta', 1, 1, NULL);
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (36, 24, 'JUG-SOG-30', NULL, 1, 'Soga de algodón 30 cm', 237.7049, 22, 290.00, 'Tarjeta', 1, 1, NULL);
INSERT INTO `factura` (`num_factura`, `cedula_cliente`, `nombre_veterinaria`, `fecha_factura`, `rut`, `hora`, `metodo_pago`, `cuotas`, `fecha_creacion`, `origen`, `estado_pago`) VALUES (25, '90000001', 'Clínica Veterinaria Sienra', DATE_ADD(@hoy, INTERVAL 0 DAY), '219999990019', '10:30:00', 'Pago en clínica', 1, TIMESTAMP(DATE_ADD(@hoy, INTERVAL 0 DAY), '10:30:00'), 'Tienda', 'Pendiente');
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (37, 25, 'ALI-CAN-ADU-15', NULL, 1, 'Alimento canino adulto 15 kg', 1549.1803, 22, 1890.00, 'Pago en clínica', 1, 1, NULL);
INSERT INTO `factura` (`num_factura`, `cedula_cliente`, `nombre_veterinaria`, `fecha_factura`, `rut`, `hora`, `metodo_pago`, `cuotas`, `fecha_creacion`, `origen`, `estado_pago`) VALUES (26, '90000002', 'Clínica Veterinaria Sienra', DATE_ADD(@hoy, INTERVAL -1 DAY), '219999990019', '10:30:00', 'Pago en clínica', 1, TIMESTAMP(DATE_ADD(@hoy, INTERVAL -1 DAY), '10:30:00'), 'Tienda', 'Pendiente');
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (38, 26, 'ALI-FEL-ADU-3', NULL, 1, 'Alimento felino adulto 3 kg', 672.1311, 22, 820.00, 'Pago en clínica', 1, 1, NULL);
INSERT INTO `factura` (`num_factura`, `cedula_cliente`, `nombre_veterinaria`, `fecha_factura`, `rut`, `hora`, `metodo_pago`, `cuotas`, `fecha_creacion`, `origen`, `estado_pago`) VALUES (27, '90000003', 'Clínica Veterinaria Sienra', DATE_ADD(@hoy, INTERVAL -2 DAY), '219999990019', '10:30:00', 'Pago en clínica', 1, TIMESTAMP(DATE_ADD(@hoy, INTERVAL -2 DAY), '10:30:00'), 'Tienda', 'Pendiente');
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (39, 27, 'ACC-COR-120', NULL, 1, 'Correa de paseo 1,20 m', 368.8525, 22, 450.00, 'Pago en clínica', 1, 1, NULL);
INSERT INTO `factura` (`num_factura`, `cedula_cliente`, `nombre_veterinaria`, `fecha_factura`, `rut`, `hora`, `metodo_pago`, `cuotas`, `origen`, `estado_pago`) VALUES (28, '49328761', 'Clínica Veterinaria Sienra', DATE_ADD(@hoy, INTERVAL -1 DAY), '219999990019', '11:00:00', 'Efectivo', 1, 'Mostrador', 'Pagado');
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (40, 28, 'HIG-CEP-M', NULL, 5, 'Cepillo de cerdas suaves', 229.5082, 22, 1400.00, 'Efectivo', 1, 1, NULL);
INSERT INTO `factura` (`num_factura`, `cedula_cliente`, `nombre_veterinaria`, `fecha_factura`, `rut`, `hora`, `metodo_pago`, `cuotas`, `origen`, `estado_pago`, `activo`, `fecha_baja`) VALUES (29, '51846329', 'Clínica Veterinaria Sienra', DATE_ADD(@hoy, INTERVAL -4 DAY), '219999990019', '11:00:00', 'Efectivo', 1, 'Mostrador', 'Pagado', 0, TIMESTAMP(DATE_ADD(@hoy, INTERVAL -4 DAY), '12:00:00'));
INSERT INTO `detalle_factura` (`id_detalle`, `num_factura`, `sku_producto`, `id_servicio`, `cantidad`, `detalle`, `precio_unitario`, `iva`, `total_linea`, `metodo_pago`, `cuotas`, `activo`, `fecha_baja`) VALUES (41, 29, 'JUG-PEL-M', NULL, 1, 'Pelota de goma mediana', 196.7213, 22, 240.00, 'Efectivo', 1, 0, TIMESTAMP(DATE_ADD(@hoy, INTERVAL -4 DAY), '12:00:00'));

-- Saldos finales y libro de movimientos coinciden lote por lote.
INSERT INTO `lote_producto` (`id_lote_producto`, `sku_producto`, `id_proveedor`, `numero_lote`, `cantidad_recibida`, `cantidad_disponible`, `fecha_envio`, `fecha_envase`, `fecha_vencimiento`) VALUES (1, 'ALI-CAN-ADU-15', 1, 'LP-0001-A', 25, 24, DATE_ADD(@hoy, INTERVAL -100 DAY), DATE_ADD(@hoy, INTERVAL -120 DAY), DATE_ADD(@hoy, INTERVAL 365 DAY));
INSERT INTO `lote_producto` (`id_lote_producto`, `sku_producto`, `id_proveedor`, `numero_lote`, `cantidad_recibida`, `cantidad_disponible`, `fecha_envio`, `fecha_envase`, `fecha_vencimiento`) VALUES (2, 'ALI-CAN-CACH-3', 2, 'LP-0002-A', 26, 23, DATE_ADD(@hoy, INTERVAL -100 DAY), DATE_ADD(@hoy, INTERVAL -120 DAY), DATE_ADD(@hoy, INTERVAL 365 DAY));
INSERT INTO `lote_producto` (`id_lote_producto`, `sku_producto`, `id_proveedor`, `numero_lote`, `cantidad_recibida`, `cantidad_disponible`, `fecha_envio`, `fecha_envase`, `fecha_vencimiento`) VALUES (3, 'ALI-FEL-ADU-3', 3, 'LP-0003-A', 27, 24, DATE_ADD(@hoy, INTERVAL -100 DAY), DATE_ADD(@hoy, INTERVAL -120 DAY), DATE_ADD(@hoy, INTERVAL 365 DAY));
INSERT INTO `lote_producto` (`id_lote_producto`, `sku_producto`, `id_proveedor`, `numero_lote`, `cantidad_recibida`, `cantidad_disponible`, `fecha_envio`, `fecha_envase`, `fecha_vencimiento`) VALUES (4, 'ALI-FEL-EST-3', 4, 'LP-0004-A', 28, 27, DATE_ADD(@hoy, INTERVAL -100 DAY), DATE_ADD(@hoy, INTERVAL -120 DAY), DATE_ADD(@hoy, INTERVAL 365 DAY));
INSERT INTO `lote_producto` (`id_lote_producto`, `sku_producto`, `id_proveedor`, `numero_lote`, `cantidad_recibida`, `cantidad_disponible`, `fecha_envio`, `fecha_envase`, `fecha_vencimiento`) VALUES (5, 'ALI-CAN-SEN-8', 5, 'LP-0005-A', 29, 26, DATE_ADD(@hoy, INTERVAL -100 DAY), DATE_ADD(@hoy, INTERVAL -120 DAY), DATE_ADD(@hoy, INTERVAL 365 DAY));
INSERT INTO `lote_producto` (`id_lote_producto`, `sku_producto`, `id_proveedor`, `numero_lote`, `cantidad_recibida`, `cantidad_disponible`, `fecha_envio`, `fecha_envase`, `fecha_vencimiento`) VALUES (6, 'SNK-CAN-200', 6, 'LP-0006-A', 24, 22, DATE_ADD(@hoy, INTERVAL -100 DAY), DATE_ADD(@hoy, INTERVAL -120 DAY), DATE_ADD(@hoy, INTERVAL 365 DAY));
INSERT INTO `lote_producto` (`id_lote_producto`, `sku_producto`, `id_proveedor`, `numero_lote`, `cantidad_recibida`, `cantidad_disponible`, `fecha_envio`, `fecha_envase`, `fecha_vencimiento`) VALUES (7, 'SNK-FEL-60', 1, 'LP-0007-A', 25, 24, DATE_ADD(@hoy, INTERVAL -100 DAY), DATE_ADD(@hoy, INTERVAL -120 DAY), DATE_ADD(@hoy, INTERVAL 365 DAY));
INSERT INTO `lote_producto` (`id_lote_producto`, `sku_producto`, `id_proveedor`, `numero_lote`, `cantidad_recibida`, `cantidad_disponible`, `fecha_envio`, `fecha_envase`, `fecha_vencimiento`) VALUES (8, 'ACC-COLL-M', 2, 'LP-0008-A', 26, 23, DATE_ADD(@hoy, INTERVAL -100 DAY), DATE_ADD(@hoy, INTERVAL -120 DAY), NULL);
INSERT INTO `lote_producto` (`id_lote_producto`, `sku_producto`, `id_proveedor`, `numero_lote`, `cantidad_recibida`, `cantidad_disponible`, `fecha_envio`, `fecha_envase`, `fecha_vencimiento`) VALUES (9, 'ACC-ARN-M', 3, 'LP-0009-A', 27, 25, DATE_ADD(@hoy, INTERVAL -100 DAY), DATE_ADD(@hoy, INTERVAL -120 DAY), NULL);
INSERT INTO `lote_producto` (`id_lote_producto`, `sku_producto`, `id_proveedor`, `numero_lote`, `cantidad_recibida`, `cantidad_disponible`, `fecha_envio`, `fecha_envase`, `fecha_vencimiento`) VALUES (10, 'ACC-COR-120', 4, 'LP-0010-A', 28, 26, DATE_ADD(@hoy, INTERVAL -100 DAY), DATE_ADD(@hoy, INTERVAL -120 DAY), NULL);
INSERT INTO `lote_producto` (`id_lote_producto`, `sku_producto`, `id_proveedor`, `numero_lote`, `cantidad_recibida`, `cantidad_disponible`, `fecha_envio`, `fecha_envase`, `fecha_vencimiento`) VALUES (11, 'ACC-COM-750', 5, 'LP-0011-A', 29, 26, DATE_ADD(@hoy, INTERVAL -100 DAY), DATE_ADD(@hoy, INTERVAL -120 DAY), NULL);
INSERT INTO `lote_producto` (`id_lote_producto`, `sku_producto`, `id_proveedor`, `numero_lote`, `cantidad_recibida`, `cantidad_disponible`, `fecha_envio`, `fecha_envase`, `fecha_vencimiento`) VALUES (12, 'JUG-PEL-M', 6, 'LP-0012-A', 24, 22, DATE_ADD(@hoy, INTERVAL -100 DAY), DATE_ADD(@hoy, INTERVAL -120 DAY), NULL);
INSERT INTO `lote_producto` (`id_lote_producto`, `sku_producto`, `id_proveedor`, `numero_lote`, `cantidad_recibida`, `cantidad_disponible`, `fecha_envio`, `fecha_envase`, `fecha_vencimiento`) VALUES (13, 'JUG-SOG-30', 1, 'LP-0013-A', 25, 24, DATE_ADD(@hoy, INTERVAL -100 DAY), DATE_ADD(@hoy, INTERVAL -120 DAY), NULL);
INSERT INTO `lote_producto` (`id_lote_producto`, `sku_producto`, `id_proveedor`, `numero_lote`, `cantidad_recibida`, `cantidad_disponible`, `fecha_envio`, `fecha_envase`, `fecha_vencimiento`) VALUES (14, 'HIG-SHA-250', 2, 'LP-0014-A', 4, 4, DATE_ADD(@hoy, INTERVAL -100 DAY), DATE_ADD(@hoy, INTERVAL -120 DAY), DATE_ADD(@hoy, INTERVAL 365 DAY));
INSERT INTO `lote_producto` (`id_lote_producto`, `sku_producto`, `id_proveedor`, `numero_lote`, `cantidad_recibida`, `cantidad_disponible`, `fecha_envio`, `fecha_envase`, `fecha_vencimiento`) VALUES (15, 'HIG-CEP-M', 3, 'LP-0015-A', 5, 0, DATE_ADD(@hoy, INTERVAL -100 DAY), DATE_ADD(@hoy, INTERVAL -120 DAY), NULL);
INSERT INTO `lote_producto` (`id_lote_producto`, `sku_producto`, `id_proveedor`, `numero_lote`, `cantidad_recibida`, `cantidad_disponible`, `fecha_envio`, `fecha_envase`, `fecha_vencimiento`) VALUES (16, 'HIG-ARE-4', 4, 'LP-0016-A', 28, 28, DATE_ADD(@hoy, INTERVAL -100 DAY), DATE_ADD(@hoy, INTERVAL -120 DAY), NULL);
INSERT INTO `lote_producto` (`id_lote_producto`, `sku_producto`, `id_proveedor`, `numero_lote`, `cantidad_recibida`, `cantidad_disponible`, `fecha_envio`, `fecha_envase`, `fecha_vencimiento`) VALUES (17, 'ACC-TRA-S', 5, 'LP-0017-A', 3, 3, DATE_ADD(@hoy, INTERVAL -100 DAY), DATE_ADD(@hoy, INTERVAL -120 DAY), NULL);
INSERT INTO `lote_producto` (`id_lote_producto`, `sku_producto`, `id_proveedor`, `numero_lote`, `cantidad_recibida`, `cantidad_disponible`, `fecha_envio`, `fecha_envase`, `fecha_vencimiento`) VALUES (18, 'HIG-EMP-10', 6, 'LP-0018-A', 24, 24, DATE_ADD(@hoy, INTERVAL -100 DAY), DATE_ADD(@hoy, INTERVAL -120 DAY), DATE_ADD(@hoy, INTERVAL -5 DAY));
INSERT INTO `lote_producto` (`id_lote_producto`, `sku_producto`, `id_proveedor`, `numero_lote`, `cantidad_recibida`, `cantidad_disponible`, `fecha_envio`, `fecha_envase`, `fecha_vencimiento`) VALUES (19, 'ACC-CAM-M', 1, 'LP-0019-A', 25, 25, DATE_ADD(@hoy, INTERVAL -100 DAY), DATE_ADD(@hoy, INTERVAL -120 DAY), NULL);
INSERT INTO `lote_producto` (`id_lote_producto`, `sku_producto`, `id_proveedor`, `numero_lote`, `cantidad_recibida`, `cantidad_disponible`, `fecha_envio`, `fecha_envase`, `fecha_vencimiento`) VALUES (20, 'ACC-COLL-CU', 2, 'LP-0020-A', 26, 26, DATE_ADD(@hoy, INTERVAL -100 DAY), DATE_ADD(@hoy, INTERVAL -120 DAY), NULL);
INSERT INTO `lote_producto` (`id_lote_producto`, `sku_producto`, `id_proveedor`, `numero_lote`, `cantidad_recibida`, `cantidad_disponible`, `fecha_envio`, `fecha_envase`, `fecha_vencimiento`) VALUES (21, 'ALI-CAN-ADU-15', 1, 'LP-0001-B', 18, 18, DATE_ADD(@hoy, INTERVAL -40 DAY), DATE_ADD(@hoy, INTERVAL -50 DAY), DATE_ADD(@hoy, INTERVAL 500 DAY));
INSERT INTO `lote_producto` (`id_lote_producto`, `sku_producto`, `id_proveedor`, `numero_lote`, `cantidad_recibida`, `cantidad_disponible`, `fecha_envio`, `fecha_envase`, `fecha_vencimiento`) VALUES (22, 'ALI-FEL-ADU-3', 3, 'LP-0003-B', 18, 18, DATE_ADD(@hoy, INTERVAL -40 DAY), DATE_ADD(@hoy, INTERVAL -50 DAY), DATE_ADD(@hoy, INTERVAL 500 DAY));
INSERT INTO `lote_producto` (`id_lote_producto`, `sku_producto`, `id_proveedor`, `numero_lote`, `cantidad_recibida`, `cantidad_disponible`, `fecha_envio`, `fecha_envase`, `fecha_vencimiento`) VALUES (23, 'HIG-SHA-250', 2, 'LP-0014-B', 18, 18, DATE_ADD(@hoy, INTERVAL -40 DAY), DATE_ADD(@hoy, INTERVAL -50 DAY), DATE_ADD(@hoy, INTERVAL 500 DAY));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (1, NULL, 'Entrada', 25, 'Recepción de mercadería del proveedor.', '47621385', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -100 DAY), '09:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (2, NULL, 'Entrada', 26, 'Recepción de mercadería del proveedor.', '47621385', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -100 DAY), '09:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (3, NULL, 'Entrada', 27, 'Recepción de mercadería del proveedor.', '47621385', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -100 DAY), '09:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (4, NULL, 'Entrada', 28, 'Recepción de mercadería del proveedor.', '47621385', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -100 DAY), '09:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (5, NULL, 'Entrada', 29, 'Recepción de mercadería del proveedor.', '47621385', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -100 DAY), '09:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (6, NULL, 'Entrada', 24, 'Recepción de mercadería del proveedor.', '47621385', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -100 DAY), '09:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (7, NULL, 'Entrada', 25, 'Recepción de mercadería del proveedor.', '47621385', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -100 DAY), '09:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (8, NULL, 'Entrada', 26, 'Recepción de mercadería del proveedor.', '47621385', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -100 DAY), '09:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (9, NULL, 'Entrada', 27, 'Recepción de mercadería del proveedor.', '47621385', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -100 DAY), '09:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (10, NULL, 'Entrada', 28, 'Recepción de mercadería del proveedor.', '47621385', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -100 DAY), '09:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (11, NULL, 'Entrada', 29, 'Recepción de mercadería del proveedor.', '47621385', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -100 DAY), '09:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (12, NULL, 'Entrada', 24, 'Recepción de mercadería del proveedor.', '47621385', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -100 DAY), '09:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (13, NULL, 'Entrada', 25, 'Recepción de mercadería del proveedor.', '47621385', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -100 DAY), '09:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (14, NULL, 'Entrada', 4, 'Recepción de mercadería del proveedor.', '47621385', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -100 DAY), '09:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (15, NULL, 'Entrada', 5, 'Recepción de mercadería del proveedor.', '47621385', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -100 DAY), '09:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (16, NULL, 'Entrada', 28, 'Recepción de mercadería del proveedor.', '47621385', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -100 DAY), '09:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (17, NULL, 'Entrada', 3, 'Recepción de mercadería del proveedor.', '47621385', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -100 DAY), '09:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (18, NULL, 'Entrada', 24, 'Recepción de mercadería del proveedor.', '47621385', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -100 DAY), '09:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (19, NULL, 'Entrada', 25, 'Recepción de mercadería del proveedor.', '47621385', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -100 DAY), '09:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (20, NULL, 'Entrada', 26, 'Recepción de mercadería del proveedor.', '47621385', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -100 DAY), '09:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (21, NULL, 'Entrada', 18, 'Recepción de segunda partida.', '47621385', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -40 DAY), '09:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (22, NULL, 'Entrada', 18, 'Recepción de segunda partida.', '47621385', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -40 DAY), '09:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (23, NULL, 'Entrada', 18, 'Recepción de segunda partida.', '47621385', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -40 DAY), '09:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (2, 3, 'Venta', -3, 'Salida por factura 2.', '48271635', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -34 DAY), '11:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (3, 6, 'Venta', -2, 'Salida por factura 4.', '48271635', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -32 DAY), '11:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (4, 9, 'Venta', -1, 'Salida por factura 6.', '48271635', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -35 DAY), '11:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (5, 12, 'Venta', -3, 'Salida por factura 8.', '48271635', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -26 DAY), '11:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (6, 15, 'Venta', -2, 'Salida por factura 10.', '48271635', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -24 DAY), '11:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (7, 18, 'Venta', -1, 'Salida por factura 12.', '48271635', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -27 DAY), '11:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (8, 21, 'Venta', -3, 'Salida por factura 14.', '48271635', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -18 DAY), '11:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (9, 24, 'Venta', -2, 'Salida por factura 16.', '48271635', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -21 DAY), '11:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (10, 27, 'Venta', -1, 'Salida por factura 18.', '48271635', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -19 DAY), '11:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (11, 30, 'Venta', -3, 'Salida por factura 20.', '48271635', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -10 DAY), '11:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (12, 33, 'Venta', -2, 'Salida por factura 22.', '48271635', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -13 DAY), '11:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (13, 36, 'Venta', -1, 'Salida por factura 24.', '48271635', TIMESTAMP(DATE_ADD(@lunes, INTERVAL -11 DAY), '11:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (1, 37, 'Venta', -1, 'Salida por factura 25.', '48271635', TIMESTAMP(DATE_ADD(@hoy, INTERVAL 0 DAY), '11:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (3, 38, 'Venta', -1, 'Salida por factura 26.', '48271635', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -1 DAY), '11:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (10, 39, 'Venta', -1, 'Salida por factura 27.', '48271635', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -2 DAY), '11:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (15, 40, 'Venta', -5, 'Salida por factura 28.', '48271635', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -1 DAY), '11:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (12, 41, 'Venta', -1, 'Salida por factura 29.', '48271635', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -4 DAY), '11:00:00'));
INSERT INTO `movimiento_stock` (`id_lote_producto`, `id_detalle`, `tipo`, `cantidad`, `motivo`, `cedula_usuario`, `fecha`) VALUES (12, 41, 'Reintegro', 1, 'Anulación de factura 29.', '11111111', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -4 DAY), '12:00:00'));

-- Los carritos empiezan vacíos. Los tokens de recuperación no se precargan.

-- Avisos asociados a las llegadas y reservas incluidas. No se inventan ejecuciones de tareas ni accesos.
INSERT INTO `notificacion` (`cedula_destino`, `evento`, `titulo`, `contenido`, `enlace`, `fecha`, `leida`) VALUES ('43862517', 'llegada-26', 'Llegó un cliente', 'El cliente de Toby ya está en la sala de espera.', 'llegadas.php', TIMESTAMP(@atencion, '08:50:00'), 0);
INSERT INTO `notificacion` (`cedula_destino`, `evento`, `titulo`, `contenido`, `enlace`, `fecha`, `leida`) VALUES ('46281539', 'llegada-27', 'Llegó un cliente', 'El cliente de Olivia ya está en la sala de espera.', 'llegadas.php', TIMESTAMP(@atencion, '09:50:00'), 1);
INSERT INTO `notificacion` (`cedula_destino`, `evento`, `titulo`, `contenido`, `enlace`, `fecha`, `leida`) VALUES ('52741683', 'llegada-28', 'Llegó un cliente', 'El cliente de Uma ya está en la sala de espera.', 'llegadas.php', TIMESTAMP(@atencion, '08:55:00'), 0);
INSERT INTO `notificacion` (`cedula_destino`, `evento`, `titulo`, `contenido`, `enlace`, `fecha`, `leida`) VALUES ('50182746', 'llegada-29', 'Llegó un cliente', 'El cliente de Rocco ya está en la sala de espera.', 'llegadas.php', TIMESTAMP(@atencion, '08:45:00'), 1);
INSERT INTO `notificacion` (`cedula_destino`, `evento`, `titulo`, `contenido`, `enlace`, `fecha`) VALUES ('90000001', 'cita-30-reservada', 'Cita reservada', CONCAT('Luna: ', DATE_FORMAT(DATE_ADD(@lunes, INTERVAL 7 DAY), '%d/%m/%Y'), ' a las 09:00. Estado: Pendiente.'), 'agenda.php', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -1 DAY), '10:00:00'));
INSERT INTO `notificacion` (`cedula_destino`, `evento`, `titulo`, `contenido`, `enlace`, `fecha`) VALUES ('90000002', 'cita-31-reservada', 'Cita reservada', CONCAT('Milo: ', DATE_FORMAT(DATE_ADD(@lunes, INTERVAL 7 DAY), '%d/%m/%Y'), ' a las 10:30. Estado: Pendiente.'), 'agenda.php', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -1 DAY), '10:00:00'));
INSERT INTO `notificacion` (`cedula_destino`, `evento`, `titulo`, `contenido`, `enlace`, `fecha`) VALUES ('90000003', 'cita-32-reservada', 'Cita reservada', CONCAT('Kira: ', DATE_FORMAT(DATE_ADD(@lunes, INTERVAL 7 DAY), '%d/%m/%Y'), ' a las 15:00. Estado: Pendiente.'), 'agenda.php', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -1 DAY), '10:00:00'));
INSERT INTO `notificacion` (`cedula_destino`, `evento`, `titulo`, `contenido`, `enlace`, `fecha`) VALUES ('45819327', 'cita-33-reservada', 'Cita reservada', CONCAT('Toby: ', DATE_FORMAT(DATE_ADD(@lunes, INTERVAL 8 DAY), '%d/%m/%Y'), ' a las 09:00. Estado: Pendiente.'), 'agenda.php', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -1 DAY), '10:00:00'));
INSERT INTO `notificacion` (`cedula_destino`, `evento`, `titulo`, `contenido`, `enlace`, `fecha`) VALUES ('49328761', 'cita-34-reservada', 'Cita reservada', CONCAT('Nina: ', DATE_FORMAT(DATE_ADD(@lunes, INTERVAL 8 DAY), '%d/%m/%Y'), ' a las 10:30. Estado: Pendiente.'), 'agenda.php', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -1 DAY), '10:00:00'));
INSERT INTO `notificacion` (`cedula_destino`, `evento`, `titulo`, `contenido`, `enlace`, `fecha`) VALUES ('51846329', 'cita-35-reservada', 'Cita reservada', CONCAT('Simón: ', DATE_FORMAT(DATE_ADD(@lunes, INTERVAL 8 DAY), '%d/%m/%Y'), ' a las 15:00. Estado: Pendiente.'), 'agenda.php', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -1 DAY), '10:00:00'));
INSERT INTO `notificacion` (`cedula_destino`, `evento`, `titulo`, `contenido`, `enlace`, `fecha`) VALUES ('47193825', 'cita-36-reservada', 'Cita reservada', CONCAT('Rocky: ', DATE_FORMAT(DATE_ADD(@lunes, INTERVAL 9 DAY), '%d/%m/%Y'), ' a las 09:00. Estado: Pendiente.'), 'agenda.php', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -1 DAY), '10:00:00'));
INSERT INTO `notificacion` (`cedula_destino`, `evento`, `titulo`, `contenido`, `enlace`, `fecha`) VALUES ('52617348', 'cita-37-reservada', 'Cita reservada', CONCAT('Olivia: ', DATE_FORMAT(DATE_ADD(@lunes, INTERVAL 9 DAY), '%d/%m/%Y'), ' a las 10:30. Estado: Pendiente.'), 'agenda.php', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -1 DAY), '10:00:00'));
INSERT INTO `notificacion` (`cedula_destino`, `evento`, `titulo`, `contenido`, `enlace`, `fecha`) VALUES ('40958271', 'cita-38-reservada', 'Cita reservada', CONCAT('Coco: ', DATE_FORMAT(DATE_ADD(@lunes, INTERVAL 9 DAY), '%d/%m/%Y'), ' a las 15:00. Estado: Pendiente.'), 'agenda.php', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -1 DAY), '10:00:00'));
INSERT INTO `notificacion` (`cedula_destino`, `evento`, `titulo`, `contenido`, `enlace`, `fecha`) VALUES ('48612953', 'cita-39-reservada', 'Cita reservada', CONCAT('Mora: ', DATE_FORMAT(DATE_ADD(@lunes, INTERVAL 10 DAY), '%d/%m/%Y'), ' a las 09:00. Estado: Pendiente.'), 'agenda.php', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -1 DAY), '10:00:00'));
INSERT INTO `notificacion` (`cedula_destino`, `evento`, `titulo`, `contenido`, `enlace`, `fecha`) VALUES ('53271649', 'cita-40-reservada', 'Cita reservada', CONCAT('Felipe: ', DATE_FORMAT(DATE_ADD(@lunes, INTERVAL 10 DAY), '%d/%m/%Y'), ' a las 10:30. Estado: Pendiente.'), 'agenda.php', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -1 DAY), '10:00:00'));
INSERT INTO `notificacion` (`cedula_destino`, `evento`, `titulo`, `contenido`, `enlace`, `fecha`) VALUES ('45729318', 'cita-41-reservada', 'Cita reservada', CONCAT('Frida: ', DATE_FORMAT(DATE_ADD(@lunes, INTERVAL 10 DAY), '%d/%m/%Y'), ' a las 15:00. Estado: Pendiente.'), 'agenda.php', TIMESTAMP(DATE_ADD(@hoy, INTERVAL -1 DAY), '10:00:00'));
COMMIT;
