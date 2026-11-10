<?php
// =========================================================
// conexion.php - Conexión a MySQL con PDO
// Se usa una sola conexión por petición (patrón "static").
// =========================================================

require_once __DIR__ . '/config.php';

function obtenerConexion(): PDO
{
    static $conexion = null;

    if ($conexion === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PUERTO .
               ';dbname=' . DB_NOMBRE . ';charset=utf8mb4';

        $conexion = new PDO($dsn, DB_USUARIO, DB_CLAVE, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Errores como excepciones
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Filas como arreglos asociativos
            PDO::ATTR_EMULATE_PREPARES   => false,                  // Consultas preparadas reales
        ]);
    }

    return $conexion;
}
