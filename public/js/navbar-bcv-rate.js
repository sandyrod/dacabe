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

      const source = response.data.origen === "DolarApi" ? "DolarApi" : "registrada";
      element.textContent = "BCV (" + source + "): " + new Intl.NumberFormat("es-VE", {
        minimumFractionDigits: 4,
        maximumFractionDigits: 4,
      }).format(value);
    })
    .catch(function (error) {
      element.textContent = "BCV: no disponible";
      element.title = "No se pudo consultar la tasa BCV.";
      console.error("No se pudo consultar la tasa BCV.", error);
    });
})();
