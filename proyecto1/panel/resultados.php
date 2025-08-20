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

// Crear resultado
if (isset($_POST['crear'])) {
    $estudiante_id = intval($_POST['estudiante_id']);
    $materia_id = intval($_POST['materia_id']);
    $nota = floatval($_POST['nota']);

    if ($nota < 0 || $nota > 50) {
        echo "<script>alert('⚠️ La nota debe estar entre 0 y 50');</script>";
    } else {
        $conn->query("INSERT INTO resultados (estudiante_id, materia_id, nota) 
                      VALUES ($estudiante_id, $materia_id, $nota)");
        header("Location: resultados.php"); exit;
    }
}

// Editar resultado
if (isset($_POST['editar'])) {
    $id = intval($_POST['id']);
    $estudiante_id = intval($_POST['estudiante_id']);
    $materia_id = intval($_POST['materia_id']);
    $nota = floatval($_POST['nota']);

    if ($nota < 0 || $nota > 50) {
        echo "<script>alert('⚠️ La nota debe estar entre 0 y 50');</script>";
    } else {
        $conn->query("UPDATE resultados 
                      SET estudiante_id=$estudiante_id, materia_id=$materia_id, nota=$nota 
                      WHERE id=$id");
        header("Location: resultados.php"); exit;
    }
}

// Eliminar resultado
if (isset($_GET['eliminar'])) {
    $id = intval($_GET['eliminar']);
    $conn->query("DELETE FROM resultados WHERE id=$id");
    header("Location: resultados.php"); exit;
}

// Consultar resultados
$resultados = $conn->query("SELECT r.id, u.nombre AS estudiante, m.nombre AS materia, r.nota,
                                   r.estudiante_id, r.materia_id
                            FROM resultados r
                            LEFT JOIN usuarios u ON r.estudiante_id = u.id
                            LEFT JOIN materias m ON r.materia_id = m.id
                            ORDER BY u.nombre, m.nombre");

// Consultar estudiantes y materias
$estudiantes = $conn->query("SELECT * FROM usuarios WHERE rol='estudiante'");
$materias = $conn->query("SELECT * FROM materias");

// Guardar todos los resultados para JS (para el botón Ver)
$allResultados = $conn->query("
    SELECT r.estudiante_id, u.nombre AS estudiante, m.nombre AS materia, r.nota
    FROM resultados r
    INNER JOIN usuarios u ON r.estudiante_id = u.id
    INNER JOIN materias m ON r.materia_id = m.id
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Resultados</title>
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
        <a href="aulas.php"><i class="fas fa-chalkboard"></i> Aula</a>
        <a href="horario.php"><i class="fas fa-clock"></i> Horario</a>
        <a href="resultados.php" class="active"><i class="fas fa-chart-line"></i> Resultados</a>
        <a href="asistencia.php"><i class="fas fa-calendar-check"></i> Asistencia</a>
    </div>
    <div class="menu-footer mt-3">
        <a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar sesión</a>
    </div>
</div>

<div class="container-main">
    <div class="page-header">
        <h1>Gestión de Resultados</h1>
    </div>

    <!-- Formulario crear resultado -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <form method="POST" class="row g-3">
                <div class="col-md-4">
                    <select name="estudiante_id" required class="form-select">
                        <option value="">Selecciona estudiante</option>
                        <?php 
                        $estudiantes->data_seek(0); 
                        while($e = $estudiantes->fetch_assoc()){ ?>
                            <option value="<?= $e['id']; ?>"><?= $e['nombre']; ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="col-md-4">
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
                    <input type="number" step="0.01" max="50" name="nota" placeholder="Nota (0-50)" required class="form-control">
                </div>
                <div class="col-12 text-end mt-3">
                    <button type="submit" name="crear" class="btn btn-primary">Registrar resultado</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabla resultados -->
    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-bordered align-middle text-center">
                    <thead class="table-primary">
                        <tr>
                            <th>ID</th>
                            <th>Estudiante</th>
                            <th>Materia</th>
                            <th>Nota</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($r = $resultados->fetch_assoc()) { ?>
                        <tr class="text-center">
                            <td><?= $r['id']; ?></td>
                            <td><?= $r['estudiante']; ?></td>
                            <td><?= $r['materia']; ?></td>
                            <td class="<?= (floatval($r['nota']) >= 35) ? 'text-success fw-bold' : 'text-danger fw-bold'; ?>">
                                <?= floatval($r['nota']); ?>
                            </td>
                            <td>
                                <div class="d-flex justify-content-center gap-2">
                                    <button 
                                        class="btn btn-sm btn-warning editarBtn"
                                        data-id="<?= $r['id']; ?>"
                                        data-estudiante="<?= $r['estudiante_id']; ?>"
                                        data-materia="<?= $r['materia_id']; ?>"
                                        data-nota="<?= floatval($r['nota']); ?>">
                                        <i class="fas fa-edit"></i> Editar
                                    </button>
                                    <a href="?eliminar=<?= $r['id']; ?>" 
                                        onclick="return confirm('¿Eliminar este resultado?')" 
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

<!-- Modal editar resultado -->
<div class="modal fade" id="editarModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST">
        <div class="modal-header">
          <h5 class="modal-title">Editar Resultado</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="id" id="edit_id">
          <div class="mb-3">
            <label>Estudiante</label>
            <select name="estudiante_id" id="edit_estudiante" class="form-select" required></select>
          </div>
          <div class="mb-3">
            <label>Materia</label>
            <select name="materia_id" id="edit_materia" class="form-select" required></select>
          </div>
          <div class="mb-3">
            <label>Nota</label>
            <input type="number" step="0.01" max="50" name="nota" id="edit_nota" class="form-control" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" name="editar" class="btn btn-success">Guardar cambios</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal ver estudiante -->
<div class="modal fade" id="verModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Resultados de <span id="ver_nombre"></span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div id="tablaResultados"></div>
        <div id="resumenResultados" class="mt-3 fw-bold text-center"></div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Pasar datos al modal de edición
document.querySelectorAll(".editarBtn").forEach(btn => {
    btn.addEventListener("click", function(){
        document.getElementById("edit_id").value = this.dataset.id;
        document.getElementById("edit_estudiante").innerHTML = document.querySelector("select[name='estudiante_id']").innerHTML;
        document.getElementById("edit_estudiante").value = this.dataset.estudiante;
        document.getElementById("edit_materia").innerHTML = document.querySelector("select[name='materia_id']").innerHTML;
        document.getElementById("edit_materia").value = this.dataset.materia;
        document.getElementById("edit_nota").value = this.dataset.nota;
        new bootstrap.Modal(document.getElementById("editarModal")).show();
    });
});

// Datos PHP exportados para JS (sin otro archivo)
const resultadosData = <?= json_encode($allResultados); ?>;

// Botón ver estudiante
document.querySelectorAll(".verBtn").forEach(btn => {
    btn.addEventListener("click", function(){
        let estudianteId = this.dataset.id;
        let estudianteNombre = this.dataset.nombre;
        document.getElementById("ver_nombre").innerText = estudianteNombre;

        // Filtrar resultados de ese estudiante
        let datos = resultadosData.filter(r => r.estudiante_id == estudianteId);

        let tabla = `<table class="table table-bordered text-center">
                       <thead><tr><th>Materia</th><th>Nota</th></tr></thead><tbody>`;
        let materias = [];
        let notas = [];
        datos.forEach(d => {
            tabla += `<tr><td>${d.materia}</td>
                      <td class="${d.nota >= 35 ? 'text-success fw-bold' : 'text-danger fw-bold'}">${d.nota}</td></tr>`;
            materias.push(d.materia);
            notas.push(parseFloat(d.nota));
        });
        tabla += "</tbody></table>";
        document.getElementById("tablaResultados").innerHTML = tabla;

        let ctx = document.getElementById("graficaNotas").getContext("2d");
        if(window.miGrafica) { window.miGrafica.destroy(); }
        window.miGrafica = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: materias,
                datasets: [{
                    label: "Notas",
                    data: notas,
                    backgroundColor: notas.map(n => n >= 35 ? "rgba(75, 192, 192, 0.7)" : "rgba(255, 99, 132, 0.7)")
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, max: 50 } }
            }
        });

        new bootstrap.Modal(document.getElementById("verModal")).show();
    });
});
</script>
</body>
</html>
