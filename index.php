<?php
// 1. Activar el buffer de salida y asegurar la sesión
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Configuración de la Base de Datos
$servername = "localhost";
$username = "root";
$password = "";
$database = "pediorico";

// Variables de estado
$is_logged_in = isset($_SESSION['loggedin']) && $_SESSION['loggedin'] == true;
$user_role = isset($_SESSION['user_role']) ? $_SESSION['user_role'] : null;
$is_admin = $is_logged_in && $user_role === 'admin';
$notas_estudiante = [];
$novedades_array = [];
$session_timeout = 1800; 
$full_student_name = "";
$user_email = "";
$qr_data = "";

// Variables para estadísticas
$total_estudiantes = 0;
$total_pdfs = 0;
$total_materias_contenido = 0;
$total_novedades = 0;

// Variables para materias del frontend
$materias_frontend = [];
$materias_por_año = [];

// Control de inactividad
if ($is_logged_in) {
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $session_timeout)) {
        session_unset();    
        session_destroy();   
        header("Location: index.php?timeout=1");
        exit;
    }
    $_SESSION['last_activity'] = time();
}

// 2. Lógica de Base de Datos
$enlace = mysqli_connect($servername, $username, $password, $database);

if ($enlace) {
    // A) EXTRAER NOVEDADES
    $sql_nov = "SELECT tipo, titulo, descripcion, fecha FROM novedades ORDER BY fecha DESC LIMIT 3";
    $res_nov = mysqli_query($enlace, $sql_nov);
    if ($res_nov) {
        while ($fila_nov = mysqli_fetch_assoc($res_nov)) {
            $novedades_array[] = $fila_nov;
        }
    }

    // B) OBTENER MATERIAS SEGÚN EL ROL
    if ($is_admin) {
        // ADMIN: ver todas las materias de todos los años
        $sql_materias_front = "SELECT * FROM materias_por_año WHERE activo = 1 ORDER BY año, materia_nombre";
        $res_materias_front = mysqli_query($enlace, $sql_materias_front);
    } elseif ($is_logged_in && isset($_SESSION['año'])) {
        // ESTUDIANTE: ver solo materias de su año
        $año_estudiante = $_SESSION['año'];
        $sql_materias_front = "SELECT * FROM materias_por_año WHERE año = ? AND activo = 1 ORDER BY materia_nombre";
        $stmt_materias = mysqli_prepare($enlace, $sql_materias_front);
        mysqli_stmt_bind_param($stmt_materias, "i", $año_estudiante);
        mysqli_stmt_execute($stmt_materias);
        $res_materias_front = mysqli_stmt_get_result($stmt_materias);
    } else {
        // VISITANTE: mostrar materias de 5to año por defecto
        $sql_materias_front = "SELECT * FROM materias_por_año WHERE año = 5 AND activo = 1 ORDER BY materia_nombre";
        $res_materias_front = mysqli_query($enlace, $sql_materias_front);
    }

    if ($res_materias_front && mysqli_num_rows($res_materias_front) > 0) {
        while ($row = mysqli_fetch_assoc($res_materias_front)) {
            $materias_frontend[] = $row;
            // Organizar por año para el admin
            if ($is_admin) {
                $materias_por_año[$row['año']][] = $row;
            }
        }
    }

    // C) ESTADÍSTICAS PARA ADMIN
    if ($is_admin) {
        $res_est = mysqli_query($enlace, "SELECT COUNT(*) as total FROM admin WHERE Rol != 'admin'");
        if ($res_est) {
            $row = mysqli_fetch_assoc($res_est);
            $total_estudiantes = $row['total'];
        }
        
        $res_pdf = mysqli_query($enlace, "SELECT COUNT(*) as total FROM materia");
        if ($res_pdf) {
            $row = mysqli_fetch_assoc($res_pdf);
            $total_pdfs = $row['total'];
        }
        
        $res_mat = mysqli_query($enlace, "SELECT COUNT(DISTINCT id_materia) as total FROM materia");
        if ($res_mat) {
            $row = mysqli_fetch_assoc($res_mat);
            $total_materias_contenido = $row['total'];
        }
        
        $res_nov = mysqli_query($enlace, "SELECT COUNT(*) as total FROM novedades");
        if ($res_nov) {
            $row = mysqli_fetch_assoc($res_nov);
            $total_novedades = $row['total'];
        }
    }

    // D) DATOS DEL ESTUDIANTE (solo si NO es admin)
    if ($is_logged_in && !$is_admin) {
        $user_email = $_SESSION['user_email']; 
        $qr_data = urlencode("http://192.168.10.4/sitio_web/boletin.php?email=" . $user_email);
        
        $sql_user = "SELECT Nombre FROM admin WHERE Email = ?"; 
        $stmt_u = mysqli_prepare($enlace, $sql_user);
        mysqli_stmt_bind_param($stmt_u, "s", $user_email);
        mysqli_stmt_execute($stmt_u);
        $res_u = mysqli_stmt_get_result($stmt_u);
        
        if($fila_u = mysqli_fetch_assoc($res_u)) {
            $full_student_name = $fila_u['Nombre'];
        } else {
            $full_student_name = $user_email; 
        }

        $sql = "SELECT materia_nombre, lapso_1, lapso_2, lapso_3 FROM notas WHERE estudiante_email = ?";
        $stmt = mysqli_prepare($enlace, $sql);
        mysqli_stmt_bind_param($stmt, "s", $user_email);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);

        while ($fila = mysqli_fetch_assoc($resultado)) {
            $notas_estudiante[] = $fila;
        }
    }
    
    // E) EMAIL PARA ADMIN
    if ($is_admin) {
        $user_email = $_SESSION['user_email'];
    }
    
    // CERRAR CONEXIÓN
    mysqli_close($enlace);
}

// Si no hay materias en la BD y no es admin, usar respaldo
if (empty($materias_frontend) && !$is_admin) {
    $materias_frontend = [
        ['id' => 1, 'año' => 5, 'materia_id' => 'matematicas', 'materia_nombre' => 'Matemáticas', 'activo' => 1],
        ['id' => 2, 'año' => 5, 'materia_id' => 'biologia', 'materia_nombre' => 'Biología', 'activo' => 1],
        ['id' => 3, 'año' => 5, 'materia_id' => 'quimica', 'materia_nombre' => 'Química', 'activo' => 1],
        ['id' => 4, 'año' => 5, 'materia_id' => 'ingles', 'materia_nombre' => 'Inglés', 'activo' => 1],
        ['id' => 5, 'año' => 5, 'materia_id' => 'geografia-historia', 'materia_nombre' => 'Geografía e Historia', 'activo' => 1],
        ['id' => 6, 'año' => 5, 'materia_id' => 'educacion-ambiental', 'materia_nombre' => 'Educación Ambiental', 'activo' => 1],
        ['id' => 7, 'año' => 5, 'materia_id' => 'educacion-fisica', 'materia_nombre' => 'Educación Física', 'activo' => 1],
        ['id' => 8, 'año' => 5, 'materia_id' => 'grupo-estable', 'materia_nombre' => 'Grupo Estable', 'activo' => 1],
        ['id' => 9, 'año' => 5, 'materia_id' => 'editorial', 'materia_nombre' => 'Editorial', 'activo' => 1]
    ];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pedro José Carrillo Márquez | Portal Educativo</title>
    <link rel="stylesheet" href="estilos/bootstrap.min.css">
    <link rel="icon" type="image/jpeg" href="imagenes/escudo.jpg">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <style>
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(35px); }
            to { opacity: 1; transform: translateY(0px); }
        }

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
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .glass-panel:hover {
            box-shadow: 0 15px 35px rgba(30, 63, 102, 0.12);
        }

        .glass-navbar {
            background: rgba(30, 63, 102, 0.85) !important; 
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        }
        .navbar-logo-img { height: 40px; width: auto; margin-right: 10px; border-radius: 8px; }
        
        h1, h2, h3, h4, h5, .text-primary { color: #1E3F66 !important; font-weight: 700; letter-spacing: -0.5px; } 
        .text-warning, .border-warning { border-color: #1E3F66 !important; color: #1E3F66 !important; }
        .text-muted { color: #6c757d !important; }

        .btn { border-radius: 20px; font-weight: 600; padding: 10px 24px; letter-spacing: 0.3px; }
        .btn-warning { background-color: #1E3F66; border: none; color: #fff; box-shadow: 0 4px 15px rgba(30, 63, 102, 0.3); }
        .btn-warning:hover { background-color: #142a45; color: #fff; transform: translateY(-2px); }
        .btn-info { background-color: rgba(30, 63, 102, 0.1); border: none; color: #1E3F66; }
        .btn-info:hover { background-color: #1E3F66; color: #fff; }
        .btn-outline-primary { border: 2px solid #1E3F66; color: #1E3F66; background: transparent; }
        .btn-outline-primary:hover { background-color: #1E3F66; color: #fff; }

        .card { background: transparent; border: none; }
        .card-body.glass-panel { min-height: 180px; display: flex; flex-direction: column; }
        .card-title { font-size: 1.35rem; border-bottom: 2px solid rgba(255, 195, 0, 0.5); padding-bottom: 8px; margin-bottom: 12px; text-align: center; }

        .table-notas { border-radius: 16px; overflow: hidden; background: rgba(255, 255, 255, 0.5); }
        .table { margin-bottom: 0; }
        .table th, .table td { 
            background: transparent !important; 
            color: #1E3F66 !important; 
            border-bottom: 1px solid rgba(30, 63, 102, 0.1);
            vertical-align: middle; 
            text-align: center; 
            padding: 15px 10px;
        }
        .table thead th { background: rgba(30, 63, 102, 0.05) !important; font-weight: 700; text-transform: uppercase; font-size: 0.85rem; letter-spacing: 0.5px; border-bottom: 2px solid rgba(30, 63, 102, 0.15); }
        
        .lapso-aprobado { color: #198754 !important; font-weight: 700; }
        .lapso-reprobado { color: #dc3545 !important; font-weight: 700; }

        .qr-container { background: #fff; padding: 15px; border-radius: 20px; display: inline-block; box-shadow: 0 8px 25px rgba(0,0,0,0.1); border: 1px solid rgba(0,0,0,0.05); }

        .footer { padding: 30px 0; border-top: 1px solid rgba(30,63,102,0.1); margin-top: 60px; background: rgba(255,255,255,0.4); backdrop-filter: blur(10px); }

        .editable-logged-in { display: none; }
        <?php if ($is_admin): ?>
        .editable-logged-in { display: block; }
        .navbar .editable-logged-in { display: block !important; }
        <?php endif; ?>

        .file-list-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 15px;
            margin-bottom: 8px;
            background: rgba(30, 63, 102, 0.03);
            border-radius: 12px;
            transition: all 0.2s ease;
            border: 1px solid rgba(30, 63, 102, 0.05);
        }

        .file-list-item:hover {
            background: rgba(30, 63, 102, 0.08);
            transform: translateX(5px);
            border-color: rgba(30, 63, 102, 0.15);
        }

        .file-list-item button {
            font-size: 0.95rem;
            color: #1E3F66;
        }

        .file-list-item button:hover {
            color: #FFC300;
        }

        #subject-files-list::-webkit-scrollbar {
            width: 6px;
        }

        #subject-files-list::-webkit-scrollbar-track {
            background: rgba(30, 63, 102, 0.05);
            border-radius: 10px;
        }

        #subject-files-list::-webkit-scrollbar-thumb {
            background: #1E3F66;
            border-radius: 10px;
        }
        
        .stat-card {
            transition: transform 0.2s ease;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .badge-año {
            background-color: #FFC300;
            color: #1E3F66;
            font-size: 0.8rem;
            padding: 5px 10px;
        }
    </style>
</head>
<body>
    
    <nav class="navbar navbar-expand-lg glass-navbar sticky-top">
        <div class="container">
             <a class="navbar-brand" href="index.php">
              <img src="imagenes/escudo.jpg" alt="Logo" class="navbar-logo-img">
             </a>
            <a class="navbar-brand fw-bold text-white" href="index.php">UEPJCM</a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
                <ul class="navbar-nav align-items-lg-center">
                    <?php if ($is_logged_in && !$is_admin && isset($_SESSION['año'])): ?>
                    <li class="nav-item me-3 mb-2 mb-lg-0">
                        <span class="badge-año badge rounded-pill">
                            <i class="bi bi-calendar-grade-fill me-1"></i><?php echo $_SESSION['año']; ?>° Año - Sección <?php echo $_SESSION['seccion'] ?? 'N/A'; ?>
                        </span>
                    </li>
                    <?php endif; ?>
                    <li class="nav-item me-3 mb-2 mb-lg-0">
                        <a class="btn btn-light rounded-pill px-3 fw-bold shadow-sm" href="#novedades" style="color: #1E3F66 !important; background-color: rgba(255,255,255,0.9);">
                            <i class="bi bi-bell-fill text-warning me-2" style="color: #FFC300 !important;"></i>Novedades
                        </a>
                    </li>
                    <?php if ($is_admin): ?>
                        <li class="nav-item me-2 mb-2 mb-lg-0">
                            <a href="admin_panel.php" class="btn btn-warning rounded-pill px-4 shadow-sm fw-bold">Panel de Control</a>
                        </li>
                        <li class="nav-item">
                            <a class="btn btn-danger rounded-pill px-4" href="logout.php">Cerrar Sesión</a>
                        </li>
                    <?php elseif ($is_logged_in): ?>
                        <li class="nav-item">
                            <a class="btn btn-danger rounded-pill px-4" href="logout.php">Cerrar Sesión</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item me-2 mb-2 mb-lg-0">
                            <a class="btn btn-outline-light rounded-pill px-4" href="login/1index.php">Ingresa</a>
                        </li>
                    <?php endif; ?> 
                </ul>
            </div>
        </div>
    </nav>

    <section class="position-relative py-5">
        <div class="container text-center position-relative z-1">
            <div class="glass-panel p-5 mx-auto" style="max-width: 800px;">
                <p class="text-uppercase mb-3 fw-bold" style="color: #6c757d; letter-spacing: 1px; font-size: 0.9rem;">Unidad Educativa Pedro José Carrillo Márquez</p>
                <h1 class="display-5 fw-bold mb-3 text-primary">Periódico Digital Oficial</h1>
                <p class="lead mb-0 mx-auto text-muted" style="max-width: 600px;">
                    Noticias de la institución, consulta de calificaciones por lapso y recursos académicos por materia.
                </p>
                <?php if ($is_logged_in && !$is_admin && isset($_SESSION['año'])): ?>
                <div class="mt-3">
                    <span class="badge-año badge rounded-pill">
                        <i class="bi bi-book-half me-1"></i>Materias de <?php echo $_SESSION['año']; ?>° Año
                    </span>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
    
    <section class="mission-vision py-4">
        <div class="container">
            <div class="row g-4 text-center">
                <div class="col-md-6">
                    <div class="glass-panel h-100 p-4">
                        <h3 class="fw-bold mb-3 text-primary">Misión</h3>
                        <p class="mb-0 text-muted">Formar ciudadanos íntegros mediante experiencias pedagógicas activas y valores cristianos.</p>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="glass-panel h-100 p-4">
                        <h3 class="fw-bold mb-3 text-primary">Visión</h3>
                        <p class="mb-0 text-muted">Ser referentes en innovación pedagógica y liderazgo social en la comunidad.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div id="novedades" class="container my-5 pt-4">
        <h2 class="mb-4 border-bottom pb-2 border-warning text-center">Últimas Novedades</h2>
        <div class="row mb-5 justify-content-center">
            
            <?php if (!empty($novedades_array)): ?>
                <?php foreach ($novedades_array as $novedad): ?>
                    <?php 
                        $badge_class = 'bg-primary';
                        if ($novedad['tipo'] === 'Importante') $badge_class = 'bg-danger';
                        if ($novedad['tipo'] === 'Evento') $badge_class = 'bg-warning text-dark';
                    ?>
                    <div class="col-md-4 mb-4">
                        <div class="card h-100">
                            <div class="card-body glass-panel text-start">
                                <span class="badge <?php echo $badge_class; ?> rounded-pill mb-3 px-3 py-2 shadow-sm">
                                    <?php echo htmlspecialchars($novedad['tipo']); ?>
                                </span>
                                <h5 class="card-title text-start border-0 text-primary mb-2">
                                    <?php echo htmlspecialchars($novedad['titulo']); ?>
                                </h5>
                                <p class="card-text text-muted mb-3">
                                    <?php echo nl2br(htmlspecialchars($novedad['descripcion'])); ?>
                                </p>
                                <small class="text-muted border-top pt-2 d-block w-100" style="font-size: 0.8rem;">
                                    Publicado: <?php echo date('d/m/Y', strtotime($novedad['fecha'])); ?>
                                </small>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 text-center text-muted">
                    <p>No hay novedades publicadas en este momento.</p>
                </div>
            <?php endif; ?>

        </div>

<!-- SECCIÓN CONDICIONAL: ADMIN o ESTUDIANTE -->
        <?php if ($is_admin): ?>
            <!-- PANEL DE ESTADÍSTICAS PARA ADMIN -->
            <h2 class="mb-4 border-bottom pb-2 border-warning text-center">Panel de Estadísticas</h2>
            <div class="mb-5">
                <div class="row g-4">
                    <div class="col-md-3">
                        <div class="glass-panel p-4 text-center stat-card">
                            <div class="display-4 text-primary mb-2"><i class="bi bi-people-fill"></i></div>
                            <h3 class="fw-bold text-primary"><?php echo $total_estudiantes; ?></h3>
                            <p class="text-muted mb-0">Estudiantes Registrados</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="glass-panel p-4 text-center stat-card">
                            <div class="display-4 text-primary mb-2"><i class="bi bi-book-fill"></i></div>
                            <h3 class="fw-bold text-primary"><?php echo $total_materias_contenido; ?></h3>
                            <p class="text-muted mb-0">Materias con Contenido</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="glass-panel p-4 text-center stat-card">
                            <div class="display-4 text-danger mb-2"><i class="bi bi-file-earmark-pdf-fill"></i></div>
                            <h3 class="fw-bold text-danger"><?php echo $total_pdfs; ?></h3>
                            <p class="text-muted mb-0">Recursos PDF Subidos</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="glass-panel p-4 text-center stat-card">
                            <div class="display-4 text-warning mb-2"><i class="bi bi-megaphone-fill"></i></div>
                            <h3 class="fw-bold text-warning"><?php echo $total_novedades; ?></h3>
                            <p class="text-muted mb-0">Novedades Publicadas</p>
                        </div>
                    </div>
                </div>
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="glass-panel p-4">
                            <h5 class="fw-bold text-primary mb-3"><i class="bi bi-lightning-charge-fill me-2"></i>Acciones Rápidas</h5>
                            <div class="d-flex flex-wrap gap-2 justify-content-center">
                                <a href="admin_panel.php" class="btn btn-primary rounded-pill"><i class="bi bi-shield-lock me-2"></i>Ir al Panel Completo</a>
                                <a href="admin_panel.php#calificaciones" class="btn btn-outline-primary rounded-pill"><i class="bi bi-journal-check me-2"></i>Registrar Notas</a>
                                <a href="admin_panel.php#novedades" class="btn btn-outline-warning rounded-pill"><i class="bi bi-megaphone me-2"></i>Publicar Novedad</a>
                                <a href="admin_panel.php#pdfs" class="btn btn-outline-danger rounded-pill"><i class="bi bi-file-earmark-pdf me-2"></i>Subir PDF</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

<?php elseif ($is_logged_in): ?>
            <!-- BOLETÍN DE CALIFICACIONES PARA ESTUDIANTES -->
            <h2 class="mb-4 border-bottom pb-2 border-warning text-center">Boletín de Calificaciones</h2>
            <div class="glass-panel p-5 mb-5">
                <div class="row align-items-center">
                    <div class="col-lg-8 mb-4 mb-lg-0">
                        <h4 class="mb-4 text-primary">Estudiante: <span class="text-muted fs-5 fw-normal"><?php echo htmlspecialchars($full_student_name); ?></span></h4>
                        <div class="table-responsive table-notas">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th class="text-start">Materia</th>
                                        <th>1er Lapso</th>
                                        <th>2do Lapso</th>
                                        <th>3er Lapso</th>
                                        <th>Definitiva</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($notas_estudiante)): ?>
                                        <?php foreach ($notas_estudiante as $nota): ?>
                                            <?php 
                                                $suma = $nota['lapso_1'] + $nota['lapso_2'] + $nota['lapso_3'];
                                                $cant = ($nota['lapso_1']>0?1:0) + ($nota['lapso_2']>0?1:0) + ($nota['lapso_3']>0?1:0);
                                                $promedio = ($cant > 0) ? round($suma / $cant, 1) : 0;
                                            ?>
                                            <tr>
                                                <td class="text-start fw-bold text-primary"><?php echo htmlspecialchars($nota['materia_nombre']); ?></td>
                                                <td class="<?php echo ($nota['lapso_1'] >= 10) ? 'lapso-aprobado' : 'lapso-reprobado'; ?>"><?php echo $nota['lapso_1']; ?></td>
                                                <td class="<?php echo ($nota['lapso_2'] >= 10) ? 'lapso-aprobado' : 'lapso-reprobado'; ?>"><?php echo $nota['lapso_2']; ?></td>
                                                <td class="<?php echo ($nota['lapso_3'] >= 10) ? 'lapso-aprobado' : 'lapso-reprobado'; ?>"><?php echo $nota['lapso_3']; ?></td>
                                                <td class="fw-bold <?php echo ($promedio >= 10) ? 'text-primary' : 'text-danger'; ?> fs-5"><?php echo $promedio; ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td colspan="5" class="py-4 text-muted">No se encontraron notas registradas.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="col-lg-4 text-center d-flex flex-column align-items-center justify-content-center border-start border-light">
                        <h5 class="fw-bold text-primary mb-3">Boletín Digital QR</h5>
                        <div class="qr-container mb-3">
                            <?php if (isset($qr_data) && !empty($qr_data)): ?>
                                <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=<?php echo $qr_data; ?>" alt="QR">
                            <?php else: ?>
                                <div class="text-muted">QR no disponible</div>
                            <?php endif; ?>
                        </div>
                        <p class="text-muted small px-3 mb-0">Escanea para validar el reporte oficial.</p>
                    </div>
                </div>
                
                <div class="row mt-4">
                    <div class="col-12 text-center border-top border-light pt-4">
                        <a href="boletin.php?email=<?php echo urlencode($user_email); ?>" 
                           target="_blank" 
                           class="btn btn-outline-primary fw-bold px-4 rounded-pill shadow-sm">
                           <i class="bi bi-file-earmark-pdf me-2"></i> Generar Reporte para Descargar
                        </a>
                    </div>
                </div>
            </div>

<?php else: ?>
    <!-- MENSAJE PARA USUARIOS NO LOGUEADOS -->
    <h2 class="mb-4 border-bottom pb-2 border-warning text-center">Boletín de Calificaciones</h2>
    <div class="glass-panel text-center p-5 mb-5 mx-auto" style="max-width: 600px;">
        <h4 class="text-primary fw-bold mb-3">Acceso Restringido</h4>
        <p class="text-muted mb-4">Inicia sesión para consultar tus notas y generar tu código QR institucional.</p>
        <a href="login/1index.php" class="btn btn-info px-5 py-2 fw-bold rounded-pill shadow-sm">Ingresar al Sistema</a>
    </div>
<?php endif; ?>

    <!-- SECCIÓN DE MATERIAS ACADÉMICAS -->
    <div class="container my-5">
        <h2 class="text-center mb-5 border-bottom pb-2 border-warning text-primary">
            <?php if ($is_admin): ?>
                📚 Materias
            <?php elseif ($is_logged_in && isset($_SESSION['año'])): ?>
                📖 Materias de <?php echo $_SESSION['año']; ?>° Año - Sección <?php echo htmlspecialchars($_SESSION['seccion'] ?? 'N/A'); ?>
            <?php else: ?>
                📚 Materias Académicas (5° Año)
            <?php endif; ?>
        </h2>
        
        <?php if ($is_admin && !empty($materias_por_año)): ?>
            <!-- ADMIN: Materias organizadas por año -->
            <?php for ($año = 1; $año <= 5; $año++): ?>
                <?php if (isset($materias_por_año[$año]) && !empty($materias_por_año[$año])): ?>
                    <div class="mt-4 mb-3">
                        <h3 class="text-primary">
                            <i class="bi bi-star-fill text-warning me-2"></i>
                            <?php echo $año; ?>° Año
                            <span class="badge bg-primary rounded-pill ms-2"><?php echo count($materias_por_año[$año]); ?> materias</span>
                        </h3>
                    </div>
                    <div class="row">
                        <?php foreach ($materias_por_año[$año] as $materia): ?>
                        <div class="col-md-4 mb-4">
                            <div class="card">
                                <div class="card-body glass-panel">
                                    <h5 class="card-title text-primary"><?php echo htmlspecialchars($materia['materia_nombre']); ?></h5>
                                    <p class="card-text text-center text-muted">Recursos de <?php echo htmlspecialchars($materia['materia_nombre']); ?>.</p>
                                    <button type="button" class="btn btn-info open-subject-modal-btn w-100 rounded-pill shadow-sm" 
                                            data-bs-toggle="modal" data-bs-target="#subjectModal" 
                                            data-subject-id="<?php echo htmlspecialchars($materia['materia_id']); ?>"
                                            data-subject-name="<?php echo htmlspecialchars($materia['materia_nombre']); ?>"
                                            data-año="<?php echo $materia['año']; ?>">
                                        Ir a Materia
                                    </button>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endfor; ?>
        <?php else: ?>
            <!-- ESTUDIANTES y VISITANTES: Materias normales -->
            <div class="row">
                <?php foreach ($materias_frontend as $materia): ?>
                <div class="col-md-4 mb-4">
                    <div class="card">
                        <div class="card-body glass-panel">
                            <h5 class="card-title text-primary"><?php echo htmlspecialchars($materia['materia_nombre']); ?></h5>
                            <p class="card-text text-center text-muted">Recursos de <?php echo htmlspecialchars($materia['materia_nombre']); ?>.</p>
                            <button type="button" class="btn btn-info open-subject-modal-btn w-100 rounded-pill shadow-sm" 
                                    data-bs-toggle="modal" data-bs-target="#subjectModal" 
                                    data-subject-id="<?php echo htmlspecialchars($materia['materia_id']); ?>"
                                    data-subject-name="<?php echo htmlspecialchars($materia['materia_nombre']); ?>"
                                    data-año="<?php echo isset($materia['año']) ? $materia['año'] : 5; ?>">
                                Ir a Materia
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- MODAL PARA MATERIAS -->
    <div class="modal fade" id="subjectModal" tabindex="-1" aria-labelledby="subjectModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content" style="background: rgba(255,255,255,0.95); backdrop-filter: blur(10px); border-radius: 24px; border: none;">
                <div class="modal-header" style="border-bottom: 2px solid #1E3F66; background: rgba(30,63,102,0.05); border-radius: 24px 24px 0 0;">
                    <h5 class="modal-title fw-bold text-primary" id="subject-modal-name">
                        <i class="bi bi-book-fill me-2"></i>
                        Nombre de la Materia
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-4 p-3" style="background: rgba(30,63,102,0.05); border-radius: 16px;">
                        <h6 class="fw-bold text-primary mb-2">
                            <i class="bi bi-info-circle-fill me-2"></i>Descripción
                        </h6>
                        <p class="text-muted mb-0" id="subject-text-content">
                            Material de apoyo para la materia.
                        </p>
                    </div>

                    <h6 class="fw-bold text-primary mb-3">
                        <i class="bi bi-file-earmark-pdf-fill me-2 text-danger"></i>Recursos disponibles
                    </h6>
                    <div id="subject-files-list" class="list-group" style="max-height: 300px; overflow-y: auto;">
                        <div class="text-center py-4 text-muted">
                            <div class="spinner-border spinner-border-sm text-primary mb-2" role="status"></div>
                            <span class="d-block small">Cargando recursos...</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer" style="background: rgba(30,63,102,0.05); border-radius: 0 0 24px 24px;">
                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle me-2"></i>Cerrar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL PARA VISUALIZAR PDF -->
    <div class="modal fade" id="pdfViewerModal" tabindex="-1" aria-labelledby="pdfViewerModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content" style="background: #1a1a1a; border-radius: 24px; border: none;">
                <div class="modal-header" style="background: #2d2d2d; border-radius: 24px 24px 0 0;">
                    <h5 class="modal-title text-white" id="pdf-viewer-name">
                        <i class="bi bi-file-earmark-pdf-fill text-danger me-2"></i>
                        Visualizando PDF
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-0">
                    <iframe id="pdf-iframe" src="" style="width: 100%; height: 70vh; border: none;"></iframe>
                </div>
                <div class="modal-footer" style="background: #2d2d2d; border-radius: 0 0 24px 24px;">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle me-2"></i>Cerrar
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <footer class="footer">
        <div class="container text-center">
            <span class="text-muted fw-bold">© 2026 Unidad Educativa Pedro José Carrillo Márquez | Portal Digital</span>
        </div>
    </footer>

    <script src="js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const subjectModalElement = document.getElementById('subjectModal');
            if (!subjectModalElement) return;

            document.querySelectorAll('.open-subject-modal-btn').forEach((button) => {
                button.addEventListener('click', async function () {
                    const subjectId = this.getAttribute('data-subject-id');
                    const subjectName = this.getAttribute('data-subject-name');
                    const año = this.getAttribute('data-año');
                    
                    document.getElementById('subject-modal-name').innerHTML = `<i class="bi bi-book-fill me-2"></i>${subjectName}`;
                    document.getElementById('subject-text-content').innerHTML = `Material de apoyo para ${subjectName} (${año}° año).`;

                    await renderFilesListModern(subjectId, año, 'subject-files-list');
                });
            });
        });

        async function renderFilesListModern(materiaId, año, listElementId) {
            const listElement = document.getElementById(listElementId);
            if (!listElement) return;
            
            listElement.innerHTML = `
                <div class="text-center py-4 text-muted opacity-75">
                    <div class="spinner-border spinner-border-sm text-primary mb-2" role="status"></div>
                    <span class="d-block small">Buscando documentos...</span>
                </div>
            `;

            try {
                const response = await fetch(`get_files.php?materia_id=${encodeURIComponent(materiaId)}&año=${año}`, { cache: 'no-store' });
                if (!response.ok) throw new Error('Error al conectar con el servidor.');
                
                const payload = await response.json();
                if (!payload.success) throw new Error(payload.message || 'Error desconocido.');

                const files = payload.files || [];
                
                if (files.length === 0) {
                    listElement.innerHTML = `
                        <div class="text-center py-4 text-muted opacity-50">
                            <i class="bi bi-files display-6 d-block mb-2"></i>
                            <span class="small">No hay archivos cargados en esta materia.</span>
                        </div>
                    `;
                    return;
                }

                listElement.innerHTML = '';
                files.forEach((file) => {
                    const item = document.createElement('div');
                    item.className = 'file-list-item';
                    
                    item.innerHTML = `
                        <button type="button" class="btn btn-link text-decoration-none text-break p-0 flex-grow-1 text-start" 
                                onclick="openPDFViewer('${file.server_name}', '${escapeHtml(file.original_name)}')">
                            <i class="bi bi-file-earmark-pdf-fill text-danger me-2 fs-5"></i> 
                            <span class="fw-semibold">${escapeHtml(file.original_name)}</span>
                        </button>
                        <i class="bi bi-eye text-primary opacity-50 ms-2" title="Visualizar"></i>
                    `;
                    listElement.appendChild(item);
                });

            } catch (error) {
                listElement.innerHTML = `
                    <div class="alert alert-danger p-2 small text-center text-danger">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i> ${error.message}
                    </div>
                `;
            }
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function openPDFViewer(serverFileName, displayName) {
            const pdfIframe = document.getElementById('pdf-iframe');
            const pdfViewerName = document.getElementById('pdf-viewer-name');
            const pdfViewerModalElement = document.getElementById('pdfViewerModal');

            if (pdfIframe && pdfViewerModalElement) {
                pdfIframe.src = `uploads/${serverFileName}`;
                if (pdfViewerName) pdfViewerName.textContent = displayName;
                
                const subjectModal = bootstrap.Modal.getInstance(document.getElementById('subjectModal'));
                if (subjectModal) subjectModal.hide();

                const viewerModal = new bootstrap.Modal(pdfViewerModalElement);
                viewerModal.show();
            } else {
                window.open(`uploads/${serverFileName}`, '_blank');
            }
        }
    </script>
</body>
</html>