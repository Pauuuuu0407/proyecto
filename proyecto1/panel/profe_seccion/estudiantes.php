<?php
session_start();
require '../../conexion.php';

// Validar que el usuario es profesor
if (!isset($_SESSION['id']) || $_SESSION['rol'] !== 'profesor') {
    header("Location: ../../login.php?timeout=0");
    exit();
}

$profesor_id = $_SESSION['id'];

// Consulta de estudiantes de las clases del profesor (sin email porque no existe en tu DB)
$sql = "SELECT u.id, u.nombre, m.nombre AS materia, c.nombre AS clase
        FROM inscripciones i
        JOIN usuarios u ON i.estudiante_id = u.id
        JOIN clases c ON i.clase_id = c.id
        JOIN materias m ON c.materia_id = m.id
        WHERE m.profesor_id = $profesor_id";

$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Estudiantes</title>
<link rel="stylesheet" href="../../assets/css/estilos.css">
<link rel="shortcut icon" href="../../assets/img/menu.png" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
.sidebar { width:220px; background:#f9f9f9; height:100vh; position:fixed; padding:20px; border-right:1px solid #ddd; }
.sidebar a { color:#333; display:block; margin:10px 0; text-decoration:none; }
.sidebar a.active { background:#1abc9c; color:#fff; padding:5px 10px; border-radius:4px; }
.container-main { margin-left:240px; padding:20px; }
</style>
</head>
<body>
<!-- SIDEBAR -->
<div class="sidebar">
    <div class="login-container text-center mb-3">
        <img src="../../assets/img/Logo.png" alt="EduHub" class="logo" width="100">
    </div>
    <div class="menu">
        <a href="../profesor.php"><i class="fas fa-home"></i> Inicio</a>
        <a href="clases.php"><i class="fas fa-laptop"></i> Clases</a>
        <a href="estudiantes.php" class="active"><i class="fas fa-user-graduate"></i> Estudiantes</a>
        <a href="asistencia.php"><i class="fas fa-calendar-check"></i> Asistencia</a>
        <a href="notas.php"><i class="fas fa-book"></i> Notas</a>
    </div>
    <div class="menu-footer mt-3">
        <a href="../../logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar sesión</a>
    </div>
</div>

<!-- MAIN -->
<div class="container-main">
    <h2 class="mb-4">Lista de Estudiantes</h2>

    <table class="table table-striped">
        <thead class="table-dark">
            <tr>
                <th>ID</th>
                <th>Nombre</th>
                <th>Materia</th>
                <th>Clase</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= $row['id']; ?></td>
                    <td><?= $row['nombre']; ?></td>
                    <td><?= $row['materia']; ?></td>
                    <td><?= $row['clase']; ?></td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="4">No hay estudiantes registrados en tus clases.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
</body>
</html>
