-- =========================================================
-- Base de datos: Distribuidora La Yemita
-- Curso: Ambiente Web Cliente/Servidor
-- Autor: Jhojan Andrey Quiros Cascante
-- Alcance: HU 01 a HU 15 + usuarios, roles, pedidos e idiomas
-- Motor: MySQL 8 / MariaDB 10.4+ (XAMPP)
--
-- Tablas (12):
--   Contenido ......... empresa, valores, hitos, servicios
--   Catálogo .......... categorias, productos
--   Contacto .......... tipos_consulta, mensajes_contacto
--   Seguridad ......... roles, usuarios
--   Transacciones ..... pedidos, detalle_pedido
--
-- Idiomas: las columnas *_en guardan el texto en inglés.
-- Si una columna *_en queda vacía, el sitio muestra el español.
-- =========================================================

-- Asegura que las tildes y la ñ se importen bien
SET NAMES utf8mb4;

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
    historia_en     TEXT          NULL,
    mision          VARCHAR(255)  NOT NULL,
    mision_en       VARCHAR(255)  NULL,
    vision          VARCHAR(255)  NOT NULL,
    vision_en       VARCHAR(255)  NULL,
    CONSTRAINT pk_empresa PRIMARY KEY (id_empresa)
) ENGINE = InnoDB;

-- ---------------------------------------------------------
-- Tabla: valores  (HU 03 - valores de la empresa)
-- ---------------------------------------------------------
CREATE TABLE valores (
    id_valor        INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    id_empresa      INT UNSIGNED  NOT NULL,
    descripcion     VARCHAR(100)  NOT NULL,
    descripcion_en  VARCHAR(100)  NULL,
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
    titulo_en       VARCHAR(50)   NULL,
    descripcion     VARCHAR(255)  NOT NULL,
    descripcion_en  VARCHAR(255)  NULL,
    orden           TINYINT UNSIGNED NOT NULL,
    CONSTRAINT pk_hitos PRIMARY KEY (id_hito),
    CONSTRAINT uq_hitos_orden UNIQUE (id_empresa, orden),
    CONSTRAINT fk_hitos_empresa FOREIGN KEY (id_empresa)
        REFERENCES empresa (id_empresa)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE = InnoDB;

-- ---------------------------------------------------------
-- Tabla: categorias  (HU 05 - filtros: hogar, negocio, mayoreo)
-- ---------------------------------------------------------
CREATE TABLE categorias (
    id_categoria    INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    codigo          VARCHAR(20)   NOT NULL,
    nombre          VARCHAR(50)   NOT NULL,
    nombre_en       VARCHAR(50)   NULL,
    CONSTRAINT pk_categorias PRIMARY KEY (id_categoria),
    CONSTRAINT uq_categorias_codigo UNIQUE (codigo)
) ENGINE = InnoDB;

-- ---------------------------------------------------------
-- Tabla: tipos_consulta  (HU 08 - opciones del formulario)
-- ---------------------------------------------------------
CREATE TABLE tipos_consulta (
    id_tipo_consulta INT UNSIGNED NOT NULL AUTO_INCREMENT,
    codigo          VARCHAR(20)   NOT NULL,
    nombre          VARCHAR(50)   NOT NULL,
    nombre_en       VARCHAR(50)   NULL,
    CONSTRAINT pk_tipos_consulta PRIMARY KEY (id_tipo_consulta),
    CONSTRAINT uq_tipos_consulta_codigo UNIQUE (codigo)
) ENGINE = InnoDB;

-- ---------------------------------------------------------
-- Tabla: productos  (HU 04 catálogo, HU 06 pedir, HU 08 cotizar)
-- precio NULL = producto "a cotizar" (no se puede pedir en línea).
-- ---------------------------------------------------------
CREATE TABLE productos (
    id_producto      INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    id_categoria     INT UNSIGNED  NOT NULL,
    id_tipo_consulta INT UNSIGNED  NOT NULL,
    nombre           VARCHAR(80)   NOT NULL,
    nombre_en        VARCHAR(80)   NULL,
    descripcion      VARCHAR(255)  NOT NULL,
    descripcion_en   VARCHAR(255)  NULL,
    presentacion     VARCHAR(100)  NOT NULL,
    presentacion_en  VARCHAR(100)  NULL,
    peso_aproximado  VARCHAR(100)  NOT NULL,
    peso_aproximado_en VARCHAR(100) NULL,
    uso_recomendado  VARCHAR(100)  NOT NULL,
    uso_recomendado_en VARCHAR(100) NULL,
    precio           DECIMAL(10,2) NULL,
    unidad_precio    VARCHAR(20)   NULL,
    unidad_precio_en VARCHAR(20)   NULL,
    imagen           VARCHAR(100)  NOT NULL,
    texto_boton      VARCHAR(40)   NOT NULL,
    texto_boton_en   VARCHAR(40)   NULL,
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
    titulo_en       VARCHAR(60)   NULL,
    descripcion     VARCHAR(255)  NOT NULL,
    descripcion_en  VARCHAR(255)  NULL,
    icono           VARCHAR(10)   NOT NULL,
    orden           TINYINT UNSIGNED NOT NULL DEFAULT 1,
    CONSTRAINT pk_servicios PRIMARY KEY (id_servicio)
) ENGINE = InnoDB;

-- ---------------------------------------------------------
-- Tabla: mensajes_contacto  (HU 06 y HU 08 - formulario enviado)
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

-- ---------------------------------------------------------
-- Tabla: roles  (administrador y cliente)
-- ---------------------------------------------------------
CREATE TABLE roles (
    id_rol          TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
    codigo          VARCHAR(20)   NOT NULL,
    nombre          VARCHAR(50)   NOT NULL,
    nombre_en       VARCHAR(50)   NULL,
    CONSTRAINT pk_roles PRIMARY KEY (id_rol),
    CONSTRAINT uq_roles_codigo UNIQUE (codigo)
) ENGINE = InnoDB;

-- ---------------------------------------------------------
-- Tabla: usuarios  (inicio de sesión)
-- La contraseña se guarda con password_hash() de PHP (bcrypt),
-- nunca en texto plano. El teléfono, la zona y la dirección
-- se usan para llenar automáticamente el formulario de pedido.
-- ---------------------------------------------------------
CREATE TABLE usuarios (
    id_usuario       INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    id_rol           TINYINT UNSIGNED NOT NULL,
    nombre_completo  VARCHAR(100)  NOT NULL,
    correo           VARCHAR(120)  NOT NULL,
    telefono         VARCHAR(15)   NULL,
    zona_entrega     ENUM('central','norte','sur','otra') NULL,
    direccion        VARCHAR(255)  NULL,
    contrasena_hash  VARCHAR(255)  NOT NULL,
    idioma           CHAR(2)       NOT NULL DEFAULT 'es',
    activo           TINYINT(1)    NOT NULL DEFAULT 1,
    fecha_registro   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ultimo_acceso    DATETIME      NULL,
    CONSTRAINT pk_usuarios PRIMARY KEY (id_usuario),
    CONSTRAINT uq_usuarios_correo UNIQUE (correo),
    CONSTRAINT ck_usuarios_nombre CHECK (CHAR_LENGTH(nombre_completo) >= 3),
    CONSTRAINT ck_usuarios_idioma CHECK (idioma IN ('es', 'en')),
    CONSTRAINT fk_usuarios_rol FOREIGN KEY (id_rol)
        REFERENCES roles (id_rol)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE = InnoDB;

-- ---------------------------------------------------------
-- Tabla: pedidos  (transacción: encabezado del pedido)
-- El total se calcula en el servidor con los precios de la BD.
-- Los datos de entrega se copian al pedido: si el cliente cambia
-- después su dirección, los pedidos anteriores no se alteran.
-- ---------------------------------------------------------
CREATE TABLE pedidos (
    id_pedido         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    id_usuario        INT UNSIGNED  NOT NULL,
    fecha_pedido      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    nombre_contacto   VARCHAR(100)  NOT NULL,
    telefono_contacto VARCHAR(15)   NOT NULL,
    zona_entrega      ENUM('central','norte','sur','otra') NOT NULL,
    direccion_entrega VARCHAR(255)  NOT NULL,
    notas             VARCHAR(500)  NULL,
    total             DECIMAL(12,2) NOT NULL DEFAULT 0,
    estado            ENUM('pendiente','confirmado','en_ruta','entregado','cancelado') NOT NULL DEFAULT 'pendiente',
    CONSTRAINT pk_pedidos PRIMARY KEY (id_pedido),
    CONSTRAINT ck_pedidos_total     CHECK (total >= 0),
    CONSTRAINT ck_pedidos_direccion CHECK (CHAR_LENGTH(direccion_entrega) >= 10),
    CONSTRAINT ck_pedidos_nombre    CHECK (CHAR_LENGTH(nombre_contacto) >= 3),
    CONSTRAINT ck_pedidos_telefono  CHECK (CHAR_LENGTH(telefono_contacto) >= 8),
    CONSTRAINT fk_pedidos_usuario FOREIGN KEY (id_usuario)
        REFERENCES usuarios (id_usuario)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE = InnoDB;

CREATE INDEX idx_pedidos_fecha  ON pedidos (fecha_pedido);
CREATE INDEX idx_pedidos_estado ON pedidos (estado);

-- ---------------------------------------------------------
-- Tabla: detalle_pedido  (transacción: líneas del pedido)
-- precio_unitario guarda el precio del momento de la compra,
-- así un cambio de precio posterior no altera pedidos viejos.
-- ---------------------------------------------------------
CREATE TABLE detalle_pedido (
    id_detalle       INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    id_pedido        INT UNSIGNED  NOT NULL,
    id_producto      INT UNSIGNED  NOT NULL,
    cantidad         SMALLINT UNSIGNED NOT NULL,
    precio_unitario  DECIMAL(10,2) NOT NULL,
    subtotal         DECIMAL(12,2) NOT NULL,
    CONSTRAINT pk_detalle_pedido PRIMARY KEY (id_detalle),
    CONSTRAINT uq_detalle_producto UNIQUE (id_pedido, id_producto),
    CONSTRAINT ck_detalle_cantidad CHECK (cantidad BETWEEN 1 AND 500),
    CONSTRAINT ck_detalle_precio   CHECK (precio_unitario >= 0),
    CONSTRAINT ck_detalle_subtotal CHECK (subtotal = cantidad * precio_unitario),
    CONSTRAINT fk_detalle_pedido FOREIGN KEY (id_pedido)
        REFERENCES pedidos (id_pedido)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_detalle_producto FOREIGN KEY (id_producto)
        REFERENCES productos (id_producto)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE = InnoDB;

-- =========================================================
-- DATOS INICIALES
-- =========================================================

INSERT INTO empresa (nombre, historia, historia_en, mision, mision_en, vision, vision_en) VALUES
('Distribuidora La Yemita',
 'La Yemita nació con una idea sencilla: que conseguir huevo fresco y de buena calidad no fuera complicado. Empezamos entregando a vecinos y pulperías de la zona, y con el tiempo crecimos gracias a la puntualidad y al trato cercano. Hoy abastecemos a hogares, sodas, restaurantes y panaderías con distintas presentaciones, siempre cuidando la frescura y la cadena de almacenamiento.',
 'La Yemita was born from a simple idea: getting fresh, good-quality eggs should not be complicated. We started by delivering to neighbors and corner stores in the area, and over time we grew thanks to our punctuality and personal service. Today we supply homes, diners, restaurants and bakeries with different presentations, always taking care of freshness and proper storage.',
 'Distribuir huevo fresco y de calidad con un servicio puntual, confiable y de trato humano.',
 'To distribute fresh, quality eggs with punctual, reliable and friendly service.',
 'Ser la distribuidora de huevos de referencia de la región por su calidad, cobertura y cercanía.',
 'To be the leading egg distributor in the region for our quality, coverage and closeness.');

INSERT INTO valores (id_empresa, descripcion, descripcion_en, orden) VALUES
(1, 'Frescura y calidad',        'Freshness and quality',   1),
(1, 'Puntualidad',               'Punctuality',             2),
(1, 'Honestidad con el cliente', 'Honesty with customers',  3),
(1, 'Respeto al productor',      'Respect for producers',   4);

INSERT INTO hitos (id_empresa, titulo, titulo_en, descripcion, descripcion_en, orden) VALUES
(1, 'Inicio',      'Beginnings', 'Primeras entregas a vecinos y pulperías cercanas.',            'First deliveries to neighbors and nearby corner stores.', 1),
(1, 'Crecimiento', 'Growth',     'Incorporamos transporte propio y rutas semanales.',           'We added our own vehicles and weekly routes.',             2),
(1, 'Mayoreo',     'Wholesale',  'Comenzamos a abastecer restaurantes, hoteles y panaderías.',  'We began supplying restaurants, hotels and bakeries.',     3),
(1, 'Hoy',         'Today',      'Pedidos en línea, cotizaciones y mayor cobertura.',           'Online orders, quotes and wider coverage.',                4);

INSERT INTO categorias (codigo, nombre, nombre_en) VALUES
('hogar',   'Hogar',   'Home'),
('negocio', 'Negocio', 'Business'),
('mayoreo', 'Mayoreo', 'Wholesale');

INSERT INTO tipos_consulta (codigo, nombre, nombre_en) VALUES
('general',   'Consulta general',        'General inquiry'),
('pedido',    'Hacer un pedido',         'Place an order'),
('mayoreo',   'Cotización al por mayor', 'Wholesale quote'),
('cobertura', 'Cobertura de entrega',    'Delivery coverage'),
('reclamo',   'Reclamo o sugerencia',    'Complaint or suggestion');

INSERT INTO productos
    (id_categoria, id_tipo_consulta, nombre, nombre_en, descripcion, descripcion_en,
     presentacion, presentacion_en, peso_aproximado, peso_aproximado_en,
     uso_recomendado, uso_recomendado_en, precio, unidad_precio, unidad_precio_en,
     imagen, texto_boton, texto_boton_en)
VALUES
((SELECT id_categoria FROM categorias WHERE codigo = 'hogar'),
 (SELECT id_tipo_consulta FROM tipos_consulta WHERE codigo = 'pedido'),
 'Huevo mediano', 'Medium eggs',
 'Práctico para el consumo diario y recetas sencillas.', 'Practical for everyday meals and simple recipes.',
 'Cartón de 30 unidades', 'Tray of 30', '53–63 g por huevo', '53–63 g per egg',
 'Desayunos, meriendas', 'Breakfasts and snacks',
 3500.00, 'cartón', 'tray', 'huevo.svg', 'Pedir este producto', 'Order this product'),

((SELECT id_categoria FROM categorias WHERE codigo = 'hogar'),
 (SELECT id_tipo_consulta FROM tipos_consulta WHERE codigo = 'pedido'),
 'Huevo grande', 'Large eggs',
 'El más pedido por las familias: buen tamaño y rendimiento.', 'Families’ favorite: good size and yield.',
 'Cartón de 30 unidades', 'Tray of 30', '63–73 g por huevo', '63–73 g per egg',
 'Cocina diaria y repostería', 'Everyday cooking and baking',
 3900.00, 'cartón', 'tray', 'huevo.svg', 'Pedir este producto', 'Order this product'),

((SELECT id_categoria FROM categorias WHERE codigo = 'hogar'),
 (SELECT id_tipo_consulta FROM tipos_consulta WHERE codigo = 'pedido'),
 'Docena de huevo grande', 'Dozen large eggs',
 'Cantidad justa para compras pequeñas o para probar el producto.', 'The right amount for small purchases or to try our eggs.',
 'Estuche de 12 unidades', 'Carton of 12', '63–73 g por huevo', '63–73 g per egg',
 'Hogares pequeños', 'Small households',
 1600.00, 'docena', 'dozen', 'docena.svg', 'Pedir este producto', 'Order this product'),

((SELECT id_categoria FROM categorias WHERE codigo = 'negocio'),
 (SELECT id_tipo_consulta FROM tipos_consulta WHERE codigo = 'mayoreo'),
 'Huevo extra grande', 'Extra-large eggs',
 'Mayor rendimiento en cocina para sodas y panaderías.', 'Higher yield in the kitchen for diners and bakeries.',
 'Cartón de 30 unidades', 'Tray of 30', '73–83 g por huevo', '73–83 g per egg',
 'Soda, restaurante, panadería', 'Diners, restaurants, bakeries',
 4300.00, 'cartón', 'tray', 'sarten.svg', 'Solicitar cotización', 'Request a quote'),

((SELECT id_categoria FROM categorias WHERE codigo = 'negocio'),
 (SELECT id_tipo_consulta FROM tipos_consulta WHERE codigo = 'mayoreo'),
 'Huevo jumbo', 'Jumbo eggs',
 'El tamaño más grande, ideal para platillos de presentación.', 'Our largest size, ideal for showcase dishes.',
 'Cartón de 30 unidades', 'Tray of 30', 'Más de 83 g por huevo', 'Over 83 g per egg',
 'Restaurantes y hoteles', 'Restaurants and hotels',
 4800.00, 'cartón', 'tray', 'plato.svg', 'Solicitar cotización', 'Request a quote'),

((SELECT id_categoria FROM categorias WHERE codigo = 'mayoreo'),
 (SELECT id_tipo_consulta FROM tipos_consulta WHERE codigo = 'mayoreo'),
 'Caja de 360 huevos', 'Case of 360 eggs',
 'Abastecimiento por volumen con precio preferencial.', 'Volume supply at a preferential price.',
 'Caja con 12 cartones de 30', 'Case with 12 trays of 30',
 'Tamaño a elegir: grande o extra grande', 'Size of your choice: large or extra-large',
 'Comercios y distribución', 'Shops and resellers',
 NULL, NULL, NULL, 'caja.svg', 'Solicitar cotización', 'Request a quote');

INSERT INTO servicios (titulo, titulo_en, descripcion, descripcion_en, icono, orden) VALUES
('Entrega a domicilio', 'Home delivery',
 'Llevamos tu pedido a casa u oficina en las zonas de cobertura. Coordinamos el día y la franja horaria.',
 'We bring your order to your home or office within our coverage areas, on the day and time we agree.', '🚚', 1),
('Pedidos recurrentes', 'Recurring orders',
 'Programa entregas semanales o quincenales para no quedarte sin producto.',
 'Schedule weekly or biweekly deliveries so you never run out.', '🔁', 2),
('Venta al por mayor', 'Wholesale',
 'Precios especiales para restaurantes, panaderías, hoteles y pulperías según volumen.',
 'Special prices for restaurants, bakeries, hotels and corner stores, based on volume.', '🏪', 3),
('Cotizaciones a la medida', 'Custom quotes',
 'Cuéntanos qué necesitas y recibe una propuesta en un máximo de 24 horas hábiles.',
 'Tell us what you need and get a proposal within 24 business hours.', '📝', 4);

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

-- Roles del sistema
INSERT INTO roles (codigo, nombre, nombre_en) VALUES
('admin',   'Administrador', 'Administrator'),
('cliente', 'Cliente',       'Customer');

-- Usuarios de prueba (contraseñas generadas con password_hash)
--   admin@layemita.cr  /  Admin123!
--   cliente@correo.com /  Cliente123!
INSERT INTO usuarios (id_rol, nombre_completo, correo, telefono, zona_entrega, direccion, contrasena_hash) VALUES
((SELECT id_rol FROM roles WHERE codigo = 'admin'),
 'Administración La Yemita', 'admin@layemita.cr', '22223333', NULL, NULL,
 '$2y$10$wwKoDsVL684PB8KgL6gveeDCo.K.LxBoZLjapo5afB90Uf2RwpMX2'),
((SELECT id_rol FROM roles WHERE codigo = 'cliente'),
 'María Rodríguez', 'cliente@correo.com', '88888888',
 'central', 'San José, Barrio Escalante, 100 m este de la iglesia',
 '$2y$10$eQVeU3c7ZGBAGh8CTZm9v.jdjdjxWHRlHbMnpmqKzB6sSvNILBZ4G');

-- Pedido de ejemplo, registrado como una transacción:
-- si cualquiera de los INSERT falla, no queda nada guardado.
START TRANSACTION;

-- Los datos de entrega se toman de la cuenta del cliente
INSERT INTO pedidos (id_usuario, nombre_contacto, telefono_contacto, zona_entrega, direccion_entrega, notas)
SELECT id_usuario, nombre_completo, telefono, zona_entrega, direccion, 'Entregar en la mañana'
FROM usuarios WHERE correo = 'cliente@correo.com';

SET @id_pedido = LAST_INSERT_ID();

INSERT INTO detalle_pedido (id_pedido, id_producto, cantidad, precio_unitario, subtotal)
SELECT @id_pedido, id_producto, 2, precio, 2 * precio FROM productos WHERE nombre = 'Huevo grande';

INSERT INTO detalle_pedido (id_pedido, id_producto, cantidad, precio_unitario, subtotal)
SELECT @id_pedido, id_producto, 1, precio, 1 * precio FROM productos WHERE nombre = 'Docena de huevo grande';

UPDATE pedidos
SET total = (SELECT SUM(subtotal) FROM detalle_pedido WHERE id_pedido = @id_pedido)
WHERE id_pedido = @id_pedido;

COMMIT;

-- =========================================================
-- VISTAS (consultas que usa el sitio desde PHP)
-- =========================================================

-- HU 04 / HU 05: catálogo con su categoría, en los dos idiomas
CREATE VIEW vw_catalogo AS
SELECT  p.id_producto,
        p.nombre,             p.nombre_en,
        p.descripcion,        p.descripcion_en,
        p.presentacion,       p.presentacion_en,
        p.peso_aproximado,    p.peso_aproximado_en,
        p.uso_recomendado,    p.uso_recomendado_en,
        p.precio,
        p.unidad_precio,      p.unidad_precio_en,
        p.imagen,
        p.texto_boton,        p.texto_boton_en,
        c.codigo  AS categoria_codigo,
        c.nombre  AS categoria,
        c.nombre_en AS categoria_en,
        t.codigo  AS tipo_consulta_codigo
FROM productos p
INNER JOIN categorias     c ON c.id_categoria     = p.id_categoria
INNER JOIN tipos_consulta t ON t.id_tipo_consulta = p.id_tipo_consulta
WHERE p.activo = 1;

-- HU 08: bandeja de mensajes recibidos (panel del administrador)
CREATE VIEW vw_mensajes AS
SELECT  m.id_mensaje,
        m.fecha_envio,
        m.nombre_completo,
        m.correo,
        m.telefono,
        t.nombre    AS tipo_consulta,
        t.nombre_en AS tipo_consulta_en,
        p.nombre    AS producto,
        p.nombre_en AS producto_en,
        m.mensaje,
        m.estado
FROM mensajes_contacto m
INNER JOIN tipos_consulta t ON t.id_tipo_consulta = m.id_tipo_consulta
LEFT  JOIN productos      p ON p.id_producto      = m.id_producto;

-- Pedidos con el cliente y la cantidad de productos
CREATE VIEW vw_pedidos AS
SELECT  pe.id_pedido,
        pe.fecha_pedido,
        pe.id_usuario,
        u.nombre_completo AS cliente,
        u.correo,
        pe.nombre_contacto,
        pe.telefono_contacto AS telefono,
        pe.zona_entrega,
        pe.direccion_entrega,
        pe.notas,
        pe.total,
        pe.estado,
        COALESCE(SUM(d.cantidad), 0) AS unidades
FROM pedidos pe
INNER JOIN usuarios u       ON u.id_usuario = pe.id_usuario
LEFT  JOIN detalle_pedido d ON d.id_pedido  = pe.id_pedido
GROUP BY pe.id_pedido, pe.fecha_pedido, pe.id_usuario, u.nombre_completo, u.correo,
         pe.nombre_contacto, pe.telefono_contacto, pe.zona_entrega, pe.direccion_entrega, pe.notas, pe.total, pe.estado;

-- Líneas de cada pedido con el nombre del producto
CREATE VIEW vw_detalle_pedido AS
SELECT  d.id_detalle,
        d.id_pedido,
        d.id_producto,
        p.nombre,
        p.nombre_en,
        d.cantidad,
        d.precio_unitario,
        d.subtotal
FROM detalle_pedido d
INNER JOIN productos p ON p.id_producto = d.id_producto;

-- =========================================================
-- CONSULTAS DE PRUEBA
-- =========================================================
-- SELECT * FROM vw_catalogo;                                    -- 6 productos
-- SELECT * FROM vw_catalogo WHERE categoria_codigo = 'mayoreo'; -- 1 producto
-- SELECT * FROM vw_mensajes ORDER BY fecha_envio DESC;
-- SELECT * FROM vw_pedidos;                                     -- 1 pedido, total 9400
-- SELECT * FROM vw_detalle_pedido WHERE id_pedido = 1;          -- 2 líneas
