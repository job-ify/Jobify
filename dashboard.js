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

  /* ---------- Profile: read-only until "Επεξεργασία" ---------- */

  const profileForm = document.getElementById("profileForm");
  const profileFields = document.getElementById("profileFields");

  if (profileForm && profileFields) {
    let snapshot = {};

    const setEditing = (editing) => {
      profileForm.classList.toggle("is-editing", editing);
      profileFields.disabled = !editing;
    };

    profileForm.querySelector("[data-profile-edit]")?.addEventListener("click", () => {
      snapshot = {};
      profileFields.querySelectorAll("input, select").forEach((el) => {
        snapshot[el.name] = el.value;
      });
      setEditing(true);
      profileFields.querySelector("input, .ss-trigger")?.focus();
    });

    profileForm.querySelector("[data-profile-cancel]")?.addEventListener("click", () => {
      profileFields.querySelectorAll("input, select").forEach((el) => {
        if (el.name in snapshot) el.value = snapshot[el.name];
      });
      profileFields.querySelectorAll(".form-field").forEach((f) => f.classList.remove("has-error"));
      setEditing(false);
    });

    setEditing(profileForm.classList.contains("is-editing"));
  }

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

  /* ---------- Applicant profile modal (employer only) ---------- */

  const applicantModal = document.getElementById("applicantModal");

  if (applicantModal) {
    const focusableSelector = 'a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])';
    let lastTrigger = null;
    let isOpen = false;

    const setText = (id, value) => {
      const element = document.getElementById(id);
      if (element) element.textContent = value || "—";
    };

    const setLink = (id, href, text) => {
      const element = document.getElementById(id);
      if (!element) return;
      if (href) {
        element.href = href;
        element.hidden = false;
        if (text) element.textContent = text;
      } else {
        element.removeAttribute("href");
        element.hidden = true;
      }
    };

    const safeHref = (url) => (/^https?:\/\//i.test(url || "") ? url : "");

    const openApplicant = (trigger) => {
      let data;
      try {
        data = JSON.parse(trigger.dataset.applicant || "{}");
      } catch {
        return;
      }

      const name = data.name || "Υποψήφιος";
      const phone = data.phone || "";
      const email = data.email || "";

      setText("applicantModalTitle", name);
      setText("applicantName", name);
      setText("applicantMeta", [data.specialty, data.city].filter(Boolean).join(" · ") || data.job);
      setText("applicantSpecialty", data.specialty);
      setText("applicantCity", data.city);
      setText("applicantJob", data.job);
      setText("applicantStatus", data.status);
      setText("applicantApplied", data.applied);

      const logo = document.getElementById("applicantLogo");
      if (logo) {
        logo.textContent = name
          .trim()
          .split(/\s+/)
          .slice(0, 2)
          .map((part) => part.charAt(0))
          .join("")
          .toUpperCase();
      }

      setLink("applicantPhone", phone ? `tel:${phone}` : "", phone || "—");
      setLink("applicantEmail", email ? `mailto:${email}` : "", email || "—");
      setLink("applicantCall", phone ? `tel:${phone}` : "");
      setLink("applicantMail", email ? `mailto:${email}` : "");

      const github = safeHref(data.github);
      const linkedin = safeHref(data.linkedin);
      setLink("applicantGithub", github, "GitHub");
      setLink("applicantLinkedin", linkedin, "LinkedIn");
      const linksEmpty = document.getElementById("applicantLinksEmpty");
      if (linksEmpty) linksEmpty.hidden = Boolean(github || linkedin);

      const license = document.getElementById("applicantLicense");
      const driving = document.getElementById("applicantDriving");
      const badges = document.getElementById("applicantBadges");
      if (license) license.hidden = !data.license;
      if (driving) driving.hidden = !data.driving;
      if (badges) badges.hidden = !(data.license || data.driving);

      lastTrigger = trigger;
      applicantModal.hidden = false;
      document.body.classList.add("modal-open");
      void applicantModal.offsetWidth;
      applicantModal.classList.add("is-open");
      isOpen = true;
      applicantModal.querySelector(".modal-head [data-close-applicant]")?.focus();
    };

    const closeApplicant = () => {
      if (!isOpen) return;
      isOpen = false;
      applicantModal.classList.remove("is-open");
      document.body.classList.remove("modal-open");
      window.setTimeout(() => {
        if (!isOpen) applicantModal.hidden = true;
      }, 180);
      lastTrigger?.focus();
    };

    document.querySelectorAll("[data-applicant]").forEach((trigger) => {
      trigger.addEventListener("click", () => openApplicant(trigger));
    });

    applicantModal.querySelectorAll("[data-close-applicant]").forEach((element) => {
      element.addEventListener("click", closeApplicant);
    });

    document.addEventListener("keydown", (event) => {
      if (!isOpen) return;

      if (event.key === "Escape") {
        closeApplicant();
        return;
      }
      if (event.key !== "Tab") return;

      const focusable = [...applicantModal.querySelectorAll(focusableSelector)].filter(
        (element) => !element.hidden && element.offsetParent !== null
      );
      if (!focusable.length) return;

      const first = focusable[0];
      const last = focusable[focusable.length - 1];
      if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
      }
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
