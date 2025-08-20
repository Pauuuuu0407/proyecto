<?php
session_start();
require '../../conexion.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Estudiantes</title>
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
        <a href="asistencia.php" class="active"><i class="fas fa-calendar-check"></i> Asistencia</a>
        <a href="notas.php"><i class="fas fa-book"></i> Notas</a>
    </div>
    <div class="menu-footer mt-3">
        <a href="../../logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar sesión</a>
    </div>
</div>

<!-- MAIN -->
<div class="container-main">
    <h2>Registro de Asistencia</h2>

    <label for="fecha">Fecha: </label>
    <input type="date" id="fecha" class="form-control mb-3">

    <table id="tablaEstudiantes" class="table table-bordered">
      <tr>
        <th>Nombre</th>
        <th>Nota</th>
        <th>Asistencia</th>
      </tr>
      <tr>
        <td>Ana</td>
        <td>45</td>
        <td>
          <select class="asistencia form-select">
            <option value="presente">Presente</option>
            <option value="ausente">Ausente</option>
            <option value="tarde">Tarde</option>
          </select>
        </td>
      </tr>
      <tr>
        <td>Pedro</td>
        <td>38</td>
        <td>
          <select class="asistencia form-select">
            <option value="presente">Presente</option>
            <option value="ausente">Ausente</option>
            <option value="tarde">Tarde</option>
          </select>
        </td>
      </tr>
      <tr>
        <td>María</td>
        <td>50</td>
        <td>
          <select class="asistencia form-select">
            <option value="presente">Presente</option>
            <option value="ausente">Ausente</option>
            <option value="tarde">Tarde</option>
          </select>
        </td>
      </tr>
    </table>

    <button class="btn btn-success" onclick="guardarAsistencia()">💾 Guardar asistencia</button>
    <button class="btn btn-primary" onclick="descargarExcel()">📊 Descargar Excel</button>
    <button class="btn btn-danger" onclick="descargarPDF()">📄 Descargar PDF</button>

    <h3 class="mt-4">Historial</h3>
    <div class="accordion" id="historial"></div>
</div>

<script>
  const historial = [];

  // 🔹 Restringir fechas al mes actual
  window.onload = function () {
    const fechaInput = document.getElementById("fecha");
    const hoy = new Date();
    const primerDia = new Date(hoy.getFullYear(), hoy.getMonth(), 1);
    const ultimoDia = new Date(hoy.getFullYear(), hoy.getMonth() + 1, 0);
    const formato = (fecha) => fecha.toISOString().split("T")[0];
    fechaInput.min = formato(primerDia);
    fechaInput.max = formato(ultimoDia);
    fechaInput.value = formato(hoy);
  };

  function guardarAsistencia() {
    const fecha = document.getElementById("fecha").value;
    if (!fecha) {
      alert("Por favor selecciona una fecha 📅");
      return;
    }

    const filas = document.querySelectorAll("#tablaEstudiantes tr");
    let registro = { fecha: fecha, datos: [], presentes: 0, ausentes: 0, tardes: 0 };

    filas.forEach((fila, index) => {
      if (index === 0) return;
      const nombre = fila.cells[0].innerText;
      const nota = fila.cells[1].innerText;
      const asistencia = fila.querySelector(".asistencia").value;

      if (asistencia === "presente") registro.presentes++;
      else if (asistencia === "ausente") registro.ausentes++;
      else if (asistencia === "tarde") registro.tardes++;

      registro.datos.push({ nombre, nota, asistencia });
    });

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
              📅 ${reg.fecha} — ✅ ${reg.presentes} | ❌ ${reg.ausentes} | ⏰ ${reg.tardes}
            </button>
          </h2>
          <div id="${idCollapse}" class="accordion-collapse collapse" aria-labelledby="heading${index}" data-bs-parent="#historial">
            <div class="accordion-body">
              <table class="table table-sm table-bordered">
                <thead class="table-light">
                  <tr>
                    <th>Nombre</th>
                    <th>Nota</th>
                    <th>Asistencia</th>
                  </tr>
                </thead>
                <tbody>
      `;

      reg.datos.forEach(d => {
        let clase = d.asistencia === "presente" ? "text-success" : 
                    d.asistencia === "ausente" ? "text-danger" : "text-warning";

        html += `
          <tr>
            <td>${d.nombre}</td>
            <td>${d.nota}</td>
            <td class="${clase} fw-bold">${d.asistencia}</td>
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
          Fecha: reg.fecha,
          Nombre: d.nombre,
          Materia: d.nota,
          Asistencia: d.asistencia,
        });
      });
    });

    const ws = XLSX.utils.json_to_sheet(datosExcel);
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, "Asistencia");
    XLSX.writeFile(wb, "Historial_Asistencia.xlsx");
  }

  // PDF 📄
  async function descargarPDF() {
    if (historial.length === 0) {
      alert("No hay datos en el historial.");
      return;
    }

    const { jsPDF } = window.jspdf;
    const doc = new jsPDF();

    const curso = "Curso: Matemáticas 10°";
    const profesor = "Profesor: Juan Pérez";
    const fechaDescarga = new Date().toLocaleDateString();

    historial.forEach((reg, index) => {
      doc.setFontSize(16);
      doc.text("Reporte de Asistencia", 10, 15);
      doc.setFontSize(12);
      doc.text(curso, 10, 25);
      doc.text(profesor, 10, 32);

      let y = 45;
      doc.setFontSize(13);
      doc.text(`Fecha: ${reg.fecha}`, 10, y);
      y += 10;

      doc.setFontSize(12);
      doc.text(`✅ Presentes: ${reg.presentes} | ❌ Ausentes: ${reg.ausentes} | ⏰ Tarde: ${reg.tardes}`, 10, y);
      y += 10;

      reg.datos.forEach(d => {
        doc.text(`${d.nombre} - Nota: ${d.nota} - ${d.asistencia}`, 15, y);
        y += 8;
      });

      doc.setFontSize(10);
      doc.text(`Generado el: ${fechaDescarga}`, 10, 290);
      doc.text(`Página ${index + 1} de ${historial.length}`, 170, 290);

      if (index < historial.length - 1) doc.addPage();
    });

    doc.save("Historial_Asistencia.pdf");
  }
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
