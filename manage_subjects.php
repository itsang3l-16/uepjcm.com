<?php
header('Content-Type: application/json');
session_start();

// Seguridad básica: Solo administradores logueados
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['user_role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Acceso denegado. Permisos de administrador requeridos.']);
    exit;
}

$servername = "localhost";
$username = "root";
$password = "";
$database = "pediorico";

$enlace = mysqli_connect($servername, $username, $password, $database);
if (!$enlace) {
    echo json_encode(['success' => false, 'message' => 'Error de conexión a la BD.']);
    exit;
}

$action = isset($_GET['action']) ? $_GET['action'] : '';

// --- ACCIÓN 1: AGREGAR MATERIA ---
if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $section_id = preg_replace('/[^a-z0-9\-]/', '', strtolower(trim($_POST['section_id']))); // Sanitizar ID
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);

    if (empty($section_id) || empty($title)) {
        echo json_encode(['success' => false, 'message' => 'El ID y el Título son campos obligatorios.']);
        exit;
    }

    $sql = "INSERT INTO `sections` (`section_id`, `title`, `content`) VALUES (?, ?, ?)";
    $stmt = mysqli_prepare($enlace, $sql);
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "sss", $section_id, $title, $content);
        if (mysqli_stmt_execute($stmt)) {
            echo json_encode(['success' => true, 'message' => 'Materia agregada correctamente.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'El ID único ya existe en el sistema.']);
        }
        mysqli_stmt_close($stmt);
    }
}

// --- ACCIÓN 2: ELIMINAR MATERIA ---
if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $section_id = trim($_POST['section_id']);

    if (empty($section_id)) {
        echo json_encode(['success' => false, 'message' => 'ID de sección no especificado.']);
        exit;
    }

    // Nota: Como configuramos llaves foráneas con ON DELETE CASCADE, al borrar la materia se limpian sus notas automáticamente.
    $sql = "DELETE FROM `sections` WHERE `section_id` = ?";
    $stmt = mysqli_prepare($enlace, $sql);

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "s", $section_id);
        if (mysqli_stmt_execute($stmt)) {
            echo json_encode(['success' => true, 'message' => 'Materia eliminada con éxito.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'No se pudo eliminar la asignatura.']);
        }
        mysqli_stmt_close($stmt);
    }
}

mysqli_close($enlace);