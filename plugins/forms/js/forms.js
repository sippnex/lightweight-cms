(() => {
  // Forms widget (see ../views/forms.php, entry.php and field.php):
  // - repeated forms: add, remove, collapse and expand entries,
  // - checks in the browser with a list of errors above the form. The server checks everything again.

  const INVALID = '[aria-invalid="true"]';

  // Text of one input for its cell in the row of the entry.
  function cellText(input) {
    if (!input) {
      return "";
    }
    if (input.type === "checkbox") {
      return input.checked ? "✓" : "";
    }
    const value = input.value.trim();
    if (input.type === "date" && value) {
      const date = new Date(`${value}T00:00:00`);
      return Number.isNaN(date.getTime()) ? value : date.toLocaleDateString(document.documentElement.lang || undefined);
    }
    return value;
  }

  function updateCells(entry) {
    entry.querySelectorAll("[data-forms-cell]").forEach((cell) => {
      const key = cell.dataset.formsCell;
      cell.textContent = cellText(entry.querySelector(`[data-forms-body] [name$="[${key}]"]:not([type="hidden"])`));
    });
  }

  function setCollapsed(entry, collapsed) {
    const group = entry.closest("[data-forms-group]");
    const toggle = entry.querySelector("[data-forms-toggle]");
    entry.querySelector("[data-forms-body]").hidden = collapsed;
    entry.classList.toggle("is-collapsed", collapsed);
    toggle.setAttribute("aria-expanded", String(!collapsed));
    toggle.setAttribute("aria-label", collapsed ? group.dataset.labelExpand : group.dataset.labelCollapse);
  }

  // True if the browser has nothing to complain about. validity does not fire "invalid" events.
  function isValid(entry) {
    return [...entry.querySelectorAll("[data-forms-body] input, [data-forms-body] select, [data-forms-body] textarea")]
      .every((input) => input.validity.valid);
  }

  function mountGroup(group) {
    const list = group.querySelector("[data-forms-entries]");
    const template = group.querySelector("template");
    const addButton = group.querySelector("[data-forms-add]");
    const fullHint = group.querySelector("[data-forms-full]");
    const tools = group.querySelector("[data-forms-tools]");
    const min = Number(group.dataset.min);
    const max = Number(group.dataset.max);
    // Only has to be unique. The server numbers the entries in the order of the page.
    let nextIndex = list.children.length;

    function update() {
      const entries = [...list.children];
      entries.forEach((entry, i) => {
        entry.querySelectorAll("[data-forms-number]").forEach((number) => {
          number.textContent = i + 1;
        });
        entry.querySelector("[data-forms-remove]").hidden = entries.length <= min;
        entry.querySelector("[data-forms-toggle]").hidden = false;
      });
      addButton.hidden = entries.length >= max;
      fullHint.hidden = entries.length < max;
      tools.hidden = entries.length < 2;
      // The numbers are part of the names in the list of errors.
      group.dispatchEvent(new Event("forms:changed", { bubbles: true }));
    }

    addButton.addEventListener("click", () => {
      // Fold the entries that are complete, so that the list stays short.
      [...list.children].filter(isValid).forEach((entry) => setCollapsed(entry, true));
      list.insertAdjacentHTML("beforeend", template.innerHTML.replaceAll("__index__", nextIndex));
      nextIndex += 1;
      update();
      list.lastElementChild.querySelector("[data-forms-body]").querySelector("input, select, textarea").focus();
    });

    list.addEventListener("click", (event) => {
      const entry = event.target.closest("[data-forms-entry]");
      if (!entry) {
        return;
      }
      const button = event.target.closest("button");
      if (button?.hasAttribute("data-forms-remove")) {
        entry.remove();
        update();
        addButton.focus();
      } else if (button?.hasAttribute("data-forms-toggle") || (!button && event.target.closest("[data-forms-head]"))) {
        // The whole row opens and closes with the mouse. The keyboard uses the toggle button.
        setCollapsed(entry, !entry.classList.contains("is-collapsed"));
      }
    });

    const refresh = (event) => {
      const entry = event.target.closest("[data-forms-entry]");
      if (entry) {
        updateCells(entry);
      }
    };
    list.addEventListener("input", refresh);
    list.addEventListener("change", refresh);

    group.querySelector("[data-forms-collapse-all]").addEventListener("click", () => {
      [...list.children].forEach((entry) => setCollapsed(entry, true));
    });
    group.querySelector("[data-forms-expand-all]").addEventListener("click", () => {
      [...list.children].forEach((entry) => setCollapsed(entry, false));
    });

    update();
    [...list.children].forEach(updateCells);
    // After a failed submit, keep only the entries with errors open.
    const entries = [...list.children];
    if (entries.length > 1 && list.querySelector(INVALID)) {
      entries.forEach((entry) => setCollapsed(entry, !entry.querySelector(INVALID)));
    }
  }

  function mountValidation(form) {
    const messages = JSON.parse(form.dataset.formsMessages);
    const summary = form.querySelector("[data-forms-summary]");
    const summaryList = summary.querySelector("[data-forms-summary-list]");
    // Show the messages of this script instead of the bubbles of the browser.
    form.noValidate = true;
    // After the first try to send, errors update while the visitor corrects them.
    let checked = !summary.hidden;
    // role="alert" would read the list again after every correction. Moving the focus announces it once.
    summary.removeAttribute("role");
    if (checked) {
      summary.focus();
    }

    const fields = () => [...form.querySelectorAll("[data-forms-field]")];
    const control = (field) => field.querySelector("input, select, textarea");

    function errorOf(field) {
      const validity = control(field).validity;
      if (validity.valid) {
        return null;
      }
      return validity.valueMissing ? messages.required : messages[field.dataset.formsType] || messages.text;
    }

    // "Participant 2 – First name", as built by views/forms.php.
    function fieldName(field) {
      const entry = field.closest("[data-forms-entry]");
      const group = entry ? null : field.closest(".forms-group");
      const legend = (entry || group)?.querySelector("legend");
      const label = field.dataset.formsLabel;
      return legend ? `${legend.textContent.replace(/\s+/g, " ").trim()} – ${label}` : label;
    }

    function showError(field, message) {
      const input = control(field);
      const output = field.querySelector("[data-forms-error]");
      output.textContent = message || "";
      output.hidden = !message;
      if (message) {
        input.setAttribute("aria-invalid", "true");
        input.setAttribute("aria-describedby", output.id);
      } else {
        input.removeAttribute("aria-invalid");
        input.removeAttribute("aria-describedby");
      }
      const entry = field.closest("[data-forms-entry]");
      if (entry) {
        entry.querySelector("[data-forms-entry-status]").textContent = entry.querySelector(INVALID) ? messages.entry : "";
      }
    }

    function renderSummary() {
      summaryList.querySelectorAll("li:not([data-forms-static])").forEach((item) => item.remove());
      fields().forEach((field) => {
        if (!control(field).matches(INVALID)) {
          return;
        }
        const link = document.createElement("a");
        link.href = `#${control(field).id}`;
        link.textContent = `${fieldName(field)}: ${field.querySelector("[data-forms-error]").textContent}`;
        const item = document.createElement("li");
        item.append(link);
        summaryList.append(item);
      });
      summary.hidden = summaryList.children.length === 0;
    }

    // A link in the list opens the collapsed entry of its field first.
    summaryList.addEventListener("click", (event) => {
      const link = event.target.closest("a");
      const target = link && document.getElementById(link.hash.slice(1));
      if (!target) {
        return;
      }
      event.preventDefault();
      const entry = target.closest("[data-forms-entry]");
      if (entry?.classList.contains("is-collapsed")) {
        setCollapsed(entry, false);
      }
      target.scrollIntoView({ block: "center" });
      target.focus({ preventScroll: true });
    });

    form.addEventListener("submit", (event) => {
      checked = true;
      // Errors that only the server can find (number of entries, too many inputs) are checked there again.
      form.querySelectorAll("[data-forms-static]").forEach((item) => item.remove());
      form.querySelectorAll("[data-forms-group-error]").forEach((item) => {
        item.hidden = true;
      });
      summary.querySelector(".forms-summary-title").textContent = messages.summary;
      fields().forEach((field) => showError(field, errorOf(field)));
      // Open the entries with errors, fold the others.
      form.querySelectorAll("[data-forms-entries]").forEach((list) => {
        const entries = [...list.children];
        entries.forEach((entry) => {
          const invalid = Boolean(entry.querySelector(INVALID));
          if (invalid || entries.length > 1) {
            setCollapsed(entry, !invalid);
          }
        });
      });
      renderSummary();
      if (!summary.hidden) {
        event.preventDefault();
        summary.scrollIntoView({ block: "start" });
        summary.focus({ preventScroll: true });
      }
    });

    // While typing, only remove errors. New errors appear when the visitor leaves the field.
    form.addEventListener("input", (event) => {
      const field = event.target.closest("[data-forms-field]");
      if (checked && field && control(field).matches(INVALID) && errorOf(field) === null) {
        showError(field, null);
        renderSummary();
      }
    });
    form.addEventListener("change", (event) => {
      const field = event.target.closest("[data-forms-field]");
      if (checked && field) {
        showError(field, errorOf(field));
        renderSummary();
      }
    });
    form.addEventListener("forms:changed", () => {
      if (checked) {
        renderSummary();
      }
    });
  }

  document.querySelectorAll("[data-forms-group]").forEach(mountGroup);
  document.querySelectorAll("form[data-forms]").forEach(mountValidation);

  // Entering many participants takes time. Keep the session alive, otherwise the form cannot be sent.
  if (document.querySelector("[data-forms]")) {
    setInterval(() => fetch("/plugin/forms/keep-alive").catch(() => {}), 5 * 60 * 1000);
  }
})();
