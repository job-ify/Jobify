/* ==========================================================================
   Jobify — dashboard behaviours (no framework, no build step)
   ========================================================================== */

"use strict";

(function () {
  /* ---------- Mobile navigation ---------- */

  const navToggle = document.getElementById("navToggle");
  const mainNav = document.getElementById("mainNav");
  const siteHeader = document.getElementById("siteHeader");

  function closeMobileNav() {
    if (!mainNav || !navToggle || !mainNav.classList.contains("is-open")) return;

    mainNav.classList.remove("is-open");
    navToggle.setAttribute("aria-expanded", "false");
    navToggle.setAttribute("aria-label", "Άνοιγμα μενού");
    navToggle.querySelector("use")?.setAttribute("href", "#i-menu");
  }

  navToggle?.addEventListener("click", () => {
    const isOpen = mainNav.classList.toggle("is-open");
    navToggle.setAttribute("aria-expanded", String(isOpen));
    navToggle.setAttribute("aria-label", isOpen ? "Κλείσιμο μενού" : "Άνοιγμα μενού");
    navToggle.querySelector("use")?.setAttribute("href", isOpen ? "#i-close" : "#i-menu");
  });

  mainNav?.addEventListener("click", (event) => {
    if (event.target.closest("a")) closeMobileNav();
  });

  document.addEventListener("click", (event) => {
    if (siteHeader && !siteHeader.contains(event.target)) closeMobileNav();
  });

  /* ---------- Account dropdown ---------- */

  /* Καθάρισε τις τοπικές αποθηκευμένες αγγελίες κατά την αποσύνδεση. */
  document.querySelectorAll('form[action="logout.php"]').forEach((form) => {
    form.addEventListener("submit", () => {
      try {
        localStorage.removeItem("jobify:savedJobs");
      } catch {
        /* Storage may be unavailable. */
      }
    });
  });

  document.addEventListener("click", (event) => {
    document.querySelectorAll(".account-menu[open]").forEach((menu) => {
      if (!menu.contains(event.target)) menu.removeAttribute("open");
    });
  });

  document.addEventListener("keydown", (event) => {
    if (event.key !== "Escape") return;
    document.querySelectorAll(".account-menu[open]").forEach((menu) => menu.removeAttribute("open"));
  });

  /* ---------- Password modal ---------- */

  const passwordModal = document.getElementById("passwordModal");

  if (passwordModal) {
    /* Keep keyboard focus inside the dialog while it is open. */
    const behind = document.querySelectorAll(".site-header, .dash-hero, .dash-body");
    behind.forEach((element) => (element.inert = true));

    const closePasswordModal = (event) => {
      event.preventDefault();
      passwordModal.remove();
      behind.forEach((element) => (element.inert = false));
      document.body.classList.remove("modal-open");
      window.history.replaceState(null, "", "dashboard.php");
    };

    passwordModal.querySelectorAll("[data-close-password]").forEach((link) => {
      link.addEventListener("click", closePasswordModal);
    });

    document.addEventListener("keydown", (event) => {
      if (event.key === "Escape" && passwordModal.isConnected) closePasswordModal(event);
    });
  }

  /* ---------- Destructive actions ---------- */

  document.querySelectorAll("form[data-confirm]").forEach((form) => {
    form.addEventListener("submit", (event) => {
      if (!window.confirm(form.dataset.confirm || "Σίγουρα;")) {
        event.preventDefault();
      }
    });
  });

  /* ---------- Flash messages ---------- */

  document.querySelectorAll(".flash .flash-close").forEach((button) => {
    button.addEventListener("click", () => {
      const flash = button.closest(".flash");
      flash?.classList.add("is-leaving");
      window.setTimeout(() => flash?.remove(), 220);
    });
  });
})();
