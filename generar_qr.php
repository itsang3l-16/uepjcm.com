<?php
// Desactivar errores para no corromper la imagen
error_reporting(0);
ini_set('display_errors', 0);

// Ruta a la librería local
$ruta_lib = 'phpqrcode/qrlib.php';

if (file_exists($ruta_lib)) {
    require_once($ruta_lib);
} else {
    exit; // Si no hay librería, no hace nada
}

// Limpiar cualquier salida previa
if (ob_get_level()) ob_end_clean();

$email = isset($_GET['email']) ? $_GET['email'] : 'error';

// FORZAMOS LA IP LOCAL FIJA EN EL CONTENIDO DEL QR
$url_fija = "http://192.168.10.5/boletin.php?email=" . urlencode($email);

// Generar el encabezado de imagen
header('Content-Type: image/png');

// Crear el QR con la URL de la IP fija
QRcode::png($url_fija, null, QR_ECLEVEL_L, 5, 2);
exit();