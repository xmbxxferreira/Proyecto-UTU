-- Crea la base de datos del sistema.
CREATE DATABASE IF NOT EXISTS veterinaria_sienra;

USE veterinaria_sienra;

-- ================================================================
-- MÓDULO 1: USUARIOS Y SEGURIDAD
-- ================================================================

-- Guarda los datos personales compartidos por clientes y empleados.
CREATE TABLE usuario (
    cedula VARCHAR(8) NOT NULL,
    nombre VARCHAR(50) NOT NULL,
    apellido VARCHAR(50) NOT NULL,
    correo VARCHAR(150) NOT NULL,
    domicilio VARCHAR(120) NOT NULL,
    barrio VARCHAR(60) NOT NULL,
    genero VARCHAR(20) NOT NULL,
    PRIMARY KEY (cedula),
    UNIQUE (correo)
) ENGINE = InnoDB;

-- Guarda las credenciales de acceso sin almacenar la contraseña original.
CREATE TABLE login (
    cedula_usuario VARCHAR(8) NOT NULL,
    nombre_usuario VARCHAR(30) NOT NULL,
    contrasena_hash VARCHAR(255) NOT NULL,
    PRIMARY KEY (cedula_usuario),
    UNIQUE (nombre_usuario),
    FOREIGN KEY (cedula_usuario)
        REFERENCES usuario (cedula)
) ENGINE = InnoDB;

-- Identifica a los usuarios que son clientes de la veterinaria.
CREATE TABLE cliente (
    cedula_cliente VARCHAR(8) NOT NULL,
    PRIMARY KEY (cedula_cliente),
    FOREIGN KEY (cedula_cliente)
        REFERENCES usuario (cedula)
) ENGINE = InnoDB;

-- Identifica a los usuarios que trabajan en la veterinaria y define su permiso.
CREATE TABLE empleado (
    cedula_empleado VARCHAR(8) NOT NULL,
    cargo VARCHAR(50) NOT NULL,
    permiso VARCHAR(30) NOT NULL,
    horario VARCHAR(100) NOT NULL,
    PRIMARY KEY (cedula_empleado),
    FOREIGN KEY (cedula_empleado)
        REFERENCES usuario (cedula)
) ENGINE = InnoDB;

-- Permite registrar varios teléfonos sin crear telefono1, telefono2, etcétera.
CREATE TABLE usuario_telefono (
    cedula_usuario VARCHAR(8) NOT NULL,
    telefono VARCHAR(20) NOT NULL,
    PRIMARY KEY (cedula_usuario, telefono),
    FOREIGN KEY (cedula_usuario)
        REFERENCES usuario (cedula)
) ENGINE = InnoDB;

-- ================================================================
-- MÓDULO 2: INVENTARIO Y PROVEEDORES
-- ================================================================

-- Guarda los datos generales de cada proveedor.
CREATE TABLE proveedor (
    id_proveedor INT NOT NULL AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    correo VARCHAR(150) NOT NULL,
    PRIMARY KEY (id_proveedor),
    UNIQUE (correo)
) ENGINE = InnoDB;

-- Permite registrar cualquier cantidad de teléfonos para un proveedor.
CREATE TABLE proveedor_telefono (
    id_proveedor INT NOT NULL,
    telefono VARCHAR(20) NOT NULL,
    PRIMARY KEY (id_proveedor, telefono),
    FOREIGN KEY (id_proveedor)
        REFERENCES proveedor (id_proveedor)
) ENGINE = InnoDB;

-- Guarda la información general del producto, independiente de sus lotes.
CREATE TABLE producto (
    sku VARCHAR(40) NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    precio DECIMAL(10, 2) NOT NULL,
    PRIMARY KEY (sku)
) ENGINE = InnoDB;

-- Registra proveedor, cantidades y fechas diferentes para cada lote recibido.
CREATE TABLE lote_producto (
    id_lote_producto INT NOT NULL AUTO_INCREMENT,
    sku_producto VARCHAR(40) NOT NULL,
    id_proveedor INT NOT NULL,
    numero_lote VARCHAR(50) NOT NULL,
    cantidad_recibida INT NOT NULL,
    cantidad_disponible INT NOT NULL,
    fecha_envio DATE NOT NULL,
    fecha_vencimiento DATE NULL,
    PRIMARY KEY (id_lote_producto),
    UNIQUE (sku_producto, id_proveedor, numero_lote),
    FOREIGN KEY (sku_producto)
        REFERENCES producto (sku),
    FOREIGN KEY (id_proveedor)
        REFERENCES proveedor (id_proveedor)
) ENGINE = InnoDB;

-- ================================================================
-- MÓDULO 3: PACIENTES E HISTORIA CLÍNICA
-- ================================================================

-- Guarda los datos de cada mascota y el cliente responsable.
CREATE TABLE mascota (
    id_mascota INT NOT NULL AUTO_INCREMENT,
    cedula_cliente VARCHAR(8) NOT NULL,
    id_microchip VARCHAR(30) NULL,
    nombre VARCHAR(50) NOT NULL,
    raza VARCHAR(50) NOT NULL,
    color VARCHAR(40) NOT NULL,
    peso DECIMAL(6, 2) NOT NULL,
    tipo VARCHAR(40) NOT NULL,
    sexo VARCHAR(20) NOT NULL,
    fecha_nacimiento DATE NOT NULL,
    PRIMARY KEY (id_mascota),
    UNIQUE (id_microchip),
    FOREIGN KEY (cedula_cliente)
        REFERENCES cliente (cedula_cliente)
) ENGINE = InnoDB;

-- Mantiene la relación uno a uno entre una mascota y su historia clínica.
CREATE TABLE historia_clinica (
    id_mascota INT NOT NULL,
    tiene_castrado TINYINT NOT NULL DEFAULT 0,
    PRIMARY KEY (id_mascota),
    FOREIGN KEY (id_mascota)
        REFERENCES mascota (id_mascota)
) ENGINE = InnoDB;

-- Registra cada alergia en una fila para evitar listas dentro de una celda.
CREATE TABLE mascota_alergia (
    id_alergia INT NOT NULL AUTO_INCREMENT,
    id_mascota INT NOT NULL,
    alergia VARCHAR(100) NOT NULL,
    observacion VARCHAR(255) NULL,
    PRIMARY KEY (id_alergia),
    UNIQUE (id_mascota, alergia),
    FOREIGN KEY (id_mascota)
        REFERENCES mascota (id_mascota)
) ENGINE = InnoDB;

-- Registra por separado cada enfermedad o condición de la mascota.
CREATE TABLE mascota_condicion (
    id_condicion INT NOT NULL AUTO_INCREMENT,
    id_mascota INT NOT NULL,
    condicion VARCHAR(100) NOT NULL,
    observacion VARCHAR(255) NULL,
    PRIMARY KEY (id_condicion),
    UNIQUE (id_mascota, condicion),
    FOREIGN KEY (id_mascota)
        REFERENCES mascota (id_mascota)
) ENGINE = InnoDB;

-- Guarda las cirugías anteriores, incluso si fueron realizadas en otra clínica.
CREATE TABLE antecedente_cirugia (
    id_antecedente INT NOT NULL AUTO_INCREMENT,
    id_mascota INT NOT NULL,
    tipo_cirugia VARCHAR(100) NOT NULL,
    fecha_cirugia DATE NULL,
    observacion VARCHAR(255) NULL,
    PRIMARY KEY (id_antecedente),
    FOREIGN KEY (id_mascota)
        REFERENCES mascota (id_mascota)
) ENGINE = InnoDB;

-- Guarda el nombre general de cada vacuna.
CREATE TABLE vacuna (
    id_vacuna INT NOT NULL AUTO_INCREMENT,
    nombre_vacuna VARCHAR(100) NOT NULL,
    PRIMARY KEY (id_vacuna),
    UNIQUE (nombre_vacuna)
) ENGINE = InnoDB;

-- Separa el número de lote y vencimiento de la definición general de la vacuna.
CREATE TABLE lote_vacuna (
    id_lote_vacuna INT NOT NULL AUTO_INCREMENT,
    id_vacuna INT NOT NULL,
    numero_lote VARCHAR(50) NOT NULL,
    fecha_vencimiento DATE NOT NULL,
    PRIMARY KEY (id_lote_vacuna),
    UNIQUE (id_vacuna, numero_lote),
    FOREIGN KEY (id_vacuna)
        REFERENCES vacuna (id_vacuna)
) ENGINE = InnoDB;

-- Registra cada aplicación y el empleado que administró la vacuna.
CREATE TABLE vacunacion (
    id_vacunacion INT NOT NULL AUTO_INCREMENT,
    id_mascota INT NOT NULL,
    id_lote_vacuna INT NOT NULL,
    cedula_empleado VARCHAR(8) NOT NULL,
    sitio_corporal VARCHAR(80) NOT NULL,
    fecha_administracion DATE NOT NULL,
    hora_administracion TIME NOT NULL,
    PRIMARY KEY (id_vacunacion),
    FOREIGN KEY (id_mascota)
        REFERENCES mascota (id_mascota),
    FOREIGN KEY (id_lote_vacuna)
        REFERENCES lote_vacuna (id_lote_vacuna),
    FOREIGN KEY (cedula_empleado)
        REFERENCES empleado (cedula_empleado)
) ENGINE = InnoDB;

-- ================================================================
-- MÓDULO 4: CITAS Y SERVICIOS
-- ================================================================

-- Registra la solicitud de atención para una mascota.
CREATE TABLE cita (
    id_cita INT NOT NULL AUTO_INCREMENT,
    cedula_cliente VARCHAR(8) NOT NULL,
    id_mascota INT NOT NULL,
    fecha DATE NOT NULL,
    hora TIME NOT NULL,
    estatus VARCHAR(25) NOT NULL,
    motivo VARCHAR(200) NOT NULL,
    PRIMARY KEY (id_cita),
    FOREIGN KEY (cedula_cliente)
        REFERENCES cliente (cedula_cliente),
    FOREIGN KEY (id_mascota)
        REFERENCES mascota (id_mascota)
) ENGINE = InnoDB;

-- Registra el servicio originado por una cita y el empleado responsable.
CREATE TABLE servicio (
    id_servicio INT NOT NULL AUTO_INCREMENT,
    id_cita INT NOT NULL,
    cedula_empleado VARCHAR(8) NOT NULL,
    precio DECIMAL(10, 2) NOT NULL,
    fecha_realizacion DATE NOT NULL,
    duracion_minutos INT NOT NULL,
    observacion VARCHAR(255) NULL,
    PRIMARY KEY (id_servicio),
    UNIQUE (id_cita),
    FOREIGN KEY (id_cita)
        REFERENCES cita (id_cita),
    FOREIGN KEY (cedula_empleado)
        REFERENCES empleado (cedula_empleado)
) ENGINE = InnoDB;

-- Guarda una fila por cada atención realizada durante el servicio.
CREATE TABLE atencion_servicio (
    id_atencion INT NOT NULL AUTO_INCREMENT,
    id_servicio INT NOT NULL,
    atencion_realizada VARCHAR(200) NOT NULL,
    PRIMARY KEY (id_atencion),
    UNIQUE (id_servicio, atencion_realizada),
    FOREIGN KEY (id_servicio)
        REFERENCES servicio (id_servicio)
) ENGINE = InnoDB;

-- Especialización correspondiente a un servicio de consulta.
CREATE TABLE s_consulta (
    id_servicio INT NOT NULL,
    tipo_consulta VARCHAR(80) NOT NULL,
    PRIMARY KEY (id_servicio),
    FOREIGN KEY (id_servicio)
        REFERENCES servicio (id_servicio)
) ENGINE = InnoDB;

-- Especialización correspondiente a una estadía en guardería.
CREATE TABLE s_guarderia (
    id_servicio INT NOT NULL,
    fecha_hora_ingreso DATETIME NOT NULL,
    fecha_hora_salida DATETIME NULL,
    estado_estadia VARCHAR(30) NOT NULL,
    cantidad_animales INT NOT NULL,
    espacios_disponibles INT NOT NULL,
    PRIMARY KEY (id_servicio),
    FOREIGN KEY (id_servicio)
        REFERENCES servicio (id_servicio)
) ENGINE = InnoDB;

-- Especialización correspondiente a un servicio de acicalamiento.
CREATE TABLE s_acicalamiento (
    id_servicio INT NOT NULL,
    alergias_observadas VARCHAR(200) NULL,
    descubrimientos VARCHAR(255) NULL,
    PRIMARY KEY (id_servicio),
    FOREIGN KEY (id_servicio)
        REFERENCES servicio (id_servicio)
) ENGINE = InnoDB;

-- Especialización correspondiente a un servicio de cirugía.
CREATE TABLE s_cirugia (
    id_servicio INT NOT NULL,
    tipo_cirugia VARCHAR(100) NOT NULL,
    PRIMARY KEY (id_servicio),
    FOREIGN KEY (id_servicio)
        REFERENCES servicio (id_servicio)
) ENGINE = InnoDB;

-- ================================================================
-- MÓDULO 5: FACTURACIÓN
-- ================================================================

-- Guarda los datos generales que se mantienen iguales en toda la factura.
CREATE TABLE factura (
    num_factura INT NOT NULL AUTO_INCREMENT,
    cedula_cliente VARCHAR(8) NOT NULL,
    nombre_veterinaria VARCHAR(100) NOT NULL,
    fecha_factura DATE NOT NULL,
    rut VARCHAR(12) NOT NULL,
    hora TIME NOT NULL,
    metodo_pago VARCHAR(30) NOT NULL,
    cuotas INT NOT NULL DEFAULT 1,
    PRIMARY KEY (num_factura),
    FOREIGN KEY (cedula_cliente)
        REFERENCES cliente (cedula_cliente)
) ENGINE = InnoDB;

-- Guarda cada línea variable de una factura, sea un producto o un servicio.
CREATE TABLE detalle_factura (
    id_detalle INT NOT NULL AUTO_INCREMENT,
    num_factura INT NOT NULL,
    sku_producto VARCHAR(40) NULL,
    id_servicio INT NULL,
    cantidad DECIMAL(10, 2) NOT NULL DEFAULT 1,
    detalle VARCHAR(200) NOT NULL,
    precio_unitario DECIMAL(10, 2) NOT NULL,
    iva DECIMAL(5, 2) NOT NULL,
    total_linea DECIMAL(12, 2) NOT NULL,
    PRIMARY KEY (id_detalle),
    UNIQUE (num_factura, sku_producto),
    UNIQUE (id_servicio),
    FOREIGN KEY (num_factura)
        REFERENCES factura (num_factura),
    FOREIGN KEY (sku_producto)
        REFERENCES producto (sku),
    FOREIGN KEY (id_servicio)
        REFERENCES servicio (id_servicio)
) ENGINE = InnoDB;

-- ================================================================
-- CUENTA INICIAL PARA INGRESAR AL PANEL
-- ================================================================

-- Esta cuenta permite realizar la primera configuración del sistema.
-- Usuario: administrador | Contraseña inicial: Admin1234
INSERT INTO usuario
    (cedula, nombre, apellido, correo, domicilio, barrio, genero)
VALUES
    ('11111111', 'Administrador', 'Sienra', 'administrador@sienra.local', 'A definir', 'A definir', 'no_especifica');

INSERT INTO usuario_telefono
    (cedula_usuario, telefono)
VALUES
    ('11111111', '000000000');

INSERT INTO login
    (cedula_usuario, nombre_usuario, contrasena_hash)
VALUES
    ('11111111', 'administrador', '$2y$10$f/vkkxGP58vKBBAwwN7DkuzthphI37791d6u0LiPDuUbMxP5nRVgy');

INSERT INTO empleado
    (cedula_empleado, cargo, permiso, horario)
VALUES
    ('11111111', 'Veterinario', 'administrador', 'A definir');

-- ================================================================
-- INFORMACIÓN DE PRUEBA DEL MÓDULO DE USUARIOS
-- ================================================================

-- Los siguientes datos son inventados y permiten probar el listado y los roles.
-- Las tres cuentas utilizan la contraseña: Prueba1234
INSERT INTO usuario
    (cedula, nombre, apellido, correo, domicilio, barrio, genero)
VALUES
    ('22222222', 'Cliente', 'Prueba', 'cliente.prueba@sienra.local', 'Dirección de prueba', 'Centro', 'no_especifica'),
    ('33333333', 'Recepcionista', 'Prueba', 'recepcionista.prueba@sienra.local', 'Dirección de prueba', 'Centro', 'no_especifica'),
    ('44444444', 'Veterinario', 'Prueba', 'veterinario.prueba@sienra.local', 'Dirección de prueba', 'Centro', 'no_especifica');

INSERT INTO usuario_telefono
    (cedula_usuario, telefono)
VALUES
    ('22222222', '099222222'),
    ('33333333', '099333333'),
    ('44444444', '099444444');

INSERT INTO login
    (cedula_usuario, nombre_usuario, contrasena_hash)
VALUES
    ('22222222', 'cliente.prueba', '$2y$10$H6dv.xcPLdc4e0NHRcN1neCTVPU67WlL2pEQ6nlgL/ibRkRcvyjHO'),
    ('33333333', 'recepcionista.prueba', '$2y$10$WvGTw9mb6jxI/p7Y8v7Z6.GmUD/uE37pEErceFxkZRzX4zTP/SFRy'),
    ('44444444', 'veterinario.prueba', '$2y$10$0dt/RzSg07OvylTJnGb6IuOt.jxvpI9sR7JFt/wCBBlrEBzfHBS5i');

INSERT INTO cliente
    (cedula_cliente)
VALUES
    ('22222222');

INSERT INTO empleado
    (cedula_empleado, cargo, permiso, horario)
VALUES
    ('33333333', 'Recepcionista', 'recepcionista', 'Turno de mañana'),
    ('44444444', 'Veterinario', 'veterinario', 'Turno de tarde');



-- ================= AGENDA (duración por servicio) =================

-- Catálogo de servicios que se pueden reservar. "recurso" indica quién atiende:
-- 'veterinario' (hay un turno por cada veterinario) o 'peluqueria' (un solo puesto).
CREATE TABLE IF NOT EXISTS tipo_servicio (
    id_tipo_servicio INT NOT NULL AUTO_INCREMENT,
    nombre VARCHAR(60) NOT NULL,
    descripcion VARCHAR(200) NOT NULL,
    duracion_minutos INT NOT NULL,
    recurso VARCHAR(20) NOT NULL,
    activo TINYINT NOT NULL DEFAULT 1,
    PRIMARY KEY (id_tipo_servicio),
    UNIQUE (nombre)
) ENGINE = InnoDB;

INSERT IGNORE INTO tipo_servicio (nombre, descripcion, duracion_minutos, recurso) VALUES
    ('Consulta general', 'Control y diagnóstico de tu mascota.', 30, 'veterinario'),
    ('Vacunación', 'Aplicación de vacunas del plan sanitario.', 20, 'veterinario'),
    ('Control posoperatorio', 'Revisión de la recuperación luego de una cirugía.', 20, 'veterinario'),
    ('Acicalamiento', 'Baño, corte e higiene.', 90, 'peluqueria'),
    ('Cirugía', 'Intervención programada. Requiere evaluación previa.', 120, 'veterinario');

-- La cita ahora recuerda qué servicio es, cuánto dura, de dónde vino y cuándo llegó el cliente.
ALTER TABLE cita
    ADD COLUMN id_tipo_servicio INT NULL,
    ADD COLUMN duracion_minutos INT NOT NULL DEFAULT 30,
    ADD COLUMN hora_llegada TIME NULL,
    ADD COLUMN origen VARCHAR(20) NOT NULL DEFAULT 'Agenda',
    ADD FOREIGN KEY (id_tipo_servicio) REFERENCES tipo_servicio (id_tipo_servicio);
