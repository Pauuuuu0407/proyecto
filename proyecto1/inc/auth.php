<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


// Si no hay sesión, mandar al login
if (!isset($_SESSION['rol'])) {
    header("Location: ../login.php");
    exit();
}

// Función para verificar rol
function verificarRol($rolPermitido) {
    if ($_SESSION['rol'] != $rolPermitido) {
        header("Location: ../login.php");
        exit();
    }
}
// Inactividad
$tiempoInactividad = 300; // 5 minutos

if (!isset($_SESSION['id'])) {
    header("Location: ../login.php?timeout=0");
    exit();
}

if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > $tiempoInactividad)) {
    session_unset();
    session_destroy();
    header("Location: ../login.php?timeout=1");
    exit();
}

$_SESSION['LAST_ACTIVITY'] = time();
?>
