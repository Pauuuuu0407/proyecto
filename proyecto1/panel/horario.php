<?php
require '../inc/auth.php';
verificarRol('admin');
require '../conexion.php';

$pagina_actual = basename($_SERVER['PHP_SELF']);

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

// Crear horario
if (isset($_POST['crear'])) {
    $clase_id = intval($_POST['clase_id']);
    $dia = $_POST['dia'];
    $hora_inicio = $_POST['hora_inicio'];
    $hora_fin = $_POST['hora_fin'];

    $inicio = strtotime($hora_inicio);
    $fin = strtotime($hora_fin);
    $diff = ($fin - $inicio) / 60;

    if ($diff < 30) {
        echo "<script>alert('⚠️ La duración mínima de una clase es 30 minutos');</script>";
    } else {
        // Verificar choques
        $check = $conn->query("
            SELECT h.id 
            FROM horarios h
            LEFT JOIN clases c ON h.clase_id = c.id
            WHERE h.dia = '$dia'
              AND (
                    (h.clase_id = $clase_id) 
                 OR (c.profesor_id = (SELECT profesor_id FROM clases WHERE id=$clase_id))
                  )
              AND (
                    (h.hora_inicio < '$hora_fin' AND h.hora_fin > '$hora_inicio')
                  )
        ");

        if ($check->num_rows > 0) {
            echo "<script>alert('⚠️ Choque detectado: esta clase o profesor ya tiene horario en ese rango');</script>";
        } else {
            $sql = "INSERT INTO horarios (clase_id, dia, hora_inicio, hora_fin) 
                    VALUES ($clase_id, '$dia', '$hora_inicio', '$hora_fin')";
            $conn->query($sql);
            header("Location: horario.php"); exit;
        }
    }
}

// Editar horario
if (isset($_POST['editar'])) {
    $id = intval($_POST['id']);
    $clase_id = intval($_POST['clase_id']);
    $dia = $_POST['dia'];
    $hora_inicio = $_POST['hora_inicio'];
    $hora_fin = $_POST['hora_fin'];

    $inicio = strtotime($hora_inicio);
    $fin = strtotime($hora_fin);
    $diff = ($fin - $inicio) / 60;

    if ($diff < 30) {
        echo "<script>alert('⚠️ La duración mínima de una clase es 30 minutos');</script>";
    } else {
        $check = $conn->query("
            SELECT h.id 
            FROM horarios h
            LEFT JOIN clases c ON h.clase_id = c.id
            WHERE h.dia = '$dia'
              AND h.id != $id
              AND (
                    (h.clase_id = $clase_id) 
                 OR (c.profesor_id = (SELECT profesor_id FROM clases WHERE id=$clase_id))
                  )
              AND (
                    (h.hora_inicio < '$hora_fin' AND h.hora_fin > '$hora_inicio')
                  )
        ");

        if ($check->num_rows > 0) {
            echo "<script>alert('⚠️ Choque detectado: esta clase o profesor ya tiene horario en ese rango');</script>";
        } else {
            $conn->query("UPDATE horarios 
                          SET clase_id=$clase_id, dia='$dia', hora_inicio='$hora_inicio', hora_fin='$hora_fin' 
                          WHERE id=$id");
            header("Location: horario.php"); exit;
        }
    }
}

// Eliminar horario
if (isset($_GET['eliminar'])) {
    $id = intval($_GET['eliminar']);
    $conn->query("DELETE FROM horarios WHERE id=$id");
    header("Location: horario.php"); exit;
}

// Consultas
$horarios = $conn->query("SELECT h.id, h.dia, h.hora_inicio, h.hora_fin, 
                                 c.nombre AS clase, h.clase_id, 
                                 u.nombre AS profesor
                          FROM horarios h
                          LEFT JOIN clases c ON h.clase_id = c.id
                          LEFT JOIN usuarios u ON c.profesor_id = u.id
                          ORDER BY h.dia, h.hora_inicio");

$clases = $conn->query("SELECT c.id, c.nombre, u.nombre AS profesor 
                        FROM clases c
                        LEFT JOIN usuarios u ON c.profesor_id = u.id");
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Horarios</title>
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
        <a href="admin.php" class="<?= $pagina_actual == 'admin.php' ? 'active' : '' ?>"><i class="fas fa-home"></i> Inicio</a>
        <a href="roles.php" class="<?= $pagina_actual == 'roles.php' ? 'active' : '' ?>"><i class="fas fa-users"></i> Gestión Usuarios</a>
        <a href="inscripciones.php" class="<?= $pagina_actual == 'inscripciones.php' ? 'active' : '' ?>"><i class="fas fa-users"></i> Inscripciones</a>
        <a href="materias.php" class="<?= $pagina_actual == 'materias.php' ? 'active' : '' ?>"><i class="fas fa-book"></i> Materias</a>
        <a href="clases.php" class="<?= $pagina_actual == 'clases.php' ? 'active' : '' ?>"><i class="fas fa-laptop"></i> Clases</a>
        <a href="aulas.php" class="<?= $pagina_actual == 'aulas.php' ? 'active' : '' ?>"><i class="fas fa-chalkboard"></i> Aula</a>
        <a href="horario.php" class="<?= $pagina_actual == 'horario.php' ? 'active' : '' ?>"><i class="fas fa-clock"></i> Horario</a>
        <a href="resultados.php" class="<?= $pagina_actual == 'resultados.php' ? 'active' : '' ?>"><i class="fas fa-chart-line"></i> Resultados</a>
        <a href="asistencia.php" class="<?= $pagina_actual == 'asistencia.php' ? 'active' : '' ?>"><i class="fas fa-calendar-check"></i> Asistencia</a>
    </div>
    <div class="menu-footer mt-3">
        <a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar sesión</a>
    </div>
</div>

<div class="container-main">
    <div class="page-header">
        <h1>Gestión de Horarios</h1>
    </div>

    <!-- Formulario crear horario -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <form method="POST" class="row g-3">
                <div class="col-md-3">
                    <select name="clase_id" id="claseSelect" required class="form-select">
                        <option value="">Selecciona clase</option>
                        <?php while($c = $clases->fetch_assoc()){ ?>
                            <option value="<?= $c['id']; ?>" data-profesor="<?= $c['profesor']; ?>">
                                <?= $c['nombre']; ?> (<?= $c['profesor']; ?>)
                            </option>
                        <?php } ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="dia" required class="form-select">
                        <option value="">Día</option>
                        <option>Lunes</option>
                        <option>Martes</option>
                        <option>Miércoles</option>
                        <option>Jueves</option>
                        <option>Viernes</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="time" name="hora_inicio" required class="form-control">
                </div>
                <div class="col-md-2">
                    <input type="time" name="hora_fin" required class="form-control">
                </div>
                <div class="col-md-3">
                    <input type="text" id="profesorDisplay" class="form-control" placeholder="Profesor" readonly>
                </div>
                <div class="col-12 text-end mt-3">
                    <button type="submit" name="crear" class="btn btn-primary">Crear horario</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabla horarios -->
    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped align-middle text-center">
                    <thead class="table-primary">
                        <tr>
                            <th>ID</th>
                            <th>Clase</th>
                            <th>Profesor</th>
                            <th>Día</th>
                            <th>Hora Inicio</th>
                            <th>Hora Fin</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($h = $horarios->fetch_assoc()) { ?>
                        <tr>
                            <td class="text-center"><?= $h['id']; ?></td>
                            <td class="text-center"><?= $h['clase']; ?></td>
                            <td class="text-center"><?= $h['profesor']; ?></td>
                            <td class="text-center"><?= $h['dia']; ?></td>
                            <td class="text-center"><?= $h['hora_inicio']; ?></td>
                            <td class="text-center"><?= $h['hora_fin']; ?></td>
                            <td class="text-center">
                                <div class="d-flex justify-content-center gap-2">
                                    <button 
                                        class="btn btn-sm btn-warning editarBtn"
                                        data-id="<?= $h['id']; ?>"
                                        data-clase="<?= $h['clase_id']; ?>"
                                        data-profesor="<?= $h['profesor']; ?>"
                                        data-dia="<?= $h['dia']; ?>"
                                        data-inicio="<?= $h['hora_inicio']; ?>"
                                        data-fin="<?= $h['hora_fin']; ?>">
                                        <i class="fas fa-edit"></i> Editar
                                    </button>
                                    <a href="?eliminar=<?= $h['id']; ?>" 
                                        onclick="return confirm('¿Eliminar este horario?')" 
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

<!-- Modal editar horario -->
<div class="modal fade" id="editarModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST">
        <div class="modal-header">
          <h5 class="modal-title">Editar Horario</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="id" id="edit_id">
          <div class="mb-3">
            <label>Clase</label>
            <select name="clase_id" id="edit_clase" class="form-select" required></select>
          </div>
          <div class="mb-3">
            <label>Profesor</label>
            <input type="text" id="edit_profesor" class="form-control" readonly>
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
            <label>Hora Inicio</label>
            <input type="time" name="hora_inicio" id="edit_inicio" class="form-control" required>
          </div>
          <div class="mb-3">
            <label>Hora Fin</label>
            <input type="time" name="hora_fin" id="edit_fin" class="form-control" required>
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
// Mostrar profesor al elegir clase
document.getElementById("claseSelect").addEventListener("change", function() {
    let profesor = this.options[this.selectedIndex].getAttribute("data-profesor");
    document.getElementById("profesorDisplay").value = profesor ? profesor : "";
});

// Editar modal
document.querySelectorAll(".editarBtn").forEach(btn => {
    btn.addEventListener("click", function(){
        document.getElementById("edit_id").value = this.dataset.id;
        document.getElementById("edit_clase").innerHTML = 
            document.getElementById("claseSelect").innerHTML;
        document.getElementById("edit_clase").value = this.dataset.clase;
        document.getElementById("edit_profesor").value = this.dataset.profesor;
        document.getElementById("edit_dia").value = this.dataset.dia;
        document.getElementById("edit_inicio").value = this.dataset.inicio;
        document.getElementById("edit_fin").value = this.dataset.fin;
        new bootstrap.Modal(document.getElementById("editarModal")).show();
    });
});
</script>
</body>
</html>
