<?php
// =========================================================
// funciones.php - Consultas a la base de datos y utilidades
// Cada función indica la historia de usuario que atiende.
// =========================================================

require_once __DIR__ . '/conexion.php';

// ---------------------------------------------------------
// Utilidades
// ---------------------------------------------------------

// Escapa texto antes de imprimirlo en HTML (evita XSS)
function e(?string $texto): string
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES, 'UTF-8');
}

// Formato de precio en colones: 3500 -> "₡ 3 500"
function formatoPrecio($precio): string
{
    return '₡ ' . number_format((float) $precio, 0, ',', ' ');
}

// Enlace de WhatsApp con el mensaje inicial (HU 11)
function enlaceWhatsApp(string $mensaje = WHATSAPP_MENSAJE): string
{
    return 'https://wa.me/' . EMPRESA_WHATSAPP . '?text=' . rawurlencode($mensaje);
}

// Mensaje precargado del formulario (HU 06 / Escenario 2)
function mensajePrecargado(string $producto): string
{
    return 'Hola, me interesa recibir información y cotización de: ' . $producto . '.';
}

// ---------------------------------------------------------
// HU 03 - Información de la empresa
// ---------------------------------------------------------
function obtenerEmpresa(): ?array
{
    $fila = obtenerConexion()->query('SELECT * FROM empresa ORDER BY id_empresa LIMIT 1')->fetch();
    return $fila ?: null;
}

function obtenerValores(int $idEmpresa): array
{
    $sql = 'SELECT descripcion FROM valores WHERE id_empresa = ? ORDER BY orden';
    $consulta = obtenerConexion()->prepare($sql);
    $consulta->execute([$idEmpresa]);
    return $consulta->fetchAll(PDO::FETCH_COLUMN);
}

function obtenerHitos(int $idEmpresa): array
{
    $sql = 'SELECT titulo, descripcion FROM hitos WHERE id_empresa = ? ORDER BY orden';
    $consulta = obtenerConexion()->prepare($sql);
    $consulta->execute([$idEmpresa]);
    return $consulta->fetchAll();
}

// ---------------------------------------------------------
// HU 04 / HU 05 - Catálogo y categorías
// ---------------------------------------------------------
function obtenerCatalogo(): array
{
    return obtenerConexion()->query('SELECT * FROM vw_catalogo ORDER BY id_producto')->fetchAll();
}

function obtenerCategorias(): array
{
    return obtenerConexion()->query('SELECT codigo, nombre FROM categorias ORDER BY id_categoria')->fetchAll();
}

function obtenerProducto(int $idProducto): ?array
{
    $consulta = obtenerConexion()->prepare('SELECT * FROM vw_catalogo WHERE id_producto = ?');
    $consulta->execute([$idProducto]);
    $fila = $consulta->fetch();
    return $fila ?: null;
}

// ---------------------------------------------------------
// HU 07 - Servicios
// ---------------------------------------------------------
function obtenerServicios(): array
{
    return obtenerConexion()->query('SELECT titulo, descripcion, icono FROM servicios ORDER BY orden')->fetchAll();
}

// ---------------------------------------------------------
// HU 08 - Tipos de consulta y mensajes
// ---------------------------------------------------------
function obtenerTiposConsulta(): array
{
    return obtenerConexion()->query('SELECT codigo, nombre FROM tipos_consulta ORDER BY id_tipo_consulta')->fetchAll();
}

// Valida los datos del formulario (HU 09).
// Devuelve un arreglo campo => mensaje de error (vacío si todo está bien).
function validarMensaje(array $datos, array $codigosTipo): array
{
    $errores = [];

    // Escenario 1: campos obligatorios
    if (mb_strlen($datos['nombre']) < 3) {
        $errores['nombre'] = 'Ingresa tu nombre (mínimo 3 caracteres).';
    }
    // Escenario 2: correo con formato válido
    if (!filter_var($datos['correo'], FILTER_VALIDATE_EMAIL)) {
        $errores['correo'] = 'Ingresa un correo válido.';
    }
    // Escenario 3: teléfono opcional, solo números de 8 a 15 dígitos
    if ($datos['telefono'] !== '' && !preg_match('/^[0-9]{8,15}$/', $datos['telefono'])) {
        $errores['telefono'] = 'Usa solo números, de 8 a 15 dígitos.';
    }
    if (!in_array($datos['tipoConsulta'], $codigosTipo, true)) {
        $errores['tipoConsulta'] = 'Selecciona el tipo de consulta.';
    }
    if (mb_strlen($datos['mensaje']) < 10) {
        $errores['mensaje'] = 'Escribe tu mensaje (mínimo 10 caracteres).';
    }
    // Escenario 4: aceptar el uso de datos
    if (!$datos['acepto']) {
        $errores['acepto'] = 'Debes aceptar para poder enviar el formulario.';
    }

    return $errores;
}

// Guarda el mensaje en mensajes_contacto (HU 06 y HU 08)
function guardarMensaje(array $datos): int
{
    $bd = obtenerConexion();

    // El producto es opcional: solo se guarda si existe
    $idProducto = null;
    if ($datos['idProducto'] > 0 && obtenerProducto($datos['idProducto']) !== null) {
        $idProducto = $datos['idProducto'];
    }

    $sql = 'INSERT INTO mensajes_contacto
                (id_tipo_consulta, id_producto, nombre_completo, correo, telefono, mensaje, acepta_datos)
            VALUES
                ((SELECT id_tipo_consulta FROM tipos_consulta WHERE codigo = :tipo),
                 :producto, :nombre, :correo, :telefono, :mensaje, 1)';

    $consulta = $bd->prepare($sql);
    $consulta->execute([
        ':tipo'     => $datos['tipoConsulta'],
        ':producto' => $idProducto,
        ':nombre'   => $datos['nombre'],
        ':correo'   => $datos['correo'],
        ':telefono' => $datos['telefono'] !== '' ? $datos['telefono'] : null,
        ':mensaje'  => $datos['mensaje'],
    ]);

    return (int) $bd->lastInsertId();
}

// Bandeja de mensajes recibidos (vista vw_mensajes)
function obtenerMensajes(): array
{
    return obtenerConexion()->query('SELECT * FROM vw_mensajes ORDER BY fecha_envio DESC, id_mensaje DESC')->fetchAll();
}
