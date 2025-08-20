<?php
session_start();
require '../conexion.php';
require '../inc/auth.php';

// --- Verificar rol ---
verificarRol('estudiante'); 

// --- Timeout / inactividad ---
$tiempoInactividad = 300; // 5 minutos
if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > $tiempoInactividad)) {
    session_unset();
    session_destroy();
    header("Location: ../login.php?timeout=1");
    exit();
}
$_SESSION['LAST_ACTIVITY'] = time();

// --- Datos de sesión ---
$estudiante_id = $_SESSION['id'] ?? null;
$nombre = $_SESSION['usuario'] ?? 'Estudiante';
$rol = $_SESSION['rol'] ?? '';

if (!$estudiante_id || $rol != 'estudiante') {
    header("Location: ../login.php");
    exit();
}

// --- Consultar clases del estudiante ---
$clases = [];
try {
    $sql = "SELECT c.id, c.nombre, c.descripcion 
            FROM clases c
            JOIN estudiantes e ON e.clase_id = c.id
            WHERE e.id = '$estudiante_id'";
    if ($res = $conn->query($sql)) {
        while ($row = $res->fetch_assoc()) $clases[] = $row;
    }
} catch (\Throwable $e) {}

// --- Consultar notas del estudiante ---
$notas = [];
try {
    $sql = "SELECT n.id, c.nombre AS clase, n.nota 
            FROM notas n
            JOIN clases c ON n.clase_id = c.id
            WHERE n.estudiante_id = '$estudiante_id'";
    if ($res = $conn->query($sql)) {
        while ($row = $res->fetch_assoc()) $notas[] = $row;
    }
} catch (\Throwable $e) {}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Estudiante</title>
<link rel="stylesheet" href="../assets/css/estilos.css">
<link rel="shortcut icon" href="../assets/img/menu.png" />
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
.sidebar { width:220px; background:#f9f9f9; height:100vh; position:fixed; padding:20px; }
.sidebar a { color:#333; display:block; margin:10px 0; text-decoration:none; }
.sidebar a.active { background:#1abc9c; color:#fff; padding:5px 10px; border-radius:4px; }
.container-main { margin-left:240px; padding:20px; }
.card-panel { background:#fff; padding:15px; border-radius:8px; box-shadow:0 2px 5px rgba(0,0,0,0.1); margin-bottom:20px; }
</style>
</head>
<body>
<!-- SIDEBAR -->
<div class="sidebar">
    <div class="login-container text-center mb-3">
        <img src="../assets/img/Logo.png" alt="EduHub" width="100">
    </div>
    <div class="menu">
        <a href="estudiante.php" class="active"><i class="fas fa-home"></i> Inicio</a>
        <a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar sesión</a>
    </div>
</div>

<!-- CONTENIDO -->
<div class="container-main">
    <h1>🎓 Panel del Estudiante</h1>
    <p class="text-muted">Bienvenido, <?= htmlspecialchars($nombre); ?>. Aquí puedes consultar tus clases y notas.</p>

    <!-- Clases -->
    <div class="card-panel">
        <h5>📚 Mis Clases</h5>
        <div class="table-responsive">
            <table class="table table-striped">
                <thead><tr><th>ID</th><th>Nombre</th><th>Descripción</th></tr></thead>
                <tbody>
                <?php if (count($clases)): ?>
                    <?php foreach ($clases as $c): ?>
                        <tr>
                            <td><?= (int)$c['id']; ?></td>
                            <td><?= htmlspecialchars($c['nombre']); ?></td>
                            <td><?= htmlspecialchars($c['descripcion']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="3" class="text-muted">No estás inscrito en ninguna clase.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Notas -->
    <div class="card-panel">
        <h5>📝 Mis Notas</h5>
        <div class="table-responsive">
            <table class="table table-striped">
                <thead><tr><th>ID</th><th>Clase</th><th>Nota</th><th>Estado</th></tr></thead>
                <tbody>
                <?php if (count($notas)): ?>
                    <?php foreach ($notas as $n): ?>
                        <tr>
                            <td><?= (int)$n['id']; ?></td>
                            <td><?= htmlspecialchars($n['clase']); ?></td>
                            <td><?= (float)$n['nota']; ?></td>
                            <td>
                                <?php if ($n['nota'] >= 3): ?>
                                    <span class="badge bg-success">Aprobado</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Reprobado</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="4" class="text-muted">No tienes notas registradas.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>
