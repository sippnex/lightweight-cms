(() => {
  // Forms widget (see ../views/forms.php, entry.php and field.php):
  // - repeated forms: add, remove, collapse and expand entries,
  // - checks in the browser with a list of errors above the form. The server checks everything again.

  const INVALID = '[aria-invalid="true"]';

  // Rules "if <condition> then <actions>" (see ../src/FormsRules.php and FormsCondition.php, which decide
  // in the same way on the server). Each scope has its own rules: the form, an inserted form, one entry.
  const scopeOf = (el) => el.parentElement.closest("[data-forms-scope]");
  const control = (field) => field.querySelector("input, select, textarea");
  // All inputs of a field: one, or one checkbox per option of a checkbox group.
  const controls = (field) => [...field.querySelectorAll("input, select, textarea")];
  const STATES = { visible: ["show", "hide"], required: ["require", "optional"], enabled: ["enable", "disable"] };
  const ROUNDS = 10;

  function compare(type, a, b) {
    if (type === "number") {
      const [x, y] = [a, b].map((v) => (v.trim() === "" ? NaN : Number(v)));
      return Number.isNaN(x) || Number.isNaN(y) ? null : Math.sign(x - y);
    }
    const [x, y] = type === "date" ? [a, b] : [a.toLowerCase(), b.toLowerCase()];
    return x === y ? 0 : x < y ? -1 : 1;
  }

  // A group (all = AND, any = OR, none = NOT) or a single check.
  function met(condition, values, types) {
    if (condition.match) {
      const results = condition.items.map((item) => met(item, values, types));
      if (condition.match === "all") return results.every(Boolean);
      if (condition.match === "any") return results.some(Boolean);
      return !results.some(Boolean);
    }
    const type = types[condition.field];
    if (!type || type === "form") {
      return false;
    }
    const value = values[condition.field] ?? "";
    const expected = String(condition.value ?? "");
    if (Array.isArray(value)) {
      // The checked options of a checkbox group.
      if (condition.op === "filled") return value.length > 0;
      if (condition.op === "empty") return value.length === 0;
      return condition.op === "contains" && value.includes(expected);
    }
    const order = compare(type, value, expected);
    switch (condition.op) {
      case "filled": return value !== "";
      case "empty": return value === "";
      case "eq": return order === 0;
      case "neq": return order !== 0;
      case "contains": return expected !== "" && value.toLowerCase().includes(expected.toLowerCase());
      case "lt": return value !== "" && order === -1;
      case "gt": return value !== "" && order === 1;
      default: return false;
    }
  }

  // The "if" wins over the "else". Without a matching rule, the "else" follows from which rules exist.
  function decide(base, hasOn, hasOff, on, off) {
    if (off) return false;
    if (on) return true;
    if (hasOn && !hasOff) return false;
    if (hasOff && !hasOn) return true;
    return base;
  }

  // visible, required and enabled of every field in the scope.
  function statesOf(scope) {
    const rules = JSON.parse(scope.dataset.formsRules || "[]");
    const fields = [...scope.querySelectorAll("[data-forms-field]")].filter((field) => scopeOf(field) === scope);
    const types = {};
    const raw = {};
    const base = {};
    fields.forEach((field) => {
      const key = field.dataset.formsKey;
      types[key] = field.dataset.formsType;
      base[key] = { visible: true, required: field.dataset.formsRequired === "1", enabled: true };
      if (types[key] === "checkboxes") {
        raw[key] = controls(field).filter((input) => input.checked).map((input) => input.value);
      } else if (types[key] !== "form") {
        const input = control(field);
        raw[key] = types[key] === "checkbox" ? (input.checked ? "1" : "") : input.value.trim();
      }
    });

    let states = base;
    // Rules can depend on each other: repeat until nothing changes, as on the server.
    for (let round = 0; round < ROUNDS; round += 1) {
      // Hidden and deactivated fields count as empty.
      const values = {};
      Object.keys(raw).forEach((key) => {
        const empty = Array.isArray(raw[key]) ? [] : "";
        values[key] = states[key].visible && states[key].enabled ? raw[key] : empty;
      });
      const has = {};
      const matched = {};
      rules.forEach((rule) => {
        const isMet = met(rule.when, values, types);
        rule.then.forEach(({ action, field }) => {
          (has[field] ||= {})[action] = true;
          if (isMet) {
            (matched[field] ||= {})[action] = true;
          }
        });
      });
      const next = {};
      Object.keys(base).forEach((key) => {
        next[key] = {};
        Object.entries(STATES).forEach(([state, [on, off]]) => {
          next[key][state] = decide(base[key][state], !!has[key]?.[on], !!has[key]?.[off], !!matched[key]?.[on], !!matched[key]?.[off]);
        });
      });
      if (JSON.stringify(next) === JSON.stringify(states)) {
        break;
      }
      states = next;
    }
    return { fields, states };
  }

  // Show, hide, require and (de)activate fields and inserted forms. Inactive inputs are disabled: the
  // browser neither checks nor sends them. Outer scopes come first in the page, so an inserted form is
  // up to date before its own rules run.
  function applyRules(form) {
    [form, ...form.querySelectorAll("[data-forms-scope]")].forEach((scope) => {
      const { fields, states } = statesOf(scope);
      fields.forEach((field) => {
        const state = states[field.dataset.formsKey];
        const isActive = state.visible && state.enabled;
        field.hidden = !state.visible;
        if (field.dataset.formsType === "form") {
          field.disabled = !isActive; // a disabled fieldset disables everything inside
          return;
        }
        field.classList.toggle("is-disabled", !state.enabled);
        field.querySelector("[data-forms-star]").hidden = !state.required;
        controls(field).forEach((input) => {
          input.disabled = !isActive;
        });
        if (field.dataset.formsType === "checkboxes") {
          // "required" on a checkbox would require that very box. checkGroup() checks the group instead.
          field.toggleAttribute("data-forms-is-required", state.required && isActive);
          checkGroup(field);
        } else {
          control(field).required = state.required && isActive;
        }
      });
    });
  }

  // A checkbox group: at least one box if required, and the number of boxes set in the admin. The
  // browser has no such check, so the first box carries the message as its own (setCustomValidity).
  function checkGroup(field) {
    const inputs = controls(field);
    const count = inputs.filter((input) => input.checked).length;
    const messages = JSON.parse(field.dataset.formsMessages || "{}");
    const min = Number(field.dataset.formsMin || 0);
    const max = field.dataset.formsMax ? Number(field.dataset.formsMax) : Infinity;
    let message = "";
    if (count === 0) {
      message = field.hasAttribute("data-forms-is-required") ? messages.valueMissing : "";
    } else if (count < min) {
      message = messages.tooFew;
    } else if (count > max) {
      message = messages.tooMany;
    }
    inputs[0]?.setCustomValidity(message || "");
  }

  // Text of one field for its cell in the row of the entry.
  function cellText(field) {
    if (field.dataset.formsType === "checkboxes") {
      return controls(field).filter((box) => box.checked && !box.disabled).map((box) => box.value).join(", ");
    }
    const input = control(field);
    if (!input || input.disabled) {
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
      const field = entry.querySelector(`[data-forms-body] [data-forms-field][data-forms-key="${cell.dataset.formsCell}"]`);
      cell.textContent = field ? cellText(field) : "";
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

  // Browsers report a too short text only after typing, not for values that were already there.
  function isTooShort(input) {
    const length = [...input.value.trim()].length;
    return input.minLength > 0 && length > 0 && length < input.minLength;
  }

  // True if the browser has nothing to complain about. validity does not fire "invalid" events.
  function isValid(entry) {
    return [...entry.querySelectorAll("[data-forms-body] input, [data-forms-body] select, [data-forms-body] textarea")]
      .every((input) => !input.willValidate || (input.validity.valid && !isTooShort(input)));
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

    // Fields with an input: inserted forms are fields too, but their inputs are checked one by one.
    const fields = () => [...form.querySelectorAll('[data-forms-field]:not([data-forms-type="form"])')];

    // The message for the first problem: required, a limit from the admin (data-forms-messages), or a
    // wrong format for the type.
    function errorOf(field) {
      if (field.dataset.formsType === "checkboxes") {
        checkGroup(field);
      }
      const input = control(field);
      const tooShort = isTooShort(input);
      if (!input.willValidate || (input.validity.valid && !tooShort)) {
        return null;
      }
      if (input.validity.customError) {
        return input.validationMessage;
      }
      if (input.validity.valueMissing) {
        return messages.required;
      }
      const limits = JSON.parse(field.dataset.formsMessages || "{}");
      const broken = Object.keys(limits).find((check) => (check === "tooShort" ? tooShort : input.validity[check]));
      return broken ? limits[broken] : messages[field.dataset.formsType] || messages.text;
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
      const output = field.querySelector("[data-forms-error]");
      output.textContent = message || "";
      output.hidden = !message;
      controls(field).forEach((input) => {
        if (message) {
          input.setAttribute("aria-invalid", "true");
          input.setAttribute("aria-describedby", output.id);
        } else {
          input.removeAttribute("aria-invalid");
          input.removeAttribute("aria-describedby");
        }
      });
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
      applyRules(form);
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

    // A field that a rule hid, deactivated or made optional loses its error.
    function update() {
      applyRules(form);
      if (!checked) {
        return;
      }
      fields().forEach((field) => {
        if (control(field).matches(INVALID) && errorOf(field) === null) {
          showError(field, null);
        }
      });
      renderSummary();
    }

    // While typing, only remove errors. New errors appear when the visitor leaves the field.
    form.addEventListener("input", update);
    form.addEventListener("change", (event) => {
      const field = event.target.closest('[data-forms-field]:not([data-forms-type="form"])');
      if (checked && field) {
        showError(field, errorOf(field));
      }
      update();
    });
    form.addEventListener("forms:changed", update);
    applyRules(form);
  }

  document.querySelectorAll("[data-forms-group]").forEach(mountGroup);
  document.querySelectorAll("form[data-forms]").forEach(mountValidation);

  // Entering many participants takes time. Keep the session alive, otherwise the form cannot be sent.
  if (document.querySelector("[data-forms]")) {
    setInterval(() => fetch("/plugin/forms/keep-alive").catch(() => {}), 5 * 60 * 1000);
  }
})();
