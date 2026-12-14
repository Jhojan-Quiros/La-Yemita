# Sitio web Distribuidora La Yemita

Proyecto de Ambiente Web Cliente/Servidor, hecho con PHP 8, MySQL/MariaDB, jQuery, HTML y CSS.

## Instalación en XAMPP

1. Copie la carpeta `la_yemita` dentro de `C:\xampp\htdocs\`.
2. En el XAMPP Control Panel, encienda **Apache** y **MySQL**.
3. Entre a <http://localhost/phpmyadmin>, abra **Importar** y elija `database/la_yemita.sql`.
   El script crea la base de datos `la_yemita` con 12 tablas, 4 vistas y datos de ejemplo.
   Se puede volver a importar las veces que haga falta, porque primero borra la base anterior.
4. Abra <http://localhost/la_yemita/>.

Si MySQL usa otro usuario o contraseña, cámbielos en `includes/config.php`.

## Cuentas de prueba

| Rol | Correo | Contraseña |
|-----|--------|------------|
| Administrador | admin@layemita.cr | Admin123! |
| Cliente | cliente@correo.com | Cliente123! |

Cualquier persona puede crear una cuenta de cliente en `registro.php`. Las cuentas de administrador se crean desde la base de datos.

## Usuarios, roles, pedidos e idiomas

- **Inicio de sesión**: `login.php` revisa la contraseña con `password_verify()`; en la base de datos solo se guarda el hash de `password_hash()`. Al ingresar se cambia el id de sesión (`session_regenerate_id`). `salir.php` cierra la sesión por POST.
- **Roles**: tabla `roles` (`admin` y `cliente`). `requerirRol()` en `includes/sesion.php` manda al login a quien no tiene sesión y responde 403 si el rol no corresponde. El menú cambia según el rol.
- **Pedir requiere cuenta**: el botón «Pedir este producto» del catálogo lleva a `pedido.php`; sin sesión, el sitio pide iniciar sesión o registrarse y luego vuelve al pedido.
- **Datos del cliente**: al registrarse se piden teléfono y, de forma opcional, zona y dirección. El formulario de pedido se llena con esos datos; el cliente puede cambiarlos para un pedido y guardarlos en su cuenta. Cada pedido guarda una copia del nombre, teléfono y dirección de entrega.
- **Pedidos (transacciones)**: tablas `pedidos` y `detalle_pedido`. `guardarPedido()` usa `beginTransaction()`, `commit()` y `rollBack()`: el encabezado y todas las líneas se guardan juntos o no se guarda nada. Los precios se leen de la base de datos con `SELECT ... FOR UPDATE`, nunca del navegador.
- **Panel del administrador**: `admin.php`, solo para el rol administrador, muestra cifras, pedidos (con filtro por estado y datos de quien recibe) y mensajes, y permite cambiar su estado.
- **Idiomas**: selector ES | EN en el menú. Los textos fijos están en `lang/es.php` y `lang/en.php`, y el contenido de la base de datos en las columnas `*_en`. El idioma se guarda en la sesión y en la cuenta del usuario.
- **Seguridad**: token CSRF en los formularios que cambian datos, consultas preparadas, salida escapada con `htmlspecialchars` y redirecciones solo a páginas internas.

## Estructura

```
la_yemita/
├── index.php          Inicio (HU 01)
├── acerca.php         Acerca de (HU 03, HU 13)
├── productos.php      Catálogo, servicios y zonas (HU 04, 05, 06, 07, 08, 12)
├── contacto.php       Formulario, datos y preguntas frecuentes (HU 06, 08, 09, 10, 14)
├── login.php          Iniciar sesión
├── registro.php       Crear cuenta de cliente
├── salir.php          Cerrar sesión
├── pedido.php         Pedido en línea e historial (solo clientes)
├── admin.php          Panel: pedidos y mensajes (solo administrador)
├── mensajes.php       Redirige a admin.php?seccion=mensajes
├── lang/es.php, en.php      Textos del sitio en español e inglés
├── includes/
│   ├── config.php     Conexión y datos de contacto de la empresa
│   ├── conexion.php   Conexión PDO
│   ├── sesion.php     Sesión, idioma, roles y token CSRF
│   ├── funciones.php  Consultas, validaciones, usuarios y pedidos
│   ├── encabezado.php Menú común (HU 02), cambia según rol e idioma
│   └── pie.php        Pie de página (HU 10) y botón de WhatsApp (HU 11)
├── assets/css/estilos.css   Estilos y diseño adaptable (HU 15)
├── assets/js/               general.js, productos.js, contacto.js, pedido.js (jQuery)
├── database/la_yemita.sql   Script de la base de datos
└── prototipo_html/          Versión estática anterior, solo como respaldo
```

## Historias de usuario cubiertas

| HU | Dónde se cumple |
|----|-----------------|
| 01 | `index.php`: título, descripción, botones y beneficios en «¿Por qué La Yemita?» |
| 02 | `includes/encabezado.php`: el menú marca la página actual, el logo lleva al inicio y aparece el botón «☰ Menú» en pantallas de 980 px o menos |
| 03 | `acerca.php`: historia, misión, visión, valores e hitos que se leen de las tablas `empresa`, `valores` e `hitos` |
| 04 | `productos.php`: seis tarjetas que salen de `vw_catalogo`, con especificaciones, precio y la nota de precios de ejemplo |
| 05 | Filtros con jQuery y contador. También funcionan sin JavaScript con `?categoria=` |
| 06 | «Pedir este producto» abre `contacto.php?tipo=pedido&producto=ID` con el mensaje ya escrito, que el cliente puede editar |
| 07 | Servicios de la tabla `servicios`. «Solicitar cotización» abre el formulario con «Cotización al por mayor» |
| 08 | Tipos de consulta de la tabla `tipos_consulta`. El envío por AJAX guarda el mensaje en `mensajes_contacto` y limpia el formulario |
| 09 | Validación en jQuery y otra vez en PHP, con el mensaje de error junto a cada campo |
| 10 | Panel «Datos de contacto», espacio para el mapa, y teléfono, correo y horario en el pie |
| 11 | Botón flotante de WhatsApp con mensaje inicial. En pantallas de 560 px o menos solo se ve el ícono |
| 12 | Tabla «Zonas de entrega» (`#zonas`), enlazada desde las preguntas frecuentes |
| 13 | Sección «Cómo cuidamos tu producto» en `acerca.php` |
| 14 | Cinco preguntas frecuentes que se abren y cierran, con enlaces al formulario y a WhatsApp |
| 15 | Sin desplazamiento horizontal a 360 px, tarjetas en una columna a 560 px o menos, texto de 16 px y foco en verde |

> El número de WhatsApp, el teléfono, el correo y la dirección de `includes/config.php` son de ejemplo. Cámbielos por los reales de la empresa.
