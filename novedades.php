<?php
ob_start();

// Forzar a que la cookie de sesión viva en toda la raíz del servidor local
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'domain' => '', // Lo dejamos en blanco para localhost
    'secure' => false, // Cambiar a true si usas HTTPS
    'httponly' => true, // Evita que el navegador la borre por error
    'samesite' => 'Lax' // Permite enviar la cookie al cambiar de página
]);

// Iniciar sesión de forma segura
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$is_logged_in = isset($_SESSION['loggedin']) && $_SESSION['loggedin'] == true;
$user_role = isset($_SESSION['user_role']) ? $_SESSION['user_role'] : null;
$is_admin = $is_logged_in && $user_role === 'admin';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Novedades | UEPJCM</title>
    <link rel="stylesheet" href="estilos/bootstrap.min.css">
    <link rel="icon" type="image/jpeg" href="imagenes/escudo.jpg">
    <style>
        /* --- ESTILOS INSTITUCIONALES (Heredados del Index) --- */
        body {
            background-color: #F8F9FA; 
            font-family: 'Arial', sans-serif; 
            color: #333;
        }

        h1, h2, h3 { color: #1E3F66; font-weight: 700; }

        .navbar.bg-primary { background-color: #1E3F66 !important; }
        .navbar-logo-img { height: 40px; width: auto; margin-right: 10px; vertical-align: middle; }

        .navbar .btn-warning {
            background-color: #FFC300;
            border-color: #FFC300;
            color: #1E3F66;
            font-weight: 600;
        }
        .navbar .btn-warning:hover { background-color: #e6b000; border-color: #e6b000; }

        .header-banner {
            background: linear-gradient(135deg, #0F6CBF 0%, #021B79 100%);
            padding: 40px 0;
            color: white;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
        }

        /* Estilos específicos para la tabla de notas */
        .table-notas { border-radius: 10px; overflow: hidden; box-shadow: 0 4px 10px rgba(0,0,0,0.05); }
        .table-notas thead { background-color: #1E3F66; color: #FFC300; }
        .table-notas th, .table-notas td { vertical-align: middle; text-align: center; }
        .lapso-aprobado { color: #198754; font-weight: bold; }
        .lapso-reprobado { color: #dc3545; font-weight: bold; }

        /* Estilos del QR */
        .qr-container {
            background: #fff;
            padding: 20px;
            border-radius: 15px;
            border: 2px dashed #0F6CBF;
            display: inline-block;
        }

        .footer { background-color: #1E3F66 !important; color: #FFC300; padding: 25px 0; margin-top: 50px; }
    </style>
</head>
<body>
    <div style="background: red; color: white; padding: 10px; text-align: center; position: relative; z-index: 9999;">
        ID DE SESIÓN: <strong><?php echo session_id(); ?></strong> | LOGUEADO: <strong><?php echo $is_logged_in ? 'SÍ' : 'NO'; ?></strong>
    </div>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary sticky-top">
        <div class="container-fluid container">
             <a class="navbar-brand" href="index-1.php">
              <img src="imagenes/escudo.jpg" alt="Logo UEPJCM" class="navbar-logo-img">
             </a>
            <a class="navbar-brand fw-bold" href="index-1.php">UEPJCM</a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
                <ul class="navbar-nav align-items-lg-center">
                    
                    <li class="nav-item me-2">
                        <a class="nav-link fw-bold text-white" href="index-1.php">Inicio</a>
                    </li>

                    <li class="nav-item me-3">
                        <a class="nav-link fw-bold text-warning active" href="#">Novedades</a>
                    </li>
                    
                    <?php if ($is_admin): ?>
                        <li class="nav-item me-2 mb-2 mb-lg-0">
                            <button type="button" class="btn btn-warning">Administrador</button>
                        </li>
                        <li class="nav-item">
                            <a class="btn btn-danger" href="logout.php">Cerrar Sesión</a>
                        </li>
                    <?php elseif ($is_logged_in): ?>
                        <li class="nav-item">
                            <a class="btn btn-danger" href="logout.php">Cerrar Sesión</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item me-2 mb-2 mb-lg-0">
                            <a class="btn btn-outline-light" href="login/1index.php">Ingresa</a>
                        </li>
                    <?php endif; ?> 
                </ul>
            </div>
        </div>
    </nav>

    <section class="header-banner text-center">
        <div class="container">
            <h1 class="display-5 fw-bold text-white mb-2">Cartelera Virtual</h1>
            <p class="lead text-light mb-0">Entérate de las últimas noticias y consulta el rendimiento académico.</p>
        </div>
    </section>

    <div class="container my-5">
        
        <h2 class="mb-4 border-bottom pb-2 border-warning">Últimas Novedades</h2>
        <div class="row mb-5">
            <div class="col-md-4 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <span class="badge bg-danger mb-2">Importante</span>
                        <h5 class="card-title text-primary">Inscripciones Nuevo Año Escolar</h5>
                        <p class="card-text text-muted">A partir del 15 de julio inicia el proceso de actualización de datos e inscripciones para el periodo 2026-2027.</p>
                    </div>
                    <div class="card-footer bg-white border-top-0">
                        <small class="text-muted">Publicado: 10 Mayo 2026</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <span class="badge bg-success mb-2">Académico</span>
                        <h5 class="card-title text-primary">Feria de Ciencias y Tecnología</h5>
                        <p class="card-text text-muted">Los estudiantes del 3er trayecto presentarán sus proyectos de Informática y bases de datos este viernes en el auditorio.</p>
                    </div>
                    <div class="card-footer bg-white border-top-0">
                        <small class="text-muted">Publicado: 05 Mayo 2026</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <span class="badge bg-info mb-2 text-dark">Comunidad</span>
                        <h5 class="card-title text-primary">Reunión de Representantes</h5>
                        <p class="card-text text-muted">Convocatoria oficial para la entrega de boletines y discusión del rendimiento del segundo lapso.</p>
                    </div>
                    <div class="card-footer bg-white border-top-0">
                        <small class="text-muted">Publicado: 01 Mayo 2026</small>
                    </div>
                </div>
            </div>
        </div>

        <h2 class="mb-4 border-bottom pb-2 border-warning">Consulta de Calificaciones</h2>
        
        <?php if ($is_logged_in): ?>
            <div class="row bg-white p-4 rounded shadow-sm border">
                <div class="col-lg-8 mb-4 mb-lg-0">
                    <h4 class="text-primary mb-3">Estudiante: <span class="text-dark"><?php echo $student_name; ?></span></h4>
                    
                    <div class="table-responsive table-notas">
                        <table class="table table-hover mb-0">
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
                                <tr>
                                    <td class="text-start fw-bold">Matemáticas</td>
                                    <td class="lapso-aprobado">16</td>
                                    <td class="lapso-aprobado">15</td>
                                    <td class="text-muted">-</td>
                                    <td class="text-muted">En progreso</td>
                                </tr>
                                <tr>
                                    <td class="text-start fw-bold">Física</td>
                                    <td class="lapso-aprobado">14</td>
                                    <td class="lapso-reprobado">09</td>
                                    <td class="text-muted">-</td>
                                    <td class="text-muted">En progreso</td>
                                </tr>
                                <tr>
                                    <td class="text-start fw-bold">Informática</td>
                                    <td class="lapso-aprobado">19</td>
                                    <td class="lapso-aprobado">20</td>
                                    <td class="text-muted">-</td>
                                    <td class="text-muted">En progreso</td>
                                </tr>
                                <tr>
                                    <td class="text-start fw-bold">Inglés</td>
                                    <td class="lapso-aprobado">17</td>
                                    <td class="lapso-aprobado">18</td>
                                    <td class="text-muted">-</td>
                                    <td class="text-muted">En progreso</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <div class="col-lg-4 d-flex flex-column align-items-center justify-content-center text-center border-start">
                    <h5 class="fw-bold text-primary mb-3">Boletín Digital</h5>
                    <div class="qr-container shadow-sm mb-3">
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=<?php echo $qr_data; ?>" alt="Código QR Calificaciones" class="img-fluid">
                    </div>
                    <p class="text-muted small px-3">Escanea este código con tu teléfono para descargar el boletín oficial certificado en formato PDF.</p>
                    <button class="btn btn-outline-primary btn-sm mt-2">Descargar PDF Directo</button>
                </div>
            </div>

        <?php else: ?>
            <div class="alert alert-warning text-center p-5 rounded shadow-sm" role="alert">
                <h4 class="alert-heading fw-bold mb-3">Acceso Restringido</h4>
                <p>Las calificaciones y boletines son información privada. Para consultar tus notas por lapso y generar tu código QR, debes iniciar sesión en la plataforma.</p>
                <hr>
                <a href="login/1index.php" class="btn btn-primary mt-2 px-4 fw-bold">Ingresar al Sistema</a>
            </div>
        <?php endif; ?>

    </div>

    <footer class="footer mt-auto text-center">
        <div class="container">
            <span>© 2026 Unidad Educativa Pedro José Carrillo Márquez | Sistema de Gestión Escolar</span>
        </div>
    </footer>

    <script src="js/bootstrap.bundle.min.js"></script>
</body>
</html>