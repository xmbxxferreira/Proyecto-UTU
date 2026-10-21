-- DATOS FICTICIOS: tres clientes con todos sus registros vinculados.
-- Usar sobre la estructura actualizada de veterinaria_sienra.
-- No borra datos ni cambia contraseñas de cuentas existentes.
-- Clientes: lucia / lucia123, diego / diego123, sofia / sofia123.
-- No utilizar estas cuentas ni estos datos en un sistema público.
USE veterinaria_sienra;
SET NAMES utf8mb4;
SET time_zone = '-03:00';
START TRANSACTION;

-- Las variables conservan los identificadores reales asignados por AUTO_INCREMENT.
SET @fecha_consulta = '2026-10-06';
SET @fecha_guarderia = '2026-10-08';
SET @fecha_acicalamiento = '2026-10-09';
SET @fecha_cirugia = '2026-10-11';
SET @veterinario_demo = (
    SELECT cedula_empleado FROM empleado
    WHERE cedula_empleado = '11111111' AND permiso IN ('administrador', 'veterinario')
);

-- 1. Tres cuentas completas de clientes: 12 registros.
INSERT INTO usuario
    (cedula, nombre, apellido, correo, domicilio, barrio, genero)
SELECT '90000001', 'Lucía', 'Pereira', 'lucia@gmail.com', 'Dirección ficticia de demostración', 'Barrio de prueba', 'femenino'
WHERE 1 = 1
    AND NOT EXISTS (SELECT 1 FROM usuario WHERE cedula = '90000001' OR correo = 'lucia@gmail.com');

SET @cedula_lucia = (SELECT cedula FROM usuario WHERE cedula = '90000001' AND correo = 'lucia@gmail.com');

INSERT INTO login
    (cedula_usuario, nombre_usuario, contrasena_hash)
SELECT @cedula_lucia, 'lucia', '$2y$10$my1djTiD5w6mOMA6ccTRQeQgyxUcUXPBQCmALCBPzEe3JO0tkc33O'
WHERE @cedula_lucia IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM login WHERE cedula_usuario = @cedula_lucia OR nombre_usuario = 'lucia');

INSERT INTO cliente
    (cedula_cliente)
SELECT @cedula_lucia
WHERE @cedula_lucia IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM cliente WHERE cedula_cliente = @cedula_lucia);

INSERT INTO usuario_telefono
    (cedula_usuario, telefono)
SELECT @cedula_lucia, '000000101'
WHERE @cedula_lucia IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM usuario_telefono WHERE cedula_usuario = @cedula_lucia AND telefono = '000000101');

INSERT INTO usuario
    (cedula, nombre, apellido, correo, domicilio, barrio, genero)
SELECT '90000002', 'Diego', 'Silva', 'diego@gmail.com', 'Dirección ficticia de demostración', 'Barrio de prueba', 'masculino'
WHERE 1 = 1
    AND NOT EXISTS (SELECT 1 FROM usuario WHERE cedula = '90000002' OR correo = 'diego@gmail.com');

SET @cedula_diego = (SELECT cedula FROM usuario WHERE cedula = '90000002' AND correo = 'diego@gmail.com');

INSERT INTO login
    (cedula_usuario, nombre_usuario, contrasena_hash)
SELECT @cedula_diego, 'diego', '$2y$10$uvCto.hVLO6574Plg/GbLeH8HX2DJa7F61YAWykLR2hvE7hn4RNN6'
WHERE @cedula_diego IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM login WHERE cedula_usuario = @cedula_diego OR nombre_usuario = 'diego');

INSERT INTO cliente
    (cedula_cliente)
SELECT @cedula_diego
WHERE @cedula_diego IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM cliente WHERE cedula_cliente = @cedula_diego);

INSERT INTO usuario_telefono
    (cedula_usuario, telefono)
SELECT @cedula_diego, '000000102'
WHERE @cedula_diego IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM usuario_telefono WHERE cedula_usuario = @cedula_diego AND telefono = '000000102');

INSERT INTO usuario
    (cedula, nombre, apellido, correo, domicilio, barrio, genero)
SELECT '90000003', 'Sofía', 'Rodríguez', 'sofia@gmail.com', 'Dirección ficticia de demostración', 'Barrio de prueba', 'femenino'
WHERE 1 = 1
    AND NOT EXISTS (SELECT 1 FROM usuario WHERE cedula = '90000003' OR correo = 'sofia@gmail.com');

SET @cedula_sofia = (SELECT cedula FROM usuario WHERE cedula = '90000003' AND correo = 'sofia@gmail.com');

INSERT INTO login
    (cedula_usuario, nombre_usuario, contrasena_hash)
SELECT @cedula_sofia, 'sofia', '$2y$10$ndNVlpYiox.WIB/nMMqPVeXAPXdZGobiDWIFNvO5dAwuWUD.PFyLu'
WHERE @cedula_sofia IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM login WHERE cedula_usuario = @cedula_sofia OR nombre_usuario = 'sofia');

INSERT INTO cliente
    (cedula_cliente)
SELECT @cedula_sofia
WHERE @cedula_sofia IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM cliente WHERE cedula_cliente = @cedula_sofia);

INSERT INTO usuario_telefono
    (cedula_usuario, telefono)
SELECT @cedula_sofia, '000000103'
WHERE @cedula_sofia IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM usuario_telefono WHERE cedula_usuario = @cedula_sofia AND telefono = '000000103');

-- 2. Un proveedor con teléfono, un producto y su lote: 4 registros.
INSERT INTO proveedor
    (nombre, correo)
SELECT 'Distribuidora Veterinaria Demo', 'proveedor.demo@example.test'
WHERE 1 = 1
    AND NOT EXISTS (SELECT 1 FROM proveedor WHERE correo = 'proveedor.demo@example.test');

SET @id_proveedor_demo = (SELECT id_proveedor FROM proveedor WHERE correo = 'proveedor.demo@example.test');

INSERT INTO proveedor_telefono
    (id_proveedor, telefono)
SELECT @id_proveedor_demo, '000000200'
WHERE @id_proveedor_demo IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM proveedor_telefono WHERE id_proveedor = @id_proveedor_demo AND telefono = '000000200');

INSERT INTO producto
    (sku, nombre, precio)
SELECT 'DEMO-JUGUETE-01', 'Juguete de demostración', 100
WHERE 1 = 1
    AND NOT EXISTS (SELECT 1 FROM producto WHERE sku = 'DEMO-JUGUETE-01');

INSERT INTO lote_producto
    (sku_producto, id_proveedor, numero_lote, cantidad_recibida, cantidad_disponible, fecha_envio, fecha_vencimiento)
SELECT 'DEMO-JUGUETE-01', @id_proveedor_demo, 'DEMO-PROD-2026-01', 20, 19, '2026-10-01', NULL
WHERE @id_proveedor_demo IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM lote_producto WHERE sku_producto = 'DEMO-JUGUETE-01' AND id_proveedor = @id_proveedor_demo AND numero_lote = 'DEMO-PROD-2026-01');

-- 3. Tres mascotas, sus historias y tres antecedentes: 9 registros.
INSERT INTO mascota
    (cedula_cliente, id_microchip, nombre, raza, color, peso, tipo, sexo, fecha_nacimiento)
SELECT @cedula_lucia, 'DEMO-CHIP-LUNA', 'Luna', 'Mestiza', 'Marrón', 12, 'Perro', 'Hembra', '2021-05-12'
WHERE @cedula_lucia IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM mascota WHERE id_microchip = 'DEMO-CHIP-LUNA');

SET @id_mascota_luna = (SELECT id_mascota FROM mascota WHERE id_microchip = 'DEMO-CHIP-LUNA' AND cedula_cliente = @cedula_lucia);

INSERT INTO historia_clinica
    (id_mascota, tiene_castrado)
SELECT @id_mascota_luna, 1
WHERE @id_mascota_luna IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM historia_clinica WHERE id_mascota = @id_mascota_luna);

INSERT INTO mascota
    (cedula_cliente, id_microchip, nombre, raza, color, peso, tipo, sexo, fecha_nacimiento)
SELECT @cedula_diego, 'DEMO-CHIP-MILO', 'Milo', 'Europeo', 'Gris', 4.8, 'Gato', 'Macho', '2022-08-03'
WHERE @cedula_diego IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM mascota WHERE id_microchip = 'DEMO-CHIP-MILO');

SET @id_mascota_milo = (SELECT id_mascota FROM mascota WHERE id_microchip = 'DEMO-CHIP-MILO' AND cedula_cliente = @cedula_diego);

INSERT INTO historia_clinica
    (id_mascota, tiene_castrado)
SELECT @id_mascota_milo, 1
WHERE @id_mascota_milo IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM historia_clinica WHERE id_mascota = @id_mascota_milo);

INSERT INTO mascota
    (cedula_cliente, id_microchip, nombre, raza, color, peso, tipo, sexo, fecha_nacimiento)
SELECT @cedula_sofia, 'DEMO-CHIP-KIRA', 'Kira', 'Mestiza', 'Blanco', 17, 'Perro', 'Hembra', '2020-11-20'
WHERE @cedula_sofia IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM mascota WHERE id_microchip = 'DEMO-CHIP-KIRA');

SET @id_mascota_kira = (SELECT id_mascota FROM mascota WHERE id_microchip = 'DEMO-CHIP-KIRA' AND cedula_cliente = @cedula_sofia);

INSERT INTO historia_clinica
    (id_mascota, tiene_castrado)
SELECT @id_mascota_kira, 0
WHERE @id_mascota_kira IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM historia_clinica WHERE id_mascota = @id_mascota_kira);

INSERT INTO mascota_alergia
    (id_mascota, alergia, observacion)
SELECT @id_mascota_luna, 'Alergia simulada', 'Información ficticia para probar la edición clínica.'
WHERE @id_mascota_luna IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM mascota_alergia WHERE id_mascota = @id_mascota_luna AND alergia = 'Alergia simulada');

INSERT INTO mascota_condicion
    (id_mascota, condicion, observacion)
SELECT @id_mascota_kira, 'Condición de ejemplo', 'Dato simulado, sin indicación clínica real.'
WHERE @id_mascota_kira IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM mascota_condicion WHERE id_mascota = @id_mascota_kira AND condicion = 'Condición de ejemplo');

INSERT INTO antecedente_cirugia
    (id_mascota, tipo_cirugia, fecha_cirugia, observacion)
SELECT @id_mascota_milo, 'Procedimiento anterior de demostración', '2025-09-15', 'Antecedente ficticio informado para la prueba.'
WHERE @id_mascota_milo IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM antecedente_cirugia WHERE id_mascota = @id_mascota_milo AND tipo_cirugia = 'Procedimiento anterior de demostración' AND fecha_cirugia = '2025-09-15');

-- 4. Catálogo, lote con proveedor y una aplicación: 3 registros.
INSERT INTO vacuna
    (nombre_vacuna)
SELECT 'Vacuna de demostración (no uso clínico)'
WHERE 1 = 1
    AND NOT EXISTS (SELECT 1 FROM vacuna WHERE nombre_vacuna = 'Vacuna de demostración (no uso clínico)');

SET @id_vacuna_demo = (SELECT id_vacuna FROM vacuna WHERE nombre_vacuna = 'Vacuna de demostración (no uso clínico)');

INSERT INTO lote_vacuna
    (id_vacuna, id_proveedor, numero_lote, fecha_vencimiento)
SELECT @id_vacuna_demo, @id_proveedor_demo, 'DEMO-VAC-2026-01', '2027-10-31'
WHERE @id_vacuna_demo IS NOT NULL AND @id_proveedor_demo IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM lote_vacuna WHERE id_vacuna = @id_vacuna_demo AND numero_lote = 'DEMO-VAC-2026-01');

SET @id_lote_vacuna_demo = (SELECT id_lote_vacuna FROM lote_vacuna WHERE id_vacuna = @id_vacuna_demo AND numero_lote = 'DEMO-VAC-2026-01');

INSERT INTO vacunacion
    (id_mascota, id_lote_vacuna, cedula_empleado, sitio_corporal, fecha_administracion, hora_administracion)
SELECT @id_mascota_luna, @id_lote_vacuna_demo, @veterinario_demo, 'Ejemplo académico', '2026-10-07', '10:00:00'
WHERE @id_mascota_luna IS NOT NULL AND @id_lote_vacuna_demo IS NOT NULL AND @veterinario_demo IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM vacunacion WHERE id_mascota = @id_mascota_luna AND id_lote_vacuna = @id_lote_vacuna_demo AND fecha_administracion = '2026-10-07');

-- 5. Cuatro citas, cuatro servicios, sus tipos y dos atenciones: 14 registros.
INSERT INTO cita
    (cedula_cliente, id_mascota, fecha, hora, estatus, motivo)
SELECT @cedula_lucia, @id_mascota_luna, @fecha_consulta, '09:00:00', 'Atendida', 'DEMO: consulta luna'
WHERE @cedula_lucia IS NOT NULL AND @id_mascota_luna IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM cita WHERE cedula_cliente = @cedula_lucia AND id_mascota = @id_mascota_luna AND motivo = 'DEMO: consulta luna');

SET @id_cita_consulta = (SELECT MIN(id_cita) FROM cita WHERE cedula_cliente = @cedula_lucia AND id_mascota = @id_mascota_luna AND motivo = 'DEMO: consulta luna');

INSERT INTO servicio
    (id_cita, cedula_empleado, precio, fecha_realizacion, duracion_minutos, observacion)
SELECT @id_cita_consulta, @veterinario_demo, 650, @fecha_consulta, 30, 'Consulta general de ejemplo'
WHERE @id_cita_consulta IS NOT NULL AND @veterinario_demo IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM servicio WHERE id_cita = @id_cita_consulta);

SET @id_servicio_consulta = (SELECT id_servicio FROM servicio WHERE id_cita = @id_cita_consulta);

INSERT INTO s_consulta
    (id_servicio, tipo_consulta)
SELECT @id_servicio_consulta, 'Consulta de demostración'
WHERE @id_servicio_consulta IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM s_consulta WHERE id_servicio = @id_servicio_consulta);

INSERT INTO cita
    (cedula_cliente, id_mascota, fecha, hora, estatus, motivo)
SELECT @cedula_diego, @id_mascota_milo, @fecha_guarderia, '09:00:00', 'Atendida', 'DEMO: guarderia milo'
WHERE @cedula_diego IS NOT NULL AND @id_mascota_milo IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM cita WHERE cedula_cliente = @cedula_diego AND id_mascota = @id_mascota_milo AND motivo = 'DEMO: guarderia milo');

SET @id_cita_guarderia = (SELECT MIN(id_cita) FROM cita WHERE cedula_cliente = @cedula_diego AND id_mascota = @id_mascota_milo AND motivo = 'DEMO: guarderia milo');

INSERT INTO servicio
    (id_cita, cedula_empleado, precio, fecha_realizacion, duracion_minutos, observacion)
SELECT @id_cita_guarderia, @veterinario_demo, 450, @fecha_guarderia, 480, 'Estadía de demostración'
WHERE @id_cita_guarderia IS NOT NULL AND @veterinario_demo IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM servicio WHERE id_cita = @id_cita_guarderia);

SET @id_servicio_guarderia = (SELECT id_servicio FROM servicio WHERE id_cita = @id_cita_guarderia);

INSERT INTO s_guarderia
    (id_servicio, fecha_hora_ingreso, fecha_hora_salida, estado_estadia, cantidad_animales, espacios_disponibles)
SELECT @id_servicio_guarderia, '2026-10-08 09:00:00', '2026-10-08 17:00:00', 'Finalizada', 1, 4
WHERE @id_servicio_guarderia IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM s_guarderia WHERE id_servicio = @id_servicio_guarderia);

INSERT INTO cita
    (cedula_cliente, id_mascota, fecha, hora, estatus, motivo)
SELECT @cedula_diego, @id_mascota_milo, @fecha_acicalamiento, '09:00:00', 'Atendida', 'DEMO: acicalamiento milo'
WHERE @cedula_diego IS NOT NULL AND @id_mascota_milo IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM cita WHERE cedula_cliente = @cedula_diego AND id_mascota = @id_mascota_milo AND motivo = 'DEMO: acicalamiento milo');

SET @id_cita_acicalamiento = (SELECT MIN(id_cita) FROM cita WHERE cedula_cliente = @cedula_diego AND id_mascota = @id_mascota_milo AND motivo = 'DEMO: acicalamiento milo');

INSERT INTO servicio
    (id_cita, cedula_empleado, precio, fecha_realizacion, duracion_minutos, observacion)
SELECT @id_cita_acicalamiento, @veterinario_demo, 800, @fecha_acicalamiento, 60, 'Higiene de demostración'
WHERE @id_cita_acicalamiento IS NOT NULL AND @veterinario_demo IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM servicio WHERE id_cita = @id_cita_acicalamiento);

SET @id_servicio_acicalamiento = (SELECT id_servicio FROM servicio WHERE id_cita = @id_cita_acicalamiento);

INSERT INTO s_acicalamiento
    (id_servicio, alergias_observadas, descubrimientos)
SELECT @id_servicio_acicalamiento, 'Sin observaciones en la simulación', 'Registro de ejemplo'
WHERE @id_servicio_acicalamiento IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM s_acicalamiento WHERE id_servicio = @id_servicio_acicalamiento);

INSERT INTO cita
    (cedula_cliente, id_mascota, fecha, hora, estatus, motivo)
SELECT @cedula_sofia, @id_mascota_kira, @fecha_cirugia, '09:00:00', 'Atendida', 'DEMO: cirugia kira'
WHERE @cedula_sofia IS NOT NULL AND @id_mascota_kira IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM cita WHERE cedula_cliente = @cedula_sofia AND id_mascota = @id_mascota_kira AND motivo = 'DEMO: cirugia kira');

SET @id_cita_cirugia = (SELECT MIN(id_cita) FROM cita WHERE cedula_cliente = @cedula_sofia AND id_mascota = @id_mascota_kira AND motivo = 'DEMO: cirugia kira');

INSERT INTO servicio
    (id_cita, cedula_empleado, precio, fecha_realizacion, duracion_minutos, observacion)
SELECT @id_cita_cirugia, @veterinario_demo, 2400, @fecha_cirugia, 90, 'Procedimiento quirúrgico ficticio'
WHERE @id_cita_cirugia IS NOT NULL AND @veterinario_demo IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM servicio WHERE id_cita = @id_cita_cirugia);

SET @id_servicio_cirugia = (SELECT id_servicio FROM servicio WHERE id_cita = @id_cita_cirugia);

INSERT INTO s_cirugia
    (id_servicio, tipo_cirugia)
SELECT @id_servicio_cirugia, 'Cirugía de demostración'
WHERE @id_servicio_cirugia IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM s_cirugia WHERE id_servicio = @id_servicio_cirugia);

INSERT INTO atencion_servicio
    (id_servicio, atencion_realizada)
SELECT @id_servicio_consulta, 'Atención simulada de consulta'
WHERE @id_servicio_consulta IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM atencion_servicio WHERE id_servicio = @id_servicio_consulta AND atencion_realizada = 'Atención simulada de consulta');

INSERT INTO atencion_servicio
    (id_servicio, atencion_realizada)
SELECT @id_servicio_cirugia, 'Atención simulada de cirugia'
WHERE @id_servicio_cirugia IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM atencion_servicio WHERE id_servicio = @id_servicio_cirugia AND atencion_realizada = 'Atención simulada de cirugia');

-- 6. Tres facturas y cinco líneas vinculadas: 8 registros.
INSERT INTO factura
    (cedula_cliente, nombre_veterinaria, fecha_factura, rut, hora, metodo_pago, cuotas)
SELECT @cedula_lucia, 'Veterinaria de Prueba DEMO', @fecha_consulta, '000000000000', '18:00:00', 'Efectivo', 1
WHERE @cedula_lucia IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM factura WHERE cedula_cliente = @cedula_lucia AND nombre_veterinaria = 'Veterinaria de Prueba DEMO' AND rut = '000000000000' AND fecha_factura = @fecha_consulta);

SET @num_factura_lucia = (SELECT MIN(num_factura) FROM factura WHERE cedula_cliente = @cedula_lucia AND nombre_veterinaria = 'Veterinaria de Prueba DEMO' AND rut = '000000000000' AND fecha_factura = @fecha_consulta);

INSERT INTO factura
    (cedula_cliente, nombre_veterinaria, fecha_factura, rut, hora, metodo_pago, cuotas)
SELECT @cedula_diego, 'Veterinaria de Prueba DEMO', @fecha_acicalamiento, '000000000000', '18:00:00', 'Transferencia', 1
WHERE @cedula_diego IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM factura WHERE cedula_cliente = @cedula_diego AND nombre_veterinaria = 'Veterinaria de Prueba DEMO' AND rut = '000000000000' AND fecha_factura = @fecha_acicalamiento);

SET @num_factura_diego = (SELECT MIN(num_factura) FROM factura WHERE cedula_cliente = @cedula_diego AND nombre_veterinaria = 'Veterinaria de Prueba DEMO' AND rut = '000000000000' AND fecha_factura = @fecha_acicalamiento);

INSERT INTO factura
    (cedula_cliente, nombre_veterinaria, fecha_factura, rut, hora, metodo_pago, cuotas)
SELECT @cedula_sofia, 'Veterinaria de Prueba DEMO', @fecha_cirugia, '000000000000', '18:00:00', 'Tarjeta', 1
WHERE @cedula_sofia IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM factura WHERE cedula_cliente = @cedula_sofia AND nombre_veterinaria = 'Veterinaria de Prueba DEMO' AND rut = '000000000000' AND fecha_factura = @fecha_cirugia);

SET @num_factura_sofia = (SELECT MIN(num_factura) FROM factura WHERE cedula_cliente = @cedula_sofia AND nombre_veterinaria = 'Veterinaria de Prueba DEMO' AND rut = '000000000000' AND fecha_factura = @fecha_cirugia);

INSERT INTO detalle_factura
    (num_factura, sku_producto, id_servicio, cantidad, detalle, precio_unitario, iva, total_linea)
SELECT @num_factura_lucia, NULL, @id_servicio_consulta, 1, 'DEMO: consulta de luna', 650, 22, 793
WHERE @num_factura_lucia IS NOT NULL AND @id_servicio_consulta IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM detalle_factura WHERE id_servicio = @id_servicio_consulta);

INSERT INTO detalle_factura
    (num_factura, sku_producto, id_servicio, cantidad, detalle, precio_unitario, iva, total_linea)
SELECT @num_factura_diego, NULL, @id_servicio_guarderia, 1, 'DEMO: guarderia de milo', 450, 22, 549
WHERE @num_factura_diego IS NOT NULL AND @id_servicio_guarderia IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM detalle_factura WHERE id_servicio = @id_servicio_guarderia);

INSERT INTO detalle_factura
    (num_factura, sku_producto, id_servicio, cantidad, detalle, precio_unitario, iva, total_linea)
SELECT @num_factura_diego, NULL, @id_servicio_acicalamiento, 1, 'DEMO: acicalamiento de milo', 800, 22, 976
WHERE @num_factura_diego IS NOT NULL AND @id_servicio_acicalamiento IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM detalle_factura WHERE id_servicio = @id_servicio_acicalamiento);

INSERT INTO detalle_factura
    (num_factura, sku_producto, id_servicio, cantidad, detalle, precio_unitario, iva, total_linea)
SELECT @num_factura_sofia, NULL, @id_servicio_cirugia, 1, 'DEMO: cirugia de kira', 2400, 22, 2928
WHERE @num_factura_sofia IS NOT NULL AND @id_servicio_cirugia IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM detalle_factura WHERE id_servicio = @id_servicio_cirugia);

INSERT INTO detalle_factura
    (num_factura, sku_producto, id_servicio, cantidad, detalle, precio_unitario, iva, total_linea)
SELECT @num_factura_lucia, 'DEMO-JUGUETE-01', NULL, 1, 'DEMO: juguete', 100, 22, 122
WHERE @num_factura_lucia IS NOT NULL
    AND NOT EXISTS (SELECT 1 FROM detalle_factura WHERE num_factura = @num_factura_lucia AND sku_producto = 'DEMO-JUGUETE-01');

COMMIT;

-- Resumen para comprobar que las cuentas, mascotas y facturas quedaron vinculadas.
SELECT l.nombre_usuario, u.cedula, u.nombre, u.apellido, m.nombre AS mascota
FROM usuario AS u
INNER JOIN login AS l ON l.cedula_usuario = u.cedula
INNER JOIN mascota AS m ON m.cedula_cliente = u.cedula
WHERE u.correo IN ('lucia@gmail.com', 'diego@gmail.com', 'sofia@gmail.com');

SELECT f.num_factura, l.nombre_usuario, SUM(d.total_linea) AS total
FROM factura AS f
INNER JOIN login AS l ON l.cedula_usuario = f.cedula_cliente
INNER JOIN detalle_factura AS d ON d.num_factura = f.num_factura
WHERE f.num_factura IN (@num_factura_lucia, @num_factura_diego, @num_factura_sofia)
GROUP BY f.num_factura, l.nombre_usuario;
