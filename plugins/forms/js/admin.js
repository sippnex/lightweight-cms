(() => {
  // Form builder (see ../views/admin/form.php and field.php), in two tabs:
  // - Fields: add, move and remove fields, show the settings that fit their type,
  // - Logic: rules "if <condition> then <actions>" (see ../src/FormsRules.php), kept as JSON in a hidden input.
  const form = document.querySelector("[data-forms-builder]");
  if (!form) {
    return;
  }
  const config = JSON.parse(form.dataset.formsBuilderConfig);
  const { labels } = config;
  const t = (key) => labels[key] ?? key;

  // ---------------------------------------------------------------- Tabs

  const tabs = [...form.querySelectorAll("[data-forms-tab]")];

  function showTab(name, focus = false) {
    tabs.forEach((tab) => {
      const selected = tab.dataset.formsTab === name;
      tab.setAttribute("aria-selected", String(selected));
      tab.tabIndex = selected ? 0 : -1;
      form.querySelector(`[data-forms-panel="${tab.dataset.formsTab}"]`).hidden = !selected;
      if (selected && focus) {
        tab.focus();
      }
    });
    if (name === "logic") {
      renderRules();
    }
  }

  tabs.forEach((tab, i) => {
    tab.addEventListener("click", () => showTab(tab.dataset.formsTab));
    tab.addEventListener("keydown", (event) => {
      const step = { ArrowRight: 1, ArrowLeft: -1 }[event.key];
      if (step) {
        event.preventDefault();
        showTab(tabs[(i + step + tabs.length) % tabs.length].dataset.formsTab, true);
      }
    });
  });

  // ---------------------------------------------------------------- Fields

  const rows = form.querySelector("[data-forms-rows]");
  const template = form.querySelector("[data-forms-template]");
  const addButton = form.querySelector("[data-forms-add]");
  // Only has to be unique. The server uses the order of the page.
  let nextIndex = rows.children.length;

  // New fields get their key here, so that rules can refer to them before saving.
  function newKey() {
    const bytes = crypto.getRandomValues(new Uint8Array(5));
    return `f${[...bytes].map((b) => b.toString(16).padStart(2, "0")).join("")}`;
  }

  // The fields as the rules see them: key, name, type and options.
  function fieldList() {
    return [...rows.children].map((row, i) => ({
      key: row.querySelector("[data-forms-key]").value,
      label: row.querySelector("[data-forms-label]").value.trim() || `${t("field")} ${i + 1}`,
      type: row.querySelector("[data-forms-type]").value,
      options: row.querySelector("[data-forms-options]").value.split("\n").map((o) => o.trim()).filter(Boolean),
    }));
  }

  function updateRows() {
    const all = [...rows.children];
    all.forEach((row, i) => {
      const type = row.querySelector("[data-forms-type]").value;
      row.querySelector("[data-forms-key]").value ||= newKey();
      const multiple = type === "form" && row.querySelector("[data-forms-multiple]").checked;
      row.querySelector("[data-forms-number]").textContent = i + 1;
      row.querySelector("[data-forms-up]").disabled = i === 0;
      row.querySelector("[data-forms-down]").disabled = i === all.length - 1;
      row.querySelectorAll("[data-forms-if], [data-forms-unless]").forEach((el) => {
        el.hidden = el.dataset.formsIf !== undefined
          ? !el.dataset.formsIf.split(" ").includes(type)
          : el.dataset.formsUnless.split(" ").includes(type);
      });
      row.querySelectorAll("[data-forms-if-multiple]").forEach((el) => {
        el.hidden = !multiple;
      });
      // Disabled inputs are not sent and cannot block saving with a value nobody sees.
      row.querySelectorAll("input, select, textarea").forEach((input) => {
        const hidden = input.closest("[hidden]");
        input.disabled = Boolean(hidden && row.contains(hidden));
      });
    });
  }

  addButton.addEventListener("click", () => {
    rows.insertAdjacentHTML("beforeend", template.innerHTML.replaceAll("__index__", nextIndex));
    nextIndex += 1;
    updateRows();
    rows.lastElementChild.querySelector('input[type="text"]').focus();
  });

  rows.addEventListener("change", updateRows);
  rows.addEventListener("click", (event) => {
    const button = event.target.closest("button");
    const row = event.target.closest("[data-forms-row]");
    if (!button || !row) {
      return;
    }
    if (button.hasAttribute("data-forms-delete")) {
      row.remove();
      addButton.focus();
    } else if (button.hasAttribute("data-forms-up")) {
      row.previousElementSibling.before(row);
    } else if (button.hasAttribute("data-forms-down")) {
      row.nextElementSibling.after(row);
    }
    updateRows();
    // Moving a row drops the focus. At the end of the list the button is disabled, so use the other one.
    if (row.isConnected) {
      (button.disabled ? row.querySelector("[data-forms-up]:enabled, [data-forms-down]:enabled") : button)?.focus();
    }
  });

  // ---------------------------------------------------------------- Rules

  const rulesBox = form.querySelector("[data-forms-rules]");
  const rulesInput = form.querySelector("[data-forms-rules-input]");
  const ruleCount = form.querySelector("[data-forms-rule-count]");
  let rules = JSON.parse(rulesInput.value || "[]");
  let invalidRule = Number(form.dataset.formsInvalidRule || 0);

  const newCheck = () => ({ field: "", op: "", value: "" });
  const newGroup = (match) => ({ match, items: [newCheck()] });
  const newAction = () => ({ action: "show", field: "" });

  function save() {
    rulesInput.value = JSON.stringify(rules);
    ruleCount.textContent = rules.length;
  }

  function el(tag, attributes = {}, children = []) {
    const node = document.createElement(tag);
    Object.entries(attributes).forEach(([name, value]) => {
      if (name === "text") {
        node.textContent = value;
      } else if (value !== null && value !== false) {
        node.setAttribute(name, value === true ? "" : value);
      }
    });
    node.append(...children);
    return node;
  }

  function select(path, label, options, value, onChange) {
    const node = el("select", { "data-path": path, "aria-label": label });
    node.append(...options.map(([optionValue, text]) => new Option(text, optionValue)));
    node.value = value;
    node.addEventListener("change", () => {
      onChange(node.value);
      save();
      renderRules(path);
    });
    return node;
  }

  function button(path, text, onClick, extra = {}) {
    const node = el("button", { type: "button", class: "btn btn-secondary", "data-path": path, ...extra, text });
    node.addEventListener("click", () => {
      onClick();
      save();
      renderRules(node.dataset.focus || path);
    });
    return node;
  }

  function fieldOptions(fields, value, filter = () => true) {
    const options = fields.filter(filter).map((f) => [f.key, f.label]);
    if (value && !fields.some((f) => f.key === value)) {
      options.push([value, t("condition_missing")]); // the field was removed: show it, saving will fail
    }
    return [["", t("condition_choose")], ...options];
  }

  function operatorLabel(type, op) {
    const special = {
      date_lt: "op_before",
      date_gt: "op_after",
      checkbox_filled: "op_checked",
      checkbox_empty: "op_unchecked",
      checkboxes_contains: "op_includes",
      checkboxes_filled: "op_some_checked",
      checkboxes_empty: "op_none_checked",
    };
    return t(special[`${type}_${op}`] || `op_${op}`);
  }

  const hasOptions = (field) => field.type === "select" || field.type === "checkboxes";

  // One check: field, operator and value, with an input for the value that fits the field.
  function renderCheck(check, path, fields, onRemove) {
    const field = fields.find((f) => f.key === check.field);
    const operators = field ? config.operators[field.type] || [] : [];
    if (!operators.includes(check.op)) {
      check.op = operators[0] || "";
    }
    const needsValue = field && config.withValue.includes(check.op);
    if (!needsValue) {
      check.value = "";
    } else if (hasOptions(field) && !field.options.includes(check.value)) {
      check.value = field.options[0] || "";
    }

    let valueInput = null;
    if (needsValue && hasOptions(field)) {
      valueInput = select(`${path}.value`, t("condition_value"), field.options.map((o) => [o, o]), check.value, (v) => {
        check.value = v;
      });
    } else if (needsValue) {
      valueInput = el("input", {
        type: { number: "number", date: "date" }[field.type] || "text",
        step: field.type === "number" ? "any" : null,
        value: check.value,
        "aria-label": t("condition_value"),
        "data-path": `${path}.value`,
        maxlength: "500",
      });
      valueInput.addEventListener("input", () => {
        check.value = valueInput.value;
        save();
      });
    }

    return el("div", { class: "forms-check-row" }, [
      select(`${path}.field`, t("condition_field"), fieldOptions(fields, check.field, (f) => f.type !== "form"), check.field, (v) => {
        check.field = v;
      }),
      field
        ? select(`${path}.op`, t("condition_op"), operators.map((op) => [op, operatorLabel(field.type, op)]), check.op, (v) => {
          check.op = v;
        })
        : el("span"),
      valueInput || el("span"),
      button(`${path}.remove`, "×", onRemove, { "aria-label": t("remove_check"), title: t("remove_check"), class: "btn btn-secondary forms-icon-btn" }),
    ]);
  }

  // A group: all (AND), any (OR) or none (NOT) of its checks and, at the top, of its groups.
  function renderGroup(group, path, fields, depth, onRemove) {
    const items = group.items.map((item, i) => {
      const remove = () => group.items.splice(i, 1);
      return item.match
        ? renderGroup(item, `${path}.${i}`, fields, depth + 1, remove)
        : renderCheck(item, `${path}.${i}`, fields, remove);
    });
    const matches = ["all", "any", "none"].map((m) => [m, t(`match_${m}`)]);
    const tools = [
      button(`${path}.addCheck`, `+ ${t("add_check")}`, () => group.items.push(newCheck())),
    ];
    if (depth === 1) {
      tools.push(button(`${path}.addGroup`, `+ ${t("add_group")}`, () => group.items.push(newGroup("any"))));
    } else {
      tools.push(button(`${path}.remove`, t("remove_group"), onRemove));
    }
    return el("div", { class: `forms-condition-group depth-${depth}` }, [
      el("div", { class: "forms-group-head" }, [
        depth > 1 ? el("strong", { text: t("group") }) : el("span"),
        select(`${path}.match`, t("if"), matches, group.match, (v) => {
          group.match = v;
        }),
      ]),
      el("div", { class: "forms-group-items" }, items),
      el("div", { class: "admin-actions" }, tools),
    ]);
  }

  function renderAction(action, path, fields, onRemove) {
    const target = fields.find((f) => f.key === action.field);
    const allowed = target?.type === "form" ? config.formActions : config.actions;
    if (!allowed.includes(action.action)) {
      action.action = allowed[0];
    }
    return el("div", { class: "forms-action-row" }, [
      select(`${path}.action`, t("action"), allowed.map((a) => [a, t(`action_${a}`)]), action.action, (v) => {
        action.action = v;
      }),
      select(`${path}.field`, t("action_field"), fieldOptions(fields, action.field), action.field, (v) => {
        action.field = v;
      }),
      el("span", { class: "hint forms-else", text: t(`else_${action.action}`) }),
      button(`${path}.remove`, "×", onRemove, { "aria-label": t("remove_action"), title: t("remove_action"), class: "btn btn-secondary forms-icon-btn" }),
    ]);
  }

  function renderRule(rule, i, fields) {
    const path = `r${i}`;
    const move = (to) => () => {
      rules.splice(to, 0, ...rules.splice(i, 1));
    };
    const up = button(`${path}.up`, "↑", move(i - 1), { "aria-label": t("move_up"), disabled: i === 0 });
    up.dataset.focus = `r${i - 1}.up`;
    const down = button(`${path}.down`, "↓", move(i + 1), { "aria-label": t("move_down"), disabled: i === rules.length - 1 });
    down.dataset.focus = `r${i + 1}.down`;
    const remove = button(`${path}.remove`, t("remove_rule"), () => rules.splice(i, 1));
    remove.dataset.focus = "addRule";

    return el("fieldset", { class: `forms-rule${invalidRule === i + 1 ? " is-invalid" : ""}`, "data-rule": i + 1 }, [
      el("legend", { text: `${t("rule")} ${i + 1}` }),
      el("div", { class: "forms-rule-part" }, [
        el("strong", { class: "forms-rule-keyword", text: t("if") }),
        renderGroup(rule.when, `${path}.when`, fields, 1, null),
      ]),
      el("div", { class: "forms-rule-part" }, [
        el("strong", { class: "forms-rule-keyword", text: t("then") }),
        el("div", { class: "forms-group-items" }, [
          ...rule.then.map((action, a) => renderAction(action, `${path}.then.${a}`, fields, () => rule.then.splice(a, 1))),
          el("div", { class: "admin-actions" }, [
            button(`${path}.addAction`, `+ ${t("add_action")}`, () => rule.then.push(newAction())),
          ]),
        ]),
      ]),
      el("div", { class: "admin-actions" }, [up, down, remove]),
    ]);
  }

  // Draws all rules again and puts the focus back on the control with the same path.
  function renderRules(focusPath = null) {
    const fields = fieldList();
    rulesBox.replaceChildren(
      ...(rules.length ? rules.map((rule, i) => renderRule(rule, i, fields)) : [el("p", { class: "hint", text: t("no_rules") })])
    );
    save();
    const target = focusPath && (rulesBox.querySelector(`[data-path="${focusPath}"]`) || (focusPath === "addRule" && addRuleButton));
    target?.focus();
  }

  const addRuleButton = form.querySelector("[data-forms-add-rule]");
  addRuleButton.dataset.path = "addRule";
  addRuleButton.addEventListener("click", () => {
    rules.push({ when: newGroup("all"), then: [newAction()] });
    renderRules(`r${rules.length - 1}.when.0.field`);
  });
  // Fields can change while the rules are open in the other tab: draw them again when they do.
  rows.addEventListener("change", () => renderRules());
  form.addEventListener("submit", save);

  updateRows();
  renderRules();
  if (invalidRule) {
    showTab("logic");
    rulesBox.querySelector(`[data-rule="${invalidRule}"]`)?.scrollIntoView({ block: "center" });
    invalidRule = 0;
  }
})();
