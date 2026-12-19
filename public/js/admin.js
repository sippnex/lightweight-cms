// Small behaviours of the admin pages. They live in this file and not in the views, because the
// Content Security Policy of the admin blocks inline scripts and on…="" attributes (core/SecurityHeaders.php).
(() => {
  // Forms with data-confirm="Question?" ask before they are sent, for example delete buttons.
  document.addEventListener("submit", (event) => {
    const form = event.target;
    if (form instanceof HTMLFormElement && form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
      event.preventDefault();
    }
  });

  // Home section form: show only the fields of the chosen type (admin/views/home-sections/form.php).
  const sectionType = document.getElementById("section-type");
  if (sectionType) {
    const blocks = document.querySelectorAll("[data-type-fields]");
    const sync = () => {
      blocks.forEach((block) => {
        const active = block.getAttribute("data-type-fields") === sectionType.value;
        block.hidden = !active;
        block.querySelectorAll("input, textarea, select").forEach((el) => {
          el.disabled = !active;
        });
      });
      sectionType.dispatchEvent(new Event("quill-refresh"));
    };
    sectionType.addEventListener("change", sync);
    sync();
  }

  // Copy buttons: data-copy-url (media library) or data-copy-text (recovery codes), with data-copied-label.
  document.querySelectorAll("[data-copy-url], [data-copy-text]").forEach((button) => {
    const label = button.textContent;
    button.addEventListener("click", async () => {
      const url = button.getAttribute("data-copy-url") ?? button.getAttribute("data-copy-text") ?? "";
      try {
        await navigator.clipboard.writeText(url);
        button.textContent = button.dataset.copiedLabel;
        setTimeout(() => {
          button.textContent = label;
        }, 1200);
      } catch (error) {
        window.prompt(`${label}:`, url);
      }
    });
  });

  // Buttons with data-print print the page (recovery codes).
  document.querySelectorAll("[data-print]").forEach((button) => {
    button.addEventListener("click", () => window.print());
  });
})();
