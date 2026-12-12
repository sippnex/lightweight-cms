(() => {
  // Repeated forms: add and remove entries (see ../views/forms.php and ../views/entry.php).
  function mountGroup(group) {
    const list = group.querySelector("[data-forms-entries]");
    const template = group.querySelector("template");
    const addButton = group.querySelector("[data-forms-add]");
    const fullHint = group.querySelector("[data-forms-full]");
    const min = Number(group.dataset.min);
    const max = Number(group.dataset.max);
    // Only has to be unique. The server numbers the entries in the order of the page.
    let nextIndex = list.children.length;

    function update() {
      const entries = [...list.children];
      entries.forEach((entry, i) => {
        entry.querySelector("[data-forms-number]").textContent = i + 1;
        entry.querySelector("[data-forms-remove]").hidden = entries.length <= min;
      });
      addButton.hidden = entries.length >= max;
      fullHint.hidden = entries.length < max;
    }

    addButton.addEventListener("click", () => {
      list.insertAdjacentHTML("beforeend", template.innerHTML.replaceAll("__index__", nextIndex));
      nextIndex += 1;
      update();
      list.lastElementChild.querySelector("input, select, textarea").focus();
    });

    list.addEventListener("click", (event) => {
      const button = event.target.closest("[data-forms-remove]");
      if (!button) {
        return;
      }
      button.closest(".forms-entry").remove();
      update();
      addButton.focus();
    });

    update();
  }

  document.querySelectorAll("[data-forms-group]").forEach(mountGroup);

  // Entering many participants takes time. Keep the session alive, otherwise the form cannot be sent.
  if (document.querySelector("[data-forms]")) {
    setInterval(() => fetch("/plugin/forms/keep-alive").catch(() => {}), 5 * 60 * 1000);
  }
})();
