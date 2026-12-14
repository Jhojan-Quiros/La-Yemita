<?php
// =========================================================
// sesion.php - Sesión, idioma, usuario actual y token CSRF
// Se incluye desde funciones.php, antes de cualquier salida.
// =========================================================

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,   // JavaScript no puede leer la cookie
        'samesite' => 'Lax',  // Ayuda contra CSRF
    ]);
    session_name('la_yemita');
    session_start();
}

// ---------------------------------------------------------
// Idioma (español / inglés)
// ---------------------------------------------------------
const IDIOMAS = ['es', 'en'];

// Cualquier página acepta ?lang=es o ?lang=en
if (isset($_GET['lang']) && in_array($_GET['lang'], IDIOMAS, true)) {
    $_SESSION['idioma'] = $_GET['lang'];
    $_SESSION['idioma_cambiado'] = true; // se guarda en la BD si hay sesión
}

function idioma(): string
{
    return $_SESSION['idioma'] ?? 'es';
}

// Devuelve el texto traducido de una clave.
// Los valores entre llaves se reemplazan: t('hola', ['nombre' => 'Ana'])
function t(string $clave, array $valores = []): string
{
    static $textos = [];
    $lang = idioma();
    if (!isset($textos[$lang])) {
        $textos[$lang] = require __DIR__ . '/../lang/' . $lang . '.php';
    }
    $texto = $textos[$lang][$clave] ?? $clave;
    foreach ($valores as $nombre => $valor) {
        $texto = str_replace('{' . $nombre . '}', (string) $valor, $texto);
    }
    return $texto;
}

// Enlace a la página actual en otro idioma, conservando los parámetros
function enlaceIdioma(string $lang): string
{
    $parametros = $_GET;
    $parametros['lang'] = $lang;
    return basename($_SERVER['SCRIPT_NAME']) . '?' . http_build_query($parametros);
}

// Cambia los campos de una fila por su versión *_en cuando el idioma es inglés
function traducirFila(array $fila): array
{
    if (idioma() !== 'en') {
        return $fila;
    }
    foreach ($fila as $campo => $valor) {
        if (str_ends_with($campo, '_en') && $valor !== null && $valor !== '') {
            $fila[substr($campo, 0, -3)] = $valor;
        }
    }
    return $fila;
}

function traducirFilas(array $filas): array
{
    return array_map('traducirFila', $filas);
}

// ---------------------------------------------------------
// Usuario con sesión iniciada
// ---------------------------------------------------------
function usuarioActual(): ?array
{
    return $_SESSION['usuario'] ?? null;
}

function esAdmin(): bool
{
    return (usuarioActual()['rol'] ?? '') === 'admin';
}

function esCliente(): bool
{
    return (usuarioActual()['rol'] ?? '') === 'cliente';
}

// Solo acepta direcciones internas del sitio (evita redirecciones abiertas)
function destinoSeguro(?string $url, string $porDefecto = 'index.php'): string
{
    if ($url !== null && preg_match('/^[a-z_]+\.php(\?[\w=&%.\-]*)?$/i', $url)) {
        return $url;
    }
    return $porDefecto;
}

// Detiene la página si no hay sesión o si el rol no corresponde
function requerirRol(string $rol): void
{
    $usuario = usuarioActual();
    if ($usuario === null) {
        $volver = basename($_SERVER['SCRIPT_NAME']);
        if (!empty($_SERVER['QUERY_STRING'])) {
            $volver .= '?' . $_SERVER['QUERY_STRING'];
        }
        header('Location: login.php?volver=' . urlencode($volver));
        exit;
    }
    if ($usuario['rol'] !== $rol) {
        http_response_code(403);
        $tituloPagina = t('acceso.titulo');
        $paginaActual = '';
        require __DIR__ . '/encabezado.php';
        echo '<section class="banner"><div class="contenedor"><h1>' . e(t('acceso.titulo')) . '</h1>'
           . '<p>' . e(t('acceso.texto')) . '</p>'
           . '<p><a class="btn btn-amarillo" href="index.php">' . e(t('acceso.volver')) . '</a></p></div></section>';
        require __DIR__ . '/pie.php';
        exit;
    }
}

// ---------------------------------------------------------
// Token CSRF para los formularios que cambian datos
// ---------------------------------------------------------
function tokenCsrf(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function campoCsrf(): string
{
    return '<input type="hidden" name="csrf" value="' . tokenCsrf() . '">';
}

function csrfValido(): bool
{
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string) $_POST['csrf']);
}

// Mensaje que se muestra una sola vez después de redirigir
function avisar(string $texto): void
{
    $_SESSION['aviso'] = $texto;
}

function tomarAviso(): ?string
{
    $texto = $_SESSION['aviso'] ?? null;
    unset($_SESSION['aviso']);
    return $texto;
}
