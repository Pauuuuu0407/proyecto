<?php
session_start();
require '../../conexion.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Notas</title>
<link rel="stylesheet" href="../../assets/css/estilos.css">
<link rel="shortcut icon" href="../../assets/img/menu.png" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<style>
.sidebar { width:220px; background:#f9f9f9; height:100vh; position:fixed; padding:20px; border-right:1px solid #ddd; }
.sidebar a { color:#333; display:block; margin:10px 0; text-decoration:none; }
.sidebar a.active { background:#1abc9c; color:#fff; padding:5px 10px; border-radius:4px; }
.container-main { margin-left:240px; padding:20px; }
.pass { color:green; font-weight:bold; }
.fail { color:red; font-weight:bold; }
</style>
</head>
<body>
<!-- SIDEBAR -->
<div class="sidebar">
    <div class="login-container text-center mb-3">
        <img src="../../assets/img/Logo.png" alt="EduHub" class="logo" width="100">
    </div>
    <div class="menu">
        <a href="../profesor.php"><i class="fas fa-home"></i> Inicio</a>
        <a href="clases.php"><i class="fas fa-laptop"></i> Clases</a>
        <a href="estudiantes.php"><i class="fas fa-user-graduate"></i> Estudiantes</a>
        <a href="asistencia.php"><i class="fas fa-calendar-check"></i> Asistencia</a>
        <a href="notas.php" class="active"><i class="fas fa-book"></i> Notas</a>
    </div>
    <div class="menu-footer mt-3">
        <a href="../../logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar sesión</a>
    </div>
</div>

<!-- MAIN -->
<div class="container-main">
    <h2>Registro de Notas</h2>

    <label for="materia">Materia: </label>
    <input type="text" id="materia" class="form-control mb-3" placeholder="Ej: Matemáticas">

    <table id="tablaNotas" class="table table-bordered">
      <tr>
        <th>Nombre</th>
        <th>Nota (0 - 50)</th>
      </tr>
      <tr>
        <td>Ana</td>
        <td><input type="number" class="nota form-control" min="0" max="50" value="0"></td>
      </tr>
      <tr>
        <td>Pedro</td>
        <td><input type="number" class="nota form-control" min="0" max="50" value="0"></td>
      </tr>
      <tr>
        <td>María</td>
        <td><input type="number" class="nota form-control" min="0" max="50" value="0"></td>
      </tr>
    </table>

    <button class="btn btn-success" onclick="guardarNotas()">💾 Guardar Notas</button>
    <button class="btn btn-primary" onclick="descargarExcel()">📊 Descargar Excel</button>
    <button class="btn btn-danger" onclick="descargarPDF()">📄 Descargar PDF</button>

    <h3 class="mt-4">Historial</h3>
    <!-- Historial en estilo acordeón -->
    <div class="accordion" id="historial"></div>
</div>

<script>
  const historial = [];

  function guardarNotas() {
    const materia = document.getElementById("materia").value.trim();
    if (!materia) {
      alert("Por favor ingresa la materia 📘");
      return;
    }

    const filas = document.querySelectorAll("#tablaNotas tr");
    let registro = { materia: materia, datos: [] };

    let error = false;

    filas.forEach((fila, index) => {
      if (index === 0) return;
      const nombre = fila.cells[0].innerText;
      const nota = parseInt(fila.querySelector(".nota").value);

      if (isNaN(nota) || nota < 0 || nota > 50) {
        alert(`⚠️ La nota de ${nombre} debe estar entre 0 y 50.`);
        error = true;
        return;
      }

      const estado = nota >= 35 ? "Pasó ✅" : "Perdió ❌"; 
      registro.datos.push({ nombre, nota, estado });
    });

    if (error) return;

    historial.push(registro);
    mostrarHistorial();
  }

  function mostrarHistorial() {
    const contenedor = document.getElementById("historial");
    contenedor.innerHTML = "";

    historial.forEach((reg, index) => {
      let idCollapse = `collapse${index}`;
      let html = `
        <div class="accordion-item">
          <h2 class="accordion-header" id="heading${index}">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#${idCollapse}" aria-expanded="false" aria-controls="${idCollapse}">
              📘 ${reg.materia} — Alumnos: ${reg.datos.length}
            </button>
          </h2>
          <div id="${idCollapse}" class="accordion-collapse collapse" aria-labelledby="heading${index}" data-bs-parent="#historial">
            <div class="accordion-body">
              <table class="table table-sm table-bordered">
                <thead class="table-light">
                  <tr>
                    <th>Nombre</th>
                    <th>Nota</th>
                    <th>Estado</th>
                  </tr>
                </thead>
                <tbody>
      `;

      reg.datos.forEach(d => {
        let clase = d.estado.includes("Pasó") ? "text-success fw-bold" : "text-danger fw-bold";
        html += `
          <tr>
            <td>${d.nombre}</td>
            <td>${d.nota}</td>
            <td class="${clase}">${d.estado}</td>
          </tr>
        `;
      });

      html += `
                </tbody>
              </table>
            </div>
          </div>
        </div>
      `;

      contenedor.innerHTML += html;
    });
  }

  // Excel 📊
  function descargarExcel() {
    if (historial.length === 0) {
      alert("No hay datos en el historial.");
      return;
    }

    let datosExcel = [];
    historial.forEach(reg => {
      reg.datos.forEach(d => {
        datosExcel.push({
          Materia: reg.materia,
          Nombre: d.nombre,
          Nota: d.nota,
          Estado: d.estado
        });
      });
    });

    const ws = XLSX.utils.json_to_sheet(datosExcel);
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, "Notas");
    XLSX.writeFile(wb, "Historial_Notas.xlsx");
  }

  // PDF 📄
  async function descargarPDF() {
    if (historial.length === 0) {
      alert("No hay datos en el historial.");
      return;
    }

    const { jsPDF } = window.jspdf;
    const doc = new jsPDF();

    const profesor = "Profesor: Juan Pérez";
    const fechaDescarga = new Date().toLocaleDateString();

    historial.forEach((reg, index) => {
      doc.setFontSize(16);
      doc.text("Reporte de Notas", 10, 15);
      doc.setFontSize(12);
      doc.text(profesor, 10, 25);

      let y = 40;
      doc.setFontSize(13);
      doc.text(`Materia: ${reg.materia}`, 10, y);
      y += 10;

      reg.datos.forEach(d => {
        doc.text(`${d.nombre} - Nota: ${d.nota} (${d.estado})`, 15, y);
        y += 8;
      });

      doc.setFontSize(10);
      doc.text(`Generado el: ${fechaDescarga}`, 10, 290);
      doc.text(`Página ${index + 1} de ${historial.length}`, 170, 290);

      if (index < historial.length - 1) doc.addPage();
    });

    doc.save("Historial_Notas.pdf");
  }
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
