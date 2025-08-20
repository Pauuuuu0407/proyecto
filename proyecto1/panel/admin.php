<?php
require '../inc/auth.php';
verificarRol('admin');
require '../conexion.php';

// --- Sesión / timeout (igual que lo tenías) ---
$tiempoInactividad = 300;
if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > $tiempoInactividad)) {
    session_unset();
    session_destroy();
    header("Location: ../login.php?timeout=1");
    exit();
}
$_SESSION['LAST_ACTIVITY'] = time();

if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

require '../conexion.php';

// --- Contadores (dinámicos) ---
$cont = [
    'usuarios'     => 0,
    'estudiantes'  => 0,
    'profesores'   => 0,
    'materias'     => 0,
];
try {
    if ($r = $conn->query("SELECT COUNT(*) c FROM usuarios"))                   $cont['usuarios'] = (int)$r->fetch_assoc()['c'];
    if ($r = $conn->query("SELECT COUNT(*) c FROM usuarios WHERE rol='estudiante'")) $cont['estudiantes'] = (int)$r->fetch_assoc()['c'];
    if ($r = $conn->query("SELECT COUNT(*) c FROM usuarios WHERE rol='profesor'"))   $cont['profesores']  = (int)$r->fetch_assoc()['c'];
    if ($r = $conn->query("SELECT COUNT(*) c FROM materias"))                   $cont['materias']    = (int)$r->fetch_assoc()['c'];
} catch (\Throwable $e) { /* silencioso para no romper la vista */ }

// --- Últimos estudiantes (dinámico si existe la tabla/roles) ---
$ultimosEst = [];
if ($res = $conn->query("SELECT id, nombre, usuario FROM usuarios WHERE rol='estudiante' ORDER BY id DESC LIMIT 5")) {
    while ($row = $res->fetch_assoc()) { $ultimosEst[] = $row; }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Administrador</title>
<link rel="stylesheet" href="../assets/css/estilos.css">
<link rel="shortcut icon" href="../assets/img/menu.png" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<!-- ========== SIDEBAR (sin include, tal cual integrado) ========== -->
<div class="sidebar">
    <div class="login-container text-center mb-3">
        <img src="../assets/img/Logo.png" alt="EduHub" class="logo" width="100">
    </div>
    <div class="menu">
        <a href="admin.php" class="active"><i class="fas fa-home"></i>Inicio</a>
        <a href="roles.php"><i class="fas fa-chalkboard-teacher"></i>Gestión Usuarios</a>
        <a href="inscripciones.php"><i class="fas fa-calendar-check"></i>Inscripciones</a>
        <a href="materias.php"><i class="fas fa-book"></i>Materias</a>
        <a href="clases.php"><i class="fas fa-laptop"></i>Clases</a>
        <a href="aulas.php"><i class="fas fa-chalkboard"></i>Aula</a>
        <a href="horario.php"><i class="fas fa-clock"></i>Horario</a>
        <a href="resultados.php"><i class="fas fa-chart-line"></i>Resultados</a>
        <a href="asistencia.php"><i class="fas fa-calendar-check"></i>Asistencia</a>
    </div>
    <div class="menu-footer mt-3">
        <a href="../logout.php"><i class="fas fa-sign-out-alt"></i>Cerrar sesión</a>
    </div>
</div>

<!-- ========== CONTENIDO CENTRAL (nuevo dashboard) ========== -->
<div class="container-main">

    <!-- Encabezado -->
    <div class="page-header">
        <h1>📊 Panel de Administración</h1>
        <p class="mb-0 text-muted">Hola, <?= htmlspecialchars($_SESSION['nombre'] ?? 'Administrador'); ?>. Aquí tienes un resumen general del sistema.</p>
    </div>

    <!-- Resumen con métricas -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="icon icon-green"><i class="fa-solid fa-user-graduate"></i></div>
            <div>
                <p class="label">Estudiantes</p>
                <p class="value"><?= number_format($cont['estudiantes']); ?></p>
            </div>
        </div>
        <div class="stat-card">
            <div class="icon icon-purple"><i class="fa-solid fa-person-chalkboard"></i></div>
            <div>
                <p class="label">Profesores</p>
                <p class="value"><?= number_format($cont['profesores']); ?></p>
            </div>
        </div>
        <div class="stat-card">
            <div class="icon icon-blue"><i class="fa-solid fa-book"></i></div>
            <div>
                <p class="label">Materias</p>
                <p class="value"><?= number_format($cont['materias']); ?></p>
            </div>
        </div>
        <div class="stat-card">
            <div class="icon icon-orange"><i class="fa-solid fa-users"></i></div>
            <div>
                <p class="label">Usuarios Totales</p>
                <p class="value"><?= number_format($cont['usuarios']); ?></p>
            </div>
        </div>
    </div>

    <!-- Dos columnas: últimos estudiantes + avisos -->
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card-panel">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h5 class="mb-0">👩‍🎓 Últimos estudiantes registrados</h5>
                    <a href="roles.php" class="btn btn-sm btn-primary">Ver todos</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-modern">
                        <thead>
                            <tr>
                                <th style="width:80px">ID</th>
                                <th>Nombre</th>
                                <th>Usuario</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (count($ultimosEst)): ?>
                            <?php foreach ($ultimosEst as $e): ?>
                                <tr>
                                    <td><?= (int)$e['id']; ?></td>
                                    <td><?= htmlspecialchars($e['nombre']); ?></td>
                                    <td><?= htmlspecialchars($e['usuario']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="3" class="text-muted">No hay estudiantes recientes.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card-panel mb-3">
                <h5 class="mb-2">📅 Próximos eventos</h5>
                <ul class="notice-list list-unstyled mb-0">
                    <li>Examen de Matemáticas — 20/08</li>
                    <li>Reunión de Docentes — 22/08</li>
                    <li>Inicio de Inscripciones — 01/09</li>
                </ul>
            </div>

            <div class="card-panel">
                <h5 class="mb-2">ℹ️ Notas rápidas</h5>
                <p class="mb-2 text-muted">Recuerda actualizar los horarios y verificar la asistencia semanal.</p>
                <a href="horario.php" class="btn btn-outline-primary btn-sm">Ir a Horarios</a>
            </div>
        </div>
    </div>

</div>
</body>
</html>
