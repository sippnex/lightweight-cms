(() => {
  // Repeated forms: add, remove, collapse and expand entries (see ../views/forms.php and ../views/entry.php).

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

    function setCollapsed(entry, collapsed) {
      const toggle = entry.querySelector("[data-forms-toggle]");
      entry.querySelector("[data-forms-body]").hidden = collapsed;
      entry.classList.toggle("is-collapsed", collapsed);
      toggle.setAttribute("aria-expanded", String(!collapsed));
      toggle.setAttribute("aria-label", collapsed ? group.dataset.labelExpand : group.dataset.labelCollapse);
    }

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

    // The browser cannot show the message of an invalid field that is hidden: open its entry first.
    group.closest("form").addEventListener(
      "invalid",
      (event) => {
        const entry = event.target.closest(".is-collapsed");
        if (entry && list.contains(entry)) {
          setCollapsed(entry, false);
        }
      },
      true
    );

    update();
    [...list.children].forEach(updateCells);
    // After a failed submit, keep only the entries with errors open.
    const entries = [...list.children];
    if (entries.length > 1 && list.querySelector('[aria-invalid="true"]')) {
      entries.forEach((entry) => setCollapsed(entry, !entry.querySelector('[aria-invalid="true"]')));
    }
  }

  document.querySelectorAll("[data-forms-group]").forEach(mountGroup);

  // Entering many participants takes time. Keep the session alive, otherwise the form cannot be sent.
  if (document.querySelector("[data-forms]")) {
    setInterval(() => fetch("/plugin/forms/keep-alive").catch(() => {}), 5 * 60 * 1000);
  }
})();
