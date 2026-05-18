document.addEventListener("DOMContentLoaded", () => {
  const form = document.getElementById("survey-form");
  const result = document.getElementById("survey-result");

  if (!form || !result) return;

  form.addEventListener("submit", (event) => {
    event.preventDefault();
    result.innerHTML = "<p>Finding your match...</p>";

    const fd = new FormData(form);
    fd.append("action", "save_survey");

    fetch("survey_process.php", { method: "POST", body: fd })
      .then((r) => r.json())
      .then((data) => {
        if (!data.success) {
          result.innerHTML = `<p style="color:red">${data.message}</p>`;
          return;
        }
        const osNote =
          data.os === "android"
            ? "Android focused options with customization and device variety."
            : data.os === "ios"
              ? "iOS focused picks for seamless Apple ecosystem integration."
              : "Flexible across iOS and Android ecosystems.";
        result.innerHTML = `
                    <h2>${data.headline}</h2>
                    <ul class="reco-list">
                        ${data.suggestions.map((s) => `<li>${s}</li>`).join("")}
                    </ul>
                    <p class="reco-meta">Priority: ${data.priority} focused recommendations.</p>
                    <p class="reco-meta">${osNote}</p>
                `;
      })
      .catch(() => {
        result.innerHTML =
          '<p style="color:red">An error occurred. Please try again.</p>';
      });
  });
});
