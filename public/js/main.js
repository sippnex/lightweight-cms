// Burger menus (public site and admin): a button with popovertarget opens a popover menu.
// The script keeps aria-expanded and the button's label in sync and closes the menu when a link is chosen.
(() => {
  document.querySelectorAll("[popovertarget][data-close-label]").forEach((button) => {
    const menu = document.getElementById(button.getAttribute("popovertarget"));
    if (!menu) {
      return;
    }
    const openLabel = button.getAttribute("aria-label") || "";
    const closeLabel = button.dataset.closeLabel || openLabel;

    menu.addEventListener("toggle", (event) => {
      const isOpen = event.newState === "open";
      button.setAttribute("aria-expanded", isOpen ? "true" : "false");
      button.setAttribute("aria-label", isOpen ? closeLabel : openLabel);
    });

    menu.querySelectorAll("a").forEach((link) => {
      link.addEventListener("click", () => {
        if (typeof menu.hidePopover === "function" && menu.matches(":popover-open")) {
          menu.hidePopover();
        }
      });
    });
  });
})();
