-- Agenda con duración por servicio. Ejecutar UNA sola vez en bases ya creadas.
USE veterinaria_sienra;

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
