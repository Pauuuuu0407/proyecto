<?php
require '../../inc/auth.php'; // asegúrate que este archivo maneja bien la sesión
require '../../conexion.php';

if (!isset($_SESSION)) {
    session_start();
}

// ================== Capturar ID del profesor ==================
if (isset($_SESSION['id'])) {
    $profesor_id = intval($_SESSION['id']);
} elseif (isset($_SESSION['usuario']['id'])) {
    $profesor_id = intval($_SESSION['usuario']['id']);
} else {
    die("Error: no se encontró el ID del profesor en la sesión.");
}

// ================== Consulta ==================
$sql = "SELECT c.id, c.nombre, m.nombre AS materia 
        FROM clases c
        JOIN materias m ON c.materia_id = m.id
        WHERE m.profesor_id = $profesor_id";

$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Mis Clases</title>
    <link rel="stylesheet" href="../../assets/css/estilos.css">
    <link rel="shortcut icon" href="../../assets/img/menu.png" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        /* Sidebar */
        .sidebar {
            width:220px; background:#f9f9f9; height:100vh;
            position:fixed; padding:20px; border-right:1px solid #e0e0e0;
        }
        .sidebar a { color:#333; display:block; margin:10px 0; text-decoration:none; }
        .sidebar a.active { background:#1abc9c; padding:5px 10px; border-radius:4px; color:#fff; }
        .container-main { margin-left:240px; padding:20px; }
        .table-container { background:#fff; padding:20px; border-radius:8px;
            box-shadow:0 2px 5px rgba(0,0,0,0.1); }
    </style>
</head>
<body>
<div class="sidebar">
    <div class="login-container text-center mb-3">
        <img src="../../assets/img/Logo.png" alt="EduHub" class="logo" width="100">
    </div>
    <div class="menu">
        <a href="../profesor.php"><i class="fas fa-home"></i> Inicio</a>
        <a href="clases.php" class="active"><i class="fas fa-laptop"></i> Clases</a>
        <a href="estudiantes.php"><i class="fas fa-user-graduate"></i> Estudiantes</a>
        <a href="asistencia.php"><i class="fas fa-calendar-check"></i> Asistencia</a>
        <a href="notas.php"><i class="fas fa-book"></i> Notas</a>
    </div>
    <div class="menu-footer mt-3">
        <a href="../../logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar sesión</a>
    </div>
</div>

<!-- ========== CONTENIDO ========== -->
<div class="container-main">
    <h2 class="mb-4"><i class="fas fa-book"></i> Mis Clases</h2>
    <div class="table-container">
        <table class="table table-bordered table-striped">
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Nombre</th>
                    <th>Materia</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()) { ?>
                    <tr>
                        <td><?= $row['id']; ?></td>
                        <td><?= $row['nombre']; ?></td>
                        <td><?= $row['materia']; ?></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
