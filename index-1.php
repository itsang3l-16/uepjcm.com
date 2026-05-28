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
$student_name = "Estudiante"; 

$user_email = $_SESSION['user_email']; 
$qr_data = urlencode("https://192.168.10.5/boletin.php?email=" . $user_email);
// 2. Lógica para extraer notas de la Base de Datos
if ($is_logged_in) {
    $user_email = $_SESSION['user_email'];
    $enlace = mysqli_connect($servername, $username, $password, $database);

    if ($enlace) {
        // Buscamos las notas filtrando por el email de la sesión
        $sql = "SELECT materia_nombre, lapso_1, lapso_2, lapso_3 FROM notas WHERE estudiante_email = ?";
        $stmt = mysqli_prepare($enlace, $sql);
        mysqli_stmt_bind_param($stmt, "s", $user_email);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);

        while ($fila = mysqli_fetch_assoc($resultado)) {
            $notas_estudiante[] = $fila;
        }
        mysqli_close($enlace);
    }
}

// Configurar datos para el QR único del boletín
$qr_data = urlencode("https://tudominio.com/boletin.php?email=" . ($is_logged_in ? $_SESSION['user_email'] : 'invitado'));
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pedro Jose Carrillo Marquez | Portal</title>
    <link rel="stylesheet" href="estilos/bootstrap.min.css">
    <link rel="icon" type="image/jpeg" href="imagenes/escudo.jpg">
    <style>
        /* Estilos Generales e Institucionales */
        body { background-color: #F8F9FA; font-family: 'Arial', sans-serif; }
        h1, h2 { color: #1E3F66; font-weight: 700; text-align: center; }
        
        .navbar.bg-primary { background-color: #1E3F66 !important; }
        .navbar-logo-img { height: 40px; width: auto; margin-right: 10px; vertical-align: middle; }
        .navbar .btn-warning { background-color: #FFC300; border-color: #FFC300; color: #1E3F66; font-weight: 600; }

        /* Estilos de la Tabla de Notas */
        .table-notas { border-radius: 10px; overflow: hidden; box-shadow: 0 4px 10px rgba(0,0,0,0.05); }
        .table-notas thead { background-color: #1E3F66; color: #FFC300; }
        .lapso-aprobado { color: #198754; font-weight: bold; }
        .lapso-reprobado { color: #dc3545; font-weight: bold; }
        
        /* Estilos QR */
        .qr-container { background: #fff; padding: 15px; border-radius: 12px; border: 2px dashed #1E3F66; display: inline-block; }

        /* Tarjetas de Materia */
        .card { border: none; border-radius: 12px; box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1); transition: 0.3s; }
        .card:hover { transform: translateY(-5px); box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15); }
        .card-title { border-bottom: 2px solid #FFC300; padding-bottom: 5px; color: #1E3F66; text-align: center; }
        
        .footer { background-color: #1E3F66 !important; color: #fff; padding: 25px 0; margin-top: 50px; }
        .footer .text-muted { color: #FFC300 !important; }
        
        .subject-text-content { border: 1px solid #ddd; padding: 15px; background-color: #f9f9f9; white-space: pre-wrap; }
    </style>
</head>
<body>
    
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary sticky-top">
        <div class="container">
             <a class="navbar-brand" href="index-1.php">
                <img src="imagenes/escudo.jpg" alt="Logo" class="navbar-logo-img">
             </a>
            <a class="navbar-brand fw-bold" href="#">UEPJCM</a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
                <ul class="navbar-nav align-items-lg-center">
                    <li class="nav-item me-3">
                        <a class="nav-link fw-bold text-warning" href="#seccion-notas">Boletín de Notas</a>
                    </li>
                    <?php if ($is_logged_in): ?>
                        <li class="nav-item me-2">
                            <button class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#adminModal">Administrador</button>
                        </li>
                        <li class="nav-item">
                            <a class="btn btn-danger" href="logout.php">Cerrar Sesión</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="btn btn-outline-light" href="login/1index.php">Ingresa</a>
                        </li>
                    <?php endif; ?> 
                </ul>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <h1>Bienvenidos</h1>
        <h2 class="mb-5">Unidad Educativa Pedro José Carrillo Márquez</h2>

        <div id="seccion-notas" class="mb-5 pt-4">
            <h3 class="text-center mb-4 border-bottom pb-2">Control de Calificaciones</h3>
            
            <?php if ($is_logged_in): ?>
                <div class="row bg-white p-4 rounded shadow-sm border">
                    <div class="col-lg-8">
                        <h4 class="text-primary mb-3">Estudiante: <span class="text-dark"><?php echo htmlspecialchars($_SESSION['user_email']); ?></span></h4>
                        <div class="table-responsive table-notas">
                            <table class="table table-hover text-center">
                                <thead>
                                    <tr>
                                        <th class="text-start">Asignatura</th>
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
                                                $cont = ($nota['lapso_1']>0?1:0) + ($nota['lapso_2']>0?1:0) + ($nota['lapso_3']>0?1:0);
                                                $def = ($cont > 0) ? round($suma / $cont, 1) : 0;
                                            ?>
                                            <tr>
                                                <td class="text-start fw-bold"><?php echo htmlspecialchars($nota['materia_nombre']); ?></td>
                                                <td class="<?php echo ($nota['lapso_1'] >= 10) ? 'lapso-aprobado' : 'lapso-reprobado'; ?>"><?php echo $nota['lapso_1']; ?></td>
                                                <td class="<?php echo ($nota['lapso_2'] >= 10) ? 'lapso-aprobado' : 'lapso-reprobado'; ?>"><?php echo $nota['lapso_2']; ?></td>
                                                <td class="<?php echo ($nota['lapso_3'] >= 10) ? 'lapso-aprobado' : 'lapso-reprobado'; ?>"><?php echo $nota['lapso_3']; ?></td>
                                                <td class="fw-bold <?php echo ($def >= 10) ? 'text-primary' : 'text-danger'; ?>"><?php echo $def; ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td colspan="5">No hay notas cargadas.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="col-lg-4 text-center border-start d-flex flex-column align-items-center justify-content-center">
                        <h5 class="fw-bold text-primary">Boletín Digital</h5>
                        <div class="qr-container my-3">
                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=<?php echo $qr_data; ?>" alt="QR">
                        </div>
                        <p class="small text-muted">Escanea para ver tu reporte oficial.</p>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-info text-center p-4">
                    <h4>Acceso de Estudiantes</h4>
                    <p>Por favor, inicia sesión para visualizar tu boletín de notas y generar tu código QR institucional.</p>
                    <a href="login/1index.php" class="btn btn-primary px-4">Iniciar Sesión</a>
                </div>
            <?php endif; ?>
        </div>

        <div class="row mt-5">
            <?php 
            $materias = [
                'matematicas' => 'Matemáticas', 'biologia' => 'Biología', 'quimica' => 'Química',
                'ingles' => 'Inglés', 'geografia-historia' => 'Geografía e Historia',
                'educacion-ambiental' => 'Educación Ambiental', 'educacion-fisica' => 'Educación Física',
                'grupo-estable' => 'Grupo Estable', 'editorial' => 'Editorial'
            ];
            foreach ($materias as $id => $nombre): ?>
            <div class="col-md-4 mb-4" data-section="<?php echo $id; ?>" data-default-title="<?php echo $nombre; ?>">
                <div class="card h-100">
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title" id="<?php echo $id; ?>-title"><?php echo $nombre; ?></h5>
                        <p class="card-text text-center" id="<?php echo $id; ?>-text">Información y recursos de <?php echo $nombre; ?>.</p>
                        <button class="btn btn-info mt-auto open-subject-modal-btn" data-bs-toggle="modal" data-bs-target="#subjectModal" data-subject-id="<?php echo $id; ?>">Ir a la Materia</button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <footer class="footer">
        <div class="container text-center">
            <span class="text-muted">© 2026 Unidad Educativa Pedro José Carrillo Márquez</span>
        </div>
    </footer>

    <div class="modal fade" id="subjectModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title">Materia: <span id="subject-modal-name"></span></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <h6 class="fw-bold text-primary">Descripción</h6>
                    <div id="subject-text-content" class="subject-text-content mb-4"></div>
                    <h6 class="fw-bold text-primary">Archivos Disponibles</h6>
                    <div class="file-list" id="subject-files-list"></div>
                </div>
            </div>
        </div>
    </div>

    <script src="js/bootstrap.bundle.min.js"></script>
    <script>
        // Lógica para cargar datos de localStorage y manejar modales (Simplificado)
        document.addEventListener('DOMContentLoaded', () => {
            const loadData = () => {
                document.querySelectorAll('[data-section]').forEach(div => {
                    const id = div.getAttribute('data-section');
                    const savedTitle = localStorage.getItem(`title-${id}`);
                    const savedContent = localStorage.getItem(`content-${id}`);
                    if(savedTitle) document.getElementById(`${id}-title`).textContent = savedTitle;
                    if(savedContent) document.getElementById(`${id}-text`).innerHTML = savedContent.replace(/\n/g, '<br>');
                });
            };

            document.querySelectorAll('.open-subject-modal-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const id = this.getAttribute('data-subject-id');
                    document.getElementById('subject-modal-name').textContent = document.getElementById(`${id}-title`).textContent;
                    const content = localStorage.getItem(`content-${id}`) || "No hay descripción.";
                    document.getElementById('subject-text-content').innerHTML = content.replace(/\n/g, '<br>');
                });
            });

            loadData();
        });
    </script>
</body>
</html>