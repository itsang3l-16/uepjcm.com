<?php
session_start();

// Validación de Seguridad Estricta: Solo admins entran aquí
if (!isset($_SESSION['loggedin']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

// Configuración de la Base de Datos
$servername = "localhost";
$username = "root";
$password = "";
$database = "pediorico";

$enlace = mysqli_connect($servername, $username, $password, $database);
$mensaje_notas = "";
$mensaje_novedades = "";
$mensaje_pdf = "";
$mensaje_materia = "";

// Obtener ID del admin actual
$admin_id = $_SESSION['ID_admin'] ?? 0;

// Crear carpeta uploads si no existe
if (!file_exists('uploads')) {
    mkdir('uploads', 0777, true);
}

// Array para materias (se llenará desde BD)
$materias_lista = [];

if ($enlace) {
    // --- LÓGICA PARA GUARDAR/ACTUALIZAR NOTAS ---
    if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['guardar_nota'])) {
        $email_est = trim($_POST['email_estudiante']);
        $materia = $_POST['materia'];
        $l1 = $_POST['lapso_1'];
        $l2 = $_POST['lapso_2'];
        $l3 = $_POST['lapso_3'];

        $check_sql = "SELECT materia_nombre FROM notas WHERE estudiante_email = ? AND materia_nombre = ?";
        $stmt_check = mysqli_prepare($enlace, $check_sql);
        mysqli_stmt_bind_param($stmt_check, "ss", $email_est, $materia);
        mysqli_stmt_execute($stmt_check);
        mysqli_stmt_store_result($stmt_check);

        if (mysqli_stmt_num_rows($stmt_check) > 0) {
            $update_sql = "UPDATE notas SET lapso_1=?, lapso_2=?, lapso_3=? WHERE estudiante_email=? AND materia_nombre=?";
            $stmt_upd = mysqli_prepare($enlace, $update_sql);
            mysqli_stmt_bind_param($stmt_upd, "dddss", $l1, $l2, $l3, $email_est, $materia);
            mysqli_stmt_execute($stmt_upd);
            $mensaje_notas = "<div class='alert alert-success rounded-pill'>Notas actualizadas correctamente para $email_est en $materia.</div>";
        } else {
            $insert_sql = "INSERT INTO notas (estudiante_email, materia_nombre, lapso_1, lapso_2, lapso_3) VALUES (?, ?, ?, ?, ?)";
            $stmt_ins = mysqli_prepare($enlace, $insert_sql);
            mysqli_stmt_bind_param($stmt_ins, "ssddd", $email_est, $materia, $l1, $l2, $l3);
            if (mysqli_stmt_execute($stmt_ins)) {
                $mensaje_notas = "<div class='alert alert-success rounded-pill'>Notas registradas correctamente para $email_est en $materia.</div>";
            } else {
                $mensaje_notas = "<div class='alert alert-danger rounded-pill'>Error al registrar las notas.</div>";
            }
        }
    }

    // --- LÓGICA PARA PUBLICAR NOVEDADES ---
    if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['guardar_novedad'])) {
        $tipo = $_POST['tipo_novedad'];
        $titulo = trim($_POST['titulo_novedad']);
        $desc = trim($_POST['desc_novedad']);

        $sql_nov = "INSERT INTO novedades (tipo, titulo, descripcion) VALUES (?, ?, ?)";
        $stmt_nov = mysqli_prepare($enlace, $sql_nov);
        mysqli_stmt_bind_param($stmt_nov, "sss", $tipo, $titulo, $desc);
        
        if (mysqli_stmt_execute($stmt_nov)) {
            $mensaje_novedades = "<div class='alert alert-success rounded-pill'>Novedad publicada exitosamente.</div>";
        } else {
            $mensaje_novedades = "<div class='alert alert-danger rounded-pill'>Error al publicar la novedad.</div>";
        }
    }

    // --- LÓGICA PARA SUBIR PDF ---
    if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['subir_pdf'])) {
        $materia_id = $_POST['materia_pdf'];
        $archivo = $_FILES['pdf_file'];
        
        if ($archivo['type'] !== 'application/pdf') {
            $mensaje_pdf = "<div class='alert alert-danger rounded-pill'>Solo se permiten archivos PDF</div>";
        } elseif ($archivo['error'] !== UPLOAD_ERR_OK) {
            $mensaje_pdf = "<div class='alert alert-danger rounded-pill'>Error al subir el archivo</div>";
        } else {
            $extension = pathinfo($archivo['name'], PATHINFO_EXTENSION);
            $server_name = uniqid() . '_' . time() . '.' . $extension;
            $ruta_destino = 'uploads/' . $server_name;
            
            if (move_uploaded_file($archivo['tmp_name'], $ruta_destino)) {
                $sql = "INSERT INTO materia (id_admin, id_materia, nombre, archivo) VALUES (?, ?, ?, ?)";
                $stmt = mysqli_prepare($enlace, $sql);
                mysqli_stmt_bind_param($stmt, "isss", $admin_id, $materia_id, $archivo['name'], $server_name);
                
                if (mysqli_stmt_execute($stmt)) {
                    $mensaje_pdf = "<div class='alert alert-success rounded-pill'>PDF subido correctamente a la materia</div>";
                } else {
                    $mensaje_pdf = "<div class='alert alert-danger rounded-pill'>Error al guardar en base de datos</div>";
                    unlink($ruta_destino);
                }
            } else {
                $mensaje_pdf = "<div class='alert alert-danger rounded-pill'>Error al mover el archivo</div>";
            }
        }
    }

    // --- LÓGICA PARA ELIMINAR PDF ---
    if (isset($_GET['delete_pdf'])) {
        $id = intval($_GET['delete_pdf']);
        
        $sql = "SELECT archivo FROM materia WHERE id = ?";
        $stmt = mysqli_prepare($enlace, $sql);
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $file = mysqli_fetch_assoc($result);
        
        if ($file) {
            $ruta = 'uploads/' . $file['archivo'];
            if (file_exists($ruta)) {
                unlink($ruta);
            }
            
            $sql_delete = "DELETE FROM materia WHERE id = ?";
            $stmt_delete = mysqli_prepare($enlace, $sql_delete);
            mysqli_stmt_bind_param($stmt_delete, "i", $id);
            mysqli_stmt_execute($stmt_delete);
            
            $mensaje_pdf = "<div class='alert alert-success rounded-pill'>PDF eliminado correctamente</div>";
        }
    }
    
    // --- GESTIÓN DE MATERIAS (usando tabla sections) ---
    
    // Agregar materia
    if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['agregar_materia'])) {
        $section_id = trim(preg_replace('/[^a-z0-9-]/', '', strtolower($_POST['section_id'])));
        $title = trim($_POST['title']);
        $content = trim($_POST['content']);
        $activo = isset($_POST['activo']) ? 1 : 0;
        
        if (empty($section_id) || empty($title)) {
            $mensaje_materia = "<div class='alert alert-danger rounded-pill'>ID y título son requeridos</div>";
        } else {
            $sql = "INSERT INTO sections (section_id, title, content, activo) VALUES (?, ?, ?, ?)";
            $stmt = mysqli_prepare($enlace, $sql);
            mysqli_stmt_bind_param($stmt, "sssi", $section_id, $title, $content, $activo);
            
            if (mysqli_stmt_execute($stmt)) {
                $mensaje_materia = "<div class='alert alert-success rounded-pill'>Materia '$title' agregada correctamente</div>";
            } else {
                $mensaje_materia = "<div class='alert alert-danger rounded-pill'>Error: ID ya existe</div>";
            }
        }
    }

    // Editar materia
    if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['editar_materia'])) {
        $section_id_old = $_POST['section_id_old'];
        $section_id = trim(preg_replace('/[^a-z0-9-]/', '', strtolower($_POST['section_id'])));
        $title = trim($_POST['title']);
        $content = trim($_POST['content']);
        $activo = isset($_POST['activo']) ? 1 : 0;
        
        $sql = "UPDATE sections SET section_id = ?, title = ?, content = ?, activo = ? WHERE section_id = ?";
        $stmt = mysqli_prepare($enlace, $sql);
        mysqli_stmt_bind_param($stmt, "sssis", $section_id, $title, $content, $activo, $section_id_old);
        
        if (mysqli_stmt_execute($stmt)) {
            $sql_update = "UPDATE materia SET id_materia = ? WHERE id_materia = ?";
            $stmt_update = mysqli_prepare($enlace, $sql_update);
            mysqli_stmt_bind_param($stmt_update, "ss", $section_id, $section_id_old);
            mysqli_stmt_execute($stmt_update);
            
            $mensaje_materia = "<div class='alert alert-success rounded-pill'>Materia actualizada correctamente</div>";
        } else {
            $mensaje_materia = "<div class='alert alert-danger rounded-pill'>Error al actualizar</div>";
        }
    }

    // Eliminar materia
    if (isset($_GET['eliminar_materia'])) {
        $section_id = $_GET['eliminar_materia'];
        
        $sql_check = "SELECT COUNT(*) as total FROM materia WHERE id_materia = ?";
        $stmt_check = mysqli_prepare($enlace, $sql_check);
        mysqli_stmt_bind_param($stmt_check, "s", $section_id);
        mysqli_stmt_execute($stmt_check);
        $result_check = mysqli_stmt_get_result($stmt_check);
        $count = mysqli_fetch_assoc($result_check)['total'];
        
        if ($count > 0) {
            $mensaje_materia = "<div class='alert alert-danger rounded-pill'>No se puede eliminar: tiene $count archivos asociados</div>";
        } else {
            $sql = "DELETE FROM sections WHERE section_id = ?";
            $stmt = mysqli_prepare($enlace, $sql);
            mysqli_stmt_bind_param($stmt, "s", $section_id);
            
            if (mysqli_stmt_execute($stmt)) {
                $mensaje_materia = "<div class='alert alert-success rounded-pill'>Materia eliminada correctamente</div>";
            } else {
                $mensaje_materia = "<div class='alert alert-danger rounded-pill'>Error al eliminar</div>";
            }
        }
    }

    // Obtener materias desde sections (para mostrar en el panel)
    $sql_materias = "SELECT * FROM sections ORDER BY title";
    $res_materias = mysqli_query($enlace, $sql_materias);
    if ($res_materias && mysqli_num_rows($res_materias) > 0) {
        while ($row = mysqli_fetch_assoc($res_materias)) {
            $materias_lista[] = $row;
        }
    }
    
    // Cerrar conexión
    mysqli_close($enlace);
}

// Array de materias por defecto (si no hay datos en BD, mostrar algunas por defecto)
if (empty($materias_lista)) {
    $materias_lista = [
        ['section_id' => 'matematicas', 'title' => 'Matemáticas', 'content' => 'Álgebra, geometría, cálculo', 'activo' => 1],
        ['section_id' => 'biologia', 'title' => 'Biología', 'content' => 'Estudio de los seres vivos', 'activo' => 1],
        ['section_id' => 'quimica', 'title' => 'Química', 'content' => 'Composición de la materia', 'activo' => 1],
        ['section_id' => 'ingles', 'title' => 'Inglés', 'content' => 'Lengua extranjera', 'activo' => 1],
        ['section_id' => 'geografia-historia', 'title' => 'Geografía e Historia', 'content' => 'Estudio del espacio y tiempo', 'activo' => 1],
        ['section_id' => 'educacion-ambiental', 'title' => 'Educación Ambiental', 'content' => 'Cuidado del ambiente', 'activo' => 1],
        ['section_id' => 'educacion-fisica', 'title' => 'Educación Física', 'content' => 'Desarrollo físico', 'activo' => 1],
        ['section_id' => 'grupo-estable', 'title' => 'Grupo Estable', 'content' => 'Actividades especiales', 'activo' => 1],
        ['section_id' => 'editorial', 'title' => 'Editorial', 'content' => 'Publicaciones', 'activo' => 1]
    ];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración | UEPJCM</title>
    <link rel="stylesheet" href="estilos/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <style>
        body { 
            background-color: #F4F5F7;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            color: #1E3F66;
            min-height: 100vh;
            position: relative;
            z-index: 0;
            overflow-x: hidden;
        }

        body::before {
            content: ''; position: fixed; top: -10%; left: -10%; width: 50vw; height: 50vw;
            background: radial-gradient(circle, rgba(255,195,0,0.15) 0%, rgba(255,255,255,0) 70%);
            z-index: -1;
        }
        body::after {
            content: ''; position: fixed; bottom: -10%; right: -10%; width: 60vw; height: 60vw;
            background: radial-gradient(circle, rgba(30,63,102,0.1) 0%, rgba(255,255,255,0) 70%);
            z-index: -1;
        }

        .glass-panel {
            background: rgba(255, 255, 255, 0.65);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.8);
            box-shadow: 0 10px 30px rgba(30, 63, 102, 0.08);
            border-radius: 24px;
        }

        .glass-navbar {
            background: rgba(30, 63, 102, 0.85) !important;
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        }

        .form-control, .form-select {
            background: rgba(255, 255, 255, 0.5);
            border: 1px solid rgba(30, 63, 102, 0.2);
            border-radius: 12px;
            padding: 10px 15px;
            color: #1E3F66;
        }
        .form-control:focus, .form-select:focus {
            background: #fff;
            border-color: #1E3F66;
            box-shadow: 0 0 0 0.25rem rgba(30, 63, 102, 0.25);
        }

        .btn-primary-ios {
            background-color: #1E3F66;
            color: #fff;
            border-radius: 20px;
            font-weight: 600;
            padding: 10px 24px;
            border: none;
            box-shadow: 0 4px 15px rgba(30, 63, 102, 0.2);
        }
        .btn-primary-ios:hover { background-color: #142a45; color: #fff; transform: translateY(-2px); }
        
        .btn-danger-ios {
            background-color: #dc3545;
            color: #fff;
            border-radius: 20px;
            font-weight: 600;
            padding: 5px 15px;
            border: none;
            font-size: 0.85rem;
        }
        .btn-danger-ios:hover { background-color: #bb2d3b; transform: translateY(-1px); }
        
        .file-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 15px;
            background: rgba(255,255,255,0.5);
            border-radius: 12px;
            margin-bottom: 8px;
        }
        
        .accordion-button:not(.collapsed) {
            background-color: rgba(30, 63, 102, 0.05);
            color: #1E3F66;
        }
        
        .accordion-button:focus {
            box-shadow: none;
            border-color: rgba(30, 63, 102, 0.1);
        }
        
        .materia-card {
            transition: transform 0.2s ease;
        }
        .materia-card:hover {
            transform: translateY(-3px);
        }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg glass-navbar sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold text-white" href="index.php">
                <i class="bi bi-shield-lock me-2"></i>Panel de Administración UEPJCM
            </a>
            <div class="d-flex">
                <a class="btn btn-outline-light rounded-pill px-4" href="index.php">Volver al Portal</a>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <?php echo $mensaje_notas . $mensaje_novedades . $mensaje_pdf . $mensaje_materia; ?>
        
        <div class="row g-4">
            <!-- Columna 1: Calificaciones -->
            <div class="col-lg-6">
                <div class="glass-panel p-4 h-100">
                    <h3 class="fw-bold mb-4" style="color: #1E3F66;">
                        <i class="bi bi-journal-check text-warning me-2"></i>Cargar Calificaciones
                    </h3>

                    <form method="POST" action="admin_panel.php">
                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted">Correo del Estudiante</label>
                            <input type="email" name="email_estudiante" class="form-control" placeholder="ejemplo@correo.com" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted">Asignatura</label>
                            <select name="materia" class="form-select" required>
                                <option value="" disabled selected>Seleccione una materia...</option>
                                <?php foreach ($materias_lista as $materia): ?>
                                    <option value="<?php echo htmlspecialchars($materia['title']); ?>"><?php echo htmlspecialchars($materia['title']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="row mb-4">
                            <div class="col-4">
                                <label class="form-label fw-bold text-muted">1er Lapso</label>
                                <input type="number" step="0.1" min="0" max="20" name="lapso_1" class="form-control" required>
                            </div>
                            <div class="col-4">
                                <label class="form-label fw-bold text-muted">2do Lapso</label>
                                <input type="number" step="0.1" min="0" max="20" name="lapso_2" class="form-control" required>
                            </div>
                            <div class="col-4">
                                <label class="form-label fw-bold text-muted">3er Lapso</label>
                                <input type="number" step="0.1" min="0" max="20" name="lapso_3" class="form-control" required>
                            </div>
                        </div>

                        <button type="submit" name="guardar_nota" class="btn btn-primary-ios w-100">Registrar Calificaciones</button>
                    </form>
                </div>
            </div>

            <!-- Columna 2: Novedades -->
            <div class="col-lg-6">
                <div class="glass-panel p-4 h-100">
                    <h3 class="fw-bold mb-4" style="color: #1E3F66;">
                        <i class="bi bi-megaphone text-warning me-2"></i>Publicar Novedad
                    </h3>

                    <form method="POST" action="admin_panel.php">
                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted">Etiqueta de Importancia</label>
                            <select name="tipo_novedad" class="form-select" required>
                                <option value="Informativo">Informativo (Azul)</option>
                                <option value="Importante">Importante (Rojo)</option>
                                <option value="Evento">Evento (Amarillo)</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted">Título de la Noticia</label>
                            <input type="text" name="titulo_novedad" class="form-control" placeholder="Ej: Inscripciones Abiertas" required>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold text-muted">Descripción</label>
                            <textarea name="desc_novedad" class="form-control" rows="4" placeholder="Detalles de la novedad..." required></textarea>
                        </div>

                        <button type="submit" name="guardar_novedad" class="btn btn-primary-ios w-100">Publicar en el Portal</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- GESTIÓN DE MATERIAS -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="glass-panel p-4">
                    <h3 class="fw-bold mb-4" style="color: #1E3F66;">
                        <i class="bi bi-grid-3x3-gap-fill text-success me-2"></i>Gestión de Materias
                    </h3>
                    
                    <div class="text-end mb-3">
                        <button type="button" class="btn btn-success rounded-pill" data-bs-toggle="modal" data-bs-target="#agregarMateriaModal">
                            <i class="bi bi-plus-circle me-2"></i>Agregar Nueva Materia
                        </button>
                    </div>
                    
                    <div class="row">
                        <?php foreach ($materias_lista as $materia): ?>
                        <div class="col-md-4 mb-3">
                            <div class="materia-card glass-panel p-3 h-100" style="background: rgba(255,255,255,0.5); border-radius: 16px;">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <h5 class="fw-bold text-primary mb-0"><?php echo htmlspecialchars($materia['title']); ?></h5>
                                    <span class="badge <?php echo (isset($materia['activo']) && $materia['activo']) ? 'bg-success' : 'bg-danger'; ?> rounded-pill">
                                        <?php echo (isset($materia['activo']) && $materia['activo']) ? 'Activo' : 'Inactivo'; ?>
                                    </span>
                                </div>
                                <small class="text-muted d-block mb-2">
                                    <i class="bi bi-tag me-1"></i>ID: <?php echo htmlspecialchars($materia['section_id']); ?>
                                </small>
                                <p class="text-muted small mb-3"><?php echo htmlspecialchars(substr($materia['content'], 0, 80)) . '...'; ?></p>
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-outline-primary btn-sm rounded-pill" 
                                            data-bs-toggle="modal" data-bs-target="#editarMateriaModal"
                                            data-section-id="<?php echo htmlspecialchars($materia['section_id']); ?>"
                                            data-title="<?php echo htmlspecialchars($materia['title']); ?>"
                                            data-content="<?php echo htmlspecialchars($materia['content']); ?>"
                                            data-activo="<?php echo isset($materia['activo']) ? $materia['activo'] : 1; ?>">
                                        <i class="bi bi-pencil me-1"></i>Editar
                                    </button>
                                    <a href="admin_panel.php?eliminar_materia=<?php echo urlencode($materia['section_id']); ?>" 
                                       class="btn btn-outline-danger btn-sm rounded-pill"
                                       onclick="return confirm('¿Eliminar esta materia?')">
                                        <i class="bi bi-trash3 me-1"></i>Eliminar
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gestión de PDFs -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="glass-panel p-4">
                    <h3 class="fw-bold mb-4" style="color: #1E3F66;">
                        <i class="bi bi-file-earmark-pdf-fill text-danger me-2"></i>Subir PDF a Materia
                    </h3>
                    <div class="row">
                        <div class="col-md-8 mx-auto">
                            <form method="POST" action="admin_panel.php" enctype="multipart/form-data">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <select name="materia_pdf" class="form-select" required>
                                            <option value="" disabled selected>Seleccionar materia...</option>
                                            <?php foreach ($materias_lista as $materia): ?>
                                                <?php if ($materia['activo'] == 1): ?>
                                                    <option value="<?php echo htmlspecialchars($materia['section_id']); ?>"><?php echo htmlspecialchars($materia['title']); ?></option>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <input type="file" name="pdf_file" class="form-control" accept=".pdf" required>
                                    </div>
                                    <div class="col-md-2">
                                        <button type="submit" name="subir_pdf" class="btn btn-primary-ios w-100">
                                            <i class="bi bi-upload me-2"></i>Subir
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Listado de PDFs por materia -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="glass-panel p-4">
                    <h3 class="fw-bold mb-4" style="color: #1E3F66;">
                        <i class="bi bi-files me-2"></i>Archivos PDF por Materia
                    </h3>
                    <div class="accordion" id="accordionPDFs">
                        <?php 
                        $primero = true;
                        // Necesitamos una conexión nueva para las consultas de PDFs
                        $enlace_pdf = mysqli_connect($servername, $username, $password, $database);
                        foreach ($materias_lista as $materia):
                            $sql_files = "SELECT * FROM materia WHERE id_materia = '{$materia['section_id']}' ORDER BY fecha_subida DESC";
                            $result_files = mysqli_query($enlace_pdf, $sql_files);
                            $tiene_archivos = mysqli_num_rows($result_files) > 0;
                        ?>
                        <div class="accordion-item" style="background: transparent; border: 1px solid rgba(30,63,102,0.1); margin-bottom: 10px; border-radius: 12px; overflow: hidden;">
                            <h2 class="accordion-header">
                                <button class="accordion-button <?php echo $primero ? '' : 'collapsed'; ?>" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?php echo preg_replace('/[^a-zA-Z0-9]/', '_', $materia['section_id']); ?>" style="background: rgba(30,63,102,0.03); color: #1E3F66; font-weight: 600;">
                                    <i class="bi bi-folder2 me-2"></i>
                                    <?php echo htmlspecialchars($materia['title']); ?>
                                    <span class="badge bg-primary rounded-pill ms-2"><?php echo mysqli_num_rows($result_files); ?></span>
                                </button>
                            </h2>
                            <div id="collapse<?php echo preg_replace('/[^a-zA-Z0-9]/', '_', $materia['section_id']); ?>" class="accordion-collapse collapse <?php echo $primero ? 'show' : ''; ?>" data-bs-parent="#accordionPDFs">
                                <div class="accordion-body" style="background: rgba(255,255,255,0.3);">
                                    <?php if ($tiene_archivos): ?>
                                        <?php while($file = mysqli_fetch_assoc($result_files)): ?>
                                            <div class="file-item">
                                                <div>
                                                    <i class="bi bi-file-earmark-pdf-fill text-danger me-2"></i>
                                                    <strong><?php echo htmlspecialchars($file['nombre']); ?></strong>
                                                    <small class="text-muted ms-2">(<?php echo date('d/m/Y H:i', strtotime($file['fecha_subida'])); ?>)</small>
                                                </div>
                                                <a href="admin_panel.php?delete_pdf=<?php echo $file['id']; ?>" 
                                                   class="btn btn-danger-ios" 
                                                   onclick="return confirm('¿Eliminar este archivo permanentemente?')">
                                                    <i class="bi bi-trash3 me-1"></i> Eliminar
                                                </a>
                                            </div>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <div class="text-center text-muted py-3">
                                            <i class="bi bi-inbox display-6 d-block mb-2"></i>
                                            No hay archivos PDF en esta materia
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php 
                        $primero = false;
                        endforeach; 
                        mysqli_close($enlace_pdf);
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL AGREGAR MATERIA -->
    <div class="modal fade" id="agregarMateriaModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="background: rgba(255,255,255,0.95); backdrop-filter: blur(10px); border-radius: 24px;">
                <div class="modal-header" style="border-bottom: 2px solid #1E3F66;">
                    <h5 class="modal-title fw-bold text-primary"><i class="bi bi-plus-circle me-2"></i>Agregar Nueva Materia</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="admin_panel.php">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted">ID (minúsculas, sin espacios)</label>
                            <input type="text" name="section_id" class="form-control" placeholder="ej: programacion" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted">Nombre</label>
                            <input type="text" name="title" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted">Descripción</label>
                            <textarea name="content" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="mb-3 form-check">
                            <input type="checkbox" name="activo" class="form-check-input" id="activoAgregar" checked>
                            <label class="form-check-label" for="activoAgregar">Activa</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" name="agregar_materia" class="btn btn-success rounded-pill">Agregar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL EDITAR MATERIA -->
    <div class="modal fade" id="editarMateriaModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="background: rgba(255,255,255,0.95); backdrop-filter: blur(10px); border-radius: 24px;">
                <div class="modal-header" style="border-bottom: 2px solid #1E3F66;">
                    <h5 class="modal-title fw-bold text-primary"><i class="bi bi-pencil-square me-2"></i>Editar Materia</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="admin_panel.php">
                    <div class="modal-body">
                        <input type="hidden" name="section_id_old" id="edit_section_id_old">
                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted">ID</label>
                            <input type="text" name="section_id" id="edit_section_id" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted">Nombre</label>
                            <input type="text" name="title" id="edit_title" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted">Descripción</label>
                            <textarea name="content" id="edit_content" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="mb-3 form-check">
                            <input type="checkbox" name="activo" class="form-check-input" id="edit_activo">
                            <label class="form-check-label" for="edit_activo">Activa</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" name="editar_materia" class="btn btn-primary rounded-pill">Guardar Cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="js/bootstrap.bundle.min.js"></script>
    <script>
        // Llenar modal de edición
        document.addEventListener('DOMContentLoaded', function() {
            const editModal = document.getElementById('editarMateriaModal');
            if (editModal) {
                editModal.addEventListener('show.bs.modal', function(event) {
                    const button = event.relatedTarget;
                    document.getElementById('edit_section_id_old').value = button.getAttribute('data-section-id');
                    document.getElementById('edit_section_id').value = button.getAttribute('data-section-id');
                    document.getElementById('edit_title').value = button.getAttribute('data-title');
                    document.getElementById('edit_content').value = button.getAttribute('data-content');
                    document.getElementById('edit_activo').checked = button.getAttribute('data-activo') == '1';
                });
            }
        });
    </script>
</body>
</html>