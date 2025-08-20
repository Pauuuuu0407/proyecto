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

// Crear usuario
if (isset($_POST['crear'])) {
    $nombre = $_POST['nombre'];
    $usuario = $_POST['usuario'];
    $clave = md5($_POST['clave']);
    $rol = $_POST['rol'];

    $sql = "INSERT INTO usuarios (nombre, usuario, clave, rol) VALUES ('$nombre', '$usuario', '$clave', '$rol')";
    $conn->query($sql);
    header("Location: roles.php"); exit;
}

// Editar usuario
if (isset($_POST['editar'])) {
    $id = intval($_POST['id']);
    $nombre = $conn->real_escape_string($_POST['nombre']);
    $usuario = $conn->real_escape_string($_POST['usuario']);
    $rol = $conn->real_escape_string($_POST['rol']);
    $conn->query("UPDATE usuarios SET nombre='$nombre', usuario='$usuario', rol='$rol' WHERE id=$id");
    header("Location: roles.php"); exit;
}

// Eliminar usuario
if (isset($_GET['eliminar'])) {
    $id = intval($_GET['eliminar']);
    $conn->query("DELETE FROM usuarios WHERE id=$id");
    header("Location: roles.php"); exit;
}

// Consulta de usuarios
$usuarios = $conn->query("SELECT * FROM usuarios ORDER BY id ASC");
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Roles</title>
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
        <a href="roles.php" class="active"><i class="fas fa-chalkboard-teacher"></i> Gestión Usuarios</a>
        <a href="inscripciones.php"><i class="fas fa-calendar-check"></i>Inscripciones</a>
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

<!-- ========== CONTENIDO CENTRAL ========== -->
<div class="container-main">

    <!-- Encabezado -->
    <div class="page-header">
        <h1>Gestión de usuarios</h1>
    </div>

    <!-- Formulario crear usuario -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <form method="POST" class="row g-3">
                <div class="col-md-4">
                    <input type="text" name="nombre" placeholder="Nombre completo" required class="form-control">
                </div>
                <div class="col-md-3">
                    <input type="text" name="usuario" placeholder="Usuario" required class="form-control">
                </div>
                <div class="col-md-3">
                    <input type="password" name="clave" placeholder="Contraseña" required class="form-control">
                </div>
                <div class="col-md-2">
                    <select name="rol" required class="form-select">
                        <option value="">Seleccione rol</option>
                        <option value="admin">Administrador</option>
                        <option value="profesor">Profesor</option>
                        <option value="estudiante">Estudiante</option>
                    </select>
                </div>
                <div class="col-12 text-end">
                    <button type="submit" name="crear" class="btn btn-primary">Crear usuario</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabla usuarios -->
    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle text-center">
                    <thead class="table-primary">
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Usuario</th>
                            <th>Rol</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($u = $usuarios->fetch_assoc()) { ?>
                        <tr>
                            <td class="text-center"><?= $u['id']; ?></td>
                            <td class="text-center"><?= $u['nombre']; ?></td>
                            <td class="text-center"><?= $u['usuario']; ?></td>
                            <td class="text-center"><?= ucfirst($u['rol']); ?></td>
                            <td class="text-center">
                                <div class="d-flex justify-content-center gap-2">
                                    <button 
                                        class="btn btn-sm btn-warning editarBtn"
                                        data-id="<?= $u['id']; ?>"
                                        data-nombre="<?= $u['nombre']; ?>"
                                        data-usuario="<?= $u['usuario']; ?>"
                                        data-rol="<?= $u['rol']; ?>">
                                        <i class="fas fa-edit"></i> Editar
                                    </button>
                                    <a href="?eliminar=<?= $u['id']; ?>" 
                                        onclick="return confirm('¿Eliminar este usuario?')" 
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

<!-- Modal editar usuario -->
<div class="modal fade" id="editarModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST">
        <div class="modal-header">
          <h5 class="modal-title">Editar Usuario</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="id" id="edit_id">
          <div class="mb-3">
            <label>Nombre</label>
            <input type="text" name="nombre" id="edit_nombre" class="form-control" required>
          </div>
          <div class="mb-3">
            <label>Usuario</label>
            <input type="text" name="usuario" id="edit_usuario" class="form-control" required>
          </div>
          <div class="mb-3">
            <label>Rol</label>
            <select name="rol" id="edit_rol" class="form-select" required>
              <option value="admin">Administrador</option>
              <option value="profesor">Profesor</option>
              <option value="estudiante">Estudiante</option>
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
        document.getElementById("edit_usuario").value = this.dataset.usuario;
        document.getElementById("edit_rol").value = this.dataset.rol;
        new bootstrap.Modal(document.getElementById("editarModal")).show();
    });
});
</script>
</body>
</html>
