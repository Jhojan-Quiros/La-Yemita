<?php
// =========================================================
// config.php - Configuración general del sitio
// Distribuidora La Yemita - Ambiente Web Cliente/Servidor
// =========================================================

// ---- Conexión a la base de datos (XAMPP por defecto) ----
define('DB_HOST', '127.0.0.1');
define('DB_PUERTO', '3306');
define('DB_NOMBRE', 'la_yemita');
define('DB_USUARIO', 'root');
define('DB_CLAVE', '');

// ---- Datos de contacto (HU 10 y HU 11) ----
// Datos de ejemplo: deben sustituirse por los reales de la empresa.
define('EMPRESA_NOMBRE', 'Distribuidora La Yemita');
define('EMPRESA_TELEFONO', '2222-3333');
define('EMPRESA_TELEFONO_LINK', '+50622223333');
define('EMPRESA_WHATSAPP', '50688889999');           // Código de país + número, sin espacios
define('EMPRESA_WHATSAPP_VISIBLE', '8888-9999');
define('EMPRESA_CORREO', 'ventas@layemita.cr');
define('EMPRESA_DIRECCION', 'Bodega central, 200 m norte del parque, San José, Costa Rica');
define('EMPRESA_HORARIO', 'Lunes a sábado, de 6:00 a. m. a 5:00 p. m.');

// HU 11 / Escenario 2: mensaje inicial del chat de WhatsApp
define('WHATSAPP_MENSAJE', 'Hola, quiero información sobre sus huevos');

// Zona horaria de Costa Rica
date_default_timezone_set('America/Costa_Rica');
