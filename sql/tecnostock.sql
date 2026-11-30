-- =====================================================================
-- TecnoStock - Script de base de datos (MySQL / MariaDB de XAMPP)
-- Importar desde phpMyAdmin: pestaña "Importar" -> elegir este archivo.
-- =====================================================================
DROP DATABASE IF EXISTS tecnostock;
CREATE DATABASE tecnostock CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tecnostock;

-- ---------------------------------------------------------------------
-- USUARIOS (encargado de inventario)
-- ---------------------------------------------------------------------
CREATE TABLE usuarios (
    id_usuario INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre     VARCHAR(100)  NOT NULL,
    correo     VARCHAR(120)  NOT NULL,
    clave      VARCHAR(255)  NOT NULL,              -- hash bcrypt (password_hash)
    estado     TINYINT(1)    NOT NULL DEFAULT 1,    -- 1 activo, 0 inactivo
    PRIMARY KEY (id_usuario),
    UNIQUE KEY uq_usuarios_correo (correo)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- CATEGORIAS
-- ---------------------------------------------------------------------
CREATE TABLE categorias (
    id_categoria INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre       VARCHAR(80)  NOT NULL,
    descripcion  VARCHAR(255) NULL,
    estado       TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id_categoria),
    UNIQUE KEY uq_categorias_nombre (nombre)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- PRODUCTOS
--  * codigo UNIQUE  -> regla 1: el código no se repite
--  * CHECK >= 0     -> regla 2: precio y stocks no negativos
--  * estado         -> regla 5: se desactiva, no se elimina
--  * FK RESTRICT    -> no se puede borrar una categoría con productos
-- ---------------------------------------------------------------------
CREATE TABLE productos (
    id_producto  INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    codigo       VARCHAR(30)   NOT NULL,
    nombre       VARCHAR(120)  NOT NULL,
    descripcion  VARCHAR(255)  NULL,
    precio       DECIMAL(10,2) NOT NULL,
    stock_actual INT UNSIGNED  NOT NULL DEFAULT 0,
    stock_minimo INT UNSIGNED  NOT NULL DEFAULT 0,
    estado       TINYINT(1)    NOT NULL DEFAULT 1,
    id_categoria INT UNSIGNED  NOT NULL,
    PRIMARY KEY (id_producto),
    UNIQUE KEY uq_productos_codigo (codigo),
    KEY idx_productos_nombre (nombre),
    KEY idx_productos_categoria (id_categoria),
    CONSTRAINT ck_productos_precio CHECK (precio >= 0),
    CONSTRAINT fk_productos_categoria FOREIGN KEY (id_categoria)
        REFERENCES categorias (id_categoria)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- MOVIMIENTOS (historial de entradas y salidas)
--  * regla 3: fecha, tipo, cantidad, producto y usuario son obligatorios
--  * cantidad > 0 (las columnas UNSIGNED impiden negativos)
-- ---------------------------------------------------------------------
CREATE TABLE movimientos (
    id_movimiento INT UNSIGNED NOT NULL AUTO_INCREMENT,
    fecha_hora    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    tipo          ENUM('entrada','salida') NOT NULL,
    cantidad      INT UNSIGNED NOT NULL,
    observacion   VARCHAR(255) NULL,
    id_producto   INT UNSIGNED NOT NULL,
    id_usuario    INT UNSIGNED NOT NULL,
    PRIMARY KEY (id_movimiento),
    KEY idx_mov_producto (id_producto),
    KEY idx_mov_usuario (id_usuario),
    CONSTRAINT ck_mov_cantidad CHECK (cantidad > 0),
    CONSTRAINT fk_mov_producto FOREIGN KEY (id_producto)
        REFERENCES productos (id_producto)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_mov_usuario FOREIGN KEY (id_usuario)
        REFERENCES usuarios (id_usuario)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =====================================================================
-- DATOS DE PRUEBA
-- Usuario: admin@tecnostock.cl   Clave: Admin123
-- =====================================================================
INSERT INTO usuarios (nombre, correo, clave) VALUES
('Encargado de Inventario', 'admin@tecnostock.cl',
 '$2y$10$eVc7b90taYTwDbKDLPNx1OLEXXsgxrPWGmKweqr2j1uBuO0H7tTse');

INSERT INTO categorias (nombre, descripcion) VALUES
('Audio',         'Audífonos, parlantes y micrófonos'),
('Cables',        'Cables y adaptadores'),
('Computación',   'Mouse, teclados y periféricos'),
('Almacenamiento','Pendrives, discos y tarjetas de memoria');

INSERT INTO productos (codigo, nombre, descripcion, precio, stock_actual, stock_minimo, id_categoria) VALUES
('AUD-001', 'Audífonos Bluetooth X1',   'Inalámbricos con estuche de carga',  24990, 25, 10, 1),
('AUD-002', 'Parlante Portátil Mini',   'Resistente al agua, 10 horas',       19990,  4,  8, 1),
('CAB-001', 'Cable USB-C 1m',           'Carga rápida y datos',                4990, 60, 20, 2),
('CAB-002', 'Cable HDMI 2m',            'HDMI 2.0 4K',                         6990,  3,  5, 2),
('COM-001', 'Mouse Inalámbrico',        'Receptor USB 2.4 GHz',                9990, 30, 10, 3),
('COM-002', 'Teclado Mecánico',         'Switch azul, retroiluminado',        39990,  9,  5, 3),
('ALM-001', 'Pendrive 64GB',            'USB 3.0',                             7990, 40, 15, 4),
('ALM-002', 'Tarjeta microSD 128GB',    'Clase 10 con adaptador',             12990,  6, 10, 4);

-- Stock inicial registrado como movimiento (el historial cuadra con el stock)
INSERT INTO movimientos (tipo, cantidad, observacion, id_producto, id_usuario)
SELECT 'entrada', stock_actual, 'Stock inicial', id_producto, 1
FROM productos WHERE stock_actual > 0;
