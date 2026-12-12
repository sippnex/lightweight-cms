(() => {
  const mounts = document.querySelectorAll("[data-quill]");
  if (!mounts.length || typeof Quill === "undefined") {
    return;
  }

  // Translated strings come from data attributes on the script tag (layouts/admin.php).
  const text = document.currentScript.dataset;

  // Quill sets its own texts in CSS. admin.css replaces them with these custom properties.
  const quillTexts = {
    "--ql-normal": text.normal,
    "--ql-heading-2": text["heading-2"],
    "--ql-heading-3": text["heading-3"],
    "--ql-visit-url": text.visitUrl,
    "--ql-enter-link": text.enterLink,
    "--ql-edit": text.edit,
    "--ql-remove": text.remove,
    "--ql-save": text.save,
  };
  Object.entries(quillTexts).forEach(([name, value]) => {
    document.documentElement.style.setProperty(name, JSON.stringify(value));
  });

  const csrfInput = document.querySelector('input[name="_csrf"]');
  const csrfToken = csrfInput instanceof HTMLInputElement ? csrfInput.value : "";

  async function uploadImage(file) {
    const body = new FormData();
    body.append("file", file);
    body.append("_csrf", csrfToken);
    body.append("response", "json");
    if (file.name) {
      body.append("alt", file.name.replace(/\.[^.]+$/, ""));
    }

    const res = await fetch("/admin/media/upload", {
      method: "POST",
      headers: { Accept: "application/json" },
      body,
      credentials: "same-origin",
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok || !data.ok || !data.url) {
      throw new Error(data.error || text.uploadFailed);
    }
    return data;
  }

  function imageHandler() {
    const input = document.createElement("input");
    input.type = "file";
    input.accept = "image/jpeg,image/png,image/webp,image/gif";
    input.click();
    input.addEventListener("change", async () => {
      const file = input.files && input.files[0];
      if (!file) {
        return;
      }
      const quill = this.quill;
      const range = quill.getSelection(true);
      try {
        const data = await uploadImage(file);
        quill.insertEmbed(range.index, "image", data.url, "user");
        if (data.alt) {
          const img = quill.root.querySelector(`img[src="${CSS.escape(data.url)}"]`);
          if (img) {
            img.setAttribute("alt", data.alt);
          }
        }
        quill.setSelection(range.index + 1, 0, "user");
      } catch (err) {
        alert(err instanceof Error ? err.message : text.uploadFailed);
      }
    });
  }

  const toolbar = {
    container: [
      [{ header: [2, 3, false] }],
      ["bold", "italic", "underline"],
      [{ list: "ordered" }, { list: "bullet" }],
      ["link", "image"],
      ["clean"],
    ],
    handlers: {
      image: imageHandler,
    },
  };

  const editors = [];

  mounts.forEach((textarea) => {
    if (!(textarea instanceof HTMLTextAreaElement)) {
      return;
    }

    textarea.classList.add("quill-source");
    textarea.setAttribute("aria-hidden", "true");
    textarea.tabIndex = -1;

    const host = document.createElement("div");
    host.className = "quill-host";
    textarea.insertAdjacentElement("afterend", host);

    const quill = new Quill(host, {
      theme: "snow",
      modules: { toolbar },
      placeholder: textarea.getAttribute("placeholder") || text.placeholder,
    });

    const initial = textarea.value.trim();
    if (initial) {
      quill.clipboard.dangerouslyPasteHTML(initial);
    }

    const sync = () => {
      const html = quill.root.innerHTML;
      textarea.value = html === "<p><br></p>" ? "" : html;
    };

    quill.on("text-change", sync);
    sync();

    editors.push({ textarea, quill, host });
  });

  document.querySelectorAll("form").forEach((form) => {
    form.addEventListener("submit", () => {
      editors.forEach(({ textarea, quill }) => {
        if (!textarea.disabled) {
          const html = quill.root.innerHTML;
          textarea.value = html === "<p><br></p>" ? "" : html;
        }
      });
    });
  });

  const refreshDisabled = () => {
    editors.forEach(({ textarea, host }) => {
      const disabled = textarea.disabled;
      host.classList.toggle("is-disabled", disabled);
      host.querySelector(".ql-editor")?.setAttribute(
        "contenteditable",
        disabled ? "false" : "true",
      );
    });
  };

  const typeSelect = document.getElementById("section-type");
  if (typeSelect) {
    typeSelect.addEventListener("change", () => queueMicrotask(refreshDisabled));
    typeSelect.addEventListener("quill-refresh", refreshDisabled);
  }
  refreshDisabled();
})();
