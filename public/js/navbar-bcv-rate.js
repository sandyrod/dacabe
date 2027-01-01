(function () {
  const element = document.getElementById("navbar-tasa-bcv");
  if (!element) return;

  const url = element.dataset.rateUrl;
  if (!url) {
    element.textContent = "BCV: no disponible";
    element.title = "No está configurada la URL de la tasa BCV.";
    console.error("No está configurada la URL de la tasa BCV.");
    return;
  }

  fetch(url, { headers: { Accept: "application/json" } })
    .then(function (response) {
      if (!response.ok) throw new Error("HTTP " + response.status);
      return response.json();
    })
    .then(function (response) {
      const value = Number(response.data && response.data.tasa);
      if (!Number.isFinite(value) || value <= 0) {
        throw new Error("La respuesta no contiene una tasa válida.");
      }

      const valueText = (response.data.provisional ? "BCV provisional: " : "BCV: ") + new Intl.NumberFormat("es-VE", {
        minimumFractionDigits: 4,
        maximumFractionDigits: 4,
      }).format(value);
      element.textContent = valueText;
      element.title = response.data.provisional ? "Tasa anterior provisional; la tasa requerida aún no está disponible." : "";

      const fechaActualizacion = response.data.fecha_actualizacion;
      if (typeof fechaActualizacion === "string" && fechaActualizacion.length >= 10) {
        const fecha = fechaActualizacion.substring(0, 10).split("-");
        if (fecha.length === 3) {
          const small = document.createElement("small");
          small.className = "d-block";
          small.style.fontSize = "0.65rem";
          small.style.lineHeight = "1";
          small.textContent = "Fecha: " + fecha[2] + "/" + fecha[1] + "/" + fecha[0];
          element.appendChild(small);
        }
      }
    })
    .catch(function (error) {
      element.textContent = "BCV: no disponible";
      element.title = "No se pudo consultar la tasa BCV.";
      console.error("No se pudo consultar la tasa BCV.", error);
    });
})();
