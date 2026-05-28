<?php
session_start();
echo "<h1>Página 2: Resultado</h1>";

if (isset($_SESSION['test_variable'])) {
    echo "<h2 style='color: green;'>" . $_SESSION['test_variable'] . "</h2>";
} else {
    echo "<h2 style='color: red;'>SESIÓN PERDIDA. El servidor la mató.</h2>";
}
echo "<br><a href='prueba1.php'>Volver a la Página 1</a>";
?>