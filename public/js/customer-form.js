document.addEventListener("DOMContentLoaded", () => {
  const form = document.querySelector("#customerForm");
  if (!form) return;

  const button = document.querySelector("#customerSubmit");
  const buttonText = document.querySelector("#customerSubmitText");
  const spinner = document.querySelector("#customerSubmitSpinner");
  let submitted = false;

  window.addEventListener("pageshow", () => {
    submitted = false;
    button.disabled = false;
    button.setAttribute("aria-busy", "false");
    buttonText.textContent = "Enregistrer";
    spinner.classList.add("d-none");
  });

  form.addEventListener("submit", (event) => {
    if (submitted) {
      event.preventDefault();
      return;
    }

    submitted = true;
    button.disabled = true;
    button.setAttribute("aria-busy", "true");
    buttonText.textContent = "Enregistrement…";
    spinner.classList.remove("d-none");
  });
});
