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

// Crear clase
if (isset($_POST['crear'])) {
    $nombre = $_POST['nombre'];
    $dia = $_POST['dia'];
    $materia_id = $_POST['materia_id'];
    $aula_id = $_POST['aula_id'];
    $profesor_id = $_POST['profesor_id'];

    $sql = "INSERT INTO clases (nombre, dia, materia_id, aula_id, profesor_id)
            VALUES ('$nombre', '$dia', '$materia_id', '$aula_id', '$profesor_id')";
    $conn->query($sql);
    header("Location: clases.php"); exit;
}

// Editar clase
if (isset($_POST['editar'])) {
    $id = intval($_POST['id']);
    $nombre = $conn->real_escape_string($_POST['nombre']);
    $dia = $conn->real_escape_string($_POST['dia']);
    $materia_id = intval($_POST['materia_id']);
    $aula_id = intval($_POST['aula_id']);
    $profesor_id = intval($_POST['profesor_id']);

    $conn->query("UPDATE clases 
                  SET nombre='$nombre', dia='$dia', materia_id=$materia_id, aula_id=$aula_id, profesor_id=$profesor_id 
                  WHERE id=$id");
    header("Location: clases.php"); exit;
}

// Eliminar clase
if (isset($_GET['eliminar'])) {
    $id = intval($_GET['eliminar']);
    $conn->query("DELETE FROM clases WHERE id=$id");
    header("Location: clases.php"); exit;
}

// Consultas
$clases = $conn->query("SELECT c.id, c.nombre, c.dia, m.nombre AS materia, a.nombre AS aula, u.nombre AS profesor, 
                               c.materia_id, c.aula_id, c.profesor_id
                        FROM clases c
                        LEFT JOIN materias m ON c.materia_id = m.id
                        LEFT JOIN aulas a ON c.aula_id = a.id
                        LEFT JOIN usuarios u ON c.profesor_id = u.id
                        ORDER BY c.id ASC");

$materias = $conn->query("SELECT id, nombre FROM materias");
$aulas = $conn->query("SELECT id, nombre FROM aulas");
$profesores = $conn->query("SELECT id, nombre FROM usuarios WHERE rol='profesor'");
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Clases</title>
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
        <a href="clases.php" class="active"><i class="fas fa-laptop"></i> Clases</a>
        <a href="aulas.php"><i class="fas fa-chalkboard"></i> Aula</a>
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
        <h1>Gestión de Clases</h1>
    </div>

    <!-- Formulario crear clase -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <form method="POST" class="row g-3">
                <div class="col-md-3">
                    <input type="text" name="nombre" placeholder="Nombre de la clase" required class="form-control">
                </div>
                <div class="col-md-2">
                    <select name="dia" required class="form-select">
                        <option value="">Selecciona día</option>
                        <option>Lunes</option>
                        <option>Martes</option>
                        <option>Miércoles</option>
                        <option>Jueves</option>
                        <option>Viernes</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="materia_id" required class="form-select">
                        <option value="">Selecciona materia</option>
                        <?php 
                        $materias->data_seek(0);
                        while($m = $materias->fetch_assoc()){ ?>
                            <option value="<?= $m['id']; ?>"><?= $m['nombre']; ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="aula_id" required class="form-select">
                        <option value="">Selecciona aula</option>
                        <?php 
                        $aulas->data_seek(0);
                        while($a = $aulas->fetch_assoc()){ ?>
                            <option value="<?= $a['id']; ?>"><?= $a['nombre']; ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="profesor_id" required class="form-select">
                        <option value="">Selecciona profesor</option>
                        <?php 
                        $profesores->data_seek(0);
                        while($p = $profesores->fetch_assoc()){ ?>
                            <option value="<?= $p['id']; ?>"><?= $p['nombre']; ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="col-12 text-end mt-3">
                <button type="submit" name="crear" class="btn btn-primary">Crear clase</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabla clases -->
    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped align-middle text-center">
                    <thead class="table-primary">
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Día</th>
                            <th>Materia</th>
                            <th>Aula</th>
                            <th>Profesor</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($c = $clases->fetch_assoc()) { ?>
                        <tr>
                            <td class="text-center"><?= $c['id']; ?></td>
                            <td class="text-center"><?= $c['nombre']; ?></td>
                            <td class="text-center"><?= $c['dia']; ?></td>
                            <td class="text-center"><?= $c['materia']; ?></td>
                            <td class="text-center"><?= $c['aula']; ?></td>
                            <td class="text-center"><?= $c['profesor']; ?></td>
                            <td class="text-center">
                                <div class="d-flex justify-content-center gap-2">
                                    <button 
                                        class="btn btn-sm btn-warning editarBtn"
                                        data-id="<?= $c['id']; ?>"
                                        data-nombre="<?= $c['nombre']; ?>"
                                        data-dia="<?= $c['dia']; ?>"
                                        data-materia="<?= $c['materia_id']; ?>"
                                        data-aula="<?= $c['aula_id']; ?>"
                                        data-profesor="<?= $c['profesor_id']; ?>">
                                        <i class="fas fa-edit"></i> Editar
                                    </button>
                                    <a href="?eliminar=<?= $c['id']; ?>" 
                                        onclick="return confirm('¿Eliminar esta clase?')" 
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

<!-- Modal editar -->
<div class="modal fade" id="editarModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST">
        <div class="modal-header">
          <h5 class="modal-title">Editar Clase</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="id" id="edit_id">
          <div class="mb-3">
            <label>Nombre</label>
            <input type="text" name="nombre" id="edit_nombre" class="form-control" required>
          </div>
          <div class="mb-3">
            <label>Día</label>
            <select name="dia" id="edit_dia" class="form-select" required>
                <option>Lunes</option>
                <option>Martes</option>
                <option>Miércoles</option>
                <option>Jueves</option>
                <option>Viernes</option>
            </select>
          </div>
          <div class="mb-3">
            <label>Materia</label>
            <select name="materia_id" id="edit_materia" class="form-select" required>
                <?php 
                $materias->data_seek(0);
                while($m = $materias->fetch_assoc()){ ?>
                    <option value="<?= $m['id']; ?>"><?= $m['nombre']; ?></option>
                <?php } ?>
            </select>
          </div>
          <div class="mb-3">
            <label>Aula</label>
            <select name="aula_id" id="edit_aula" class="form-select" required>
                <?php 
                $aulas->data_seek(0);
                while($a = $aulas->fetch_assoc()){ ?>
                    <option value="<?= $a['id']; ?>"><?= $a['nombre']; ?></option>
                <?php } ?>
            </select>
          </div>
          <div class="mb-3">
            <label>Profesor</label>
            <select name="profesor_id" id="edit_profesor" class="form-select" required>
                <?php 
                $profesores->data_seek(0);
                while($p = $profesores->fetch_assoc()){ ?>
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
document.querySelectorAll(".editarBtn").forEach(btn => {
    btn.addEventListener("click", function(){
        document.getElementById("edit_id").value = this.dataset.id;
        document.getElementById("edit_nombre").value = this.dataset.nombre;
        document.getElementById("edit_dia").value = this.dataset.dia;
        document.getElementById("edit_materia").value = this.dataset.materia;
        document.getElementById("edit_aula").value = this.dataset.aula;
        document.getElementById("edit_profesor").value = this.dataset.profesor;
        new bootstrap.Modal(document.getElementById("editarModal")).show();
    });
});
</script>
</body>
</html>
