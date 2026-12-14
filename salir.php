<?php
// =========================================================
// salir.php - Cerrar sesión (solo por POST con token CSRF)
// =========================================================
require_once __DIR__ . '/includes/funciones.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrfValido()) {
    cerrarSesion();
    avisar(t('login.salida'));
}

header('Location: index.php');
exit;
