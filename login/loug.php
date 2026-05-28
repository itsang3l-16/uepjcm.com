<?php
// Iniciar la sesión.
session_start();

// Destruir todas las variables de sesión.
$_SESSION = array();

// Si se usa `session_name()` y se quiere destruir la sesión por completo,
// es importante destruir la cookie de sesión.
// Nota: Esto destruirá la sesión, no solo los datos de sesión.
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Finalmente, destruir la sesión.
session_destroy();

// Redirigir al usuario a la página de inicio.
header("Location: index.php");
exit;
?>