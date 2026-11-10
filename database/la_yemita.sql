-- =========================================================
-- Base de datos: Distribuidora La Yemita
-- Curso: Ambientes Web Cliente/Servidor
-- Autor: Jhojan Andrey Quiros Cascante
-- Alcance: historias de usuario HU 01 a HU 08
-- Motor: MySQL 8 / MariaDB 10.4+ (XAMPP)
-- =========================================================

DROP DATABASE IF EXISTS la_yemita;
CREATE DATABASE la_yemita
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE la_yemita;

-- ---------------------------------------------------------
-- Tabla: empresa  (HU 03 - historia, misión y visión)
-- ---------------------------------------------------------
CREATE TABLE empresa (
    id_empresa      INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    nombre          VARCHAR(100)  NOT NULL,
    historia        TEXT          NOT NULL,
    mision          VARCHAR(255)  NOT NULL,
    vision          VARCHAR(255)  NOT NULL,
    CONSTRAINT pk_empresa PRIMARY KEY (id_empresa)
) ENGINE = InnoDB;

-- ---------------------------------------------------------
-- Tabla: valores  (HU 03 - valores de la empresa)
-- ---------------------------------------------------------
CREATE TABLE valores (
    id_valor        INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    id_empresa      INT UNSIGNED  NOT NULL,
    descripcion     VARCHAR(100)  NOT NULL,
    orden           TINYINT UNSIGNED NOT NULL DEFAULT 1,
    CONSTRAINT pk_valores PRIMARY KEY (id_valor),
    CONSTRAINT fk_valores_empresa FOREIGN KEY (id_empresa)
        REFERENCES empresa (id_empresa)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE = InnoDB;

-- ---------------------------------------------------------
-- Tabla: hitos  (HU 03 - línea de tiempo)
-- ---------------------------------------------------------
CREATE TABLE hitos (
    id_hito         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    id_empresa      INT UNSIGNED  NOT NULL,
    titulo          VARCHAR(50)   NOT NULL,
    descripcion     VARCHAR(255)  NOT NULL,
    orden           TINYINT UNSIGNED NOT NULL,
    CONSTRAINT pk_hitos PRIMARY KEY (id_hito),
    CONSTRAINT uq_hitos_orden UNIQUE (id_empresa, orden),
    CONSTRAINT fk_hitos_empresa FOREIGN KEY (id_empresa)
        REFERENCES empresa (id_empresa)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE = InnoDB;

-- ---------------------------------------------------------
-- Tabla: categorias  (HU 05 - filtros: hogar, negocio, mayoreo)
-- El campo "codigo" coincide con data-filtro del HTML.
-- ---------------------------------------------------------
CREATE TABLE categorias (
    id_categoria    INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    codigo          VARCHAR(20)   NOT NULL,
    nombre          VARCHAR(50)   NOT NULL,
    CONSTRAINT pk_categorias PRIMARY KEY (id_categoria),
    CONSTRAINT uq_categorias_codigo UNIQUE (codigo)
) ENGINE = InnoDB;

-- ---------------------------------------------------------
-- Tabla: tipos_consulta  (HU 08 - opciones del formulario)
-- El campo "codigo" coincide con los value del <select>.
-- ---------------------------------------------------------
CREATE TABLE tipos_consulta (
    id_tipo_consulta INT UNSIGNED NOT NULL AUTO_INCREMENT,
    codigo          VARCHAR(20)   NOT NULL,
    nombre          VARCHAR(50)   NOT NULL,
    CONSTRAINT pk_tipos_consulta PRIMARY KEY (id_tipo_consulta),
    CONSTRAINT uq_tipos_consulta_codigo UNIQUE (codigo)
) ENGINE = InnoDB;

-- ---------------------------------------------------------
-- Tabla: productos  (HU 04 catálogo, HU 06 pedir, HU 08 cotizar)
-- precio NULL = producto "a cotizar" (caja de 360).
-- id_tipo_consulta = tipo que se preselecciona al tocar el botón.
-- ---------------------------------------------------------
CREATE TABLE productos (
    id_producto      INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    id_categoria     INT UNSIGNED  NOT NULL,
    id_tipo_consulta INT UNSIGNED  NOT NULL,
    nombre           VARCHAR(80)   NOT NULL,
    descripcion      VARCHAR(255)  NOT NULL,
    presentacion     VARCHAR(100)  NOT NULL,
    peso_aproximado  VARCHAR(100)  NOT NULL,
    uso_recomendado  VARCHAR(100)  NOT NULL,
    precio           DECIMAL(10,2) NULL,
    unidad_precio    VARCHAR(20)   NULL,
    imagen           VARCHAR(100)  NOT NULL,
    texto_boton      VARCHAR(40)   NOT NULL,
    activo           TINYINT(1)    NOT NULL DEFAULT 1,
    CONSTRAINT pk_productos PRIMARY KEY (id_producto),
    CONSTRAINT uq_productos_nombre UNIQUE (nombre),
    CONSTRAINT ck_productos_precio CHECK (precio IS NULL OR precio >= 0),
    CONSTRAINT fk_productos_categoria FOREIGN KEY (id_categoria)
        REFERENCES categorias (id_categoria)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_productos_tipo FOREIGN KEY (id_tipo_consulta)
        REFERENCES tipos_consulta (id_tipo_consulta)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE = InnoDB;

-- ---------------------------------------------------------
-- Tabla: servicios  (HU 07 - servicios de distribución)
-- ---------------------------------------------------------
CREATE TABLE servicios (
    id_servicio     INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    titulo          VARCHAR(60)   NOT NULL,
    descripcion     VARCHAR(255)  NOT NULL,
    icono           VARCHAR(10)   NOT NULL,
    orden           TINYINT UNSIGNED NOT NULL DEFAULT 1,
    CONSTRAINT pk_servicios PRIMARY KEY (id_servicio)
) ENGINE = InnoDB;

-- ---------------------------------------------------------
-- Tabla: mensajes_contacto  (HU 06 y HU 08 - formulario enviado)
-- id_producto es opcional: solo se llena si el cliente llegó
-- desde la tarjeta de un producto.
-- ---------------------------------------------------------
CREATE TABLE mensajes_contacto (
    id_mensaje       INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    id_tipo_consulta INT UNSIGNED  NOT NULL,
    id_producto      INT UNSIGNED  NULL,
    nombre_completo  VARCHAR(100)  NOT NULL,
    correo           VARCHAR(120)  NOT NULL,
    telefono         VARCHAR(15)   NULL,
    mensaje          TEXT          NOT NULL,
    acepta_datos     TINYINT(1)    NOT NULL,
    estado           ENUM('nuevo','en_proceso','respondido') NOT NULL DEFAULT 'nuevo',
    fecha_envio      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_mensajes PRIMARY KEY (id_mensaje),
    CONSTRAINT ck_mensajes_nombre  CHECK (CHAR_LENGTH(nombre_completo) >= 3),
    CONSTRAINT ck_mensajes_mensaje CHECK (CHAR_LENGTH(mensaje) >= 10),
    CONSTRAINT ck_mensajes_acepta  CHECK (acepta_datos = 1),
    CONSTRAINT fk_mensajes_tipo FOREIGN KEY (id_tipo_consulta)
        REFERENCES tipos_consulta (id_tipo_consulta)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_mensajes_producto FOREIGN KEY (id_producto)
        REFERENCES productos (id_producto)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE = InnoDB;

CREATE INDEX idx_mensajes_fecha  ON mensajes_contacto (fecha_envio);
CREATE INDEX idx_mensajes_estado ON mensajes_contacto (estado);

-- =========================================================
-- DATOS INICIALES (los mismos que muestra el sitio)
-- =========================================================

INSERT INTO empresa (nombre, historia, mision, vision) VALUES
('Distribuidora La Yemita',
 'La Yemita nació con una idea sencilla: que conseguir huevo fresco y de buena calidad no fuera complicado. Empezamos entregando a vecinos y pulperías de la zona, y con el tiempo crecimos gracias a la puntualidad y al trato cercano. Hoy abastecemos a hogares, sodas, restaurantes y panaderías con distintas presentaciones, siempre cuidando la frescura y la cadena de almacenamiento.',
 'Distribuir huevo fresco y de calidad con un servicio puntual, confiable y de trato humano.',
 'Ser la distribuidora de huevos de referencia de la región por su calidad, cobertura y cercanía.');

INSERT INTO valores (id_empresa, descripcion, orden) VALUES
(1, 'Frescura y calidad', 1),
(1, 'Puntualidad', 2),
(1, 'Honestidad con el cliente', 3),
(1, 'Respeto al productor', 4);

INSERT INTO hitos (id_empresa, titulo, descripcion, orden) VALUES
(1, 'Inicio',      'Primeras entregas a vecinos y pulperías cercanas.', 1),
(1, 'Crecimiento', 'Incorporamos transporte propio y rutas semanales.', 2),
(1, 'Mayoreo',     'Comenzamos a abastecer restaurantes, hoteles y panaderías.', 3),
(1, 'Hoy',         'Pedidos recurrentes, cotizaciones en línea y mayor cobertura.', 4);

INSERT INTO categorias (codigo, nombre) VALUES
('hogar',   'Hogar'),
('negocio', 'Negocio'),
('mayoreo', 'Mayoreo');

INSERT INTO tipos_consulta (codigo, nombre) VALUES
('general',   'Consulta general'),
('pedido',    'Hacer un pedido'),
('mayoreo',   'Cotización al por mayor'),
('cobertura', 'Cobertura de entrega'),
('reclamo',   'Reclamo o sugerencia');

-- Se usan subconsultas para no depender de los números de ID
INSERT INTO productos
    (id_categoria, id_tipo_consulta, nombre, descripcion, presentacion,
     peso_aproximado, uso_recomendado, precio, unidad_precio, imagen, texto_boton)
VALUES
((SELECT id_categoria FROM categorias WHERE codigo = 'hogar'),
 (SELECT id_tipo_consulta FROM tipos_consulta WHERE codigo = 'pedido'),
 'Huevo mediano', 'Práctico para el consumo diario y recetas sencillas.',
 'Cartón de 30 unidades', '53–63 g por huevo', 'Desayunos, meriendas',
 3500.00, 'cartón', 'huevo.svg', 'Pedir este producto'),

((SELECT id_categoria FROM categorias WHERE codigo = 'hogar'),
 (SELECT id_tipo_consulta FROM tipos_consulta WHERE codigo = 'pedido'),
 'Huevo grande', 'El más pedido por las familias: buen tamaño y rendimiento.',
 'Cartón de 30 unidades', '63–73 g por huevo', 'Cocina diaria y repostería',
 3900.00, 'cartón', 'huevo.svg', 'Pedir este producto'),

((SELECT id_categoria FROM categorias WHERE codigo = 'hogar'),
 (SELECT id_tipo_consulta FROM tipos_consulta WHERE codigo = 'pedido'),
 'Docena de huevo grande', 'Cantidad justa para compras pequeñas o para probar el producto.',
 'Estuche de 12 unidades', '63–73 g por huevo', 'Hogares pequeños',
 1600.00, 'docena', 'docena.svg', 'Pedir este producto'),

((SELECT id_categoria FROM categorias WHERE codigo = 'negocio'),
 (SELECT id_tipo_consulta FROM tipos_consulta WHERE codigo = 'mayoreo'),
 'Huevo extra grande', 'Mayor rendimiento en cocina para sodas y panaderías.',
 'Cartón de 30 unidades', '73–83 g por huevo', 'Soda, restaurante, panadería',
 4300.00, 'cartón', 'sarten.svg', 'Solicitar cotización'),

((SELECT id_categoria FROM categorias WHERE codigo = 'negocio'),
 (SELECT id_tipo_consulta FROM tipos_consulta WHERE codigo = 'mayoreo'),
 'Huevo jumbo', 'El tamaño más grande, ideal para platillos de presentación.',
 'Cartón de 30 unidades', 'Más de 83 g por huevo', 'Restaurantes y hoteles',
 4800.00, 'cartón', 'plato.svg', 'Solicitar cotización'),

((SELECT id_categoria FROM categorias WHERE codigo = 'mayoreo'),
 (SELECT id_tipo_consulta FROM tipos_consulta WHERE codigo = 'mayoreo'),
 'Caja de 360 huevos', 'Abastecimiento por volumen con precio preferencial.',
 'Caja con 12 cartones de 30', 'Tamaño a elegir: grande o extra grande', 'Comercios y distribución',
 NULL, NULL, 'caja.svg', 'Solicitar cotización');

INSERT INTO servicios (titulo, descripcion, icono, orden) VALUES
('Entrega a domicilio',      'Llevamos tu pedido a casa u oficina en las zonas de cobertura. Coordinamos el día y la franja horaria.', '🚚', 1),
('Pedidos recurrentes',      'Programa entregas semanales o quincenales para no quedarte sin producto.', '🔁', 2),
('Venta al por mayor',       'Precios especiales para restaurantes, panaderías, hoteles y pulperías según volumen.', '🏪', 3),
('Cotizaciones a la medida', 'Cuéntanos qué necesitas y recibe una propuesta en un máximo de 24 horas hábiles.', '📝', 4);

-- Mensajes de ejemplo para probar la HU 06 y la HU 08
INSERT INTO mensajes_contacto
    (id_tipo_consulta, id_producto, nombre_completo, correo, telefono, mensaje, acepta_datos)
VALUES
((SELECT id_tipo_consulta FROM tipos_consulta WHERE codigo = 'pedido'),
 (SELECT id_producto FROM productos WHERE nombre = 'Huevo grande'),
 'María Rodríguez', 'maria@correo.com', '88888888',
 'Hola, me interesa recibir información y cotización de: Huevo grande.', 1),

((SELECT id_tipo_consulta FROM tipos_consulta WHERE codigo = 'mayoreo'),
 (SELECT id_producto FROM productos WHERE nombre = 'Caja de 360 huevos'),
 'Soda El Buen Sabor', 'compras@buensabor.com', NULL,
 'Hola, me interesa recibir información y cotización de: Caja de 360 huevos.', 1),

((SELECT id_tipo_consulta FROM tipos_consulta WHERE codigo = 'general'),
 NULL,
 'Carlos Mora', 'carlos.mora@correo.com', '87654321',
 '¿Hacen entregas los sábados en la zona sur?', 1);

-- =========================================================
-- VISTAS (consultas que usará el sitio desde PHP)
-- =========================================================

-- HU 04 / HU 05: catálogo con su categoría para filtrar
CREATE VIEW vw_catalogo AS
SELECT  p.id_producto,
        p.nombre,
        p.descripcion,
        p.presentacion,
        p.peso_aproximado,
        p.uso_recomendado,
        p.precio,
        p.unidad_precio,
        p.imagen,
        p.texto_boton,
        c.codigo  AS categoria_codigo,
        c.nombre  AS categoria,
        t.codigo  AS tipo_consulta_codigo
FROM productos p
INNER JOIN categorias     c ON c.id_categoria     = p.id_categoria
INNER JOIN tipos_consulta t ON t.id_tipo_consulta = p.id_tipo_consulta
WHERE p.activo = 1;

-- HU 08: bandeja de mensajes recibidos
CREATE VIEW vw_mensajes AS
SELECT  m.id_mensaje,
        m.fecha_envio,
        m.nombre_completo,
        m.correo,
        m.telefono,
        t.nombre  AS tipo_consulta,
        p.nombre  AS producto,
        m.mensaje,
        m.estado
FROM mensajes_contacto m
INNER JOIN tipos_consulta t ON t.id_tipo_consulta = m.id_tipo_consulta
LEFT  JOIN productos      p ON p.id_producto      = m.id_producto;

-- =========================================================
-- CONSULTAS DE PRUEBA
-- =========================================================
-- SELECT * FROM vw_catalogo;                                  -- 6 productos
-- SELECT * FROM vw_catalogo WHERE categoria_codigo = 'mayoreo'; -- 1 producto
-- SELECT * FROM vw_mensajes ORDER BY fecha_envio DESC;
