(() => {
  const mobileNav = document.getElementById("burger-menu-navigation");
  const burgerButton = document.getElementById("burger-menu-button");

  function setBurgerExpanded(isOpen) {
    if (burgerButton) {
      burgerButton.setAttribute("aria-expanded", isOpen ? "true" : "false");
      burgerButton.setAttribute(
        "aria-label",
        isOpen ? "Menü schließen" : "Menü öffnen",
      );
    }
  }

  if (mobileNav) {
    mobileNav.addEventListener("toggle", (event) => {
      setBurgerExpanded(event.newState === "open");
    });

    mobileNav.querySelectorAll("a").forEach((link) => {
      link.addEventListener("click", () => {
        if (typeof mobileNav.hidePopover === "function") {
          mobileNav.hidePopover();
        }
      });
    });
  }
})();
