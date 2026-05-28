<?php
// boletin.php
// 1. Conexión a la base de datos
$servername = "localhost";
$username = "root";
$password = "";
$database = "pediorico";

$enlace = mysqli_connect($servername, $username, $password, $database);

// 2. Obtener el email desde la URL (el QR lo envía así)
$user_email = isset($_GET['email']) ? $_GET['email'] : '';
$notas = [];

if ($enlace && !empty($user_email)) {
    $sql = "SELECT materia_nombre, lapso_1, lapso_2, lapso_3 FROM notas WHERE estudiante_email = ?";
    $stmt = mysqli_prepare($enlace, $sql);
    mysqli_stmt_bind_param($stmt, "s", $user_email);
    mysqli_stmt_execute($stmt);
    $resultado = mysqli_stmt_get_result($stmt);

    while ($fila = mysqli_fetch_assoc($resultado)) {
        $notas[] = $fila;
    }
    mysqli_close($enlace);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Boletín Oficial - UEPJCM</title>
    <link rel="stylesheet" href="estilos/bootstrap.min.css">
    <style>
        .boletin-container {
            max-width: 800px;
            margin: 30px auto;
            padding: 40px;
            border: 2px solid #1E3F66;
            background-color: white;
        }
        .header-boletin {
            border-bottom: 3px double #1E3F66;
            margin-bottom: 20px;
            padding-bottom: 10px;
        }
        @media print {
            .no-print { display: none; }
            body { background-color: white; }
            .boletin-container { border: none; }
        }
    </style>
</head>
<body class="bg-light">

<div class="container no-print text-center my-4">
    <button onclick="window.print()" class="btn btn-primary">Imprimir Boletín / Guardar PDF</button>
    <a href="index.php" class="btn btn-secondary">Volver al Portal</a>
</div>

<div class="boletin-container shadow">
    <div class="header-boletin d-flex align-items-center">
        <img src="imagenes/escudo.jpg" width="80" alt="Escudo">
        <div class="ms-4">
            <h4 class="mb-0">U.E. PEDRO JOSÉ CARRILLO MÁRQUEZ</h4>
            <p class="text-muted mb-0">Reporte Académico Oficial - Período 2025-2026</p>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-6">
            <strong>Estudiante:</strong> <?php echo htmlspecialchars($user_email); ?><br>
            <strong>Estado:</strong> Regular
        </div>
        <div class="col-6 text-end">
            <strong>Fecha de emisión:</strong> <?php echo date('d/m/Y'); ?>
        </div>
    </div>

    <table class="table table-bordered border-dark text-center">
        <thead class="table-light">
            <tr>
                <th class="text-start">Asignatura</th>
                <th>1er Lapso</th>
                <th>2do Lapso</th>
                <th>3er Lapso</th>
                <th>Promedio</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($notas)): ?>
                <?php foreach ($notas as $n): 
                    $suma = $n['lapso_1'] + $n['lapso_2'] + $n['lapso_3'];
                    $cont = ($n['lapso_1']>0?1:0) + ($n['lapso_2']>0?1:0) + ($n['lapso_3']>0?1:0);
                    $def = ($cont > 0) ? round($suma / $cont, 1) : 0;
                ?>
                    <tr>
                        <td class="text-start fw-bold"><?php echo htmlspecialchars($n['materia_nombre']); ?></td>
                        <td><?php echo $n['lapso_1']; ?></td>
                        <td><?php echo $n['lapso_2']; ?></td>
                        <td><?php echo $n['lapso_3']; ?></td>
                        <td class="fw-bold"><?php echo $def; ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="5">No se encontraron registros.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="mt-5 row text-center">
        <div class="col-6">
            <div style="border-top: 1px solid black; width: 200px; margin: 0 auto; margin-top: 50px;">
                Firma del Plantel
            </div>
        </div>
        <div class="col-6">
            <div style="border-top: 1px solid black; width: 200px; margin: 0 auto; margin-top: 50px;">
                Sello Institucional
            </div>
        </div>
    </div>
</div>

</body>
</html>