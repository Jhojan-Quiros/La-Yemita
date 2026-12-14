<?php
// =========================================================
// funciones.php - Consultas a la base de datos y utilidades
// Cada función indica la historia de usuario que atiende.
// =========================================================

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/sesion.php';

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

// Fecha corta según el idioma
function formatoFecha(string $fecha): string
{
    $formato = idioma() === 'en' ? 'm/d/Y g:i a' : 'd/m/Y h:i a';
    return date($formato, strtotime($fecha));
}

// Enlace de WhatsApp con el mensaje inicial (HU 11)
function enlaceWhatsApp(?string $mensaje = null): string
{
    return 'https://wa.me/' . EMPRESA_WHATSAPP . '?text=' . rawurlencode($mensaje ?? t('whatsapp.mensaje'));
}

// Mensaje precargado del formulario (HU 06 / Escenario 2)
function mensajePrecargado(string $producto): string
{
    return t('contacto.precargado', ['producto' => $producto]);
}

// Si el usuario cambió de idioma con sesión iniciada, se guarda su preferencia
if (!empty($_SESSION['idioma_cambiado']) && usuarioActual()) {
    try {
        obtenerConexion()
            ->prepare('UPDATE usuarios SET idioma = ? WHERE id_usuario = ?')
            ->execute([idioma(), usuarioActual()['id']]);
    } catch (PDOException $ex) {
        // Si la BD no responde, el idioma igual queda en la sesión
    }
    unset($_SESSION['idioma_cambiado']);
}

// ---------------------------------------------------------
// HU 03 - Información de la empresa
// ---------------------------------------------------------
function obtenerEmpresa(): ?array
{
    $fila = obtenerConexion()->query('SELECT * FROM empresa ORDER BY id_empresa LIMIT 1')->fetch();
    return $fila ? traducirFila($fila) : null;
}

function obtenerValores(int $idEmpresa): array
{
    $sql = 'SELECT descripcion, descripcion_en FROM valores WHERE id_empresa = ? ORDER BY orden';
    $consulta = obtenerConexion()->prepare($sql);
    $consulta->execute([$idEmpresa]);
    return array_column(traducirFilas($consulta->fetchAll()), 'descripcion');
}

function obtenerHitos(int $idEmpresa): array
{
    $sql = 'SELECT titulo, titulo_en, descripcion, descripcion_en FROM hitos WHERE id_empresa = ? ORDER BY orden';
    $consulta = obtenerConexion()->prepare($sql);
    $consulta->execute([$idEmpresa]);
    return traducirFilas($consulta->fetchAll());
}

// ---------------------------------------------------------
// HU 04 / HU 05 - Catálogo y categorías
// ---------------------------------------------------------
function obtenerCatalogo(): array
{
    return traducirFilas(obtenerConexion()->query('SELECT * FROM vw_catalogo ORDER BY id_producto')->fetchAll());
}

function obtenerCategorias(): array
{
    return traducirFilas(obtenerConexion()->query('SELECT codigo, nombre, nombre_en FROM categorias ORDER BY id_categoria')->fetchAll());
}

function obtenerProducto(int $idProducto): ?array
{
    $consulta = obtenerConexion()->prepare('SELECT * FROM vw_catalogo WHERE id_producto = ?');
    $consulta->execute([$idProducto]);
    $fila = $consulta->fetch();
    return $fila ? traducirFila($fila) : null;
}

// Productos con precio: son los que se pueden pedir en línea
function obtenerProductosConPrecio(): array
{
    return traducirFilas(obtenerConexion()
        ->query('SELECT * FROM vw_catalogo WHERE precio IS NOT NULL ORDER BY id_producto')->fetchAll());
}

// ---------------------------------------------------------
// HU 07 - Servicios
// ---------------------------------------------------------
function obtenerServicios(): array
{
    return traducirFilas(obtenerConexion()
        ->query('SELECT titulo, titulo_en, descripcion, descripcion_en, icono FROM servicios ORDER BY orden')->fetchAll());
}

// ---------------------------------------------------------
// HU 08 - Tipos de consulta y mensajes
// ---------------------------------------------------------
function obtenerTiposConsulta(): array
{
    return traducirFilas(obtenerConexion()
        ->query('SELECT codigo, nombre, nombre_en FROM tipos_consulta ORDER BY id_tipo_consulta')->fetchAll());
}

// Valida los datos del formulario (HU 09).
// Devuelve un arreglo campo => mensaje de error (vacío si todo está bien).
function validarMensaje(array $datos, array $codigosTipo): array
{
    $errores = [];

    // Escenario 1: campos obligatorios
    if (mb_strlen($datos['nombre']) < 3) {
        $errores['nombre'] = t('error.nombre');
    }
    // Escenario 2: correo con formato válido
    if (!filter_var($datos['correo'], FILTER_VALIDATE_EMAIL)) {
        $errores['correo'] = t('error.correo');
    }
    // Escenario 3: teléfono opcional, solo números de 8 a 15 dígitos
    if ($datos['telefono'] !== '' && !preg_match('/^[0-9]{8,15}$/', $datos['telefono'])) {
        $errores['telefono'] = t('error.telefono');
    }
    if (!in_array($datos['tipoConsulta'], $codigosTipo, true)) {
        $errores['tipoConsulta'] = t('error.tipo');
    }
    if (mb_strlen($datos['mensaje']) < 10) {
        $errores['mensaje'] = t('error.mensaje');
    }
    // Escenario 4: aceptar el uso de datos
    if (!$datos['acepto']) {
        $errores['acepto'] = t('error.acepto');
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

// Bandeja de mensajes recibidos (panel del administrador)
function obtenerMensajes(): array
{
    return traducirFilas(obtenerConexion()
        ->query('SELECT * FROM vw_mensajes ORDER BY fecha_envio DESC, id_mensaje DESC')->fetchAll());
}

const ESTADOS_MENSAJE = ['nuevo', 'en_proceso', 'respondido'];

function cambiarEstadoMensaje(int $idMensaje, string $estado): bool
{
    if (!in_array($estado, ESTADOS_MENSAJE, true)) {
        return false;
    }
    $consulta = obtenerConexion()->prepare('UPDATE mensajes_contacto SET estado = ? WHERE id_mensaje = ?');
    $consulta->execute([$estado, $idMensaje]);
    return $consulta->rowCount() > 0;
}

// ---------------------------------------------------------
// Usuarios y roles (inicio de sesión)
// ---------------------------------------------------------

// Devuelve true si el correo y la contraseña son correctos
function iniciarSesion(string $correo, string $clave): bool
{
    $sql = 'SELECT u.id_usuario, u.nombre_completo, u.correo, u.contrasena_hash, u.idioma, r.codigo AS rol
            FROM usuarios u
            INNER JOIN roles r ON r.id_rol = u.id_rol
            WHERE u.correo = ? AND u.activo = 1';
    $consulta = obtenerConexion()->prepare($sql);
    $consulta->execute([$correo]);
    $usuario = $consulta->fetch();

    if (!$usuario || !password_verify($clave, $usuario['contrasena_hash'])) {
        return false;
    }

    // Si el algoritmo de PHP cambió, se actualiza el hash
    if (password_needs_rehash($usuario['contrasena_hash'], PASSWORD_DEFAULT)) {
        obtenerConexion()->prepare('UPDATE usuarios SET contrasena_hash = ? WHERE id_usuario = ?')
            ->execute([password_hash($clave, PASSWORD_DEFAULT), $usuario['id_usuario']]);
    }

    obtenerConexion()->prepare('UPDATE usuarios SET ultimo_acceso = NOW() WHERE id_usuario = ?')
        ->execute([$usuario['id_usuario']]);

    // Nuevo id de sesión para evitar la fijación de sesión
    session_regenerate_id(true);
    $_SESSION['usuario'] = [
        'id'     => (int) $usuario['id_usuario'],
        'nombre' => $usuario['nombre_completo'],
        'correo' => $usuario['correo'],
        'rol'    => $usuario['rol'],
    ];
    // Si no eligió idioma en esta visita, se usa el que tiene guardado
    if (!isset($_SESSION['idioma'])) {
        $_SESSION['idioma'] = $usuario['idioma'];
    }
    return true;
}

function cerrarSesion(): void
{
    $idioma = idioma();
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['idioma'] = $idioma; // el idioma se conserva
}

function validarRegistro(array $datos): array
{
    $errores = [];
    if (mb_strlen($datos['nombre']) < 3) {
        $errores['nombre'] = t('error.nombre');
    }
    if (!filter_var($datos['correo'], FILTER_VALIDATE_EMAIL)) {
        $errores['correo'] = t('error.correo');
    } else {
        $consulta = obtenerConexion()->prepare('SELECT 1 FROM usuarios WHERE correo = ?');
        $consulta->execute([$datos['correo']]);
        if ($consulta->fetch()) {
            $errores['correo'] = t('error.correo_usado');
        }
    }
    // El teléfono es obligatorio: se usa para coordinar las entregas
    if (!preg_match('/^[0-9]{8,15}$/', $datos['telefono'])) {
        $errores['telefono'] = t('error.telefono');
    }
    // Zona y dirección son opcionales al registrarse, pero si vienen deben ser válidas
    if ($datos['zona'] !== '' && !in_array($datos['zona'], ZONAS_ENTREGA, true)) {
        $errores['zona'] = t('error.zona');
    }
    if ($datos['direccion'] !== '' && mb_strlen($datos['direccion']) < 10) {
        $errores['direccion'] = t('error.direccion');
    }
    // Mínimo 8 caracteres, con al menos una letra y un número
    if (strlen($datos['clave']) < 8 || !preg_match('/[A-Za-z]/', $datos['clave']) || !preg_match('/[0-9]/', $datos['clave'])) {
        $errores['clave'] = t('error.clave');
    }
    if ($datos['clave'] !== $datos['clave2']) {
        $errores['clave2'] = t('error.clave2');
    }
    return $errores;
}

// Todo usuario que se registra desde el sitio es "cliente"
function registrarUsuario(array $datos): int
{
    $sql = 'INSERT INTO usuarios (id_rol, nombre_completo, correo, telefono, zona_entrega, direccion, contrasena_hash, idioma)
            VALUES ((SELECT id_rol FROM roles WHERE codigo = \'cliente\'), ?, ?, ?, ?, ?, ?, ?)';
    obtenerConexion()->prepare($sql)->execute([
        $datos['nombre'],
        $datos['correo'],
        $datos['telefono'],
        $datos['zona'] !== '' ? $datos['zona'] : null,
        $datos['direccion'] !== '' ? $datos['direccion'] : null,
        password_hash($datos['clave'], PASSWORD_DEFAULT),
        idioma(),
    ]);
    return (int) obtenerConexion()->lastInsertId();
}

// Datos de la cuenta que llenan el formulario de pedido
function obtenerPerfil(int $idUsuario): ?array
{
    $consulta = obtenerConexion()->prepare(
        'SELECT nombre_completo, correo, telefono, zona_entrega, direccion FROM usuarios WHERE id_usuario = ?'
    );
    $consulta->execute([$idUsuario]);
    return $consulta->fetch() ?: null;
}

// ---------------------------------------------------------
// Pedidos (transacciones)
// ---------------------------------------------------------
const ZONAS_ENTREGA  = ['central', 'norte', 'sur', 'otra'];
const ESTADOS_PEDIDO = ['pendiente', 'confirmado', 'en_ruta', 'entregado', 'cancelado'];
const CANTIDAD_MAXIMA = 500;

function validarPedido(array $datos, array $idsPermitidos): array
{
    $errores = [];
    $hayProductos = false;
    foreach ($datos['cantidades'] as $id => $cantidad) {
        if (!in_array($id, $idsPermitidos, true) || $cantidad < 0 || $cantidad > CANTIDAD_MAXIMA) {
            $errores['cantidades'] = t('error.cantidad', ['max' => CANTIDAD_MAXIMA]);
            break;
        }
        if ($cantidad > 0) {
            $hayProductos = true;
        }
    }
    if (!$hayProductos && !isset($errores['cantidades'])) {
        $errores['cantidades'] = t('error.sin_productos');
    }
    if (mb_strlen($datos['nombre']) < 3) {
        $errores['nombre'] = t('error.nombre');
    }
    if (!preg_match('/^[0-9]{8,15}$/', $datos['telefono'])) {
        $errores['telefono'] = t('error.telefono');
    }
    if (!in_array($datos['zona'], ZONAS_ENTREGA, true)) {
        $errores['zona'] = t('error.zona');
    }
    if (mb_strlen($datos['direccion']) < 10) {
        $errores['direccion'] = t('error.direccion');
    }
    if (mb_strlen($datos['notas']) > 500) {
        $errores['notas'] = t('error.notas');
    }
    return $errores;
}

// Guarda el pedido y sus líneas en UNA transacción.
// Si algo falla (un producto sin precio, un CHECK, la conexión),
// se hace rollBack y no queda ni el encabezado ni ninguna línea.
function guardarPedido(int $idUsuario, array $datos): int
{
    $bd = obtenerConexion();
    $bd->beginTransaction();

    try {
        $bd->prepare('INSERT INTO pedidos
                          (id_usuario, nombre_contacto, telefono_contacto, zona_entrega, direccion_entrega, notas)
                      VALUES (?, ?, ?, ?, ?, ?)')
           ->execute([
               $idUsuario,
               $datos['nombre'],
               $datos['telefono'],
               $datos['zona'],
               $datos['direccion'],
               $datos['notas'] !== '' ? $datos['notas'] : null,
           ]);
        $idPedido = (int) $bd->lastInsertId();

        // El precio se toma de la BD, nunca del navegador.
        // FOR UPDATE bloquea la fila hasta el commit.
        $precio = $bd->prepare('SELECT precio FROM productos
                                WHERE id_producto = ? AND activo = 1 AND precio IS NOT NULL
                                FOR UPDATE');
        $linea = $bd->prepare('INSERT INTO detalle_pedido
                                   (id_pedido, id_producto, cantidad, precio_unitario, subtotal)
                               VALUES (?, ?, ?, ?, ?)');

        $total = 0.0;
        foreach ($datos['cantidades'] as $idProducto => $cantidad) {
            if ($cantidad <= 0) {
                continue;
            }
            $precio->execute([$idProducto]);
            $precioUnitario = $precio->fetchColumn();
            if ($precioUnitario === false) {
                throw new RuntimeException('Producto no disponible: ' . $idProducto);
            }
            $subtotal = $cantidad * (float) $precioUnitario;
            $linea->execute([$idPedido, $idProducto, $cantidad, $precioUnitario, $subtotal]);
            $total += $subtotal;
        }

        $bd->prepare('UPDATE pedidos SET total = ? WHERE id_pedido = ?')->execute([$total, $idPedido]);

        // Si el cliente lo pidió, sus datos de entrega quedan en la cuenta
        // para llenar el próximo pedido (dentro de la misma transacción)
        if (!empty($datos['guardar'])) {
            $bd->prepare('UPDATE usuarios SET telefono = ?, zona_entrega = ?, direccion = ? WHERE id_usuario = ?')
               ->execute([$datos['telefono'], $datos['zona'], $datos['direccion'], $idUsuario]);
        }

        $bd->commit();
        return $idPedido;
    } catch (Throwable $ex) {
        if ($bd->inTransaction()) {
            $bd->rollBack();
        }
        throw $ex;
    }
}

// Pedidos de un cliente, o de todos si $idUsuario es null (administrador).
// $estado filtra por estado en el panel del administrador.
function obtenerPedidos(?int $idUsuario = null, ?string $estado = null): array
{
    $condiciones = [];
    $valores     = [];
    if ($idUsuario !== null) {
        $condiciones[] = 'id_usuario = ?';
        $valores[]     = $idUsuario;
    }
    if ($estado !== null && in_array($estado, ESTADOS_PEDIDO, true)) {
        $condiciones[] = 'estado = ?';
        $valores[]     = $estado;
    }
    $sql = 'SELECT * FROM vw_pedidos'
         . ($condiciones ? ' WHERE ' . implode(' AND ', $condiciones) : '')
         . ' ORDER BY fecha_pedido DESC, id_pedido DESC';
    $consulta = obtenerConexion()->prepare($sql);
    $consulta->execute($valores);
    return $consulta->fetchAll();
}

// Líneas de varios pedidos, agrupadas por id_pedido
function obtenerDetalles(array $idsPedido): array
{
    if (!$idsPedido) {
        return [];
    }
    $marcas = implode(',', array_fill(0, count($idsPedido), '?'));
    $consulta = obtenerConexion()->prepare("SELECT * FROM vw_detalle_pedido WHERE id_pedido IN ($marcas) ORDER BY id_detalle");
    $consulta->execute(array_values($idsPedido));
    $detalles = [];
    foreach (traducirFilas($consulta->fetchAll()) as $fila) {
        $detalles[$fila['id_pedido']][] = $fila;
    }
    return $detalles;
}

function cambiarEstadoPedido(int $idPedido, string $estado): bool
{
    if (!in_array($estado, ESTADOS_PEDIDO, true)) {
        return false;
    }
    $consulta = obtenerConexion()->prepare('UPDATE pedidos SET estado = ? WHERE id_pedido = ?');
    $consulta->execute([$estado, $idPedido]);
    return $consulta->rowCount() > 0;
}

// Cantidad de pedidos por estado (filtros del panel)
function contarPedidosPorEstado(): array
{
    $conteo = array_fill_keys(ESTADOS_PEDIDO, 0);
    foreach (obtenerConexion()->query('SELECT estado, COUNT(*) AS n FROM pedidos GROUP BY estado') as $fila) {
        $conteo[$fila['estado']] = (int) $fila['n'];
    }
    return $conteo;
}

// Cifras del panel del administrador
function obtenerResumen(): array
{
    $bd = obtenerConexion();
    return [
        'pendientes' => (int) $bd->query("SELECT COUNT(*) FROM pedidos WHERE estado = 'pendiente'")->fetchColumn(),
        'nuevos'     => (int) $bd->query("SELECT COUNT(*) FROM mensajes_contacto WHERE estado = 'nuevo'")->fetchColumn(),
        'ventas'     => (float) $bd->query("SELECT COALESCE(SUM(total), 0) FROM pedidos WHERE estado <> 'cancelado'")->fetchColumn(),
        'clientes'   => (int) $bd->query("SELECT COUNT(*) FROM usuarios u INNER JOIN roles r ON r.id_rol = u.id_rol WHERE r.codigo = 'cliente'")->fetchColumn(),
    ];
}
