<?php
session_start();
$_SESSION['test_variable'] = "¡LA SESIÓN ESTÁ VIVA, BRO!";
echo "<h1>Página 1: Sesión Iniciada</h1>";
echo "<a href='prueba2.php'>Ir a la Página 2</a>";
?>