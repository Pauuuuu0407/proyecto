<?php
require '../inc/auth.php';
verificarRol('admin');
require '../conexion.php';

// --- Sesión / timeout ---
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

// Crear aula
if (isset($_POST['crear'])) {
    $nombre = $_POST['nombre'];
    $capacidad = intval($_POST['capacidad']);

    $sql = "INSERT INTO aulas (nombre, capacidad) VALUES ('$nombre', $capacidad)";
    $conn->query($sql);
    header("Location: aulas.php"); exit;
}

// Editar aula
if (isset($_POST['editar'])) {
    $id = intval($_POST['id']);
    $nombre = $conn->real_escape_string($_POST['nombre']);
    $capacidad = intval($_POST['capacidad']);

    $conn->query("UPDATE aulas SET nombre='$nombre', capacidad=$capacidad WHERE id=$id");
    header("Location: aulas.php"); exit;
}

// Eliminar aula
if (isset($_GET['eliminar'])) {
    $id = intval($_GET['eliminar']);
    $conn->query("DELETE FROM aulas WHERE id=$id");
    header("Location: aulas.php"); exit;
}

// Listar aulas
$aulas = $conn->query("SELECT * FROM aulas ORDER BY id ASC");
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Aulas</title>
<link rel="stylesheet" href="../assets/css/estilos.css">
<link rel="shortcut icon" href="../assets/img/menu.png" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="sidebar">
    <div class="login-container text-center mb-3">
        <img src="../assets/img/Logo.png" alt="EduHub" class="logo" width="100">
    </div>
    <div class="menu">
        <a href="admin.php"><i class="fas fa-home"></i> Inicio</a>
        <a href="roles.php"><i class="fas fa-users"></i> Gestión Usuarios</a>
        <a href="inscripciones.php"><i class="fas fa-calendar-check"></i>Inscripciones</a>
        <a href="materias.php"><i class="fas fa-book"></i> Materias</a>
        <a href="clases.php"><i class="fas fa-laptop"></i> Clases</a>
        <a href="aulas.php" class="active"><i class="fas fa-chalkboard"></i> Aula</a>
        <a href="horario.php"><i class="fas fa-clock"></i> Horario</a>
        <a href="resultados.php"><i class="fas fa-chart-line"></i> Resultados</a>
        <a href="asistencia.php"><i class="fas fa-calendar-check"></i> Asistencia</a>
    </div>
    <div class="menu-footer mt-3">
        <a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar sesión</a>
    </div>
</div>

<div class="container-main">
    <div class="page-header">
        <h1>Gestión de Aulas</h1>
    </div>

    <!-- Formulario crear aula -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <form method="POST" class="row g-3">
                <div class="col-md-6">
                    <input type="text" name="nombre" placeholder="Nombre del aula" required class="form-control">
                </div>
                <div class="col-md-6">
                    <input type="number" name="capacidad" placeholder="Capacidad" required class="form-control">
                </div>
                <div class="col-12 text-end mt-3">
                    <button type="submit" name="crear" class="btn btn-primary">Crear aula</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabla aulas -->
    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped align-middle text-center">
                    <thead class="table-primary">
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Capacidad</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($a = $aulas->fetch_assoc()) { ?>
                        <tr>
                            <td class="text-center"><?= $a['id']; ?></td>
                            <td class="text-center"><?= $a['nombre']; ?></td>
                            <td class="text-center"><?= $a['capacidad']; ?></td>
                            <td class="text-center">
                                <div class="d-flex justify-content-center gap-2">
                                    <button 
                                        class="btn btn-sm btn-warning editarBtn"
                                        data-id="<?= $a['id']; ?>"
                                        data-nombre="<?= $a['nombre']; ?>"
                                        data-capacidad="<?= $a['capacidad']; ?>">
                                        <i class="fas fa-edit"></i> Editar
                                    </button>
                                    <a href="?eliminar=<?= $a['id']; ?>" 
                                        onclick="return confirm('¿Eliminar esta aula?')" 
                                        class="btn btn-sm btn-danger">
                                        <i class="fas fa-trash"></i> Eliminar
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal editar aula -->
<div class="modal fade" id="editarModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST">
        <div class="modal-header">
          <h5 class="modal-title">Editar Aula</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="id" id="edit_id">
          <div class="mb-3">
            <label>Nombre</label>
            <input type="text" name="nombre" id="edit_nombre" class="form-control" required>
          </div>
          <div class="mb-3">
            <label>Capacidad</label>
            <input type="number" name="capacidad" id="edit_capacidad" class="form-control" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" name="editar" class="btn btn-success">Guardar cambios</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll(".editarBtn").forEach(btn => {
    btn.addEventListener("click", function(){
        document.getElementById("edit_id").value = this.dataset.id;
        document.getElementById("edit_nombre").value = this.dataset.nombre;
        document.getElementById("edit_capacidad").value = this.dataset.capacidad;
        new bootstrap.Modal(document.getElementById("editarModal")).show();
    });
});
</script>
</body>
</html>
