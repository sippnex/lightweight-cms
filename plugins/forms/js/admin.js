(() => {
  // Form builder: add, move and remove fields (see ../views/admin/form.php and field.php).
  const form = document.querySelector("[data-forms-builder]");
  if (!form) {
    return;
  }
  const rows = form.querySelector("[data-forms-rows]");
  const template = form.querySelector("[data-forms-template]");
  const addButton = form.querySelector("[data-forms-add]");
  // Only has to be unique. The server uses the order of the page.
  let nextIndex = rows.children.length;

  function update() {
    [...rows.children].forEach((row, i, all) => {
      const type = row.querySelector("[data-forms-type]").value;
      const multiple = type === "form" && row.querySelector("[data-forms-multiple]").checked;
      row.querySelector("[data-forms-number]").textContent = i + 1;
      row.querySelector("[data-forms-up]").disabled = i === 0;
      row.querySelector("[data-forms-down]").disabled = i === all.length - 1;
      row.querySelectorAll("[data-forms-if], [data-forms-unless], [data-forms-if-multiple]").forEach((el) => {
        if (el.hasAttribute("data-forms-if-multiple")) {
          el.hidden = !multiple;
        } else {
          el.hidden = el.dataset.formsIf ? el.dataset.formsIf !== type : el.dataset.formsUnless === type;
        }
        // Disabled inputs are not sent and cannot block saving with a value nobody sees.
        el.querySelectorAll("input, select, textarea").forEach((input) => {
          input.disabled = el.hidden;
        });
      });
    });
  }

  addButton.addEventListener("click", () => {
    rows.insertAdjacentHTML("beforeend", template.innerHTML.replaceAll("__index__", nextIndex));
    nextIndex += 1;
    update();
    rows.lastElementChild.querySelector('input[type="text"]').focus();
  });

  rows.addEventListener("change", update);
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
    update();
    // Moving a row drops the focus. At the end of the list the button is disabled, so use the other one.
    if (row.isConnected) {
      (button.disabled ? row.querySelector("[data-forms-up]:enabled, [data-forms-down]:enabled") : button)?.focus();
    }
  });

  update();
})();
