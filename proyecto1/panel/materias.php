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

// Crear materia
if (isset($_POST['crear'])) {
    $nombre = $_POST['nombre'];
    $descripcion = $_POST['descripcion'];
    $profesor_id = $_POST['profesor_id'];

    $sql = "INSERT INTO materias (nombre, descripcion, profesor_id) VALUES ('$nombre', '$descripcion', '$profesor_id')";
    $conn->query($sql);
    header("Location: materias.php"); exit;
}

// Editar materia
if (isset($_POST['editar'])) {
    $id = intval($_POST['id']);
    $nombre = $conn->real_escape_string($_POST['nombre']);
    $descripcion = $conn->real_escape_string($_POST['descripcion']);
    $profesor_id = intval($_POST['profesor_id']);

    $conn->query("UPDATE materias SET nombre='$nombre', descripcion='$descripcion', profesor_id=$profesor_id WHERE id=$id");
    header("Location: materias.php"); exit;
}

// Eliminar materia
if (isset($_GET['eliminar'])) {
    $id = intval($_GET['eliminar']);
    $conn->query("DELETE FROM materias WHERE id=$id");
    header("Location: materias.php"); exit;
}

// Consulta materias
$materias = $conn->query("SELECT m.id, m.nombre, m.descripcion, u.nombre AS profesor 
                          FROM materias m 
                          LEFT JOIN usuarios u ON m.profesor_id = u.id 
                          ORDER BY m.id ASC");

// Consulta profesores
$profesores = $conn->query("SELECT id, nombre FROM usuarios WHERE rol='profesor'");
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Materias</title>
<link rel="stylesheet" href="../assets/css/estilos.css">
<link rel="shortcut icon" href="../assets/img/menu.png" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<!-- ========== SIDEBAR ========== -->
<div class="sidebar">
    <div class="login-container text-center mb-3">
        <img src="../assets/img/Logo.png" alt="EduHub" class="logo" width="100">
    </div>
    <div class="menu">
        <a href="admin.php"><i class="fas fa-home"></i> Inicio</a>
        <a href="roles.php"><i class="fas fa-chalkboard-teacher"></i> Gestión Usuarios</a>
        <a href="inscripciones.php"><i class="fas fa-calendar-check"></i>Inscripciones</a>
        <a href="materias.php" class="active"><i class="fas fa-book"></i> Materias</a>
        <a href="clases.php"><i class="fas fa-laptop"></i> Clases</a>
        <a href="aulas.php"><i class="fas fa-chalkboard"></i> Aula</a>
        <a href="horario.php"><i class="fas fa-clock"></i> Horario</a>
        <a href="resultados.php"><i class="fas fa-chart-line"></i> Resultados</a>
        <a href="asistencia.php"><i class="fas fa-calendar-check"></i> Asistencia</a>
    </div>
    <div class="menu-footer mt-3">
        <a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar sesión</a>
    </div>
</div>

<!-- ========== CONTENIDO ========== -->
<div class="container-main">

    <!-- Encabezado -->
    <div class="page-header">
        <h1>Gestión de Materias</h1>
    </div>

    <!-- Formulario crear materia -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <form method="POST" class="row g-3">
                <div class="col-md-3">
                    <input type="text" name="nombre" placeholder="Nombre de la materia" required class="form-control">
                </div>
                <div class="col-md-4">
                    <input type="text" name="descripcion" placeholder="Descripción" required class="form-control">
                </div>
                <div class="col-md-3">
                    <select name="profesor_id" required class="form-select">
                        <option value="">Seleccione profesor</option>
                        <?php while($p = $profesores->fetch_assoc()) { ?>
                            <option value="<?= $p['id']; ?>"><?= $p['nombre']; ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="col-md-2 text-end">
                    <button type="submit" name="crear" class="btn btn-primary">Crear materia</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabla materias -->
    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle text-center">
                    <thead class="table-primary">
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Descripción</th>
                            <th>Profesor</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($m = $materias->fetch_assoc()) { ?>
                        <tr>
                            <td class="text-center"><?= $m['id']; ?></td>
                            <td class="text-center"><?= $m['nombre']; ?></td>
                            <td class="text-center"><?= $m['descripcion']; ?></td>
                            <td class="text-center"><?= $m['profesor']; ?></td>
                            <td class="text-center">
                                <div class="d-flex justify-content-center gap-2">
                                    <button 
                                        class="btn btn-sm btn-warning editarBtn"
                                        data-id="<?= $m['id']; ?>"
                                        data-nombre="<?= $m['nombre']; ?>"
                                        data-descripcion="<?= $m['descripcion']; ?>"
                                        data-profesor="<?= $m['profesor']; ?>">
                                        <i class="fas fa-edit"></i> Editar
                                    </button>
                                    <a href="?eliminar=<?= $m['id']; ?>" 
                                        onclick="return confirm('¿Eliminar esta materia?')" 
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

<!-- Modal editar materia -->
<div class="modal fade" id="editarModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST">
        <div class="modal-header">
          <h5 class="modal-title">Editar Materia</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="id" id="edit_id">
          <div class="mb-3">
            <label>Nombre</label>
            <input type="text" name="nombre" id="edit_nombre" class="form-control" required>
          </div>
          <div class="mb-3">
            <label>Descripción</label>
            <input type="text" name="descripcion" id="edit_descripcion" class="form-control" required>
          </div>
          <div class="mb-3">
            <label>Profesor</label>
            <select name="profesor_id" id="edit_profesor" class="form-select" required>
                <?php
                $profesores2 = $conn->query("SELECT id, nombre FROM usuarios WHERE rol='profesor'");
                while($p = $profesores2->fetch_assoc()) { ?>
                    <option value="<?= $p['id']; ?>"><?= $p['nombre']; ?></option>
                <?php } ?>
            </select>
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
// Pasar datos al modal de edición
document.querySelectorAll(".editarBtn").forEach(btn => {
    btn.addEventListener("click", function(){
        document.getElementById("edit_id").value = this.dataset.id;
        document.getElementById("edit_nombre").value = this.dataset.nombre;
        document.getElementById("edit_descripcion").value = this.dataset.descripcion;
        document.getElementById("edit_profesor").value = this.dataset.profesor;
        new bootstrap.Modal(document.getElementById("editarModal")).show();
    });
});
</script>
</body>
</html>
