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
$mensaje_estudiante = "";

// Obtener ID del admin actual
$admin_id = $_SESSION['ID_admin'] ?? 0;

// Crear carpeta uploads si no existe
if (!file_exists('uploads')) {
    mkdir('uploads', 0777, true);
}

if ($enlace) {
    // ====================================================================
    // 1. GESTIÓN DE MATERIAS POR AÑO
    // ====================================================================
    
    // Agregar materia a año
    if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['agregar_materia_año'])) {
        $año = intval($_POST['año']);
        $materia_id = trim(preg_replace('/[^a-z0-9-]/', '', strtolower($_POST['materia_id'])));
        $materia_nombre = trim($_POST['materia_nombre']);
        $activo = isset($_POST['activo']) ? 1 : 0;
        
        $sql = "INSERT INTO materias_por_año (año, materia_id, materia_nombre, activo) VALUES (?, ?, ?, ?)";
        $stmt = mysqli_prepare($enlace, $sql);
        mysqli_stmt_bind_param($stmt, "issi", $año, $materia_id, $materia_nombre, $activo);
        
        if (mysqli_stmt_execute($stmt)) {
            $mensaje_materia = "<div class='alert alert-success rounded-pill'>Materia '$materia_nombre' agregada a {$año}° año</div>";
        } else {
            $mensaje_materia = "<div class='alert alert-danger rounded-pill'>Error: La materia ya existe en este año</div>";
        }
        mysqli_stmt_close($stmt);
    }

    // Editar materia por año
    if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['editar_materia_año'])) {
        $id = intval($_POST['materia_año_id']);
        $año = intval($_POST['año']);
        $materia_id = trim(preg_replace('/[^a-z0-9-]/', '', strtolower($_POST['materia_id'])));
        $materia_nombre = trim($_POST['materia_nombre']);
        $activo = isset($_POST['activo']) ? 1 : 0;
        
        $sql = "UPDATE materias_por_año SET año = ?, materia_id = ?, materia_nombre = ?, activo = ? WHERE id = ?";
        $stmt = mysqli_prepare($enlace, $sql);
        mysqli_stmt_bind_param($stmt, "issii", $año, $materia_id, $materia_nombre, $activo, $id);
        
        if (mysqli_stmt_execute($stmt)) {
            $mensaje_materia = "<div class='alert alert-success rounded-pill'>Materia actualizada correctamente</div>";
        } else {
            $mensaje_materia = "<div class='alert alert-danger rounded-pill'>Error al actualizar</div>";
        }
        mysqli_stmt_close($stmt);
    }

    // Eliminar materia por año
    if (isset($_GET['eliminar_materia_año'])) {
        $id = intval($_GET['eliminar_materia_año']);
        
        $sql = "DELETE FROM materias_por_año WHERE id = ?";
        $stmt = mysqli_prepare($enlace, $sql);
        mysqli_stmt_bind_param($stmt, "i", $id);
        
        if (mysqli_stmt_execute($stmt)) {
            $mensaje_materia = "<div class='alert alert-success rounded-pill'>Materia eliminada del año</div>";
        } else {
            $mensaje_materia = "<div class='alert alert-danger rounded-pill'>Error al eliminar</div>";
        }
        mysqli_stmt_close($stmt);
    }

    // ====================================================================
    // 2. GESTIÓN DE AÑO Y SECCIÓN DE ESTUDIANTES
    // ====================================================================
    
    // Actualizar año y sección de un estudiante
    if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['actualizar_año_seccion'])) {
        $estudiante_id = intval($_POST['estudiante_id']);
        $nuevo_año = intval($_POST['nuevo_año']);
        $nueva_seccion = trim($_POST['nueva_seccion']);
        
        $sql = "UPDATE admin SET año = ?, seccion = ? WHERE ID_admin = ?";
        $stmt = mysqli_prepare($enlace, $sql);
        mysqli_stmt_bind_param($stmt, "isi", $nuevo_año, $nueva_seccion, $estudiante_id);
        
        if (mysqli_stmt_execute($stmt)) {
            $mensaje_estudiante = "<div class='alert alert-success rounded-pill'>Año y sección actualizados correctamente</div>";
        } else {
            $mensaje_estudiante = "<div class='alert alert-danger rounded-pill'>Error al actualizar</div>";
        }
        mysqli_stmt_close($stmt);
    }

    // Promover estudiante al siguiente año (vía GET)
    if (isset($_GET['promover_estudiante'])) {
        $estudiante_id = intval($_GET['promover_estudiante']);
        $año_actual = intval($_GET['año_actual']);
        $nuevo_año = $año_actual + 1;
        
        if ($nuevo_año <= 5) {
            $sql = "UPDATE admin SET año = ? WHERE ID_admin = ?";
            $stmt = mysqli_prepare($enlace, $sql);
            mysqli_stmt_bind_param($stmt, "ii", $nuevo_año, $estudiante_id);
            
            if (mysqli_stmt_execute($stmt)) {
                $mensaje_estudiante = "<div class='alert alert-success rounded-pill'>Estudiante promovido a {$nuevo_año}° año</div>";
            } else {
                $mensaje_estudiante = "<div class='alert alert-danger rounded-pill'>Error al promover</div>";
            }
        } else {
            $mensaje_estudiante = "<div class='alert alert-warning rounded-pill'>El estudiante ya está en 5to año (último nivel)</div>";
        }
    }

    // ====================================================================
    // 3. LÓGICA PARA GUARDAR/ACTUALIZAR NOTAS
    // ====================================================================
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

    // ====================================================================
    // 4. LÓGICA PARA PUBLICAR NOVEDADES
    // ====================================================================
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

    // ====================================================================
    // 5. LÓGICA PARA SUBIR PDF (vinculado a materias_por_año)
    // ====================================================================
    if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['subir_pdf'])) {
        $materia_año_id = intval($_POST['materia_año_id']);
        $archivo = $_FILES['pdf_file'];
        
        // Obtener información de la materia
        $sql_info = "SELECT año, materia_id, materia_nombre FROM materias_por_año WHERE id = ?";
        $stmt_info = mysqli_prepare($enlace, $sql_info);
        mysqli_stmt_bind_param($stmt_info, "i", $materia_año_id);
        mysqli_stmt_execute($stmt_info);
        $result_info = mysqli_stmt_get_result($stmt_info);
        $materia_info = mysqli_fetch_assoc($result_info);
        
        if (!$materia_info) {
            $mensaje_pdf = "<div class='alert alert-danger rounded-pill'>Materia no encontrada</div>";
        } elseif ($archivo['type'] !== 'application/pdf') {
            $mensaje_pdf = "<div class='alert alert-danger rounded-pill'>Solo se permiten archivos PDF</div>";
        } elseif ($archivo['error'] !== UPLOAD_ERR_OK) {
            $mensaje_pdf = "<div class='alert alert-danger rounded-pill'>Error al subir el archivo</div>";
        } else {
            $extension = pathinfo($archivo['name'], PATHINFO_EXTENSION);
            $server_name = uniqid() . '_' . time() . '.' . $extension;
            $ruta_destino = 'uploads/' . $server_name;
            
            if (move_uploaded_file($archivo['tmp_name'], $ruta_destino)) {
                $sql = "INSERT INTO materia (id_admin, id_materia, nombre, archivo, año, materia_año_id) VALUES (?, ?, ?, ?, ?, ?)";
                $stmt = mysqli_prepare($enlace, $sql);
                mysqli_stmt_bind_param($stmt, "issssi", $admin_id, $materia_info['materia_id'], $archivo['name'], $server_name, $materia_info['año'], $materia_año_id);
                
                if (mysqli_stmt_execute($stmt)) {
                    $mensaje_pdf = "<div class='alert alert-success rounded-pill'>PDF subido correctamente a {$materia_info['materia_nombre']} ({$materia_info['año']}° año)</div>";
                } else {
                    $mensaje_pdf = "<div class='alert alert-danger rounded-pill'>Error al guardar en base de datos</div>";
                    unlink($ruta_destino);
                }
            } else {
                $mensaje_pdf = "<div class='alert alert-danger rounded-pill'>Error al mover el archivo</div>";
            }
        }
    }

    // ====================================================================
    // 6. LÓGICA PARA ELIMINAR PDF
    // ====================================================================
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
        
        .btn-success-ios {
            background-color: #198754;
            color: #fff;
            border-radius: 20px;
            font-weight: 600;
            padding: 5px 15px;
            border: none;
            font-size: 0.85rem;
        }
        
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
        
        .table-estudiantes th, .table-estudiantes td {
            vertical-align: middle;
        }
        
        .search-container {
            position: relative;
            margin-bottom: 20px;
        }
        
        .search-container i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #1E3F66;
            opacity: 0.6;
        }
        
        .search-container input {
            padding-left: 40px;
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
        <?php echo $mensaje_notas . $mensaje_novedades . $mensaje_pdf . $mensaje_materia . $mensaje_estudiante; ?>
        
        <!-- FILA 1: Calificaciones y Novedades -->
        <div class="row g-4">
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
                                <?php
                                $sql_materias_nombres = "SELECT DISTINCT materia_nombre FROM materias_por_año WHERE activo = 1 ORDER BY materia_nombre";
                                $res_materias_nombres = mysqli_query($enlace, $sql_materias_nombres);
                                if ($res_materias_nombres) {
                                    while ($materia = mysqli_fetch_assoc($res_materias_nombres)) {
                                        echo '<option value="' . htmlspecialchars($materia['materia_nombre']) . '">' . htmlspecialchars($materia['materia_nombre']) . '</option>';
                                    }
                                }
                                ?>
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

        <!-- GESTIÓN DE AÑO Y SECCIÓN DE ESTUDIANTES CON BÚSQUEDA POR CÉDULA -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="glass-panel p-4">
                    <h3 class="fw-bold mb-4" style="color: #1E3F66;">
                        <i class="bi bi-people-fill text-info me-2"></i>Gestión de Año y Sección de Estudiantes
                    </h3>
                    
                    <!-- Buscador por cédula -->
                    <div class="search-container">
                        <i class="bi bi-search"></i>
                        <input type="text" id="buscar_cedula" class="form-control" placeholder="Buscar por cédula..." autocomplete="off">
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-hover table-estudiantes" id="tabla_estudiantes">
                            <thead>
                                <tr>
                                    <th>Cédula</th>
                                    <th>Nombre</th>
                                    <th>Email</th>
                                    <th>Año Actual</th>
                                    <th>Sección</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $sql_estudiantes = "SELECT ID_admin, Nombre, Email, Cedula, año, seccion FROM admin WHERE Rol != 'admin' ORDER BY Cedula, Nombre";
                                $res_estudiantes = mysqli_query($enlace, $sql_estudiantes);
                                if ($res_estudiantes && mysqli_num_rows($res_estudiantes) > 0):
                                    while($est = mysqli_fetch_assoc($res_estudiantes)):
                                ?>
                                <tr data-cedula="<?php echo htmlspecialchars($est['Cedula']); ?>">
                                    <td><strong><?php echo htmlspecialchars($est['Cedula']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($est['Nombre']); ?></td>
                                    <td><small><?php echo htmlspecialchars($est['Email']); ?></small></td>
                                    <td>
                                        <form method="POST" action="admin_panel.php" class="d-inline">
                                            <input type="hidden" name="estudiante_id" value="<?php echo $est['ID_admin']; ?>">
                                            <select name="nuevo_año" class="form-select form-select-sm d-inline-block w-auto" style="width: 80px;">
                                                <option value="1" <?php echo $est['año'] == 1 ? 'selected' : ''; ?>>1°</option>
                                                <option value="2" <?php echo $est['año'] == 2 ? 'selected' : ''; ?>>2°</option>
                                                <option value="3" <?php echo $est['año'] == 3 ? 'selected' : ''; ?>>3°</option>
                                                <option value="4" <?php echo $est['año'] == 4 ? 'selected' : ''; ?>>4°</option>
                                                <option value="5" <?php echo $est['año'] == 5 ? 'selected' : ''; ?>>5°</option>
                                            </select>
                                    </td>
                                    <td>
                                            <select name="nueva_seccion" class="form-select form-select-sm d-inline-block w-auto" style="width: 70px;">
                                                <option value="A" <?php echo $est['seccion'] == 'A' ? 'selected' : ''; ?>>A</option>
                                                <option value="B" <?php echo $est['seccion'] == 'B' ? 'selected' : ''; ?>>B</option>
                                                <option value="C" <?php echo $est['seccion'] == 'C' ? 'selected' : ''; ?>>C</option>
                                                <option value="D" <?php echo $est['seccion'] == 'D' ? 'selected' : ''; ?>>D</option>
                                                <option value="E" <?php echo $est['seccion'] == 'E' ? 'selected' : ''; ?>>E</option>
                                            </select>
                                    </td>
                                    <td>
                                            <button type="submit" name="actualizar_año_seccion" class="btn btn-sm btn-outline-primary rounded-pill me-1" title="Guardar cambios">
                                                <i class="bi bi-save"></i>
                                            </button>
                                        </form>
                                        <a href="admin_panel.php?promover_estudiante=<?php echo $est['ID_admin']; ?>&año_actual=<?php echo $est['año']; ?>" 
                                           class="btn btn-sm btn-outline-success rounded-pill" 
                                           title="Promover al siguiente año"
                                           onclick="return confirm('¿Promover a <?php echo htmlspecialchars($est['Nombre']); ?> al <?php echo ($est['año'] + 1); ?>° año?')">
                                            <i class="bi bi-arrow-up-circle"></i> Promover
                                        </a>
                                    </td>
                                </tr>
                                <?php 
                                    endwhile;
                                else:
                                ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted">No hay estudiantes registrados</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- GESTIÓN DE MATERIAS POR AÑO -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="glass-panel p-4">
                    <h3 class="fw-bold mb-4" style="color: #1E3F66;">
                        <i class="bi bi-calendar2-week-fill text-info me-2"></i>Materias por Año
                    </h3>
                    
                    <div class="text-end mb-3">
                        <button type="button" class="btn btn-success rounded-pill" data-bs-toggle="modal" data-bs-target="#agregarMateriaAñoModal">
                            <i class="bi bi-plus-circle me-2"></i>Agregar Materia a Año
                        </button>
                    </div>
                    
                    <div class="accordion" id="accordionMateriasAño">
                        <?php for ($año = 1; $año <= 5; $año++): ?>
                        <?php
                        $sql_materias_año = "SELECT * FROM materias_por_año WHERE año = $año ORDER BY materia_nombre";
                        $res_materias_año = mysqli_query($enlace, $sql_materias_año);
                        ?>
                        <div class="accordion-item" style="background: transparent; border: 1px solid rgba(30,63,102,0.1); margin-bottom: 10px; border-radius: 12px; overflow: hidden;">
                            <h2 class="accordion-header">
                                <button class="accordion-button <?php echo $año == 1 ? '' : 'collapsed'; ?>" type="button" data-bs-toggle="collapse" data-bs-target="#collapseAño<?php echo $año; ?>" style="background: rgba(30,63,102,0.03); color: #1E3F66; font-weight: 600;">
                                    <i class="bi bi-star-fill me-2 text-warning"></i>
                                    <?php echo $año; ?>° Año
                                    <span class="badge bg-primary rounded-pill ms-2"><?php echo mysqli_num_rows($res_materias_año); ?></span>
                                </button>
                            </h2>
                            <div id="collapseAño<?php echo $año; ?>" class="accordion-collapse collapse <?php echo $año == 1 ? 'show' : ''; ?>" data-bs-parent="#accordionMateriasAño">
                                <div class="accordion-body" style="background: rgba(255,255,255,0.3);">
                                    <?php if (mysqli_num_rows($res_materias_año) > 0): ?>
                                        <div class="table-responsive">
                                            <table class="table table-sm">
                                                <thead>
                                                    <tr><th>Materia</th><th>ID</th><th>Estado</th><th>Acciones</th></tr>
                                                </thead>
                                                <tbody>
                                                    <?php while($materia_año = mysqli_fetch_assoc($res_materias_año)): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($materia_año['materia_nombre']); ?></td>
                                                        <td><code><?php echo htmlspecialchars($materia_año['materia_id']); ?></code></td>
                                                        <td>
                                                            <span class="badge <?php echo $materia_año['activo'] ? 'bg-success' : 'bg-secondary'; ?>">
                                                                <?php echo $materia_año['activo'] ? 'Activo' : 'Inactivo'; ?>
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill" 
                                                                    onclick="editarMateriaAño(<?php echo $materia_año['id']; ?>, <?php echo $materia_año['año']; ?>, '<?php echo htmlspecialchars($materia_año['materia_id']); ?>', '<?php echo htmlspecialchars($materia_año['materia_nombre']); ?>', <?php echo $materia_año['activo']; ?>)">
                                                                <i class="bi bi-pencil"></i>
                                                            </button>
                                                            <a href="admin_panel.php?eliminar_materia_año=<?php echo $materia_año['id']; ?>" 
                                                               class="btn btn-sm btn-outline-danger rounded-pill"
                                                               onclick="return confirm('¿Eliminar esta materia del año?')">
                                                                <i class="bi bi-trash3"></i>
                                                            </a>
                                                        </td>
                                                    </tr>
                                                    <?php endwhile; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-center text-muted py-3">
                                            <i class="bi bi-inbox display-6 d-block mb-2"></i>
                                            No hay materias asignadas a <?php echo $año; ?>° año
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endfor; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- SUBIR PDF (con selección de año y materia) -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="glass-panel p-4">
                    <h3 class="fw-bold mb-4" style="color: #1E3F66;">
                        <i class="bi bi-file-earmark-pdf-fill text-danger me-2"></i>Subir PDF a Materia
                    </h3>
                    <div class="row">
                        <div class="col-md-10 mx-auto">
                            <form method="POST" action="admin_panel.php" enctype="multipart/form-data">
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label fw-bold small">Año</label>
                                        <select id="año_select" class="form-select" required>
                                            <option value="" disabled selected>Seleccionar año...</option>
                                            <option value="1">1er Año</option>
                                            <option value="2">2do Año</option>
                                            <option value="3">3er Año</option>
                                            <option value="4">4to Año</option>
                                            <option value="5">5to Año</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-bold small">Materia</label>
                                        <select name="materia_año_id" id="materia_select" class="form-select" required>
                                            <option value="" disabled selected>Primero selecciona un año...</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-bold small">Archivo PDF</label>
                                        <input type="file" name="pdf_file" class="form-control" accept=".pdf" required>
                                    </div>
                                    <div class="col-12 text-center mt-3">
                                        <button type="submit" name="subir_pdf" class="btn btn-primary-ios px-5 rounded-pill">
                                            <i class="bi bi-upload me-2"></i>Subir PDF
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- LISTADO DE PDFS POR AÑO Y MATERIA -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="glass-panel p-4">
                    <h3 class="fw-bold mb-4" style="color: #1E3F66;">
                        <i class="bi bi-files me-2"></i>Archivos PDF por Año y Materia
                    </h3>
                    <div class="accordion" id="accordionPDFs">
                        <?php for ($año = 1; $año <= 5; $año++): ?>
                        <div class="accordion-item" style="background: transparent; border: 1px solid rgba(30,63,102,0.1); margin-bottom: 10px; border-radius: 12px; overflow: hidden;">
                            <h2 class="accordion-header">
                                <button class="accordion-button <?php echo $año == 1 ? '' : 'collapsed'; ?>" type="button" data-bs-toggle="collapse" data-bs-target="#collapseAñoPDF<?php echo $año; ?>" style="background: rgba(30,63,102,0.03); color: #1E3F66; font-weight: 600;">
                                    <i class="bi bi-star-fill me-2 text-warning"></i>
                                    <?php echo $año; ?>° Año
                                </button>
                            </h2>
                            <div id="collapseAñoPDF<?php echo $año; ?>" class="accordion-collapse collapse <?php echo $año == 1 ? 'show' : ''; ?>" data-bs-parent="#accordionPDFs">
                                <div class="accordion-body" style="background: rgba(255,255,255,0.3);">
                                    <?php
                                    $sql_materias_año = "SELECT * FROM materias_por_año WHERE año = $año AND activo = 1 ORDER BY materia_nombre";
                                    $res_materias_año = mysqli_query($enlace, $sql_materias_año);
                                    if (mysqli_num_rows($res_materias_año) > 0):
                                    ?>
                                        <?php while($materia = mysqli_fetch_assoc($res_materias_año)): 
                                            $sql_files = "SELECT * FROM materia WHERE materia_año_id = {$materia['id']} ORDER BY fecha_subida DESC";
                                            $res_files = mysqli_query($enlace, $sql_files);
                                        ?>
                                        <div class="mb-3">
                                            <h6 class="fw-bold text-primary mb-2">
                                                <i class="bi bi-book me-2"></i><?php echo htmlspecialchars($materia['materia_nombre']); ?>
                                                <span class="badge bg-secondary rounded-pill ms-2"><?php echo mysqli_num_rows($res_files); ?></span>
                                            </h6>
                                            <?php if (mysqli_num_rows($res_files) > 0): ?>
                                                <?php while($file = mysqli_fetch_assoc($res_files)): ?>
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
                                                <div class="text-muted small mb-2 ms-3">Sin archivos PDF</div>
                                            <?php endif; ?>
                                        </div>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <div class="text-center text-muted py-3">
                                            <i class="bi bi-inbox display-6 d-block mb-2"></i>
                                            No hay materias registradas para <?php echo $año; ?>° año
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endfor; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL AGREGAR MATERIA A AÑO -->
    <div class="modal fade" id="agregarMateriaAñoModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="background: rgba(255,255,255,0.95); backdrop-filter: blur(10px); border-radius: 24px;">
                <div class="modal-header" style="border-bottom: 2px solid #1E3F66;">
                    <h5 class="modal-title fw-bold text-primary"><i class="bi bi-plus-circle me-2"></i>Agregar Materia a Año</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="admin_panel.php">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted">Año</label>
                            <select name="año" class="form-select" required>
                                <option value="1">1er Año</option>
                                <option value="2">2do Año</option>
                                <option value="3">3er Año</option>
                                <option value="4">4to Año</option>
                                <option value="5">5to Año</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted">ID de materia (minúsculas, sin espacios)</label>
                            <input type="text" name="materia_id" class="form-control" placeholder="ej: programacion" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted">Nombre de la materia</label>
                            <input type="text" name="materia_nombre" class="form-control" required>
                        </div>
                        <div class="mb-3 form-check">
                            <input type="checkbox" name="activo" class="form-check-input" id="activoMateriaAño" checked>
                            <label class="form-check-label" for="activoMateriaAño">Activa (visible para estudiantes)</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" name="agregar_materia_año" class="btn btn-success rounded-pill">Agregar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL EDITAR MATERIA POR AÑO -->
    <div class="modal fade" id="editarMateriaAñoModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="background: rgba(255,255,255,0.95); backdrop-filter: blur(10px); border-radius: 24px;">
                <div class="modal-header" style="border-bottom: 2px solid #1E3F66;">
                    <h5 class="modal-title fw-bold text-primary"><i class="bi bi-pencil-square me-2"></i>Editar Materia por Año</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="admin_panel.php">
                    <div class="modal-body">
                        <input type="hidden" name="materia_año_id" id="edit_materia_año_id">
                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted">Año</label>
                            <select name="año" id="edit_año" class="form-select" required>
                                <option value="1">1er Año</option>
                                <option value="2">2do Año</option>
                                <option value="3">3er Año</option>
                                <option value="4">4to Año</option>
                                <option value="5">5to Año</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted">ID de materia</label>
                            <input type="text" name="materia_id" id="edit_materia_id" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted">Nombre de la materia</label>
                            <input type="text" name="materia_nombre" id="edit_materia_nombre" class="form-control" required>
                        </div>
                        <div class="mb-3 form-check">
                            <input type="checkbox" name="activo" class="form-check-input" id="edit_activo_materia">
                            <label class="form-check-label" for="edit_activo_materia">Activa</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" name="editar_materia_año" class="btn btn-primary rounded-pill">Guardar Cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php mysqli_close($enlace); ?>

    <script src="js/bootstrap.bundle.min.js"></script>
    <script>
        // Función para editar materia por año
        function editarMateriaAño(id, año, materia_id, materia_nombre, activo) {
            document.getElementById('edit_materia_año_id').value = id;
            document.getElementById('edit_año').value = año;
            document.getElementById('edit_materia_id').value = materia_id;
            document.getElementById('edit_materia_nombre').value = materia_nombre;
            document.getElementById('edit_activo_materia').checked = activo == 1;
            
            new bootstrap.Modal(document.getElementById('editarMateriaAñoModal')).show();
        }

        // Cargar materias según el año seleccionado
        document.getElementById('año_select').addEventListener('change', function() {
            const año = this.value;
            const materiaSelect = document.getElementById('materia_select');
            
            materiaSelect.innerHTML = '<option value="" disabled selected>Cargando materias...</option>';
            
            fetch(`get_materias_by_año.php?año=${año}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.materias.length > 0) {
                        materiaSelect.innerHTML = '<option value="" disabled selected>Seleccionar materia...</option>';
                        data.materias.forEach(materia => {
                            materiaSelect.innerHTML += `<option value="${materia.id}">${materia.materia_nombre}</option>`;
                        });
                    } else {
                        materiaSelect.innerHTML = '<option value="" disabled selected>No hay materias para este año</option>';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    materiaSelect.innerHTML = '<option value="" disabled selected>Error al cargar materias</option>';
                });
        });

        // Buscador por cédula en tiempo real
        const buscador = document.getElementById('buscar_cedula');
        const tabla = document.getElementById('tabla_estudiantes');
        const filas = tabla.getElementsByTagName('tr');

        buscador.addEventListener('keyup', function() {
            const texto = this.value.toLowerCase();
            
            for (let i = 1; i < filas.length; i++) {
                const fila = filas[i];
                const celdaCedula = fila.getElementsByTagName('td')[0];
                
                if (celdaCedula) {
                    const cedula = celdaCedula.textContent.toLowerCase();
                    if (cedula.includes(texto)) {
                        fila.style.display = '';
                    } else {
                        fila.style.display = 'none';
                    }
                }
            }
        });
    </script>
</body>
</html>