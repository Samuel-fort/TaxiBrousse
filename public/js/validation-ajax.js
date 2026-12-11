document.addEventListener("DOMContentLoaded", () => {
  const form = document.querySelector("#registerForm");
  if (!form) return;

  const statusBox = document.querySelector("#formStatus");
  const submitButton = document.querySelector("#submitButton");
  const submitButtonText = document.querySelector("#submitButtonText");
  const submitSpinner = document.querySelector("#submitSpinner");

  const map = {
    last_name: { input: "#last_name", err: "#last_nameError" },
    first_name: { input: "#first_name", err: "#first_nameError" },
    email: { input: "#email", err: "#emailError" },
    password: { input: "#password", err: "#passwordError" },
    confirm_password: { input: "#confirm_password", err: "#confirmPasswordError" },
    phone: { input: "#phone", err: "#phoneError" },
  };

  function setStatus(type, message) {
    if (!statusBox) return;
    if (!message) {
      statusBox.className = "alert d-none";
      statusBox.textContent = "";
      return;
    }
    statusBox.className = `alert alert-${type}`;
    statusBox.textContent = message;
  }

  function clearFeedback() {
    Object.keys(map).forEach((key) => {
      const input = document.querySelector(map[key].input);
      const error = document.querySelector(map[key].err);
      input.classList.remove("is-invalid", "is-valid");
      if (error) error.textContent = "";
    });
    setStatus(null, "");
  }

  function setSubmitting(isSubmitting) {
    submitButton.disabled = isSubmitting;
    submitButton.setAttribute("aria-busy", isSubmitting ? "true" : "false");
    submitSpinner.classList.toggle("d-none", !isSubmitting);
    submitButtonText.textContent = isSubmitting ? "Envoi en cours…" : "Créer mon compte";
  }

  window.addEventListener("pageshow", () => setSubmitting(false));

  function applyServerResult(data) {
    if (data.values && typeof data.values.phone === "string") {
      document.querySelector("#phone").value = data.values.phone;
    }

    Object.keys(map).forEach((key) => {
      const input = document.querySelector(map[key].input);
      const error = document.querySelector(map[key].err);
      const message = (data.errors && data.errors[key]) ? data.errors[key] : "";

      if (message) {
        input.classList.add("is-invalid");
        input.classList.remove("is-valid");
        if (error) error.textContent = message;
      } else {
        input.classList.remove("is-invalid");
        input.classList.add("is-valid");
        if (error) error.textContent = "";
      }
    });

    if (data.errors && data.errors._global) {
      setStatus("warning", data.errors._global);
    } else {
      setStatus(null, "");
    }
  }

  async function callValidate() {
    const formData = new FormData(form);
    const response = await fetch("/api/validate/register", {
      method: "POST",
      body: formData,
      headers: { "X-Requested-With": "XMLHttpRequest" },
    });
    const data = await response.json();

    if (!response.ok) {
      return {
        ok: false,
        errors: {
          _global: data.errors && data.errors._global
            ? data.errors._global
            : "La validation n’a pas pu être effectuée. Réessayez."
        },
        values: data.values || {}
      };
    }

    return data;
  }

  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    clearFeedback();
    setSubmitting(true);

    try {
      const data = await callValidate();
      applyServerResult(data);

      if (data.ok) {
        setStatus("info", "Envoi de la demande d’inscription.");
        form.submit();
      } else {
        if (!(data.errors && data.errors._global)) {
          setStatus("danger", "Veuillez corriger les erreurs.");
        }
        setSubmitting(false);
      }
    } catch (_) {
      setStatus("warning", "La demande n’a pas pu être envoyée. Réessayez.");
      setSubmitting(false);
    }
  });

  Object.keys(map).forEach((key) => {
    document.querySelector(map[key].input).addEventListener("blur", async () => {
      try {
        const data = await callValidate();
        applyServerResult(data);
      } catch (_) {
        setStatus("warning", "La validation est momentanément indisponible.");
      }
    });
  });
});
