-- Tienda y carrito de compras. Ejecutar UNA sola vez en bases ya creadas.
USE veterinaria_sienra;

-- Imagen y descripción de cada producto (la imagen se guarda en assets/img/productos).
ALTER TABLE producto
    ADD COLUMN descripcion VARCHAR(200) NULL,
    ADD COLUMN imagen VARCHAR(80) NULL;

-- Un carrito guardado por usuario: sus productos y cantidades.
CREATE TABLE IF NOT EXISTS carrito_item (
    cedula_usuario VARCHAR(8) NOT NULL,
    sku_producto VARCHAR(40) NOT NULL,
    cantidad INT NOT NULL,
    PRIMARY KEY (cedula_usuario, sku_producto),
    FOREIGN KEY (cedula_usuario) REFERENCES usuario (cedula) ON DELETE CASCADE,
    FOREIGN KEY (sku_producto) REFERENCES producto (sku) ON DELETE CASCADE
) ENGINE = InnoDB;
