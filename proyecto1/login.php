<?php
session_start();
require 'conexion.php';

$error = '';

// Detectar si viene con parámetro de timeout
if (isset($_GET['timeout'])) {
    if ($_GET['timeout'] == 1) {
        $error = "Tu sesión ha expirado por inactividad.";
    } elseif ($_GET['timeout'] == 0) {
        $error = "Debes iniciar sesión para continuar.";
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $usuario = trim($_POST['usuario'] ?? '');
    $clave = trim($_POST['clave'] ?? '');

    if ($usuario === '' || $clave === '') {
        $error = "Todos los campos son obligatorios";
    } else {
        $stmt = $conn->prepare("SELECT * FROM usuarios WHERE usuario = ? AND clave = MD5(?)");
        $stmt->bind_param("ss", $usuario, $clave);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows === 1) {
            $row = $result->fetch_assoc();
            $_SESSION['id'] = $row['id'];
            $_SESSION['nombre'] = $row['nombre'];
            $_SESSION['rol'] = $row['rol'];
            $_SESSION['LAST_ACTIVITY'] = time(); // Guarda hora de inicio

            if ($row['rol'] === 'admin') {
                header("Location: panel/admin.php");
            } elseif ($row['rol'] === 'profesor') {
                header("Location: panel/profesor.php");
            } else {
                header("Location: panel/estudiante.php");
            }
            exit();
        } else {
            $error = "Usuario o contraseña incorrectos";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Login</title>
<link rel="shortcut icon" href="assets/img/menu.png" />
<style>
    body {
        margin: 0;
        padding: 0;
        height: 100vh;
        font-family: Arial, sans-serif;
        background: linear-gradient(180deg, #e5d4f4, #d4b8f0);
        display: flex;
        justify-content: center;
        align-items: center;
    }

    .login-container {
        background: #fff;
        padding: 30px;
        border-radius: 15px;
        box-shadow: 0 8px 20px rgba(0,0,0,0.15);
        width: 300px;
        text-align: center;
    }

    .login-container img.logo {
        width: 150px;
        margin-bottom: 20px;
    }

    .login-container input {
        width: 100%;
        padding: 10px;
        margin: 8px 0;
        border: 1px solid #ccc;
        border-radius: 8px;
        background: #f0f6ff;
        font-size: 14px;
        outline: none;
        transition: border-color 0.3s;
    }

    .login-container input:focus {
        border-color: #a46be7;
    }

    .login-container button {
        width: 100%;
        padding: 10px;
        background: #8c4cd9;
        color: white;
        font-size: 14px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        transition: background 0.3s;
    }

    .login-container button:hover {
        background: #7a3ed0;
    }

    #mensaje {
        margin-top: 10px;
        font-size: 14px;
        color: red;
    }
</style>
</head>
<body>

<div class="login-container">
    <img src="assets/img/Logo.png" alt="EduHub" class="logo">
    <form method="post">
        <input type="text" name="usuario" placeholder="Usuario" required>
        <input type="password" name="clave" placeholder="Contraseña" required>
        <button type="submit">Entrar</button>
        <?php if ($error) echo "<p id='mensaje'>$error</p>"; ?>
    </form>
</div>

</body>
</html>
