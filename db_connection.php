<?php
// Configuración de la Base de Datos
$servername = "localhost";
$username = "root";
$password = "";
$database = "pediorico";

// Conexión
$enlace = mysqli_connect($servername, $username, $password, $database);

// Verificar conexión
if (!$enlace) {
    // En un entorno de producción, DEBERÍAS registrar este error en un log, no mostrarlo al usuario.
    http_response_code(500); // Internal Server Error
    die(json_encode(['success' => false, 'message' => "Error de conexión: " . mysqli_connect_error()]));
}

// Opcional: Establecer el juego de caracteres a utf8
mysqli_set_charset($enlace, "utf8");

?>