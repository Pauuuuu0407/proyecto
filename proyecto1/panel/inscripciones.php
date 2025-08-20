<?php
require '../inc/auth.php';
verificarRol('admin');
require '../conexion.php';

$mensaje = '';
$tipo_alerta = '';

// Obtener estudiantes y clases
$estudiantes = $conn->query("SELECT id, nombre FROM usuarios WHERE rol = 'estudiante' ORDER BY nombre");
$clases = $conn->query("SELECT id, nombre FROM clases ORDER BY nombre");

// Guardar inscripción
if (isset($_POST['inscribir'])) {
    $estudiante_id = intval($_POST['estudiante_id']);
    $clase_id = intval($_POST['clase_id']);

    $check = $conn->query("SELECT * FROM inscripciones WHERE estudiante_id = $estudiante_id AND clase_id = $clase_id");
    if ($check->num_rows > 0) {
        $mensaje = "⚠️ El estudiante ya está inscrito en esta clase.";
        $tipo_alerta = "danger";
    } else {
        if ($conn->query("INSERT INTO inscripciones (estudiante_id, clase_id) VALUES ($estudiante_id, $clase_id)")) {
            $mensaje = "✅ Inscripción realizada con éxito.";
            $tipo_alerta = "success";
        } else {
            $mensaje = "❌ Error al realizar la inscripción.";
            $tipo_alerta = "danger";
        }
    }
}

// EDITAR: actualizar inscripción
if (isset($_POST['editar'])) {
    $id = intval($_POST['id']);
    $estudiante_id = intval($_POST['estudiante_id']);
    $clase_id = intval($_POST['clase_id']);

    $check = $conn->query("SELECT * FROM inscripciones WHERE estudiante_id = $estudiante_id AND clase_id = $clase_id AND id != $id");
    if ($check->num_rows > 0) {
        $mensaje = "⚠️ Ya existe esta inscripción.";
        $tipo_alerta = "danger";
    } else {
        if ($conn->query("UPDATE inscripciones SET estudiante_id = $estudiante_id, clase_id = $clase_id WHERE id = $id")) {
            $mensaje = "✏️ Inscripción editada con éxito.";
            $tipo_alerta = "success";
        } else {
            $mensaje = "❌ Error al editar inscripción.";
            $tipo_alerta = "danger";
        }
    }
}

// Eliminar inscripción
if (isset($_GET['eliminar'])) {
    $id = intval($_GET['eliminar']);
    if ($conn->query("DELETE FROM inscripciones WHERE id = $id")) {
        $mensaje = "🗑️ Inscripción eliminada correctamente.";
        $tipo_alerta = "warning";
    }
}

// Obtener clases para filtro
$clases_filtro = $conn->query("SELECT id, nombre FROM clases ORDER BY nombre");

// Filtros
$filtro_clase = isset($_GET['filtro_clase']) ? intval($_GET['filtro_clase']) : 0;
$buscar_estudiante = isset($_GET['buscar_estudiante']) ? trim($_GET['buscar_estudiante']) : "";

$condiciones = [];
if ($filtro_clase > 0) {
    $condiciones[] = "i.clase_id = $filtro_clase";
}
if (!empty($buscar_estudiante)) {
    $buscar_sql = $conn->real_escape_string($buscar_estudiante);
    $condiciones[] = "u.nombre LIKE '%$buscar_sql%'";
}
$where = count($condiciones) > 0 ? "WHERE " . implode(" AND ", $condiciones) : "";

$inscripciones = $conn->query("
    SELECT i.id, u.id AS estudiante_id, u.nombre AS estudiante, c.id AS clase_id, c.nombre AS clase
    FROM inscripciones i
    INNER JOIN usuarios u ON i.estudiante_id = u.id
    INNER JOIN clases c ON i.clase_id = c.id
    $where
    ORDER BY c.nombre, u.nombre
");
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Inscripcion</title>
<link rel="stylesheet" href="../assets/css/estilos.css">
<link rel="shortcut icon" href="../assets/img/menu.png" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<!-- SIDEBAR -->
<div class="sidebar">
    <div class="login-container text-center mb-3">
        <img src="../assets/img/Logo.png" alt="EduHub" class="logo" width="100">
    </div>
    <div class="menu">
        <a href="admin.php"><i class="fas fa-home"></i> Inicio</a>
        <a href="roles.php"><i class="fas fa-chalkboard-teacher"></i> Gestión Usuarios</a>
        <a href="inscripciones.php" class="active"><i class="fas fa-calendar-check"></i> Inscripciones</a>
        <a href="materias.php"><i class="fas fa-book"></i> Materias</a>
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

<!-- CONTENIDO -->
<div class="container-main">

        <div class="card shadow p-4">
            <h2 class="mb-4">Inscripción Estudiante</h2>

            <?php if (!empty($mensaje)): ?>
                <div class="alert alert-<?= $tipo_alerta ?>"><?= $mensaje ?></div>
            <?php endif; ?>

            <form method="POST" class="row g-3">
                <div class="col-md-6">
                    <label for="estudiante_id" class="form-label">Selecciona Estudiante</label>
                    <select name="estudiante_id" id="estudiante_id" class="form-select" required>
                        <option value="">-- Selecciona estudiante --</option>
                        <?php
                        $estudiantes2 = $conn->query("SELECT id, nombre FROM usuarios WHERE rol='estudiante' ORDER BY nombre");
                        while($e = $estudiantes2->fetch_assoc()): ?>
                            <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['nombre']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label for="clase_id" class="form-label">Selecciona Clase</label>
                    <select name="clase_id" id="clase_id" class="form-select" required>
                        <option value="">-- Selecciona clase --</option>
                        <?php
                        $clases2 = $conn->query("SELECT id, nombre FROM clases ORDER BY nombre");
                        while($c = $clases2->fetch_assoc()): ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nombre']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="col-12 text-center">
                    <button type="submit" name="inscribir" class="btn btn-primary px-4">
                        <i class="fas fa-user-plus"></i> Inscribir
                    </button>
                </div>
            </form>
        </div>

        <!-- LISTADO -->
        <div class="card shadow p-4 mt-4">
            <h3 class="mb-3">Listado de Inscripciones</h3>

            <!-- Filtros -->
            <form method="GET" class="row mb-3">
                <div class="col-md-4">
                    <select name="filtro_clase" class="form-select">
                        <option value="0">-- Todas las clases --</option>
                        <?php $clases3 = $conn->query("SELECT id, nombre FROM clases ORDER BY nombre");
                        while($f = $clases3->fetch_assoc()): ?>
                            <option value="<?= $f['id'] ?>" <?= ($filtro_clase == $f['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($f['nombre']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <input type="text" name="buscar_estudiante" class="form-control" placeholder="Buscar estudiante..." value="<?= htmlspecialchars($buscar_estudiante) ?>">
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-secondary w-100">
                        <i class="fas fa-filter"></i> Aplicar filtros
                    </button>
                </div>
            </form>

         <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle text-center">
                    <thead class="table-primary">
                        <tr>
                            <th>#</th>
                            <th>Estudiante</th>
                            <th>Clase</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($inscripciones->num_rows > 0): ?>
                            <?php $i=1; while($row = $inscripciones->fetch_assoc()): ?>
                                <tr>
                                    <td><?= $i++ ?></td>
                                    <td class="text-center"><?= $row['estudiante']; ?></td>
                                    <td><?= htmlspecialchars($row['clase']) ?></td>
                                    <td>
                                         <div class="d-flex justify-content-center gap-2">
                                    <button 
                                        class="btn btn-sm btn-warning editarBtn"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalEditar"
                                            onclick="cargarEditar(<?= $row['id'] ?>, <?= $row['estudiante_id'] ?>, <?= $row['clase_id'] ?>)">
                                            <i class="fas fa-edit"></i> Editar
                                        </button>
                                        <a href="?eliminar=<?= $row['id'] ?>&filtro_clase=<?= $filtro_clase ?>&buscar_estudiante=<?= urlencode($buscar_estudiante) ?>" 
                                           class="btn btn-sm btn-danger" 
                                           onclick="return confirm('¿Seguro que deseas eliminar esta inscripción?')">
                                            <i class="fas fa-trash"></i> Eliminar
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="text-center">No hay inscripciones que coincidan con los filtros.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- MODAL EDITAR -->
<div class="modal fade" id="modalEditar" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content p-3">
      <div class="modal-header">
        <h5 class="modal-title">Editar Inscripción</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST">
        <div class="modal-body">
          <input type="hidden" name="id" id="editId">
          <div class="mb-3">
            <label class="form-label">Estudiante</label>
            <select name="estudiante_id" id="editEstudiante" class="form-select" required>
              <?php
              $estudiantes3 = $conn->query("SELECT id, nombre FROM usuarios WHERE rol='estudiante' ORDER BY nombre");
              while($e = $estudiantes3->fetch_assoc()): ?>
                  <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['nombre']) ?></option>
              <?php endwhile; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Clase</label>
            <select name="clase_id" id="editClase" class="form-select" required>
              <?php
              $clases4 = $conn->query("SELECT id, nombre FROM clases ORDER BY nombre");
              while($c = $clases4->fetch_assoc()): ?>
                  <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nombre']) ?></option>
              <?php endwhile; ?>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" name="editar" class="btn btn-success">Guardar cambios</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function cargarEditar(id, estudianteId, claseId) {
    document.getElementById("editId").value = id;
    document.getElementById("editEstudiante").value = estudianteId;
    document.getElementById("editClase").value = claseId;
}
</script>
</body>
</html>
