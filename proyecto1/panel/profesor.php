<?php
session_start();
require '../conexion.php';   // 🔹 Corregido: estaba ../../
require '../inc/auth.php';   // 🔹 Corregido: estaba ../../

// --- Verificar rol ---
verificarRol('profesor'); // Asegura que solo profesores accedan

// --- Timeout / inactividad ---
$tiempoInactividad = 300; // 5 minutos
if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > $tiempoInactividad)) {
    session_unset();
    session_destroy();
    header("Location: ../login.php?timeout=1");
    exit();
}
$_SESSION['LAST_ACTIVITY'] = time();

// --- Validar sesión segura ---
$profesor_id = $_SESSION['id'] ?? null;
$nombre = $_SESSION['usuario'] ?? 'Profesor';
$rol = $_SESSION['rol'] ?? '';

if (!$profesor_id || $rol != 'profesor') {
    header("Location: ../login.php");
    exit();
}

// --- Contadores dinámicos ---
$cont = [
    'clases'      => 0,
    'estudiantes' => 0,
    'asistencias' => 0,
    'notas'       => 0,
];

try {
    if ($r = $conn->query("SELECT COUNT(*) c FROM clases WHERE profesor_id='$profesor_id'")) $cont['clases'] = (int)$r->fetch_assoc()['c'];
    if ($r = $conn->query("SELECT COUNT(*) c FROM estudiantes e JOIN clases c2 ON e.clase_id=c2.id WHERE c2.profesor_id='$profesor_id'")) $cont['estudiantes'] = (int)$r->fetch_assoc()['c'];
    if ($r = $conn->query("SELECT COUNT(*) c FROM asistencia a JOIN clases c3 ON a.clase_id=c3.id WHERE c3.profesor_id='$profesor_id'")) $cont['asistencias'] = (int)$r->fetch_assoc()['c'];
    if ($r = $conn->query("SELECT COUNT(*) c FROM notas n JOIN clases c4 ON n.clase_id=c4.id WHERE c4.profesor_id='$profesor_id'")) $cont['notas'] = (int)$r->fetch_assoc()['c'];
} catch (\Throwable $e) { /* ignorar errores de BD */ }

// --- Últimos estudiantes ---
$ultimosEst = [];
try {
    if ($res = $conn->query("SELECT e.id, e.nombre, e.apellido 
                              FROM estudiantes e 
                              JOIN clases c ON e.clase_id=c.id 
                              WHERE c.profesor_id='$profesor_id' 
                              ORDER BY e.id DESC LIMIT 5")) {
        while ($row = $res->fetch_assoc()) { $ultimosEst[] = $row; }
    }
} catch (\Throwable $e) { /* ignorar si tabla no existe */ }

?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Profesor</title>
<link rel="stylesheet" href="../assets/css/estilos.css">
<link rel="shortcut icon" href="../assets/img/menu.png" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
/* Sidebar */
.sidebar { width:220px; background:#f9f9f9; color:#fff; height:100vh; position:fixed; padding:20px; }
.sidebar a { color:#fff; display:block; margin:10px 0; text-decoration:none; }
.sidebar a.active { background:#1abc9c; padding:5px 10px; border-radius:4px; }
.container-main { margin-left:240px; padding:20px; }
.stats-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:15px; margin-bottom:20px; }
.stat-card { background:#fff; padding:15px; border-radius:8px; display:flex; align-items:center; gap:10px; box-shadow:0 2px 5px rgba(0,0,0,0.1); }
.stat-card .icon { font-size:24px; }
.icon-green { color:#27ae60; }
.icon-blue { color:#2980b9; }
.icon-orange { color:#e67e22; }
.icon-purple { color:#8e44ad; }
.card-panel { background:#fff; padding:15px; border-radius:8px; box-shadow:0 2px 5px rgba(0,0,0,0.1); }
.notice-list li { margin-bottom:5px; }
</style>
</head>
<body>
<div class="sidebar">
    <div class="login-container text-center mb-3">
        <img src="../assets/img/Logo.png" alt="EduHub" class="logo" width="100">
    </div>
    <div class="menu">
        <a href="profesor.php" class="active"><i class="fas fa-home"></i>Inicio</a>
        <a href="profe_seccion/clases.php"><i class="fas fa-laptop"></i>Clases</a>
        <a href="profe_seccion/estudiantes.php"><i class="fas fa-user-graduate"></i>Estudiantes</a>
        <a href="profe_seccion/asistencia.php"><i class="fas fa-calendar-check"></i>Asistencia</a>
        <a href="profe_seccion/notas.php"><i class="fas fa-book"></i>Notas</a>
    </div>
    <div class="menu-footer mt-3">
        <a href="../logout.php"><i class="fas fa-sign-out-alt"></i>Cerrar sesión</a>
    </div>
</div>

<!-- CONTENIDO -->
<div class="container-main">
    <div class="page-header">
        <h1>📊 Panel del Profesor</h1>
        <p class="text-muted">Hola, <?= htmlspecialchars($nombre); ?>. Resumen de tu actividad.</p>
    </div>

    <!-- MÉTRICAS -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="icon icon-green"><i class="fa-solid fa-laptop"></i></div>
            <div><p class="label">Clases</p><p class="value"><?= $cont['clases']; ?></p></div>
        </div>
        <div class="stat-card">
            <div class="icon icon-purple"><i class="fa-solid fa-user-graduate"></i></div>
            <div><p class="label">Estudiantes</p><p class="value"><?= $cont['estudiantes']; ?></p></div>
        </div>
        <div class="stat-card">
            <div class="icon icon-blue"><i class="fa-solid fa-calendar-check"></i></div>
            <div><p class="label">Asistencias</p><p class="value"><?= $cont['asistencias']; ?></p></div>
        </div>
        <div class="stat-card">
            <div class="icon icon-orange"><i class="fa-solid fa-book"></i></div>
            <div><p class="label">Notas</p><p class="value"><?= $cont['notas']; ?></p></div>
        </div>
    </div>

    <!-- Últimos estudiantes -->
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card-panel">
                <h5>👩‍🎓 Últimos estudiantes</h5>
                <div class="table-responsive">
                    <table class="table table-modern">
                        <thead><tr><th>ID</th><th>Nombre</th></tr></thead>
                        <tbody>
                        <?php if (count($ultimosEst)): ?>
                            <?php foreach ($ultimosEst as $e): ?>
                                <tr>
                                    <td><?= (int)$e['id']; ?></td>
                                    <td><?= htmlspecialchars($e['nombre'].' '.$e['apellido']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="2" class="text-muted">No hay estudiantes recientes.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card-panel mb-3">
                <h5>📅 Próximos eventos</h5>
                <ul class="notice-list list-unstyled mb-0">
                    <li>Examen de Matemáticas — 20/08</li>
                    <li>Reunión de Docentes — 22/08</li>
                    <li>Inicio de Inscripciones — 01/09</li>
                </ul>
            </div>
        </div>
    </div>
</div>

</body>
</html>
