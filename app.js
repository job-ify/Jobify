/* ==========================================================================
   Jobify — Application logic
   Vanilla ES6+. No frameworks, no build step.
   ========================================================================== */

"use strict";

/* ---------- Server bootstrap (index.php → window.JOBIFY) ---------- */

const BOOT = window.JOBIFY || null;
const IS_LOGGED_IN = Boolean(BOOT && BOOT.user);
const API = (BOOT && BOOT.endpoints) || null;

/* ---------- Auth guards ---------- */

function redirectToLogin() {
  window.location.href = "login.php";
}

function redirectToRegister() {
  window.location.href = "register.php";
}

async function apiPost(url, payload) {
  const response = await fetch(url, {
    method: "POST",
    credentials: "same-origin",
    headers: {
      "Content-Type": "application/json",
      "X-CSRF-Token": (BOOT && BOOT.csrf) || ""
    },
    body: JSON.stringify(payload)
  });

  let data = null;
  try {
    data = await response.json();
  } catch {
    data = null;
  }

  if (!response.ok || !data || !data.ok) {
    const error = new Error((data && data.message) || "Κάτι πήγε στραβά. Δοκίμασε ξανά.");
    error.status = response.status;
    error.code = data && data.error;
    throw error;
  }

  return data;
}

/* ---------- Domain constants ---------- */

const SPECIALTIES = (BOOT && Array.isArray(BOOT.specialties) && BOOT.specialties.length)
  ? BOOT.specialties
  : [
      "Ηλεκτρολόγος",
      "Ψυκτικός – Κλιματισμού",
      "Μηχανικός Αυτοκινήτων",
      "Βοηθός Νοσηλευτή",
      "Τεχνικός Δικτύων & Υπολογιστών",
      "Τεχνικός Ανελκυστήρων",
      "Μηχανοτεχνίτης – Συγκολλητής",
      "Αισθητικός – Κομμωτής"
    ];

const LOCATIONS = (BOOT && Array.isArray(BOOT.locations) && BOOT.locations.length)
  ? BOOT.locations
  : [
      "Αθήνα",
      "Θεσσαλονίκη",
      "Σέρρες",
      "Πάτρα",
      "Λάρισα",
      "Ηράκλειο"
    ];

/* Φίλτρο «Όλη η Π.Ε.»: οι τιμές pe:<id> ταιριάζουν με όλες τις πόλεις της ενότητας. */
const PREFECTURE_PREFIX = "pe:";
const LOCATION_GROUPS = (BOOT && Array.isArray(BOOT.locationGroups)) ? BOOT.locationGroups : [];
const prefectureTowns = new Map();
const prefectureLabels = new Map();

LOCATION_GROUPS.forEach((group) => {
  prefectureTowns.set(PREFECTURE_PREFIX + group.id, new Set(group.options));
  prefectureLabels.set(PREFECTURE_PREFIX + group.id, `Όλη η Π.Ε. ${group.label}`);
});

const matchesLocation = (job, selected) => {
  if (!selected) return true;
  const towns = prefectureTowns.get(selected);
  return towns ? towns.has(job.location) : job.location === selected;
};

const locationFilterLabel = (value) => prefectureLabels.get(value) || value;

const JOB_TYPES = (BOOT && Array.isArray(BOOT.types) && BOOT.types.length)
  ? BOOT.types.map((value) => ({
      value,
      label: (BOOT.typeLabels && BOOT.typeLabels[value]) || value
    }))
  : [
      { value: "Πλήρης", label: "Πλήρης απασχόληση" },
      { value: "Μερική", label: "Μερική απασχόληση" },
      { value: "Μαθητεία / Πρακτική", label: "Μαθητεία / Πρακτική" }
    ];

const TONES = ["amber", "blue", "green", "rose", "violet", "cyan", "lime", "slate"];

/* ---------- Mock data (8 αγγελίες ΕΠΑΛ) ---------- */

const initialJobs = (BOOT && Array.isArray(BOOT.jobs) && BOOT.jobs.length)
  ? BOOT.jobs
  : [
  {
    id: "job-1",
    title: "Ηλεκτρολόγος Εγκαταστάσεων",
    company: "Παπαδόπουλος Ηλεκτρολογική",
    location: "Αθήνα",
    specialty: "Ηλεκτρολόγος",
    type: "Πλήρης",
    salary: "950€ – 1.200€ καθαρά",
    licenseRequired: true,
    postedAt: "Πριν από 2 ημέρες",
    description:
      "Εγκατάσταση και συντήρηση ηλεκτρολογικών πινάκων σε κατοικίες και επαγγελματικούς χώρους. Παρέχονται εταιρικό όχημα, εξοπλισμός και εκπαίδευση δίπλα σε έμπειρη ομάδα.",
    urgent: true
  },
  {
    id: "job-2",
    title: "Ψυκτικός / Τεχνικός Κλιματισμού",
    company: "ThermoCool",
    location: "Θεσσαλονίκη",
    specialty: "Ψυκτικός – Κλιματισμού",
    type: "Πλήρης",
    salary: "1.000€ – 1.300€ καθαρά",
    licenseRequired: true,
    postedAt: "Πριν από 5 ημέρες",
    description:
      "Εγκατάσταση, συντήρηση και service κλιματιστικών σε κατοικίες και καταστήματα. Επιθυμητό δίπλωμα οδήγησης· προσφέρονται bonus παραγωγικότητας και κινητό εργασίας.",
    urgent: false
  },
  {
    id: "job-3",
    title: "Μηχανικός Αυτοκινήτων – Βοηθός",
    company: "AutoService Σέρρες",
    location: "Σέρρες",
    specialty: "Μηχανικός Αυτοκινήτων",
    type: "Μαθητεία / Πρακτική",
    salary: "Αμοιβή Μαθητείας",
    licenseRequired: false,
    postedAt: "Πριν από 1 ημέρα",
    description:
      "Μαθητεία δίπλα σε έμπειρο μηχανικό για service και διαγνωστικά Ι.Χ. Ιδανική ευκαιρία για απόφοιτο ΕΠΑΛ που θέλει να χτίσει εμπειρία σε πραγματικό συνεργείο.",
    urgent: false
  },
  {
    id: "job-4",
    title: "Βοηθός Νοσηλευτή",
    company: "Κλινική Αγία Ειρήνη",
    location: "Πάτρα",
    specialty: "Βοηθός Νοσηλευτή",
    type: "Πλήρης",
    salary: "900€ – 1.050€ καθαρά",
    licenseRequired: true,
    postedAt: "Πριν από 3 ημέρες",
    description:
      "Υποστήριξη του νοσηλευτικού προσωπικού σε κλινική βραχείας νοσηλείας. Πρωινές και απογευματινές βάρδιες, εκπαίδευση στην αρχή και ασφαλές περιβάλλον εργασίας.",
    urgent: true
  },
  {
    id: "job-5",
    title: "Τεχνικός Δικτύων & Υπολογιστών",
    company: "NetPro IT Solutions",
    location: "Αθήνα",
    specialty: "Τεχνικός Δικτύων & Υπολογιστών",
    type: "Μαθητεία / Πρακτική",
    salary: "Αμοιβή Μαθητείας",
    licenseRequired: false,
    postedAt: "Πριν από 6 ώρες",
    description:
      "Εγκατάσταση δικτύων, στήσιμο υπολογιστών και τεχνική υποστήριξη πρώτου επιπέδου σε μικρές επιχειρήσεις. Πρόγραμμα 6 μηνών με δυνατότητα πρόσληψης στο τέλος.",
    urgent: false
  },
  {
    id: "job-6",
    title: "Τεχνικός Ανελκυστήρων",
    company: "Μακεδονία Lift",
    location: "Θεσσαλονίκη",
    specialty: "Τεχνικός Ανελκυστήρων",
    type: "Πλήρης",
    salary: "1.100€ – 1.400€ καθαρά",
    licenseRequired: true,
    postedAt: "Πριν από 8 ημέρες",
    description:
      "Προληπτική συντήρηση και επισκευές ανελκυστήρων σε πολυκατοικίες και ξενοδοχεία. Απαιτείται άδεια ασκήσεως επαγγέλματος και διάθεση για μετακινήσεις.",
    urgent: true
  },
  {
    id: "job-7",
    title: "Μηχανοτεχνίτης / Συγκολλητής",
    company: "Μεταλλικές Κατασκευές Λάρισα",
    location: "Λάρισα",
    specialty: "Μηχανοτεχνίτης – Συγκολλητής",
    type: "Πλήρης",
    salary: "1.050€ – 1.250€ καθαρά",
    licenseRequired: false,
    postedAt: "Πριν από 4 ημέρες",
    description:
      "Κατασκευή μεταλλικών σκελετών και συγκολλήσεις MIG/MAG σε βιομηχανικό περιβάλλον. Πλήρες ωράριο, υπερωρίες με προσαύξηση και σταθερή συνεργασία.",
    urgent: false
  },
  {
    id: "job-8",
    title: "Αισθητικός / Κομμώτρια",
    company: "Beauty Studio Ηράκλειο",
    location: "Ηράκλειο",
    specialty: "Αισθητικός – Κομμωτής",
    type: "Μερική",
    salary: "650€ – 800€ καθαρά",
    licenseRequired: true,
    postedAt: "Πριν από 12 ώρες",
    description:
      "Υποδοχή πελατών, περιποιήσεις προσώπου και βασικές υπηρεσίες κομμωτηρίου. Ευέλικτο ωράριο 5 ημέρες την εβδομάδα, φιλικό περιβάλλον και συνεχής εκπαίδευση.",
    urgent: false
  }
];

let jobs = [...initialJobs];

/* ---------- State ---------- */

const state = {
  keyword: "",
  specialty: "",
  location: "",
  apprenticeship: false,
  onlySaved: false
};

const STORAGE_KEY = "jobify:savedJobs";

function clearSavedJobsStorage() {
  try {
    localStorage.removeItem(STORAGE_KEY);
  } catch {
    /* Storage may be unavailable (private mode). */
  }
}

/* Οι επισκέπτες δεν διατηρούν αποθηκευμένες αγγελίες στη συσκευή. */
if (!IS_LOGGED_IN) clearSavedJobsStorage();

let savedIds = IS_LOGGED_IN ? new Set((BOOT && BOOT.savedIds) || []) : new Set();
let appliedIds = IS_LOGGED_IN ? new Set((BOOT && BOOT.appliedIds) || []) : new Set();
let activeJobId = null;
let activeJobModalId = null;
let highlightJobId = null;

/* ---------- DOM references ---------- */

const els = {
  filterForm: document.getElementById("filterForm"),
  keyword: document.getElementById("keyword"),
  specialtyFilter: document.getElementById("specialtyFilter"),
  locationFilter: document.getElementById("locationFilter"),
  apprenticeshipToggle: document.getElementById("apprenticeshipToggle"),
  jobsGrid: document.getElementById("jobsGrid"),
  emptyState: document.getElementById("emptyState"),
  emptyTitle: document.getElementById("emptyTitle"),
  emptyText: document.getElementById("emptyText"),
  resultCount: document.getElementById("resultCount"),
  resultLabel: document.getElementById("resultLabel"),
  resultsNote: document.getElementById("resultsNote"),
  clearFilters: document.getElementById("clearFilters"),
  activeFilters: document.getElementById("activeFilters"),
  savedToggle: document.getElementById("savedToggle"),
  savedCount: document.getElementById("savedCount"),
  savedMenuBadge: document.getElementById("savedMenuBadge"),
  applicationsMenuBadge: document.getElementById("applicationsMenuBadge"),
  heroJobs: document.getElementById("heroJobs"),
  liveCount: document.getElementById("liveCount"),
  statJobs: document.getElementById("statJobs"),
  statCities: document.getElementById("statCities"),
  navToggle: document.getElementById("navToggle"),
  mainNav: document.getElementById("mainNav"),
  siteHeader: document.getElementById("siteHeader"),
  applyModal: document.getElementById("applyModal"),
  applyForm: document.getElementById("applyForm"),
  applyName: document.getElementById("applyName"),
  applyPhone: document.getElementById("applyPhone"),
  applySpecialty: document.getElementById("applySpecialty"),
  applyLicense: document.getElementById("applyLicense"),
  applyDriving: document.getElementById("applyDriving"),
  applySubmit: document.getElementById("applySubmit"),
  applyJobTitle: document.getElementById("applyJobTitle"),
  applyJobCompany: document.getElementById("applyJobCompany"),
  applyJobLocation: document.getElementById("applyJobLocation"),
  applyJobSalary: document.getElementById("applyJobSalary"),
  applyLogo: document.getElementById("applyLogo"),
  applyLogoLetter: document.getElementById("applyLogoLetter"),
  licenseNote: document.getElementById("licenseNote"),
  applyFormView: document.getElementById("applyFormView"),
  applySuccess: document.getElementById("applySuccess"),
  successJobTitle: document.getElementById("successJobTitle"),
  successCompany: document.getElementById("successCompany"),
  closeSuccess: document.getElementById("closeSuccess"),
  postModal: document.getElementById("postModal"),
  postForm: document.getElementById("postForm"),
  postTitleInput: document.getElementById("postTitleInput"),
  postCompany: document.getElementById("postCompany"),
  postSpecialty: document.getElementById("postSpecialty"),
  postLocation: document.getElementById("postLocation"),
  postType: document.getElementById("postType"),
  postSalary: document.getElementById("postSalary"),
  postDescription: document.getElementById("postDescription"),
  postLicense: document.getElementById("postLicense"),
  postUrgent: document.getElementById("postUrgent"),
  postDescCount: document.getElementById("postDescCount"),
  jobModal: document.getElementById("jobModal"),
  jobModalTitle: document.getElementById("jobModalTitle"),
  jobModalCompany: document.getElementById("jobModalCompany"),
  jobModalCompanyLine: document.getElementById("jobModalCompanyLine"),
  jobModalLocation: document.getElementById("jobModalLocation"),
  jobModalPostedAt: document.getElementById("jobModalPostedAt"),
  jobModalSalary: document.getElementById("jobModalSalary"),
  jobModalLogo: document.getElementById("jobModalLogo"),
  jobModalLogoLetter: document.getElementById("jobModalLogoLetter"),
  jobModalBadges: document.getElementById("jobModalBadges"),
  jobModalDescription: document.getElementById("jobModalDescription"),
  jobModalApplyBtn: document.getElementById("jobModalApplyBtn"),
  toastStack: document.getElementById("toastStack"),
  year: document.getElementById("year")
};

/* ---------- Helpers ---------- */

const escapeHTML = (value) =>
  String(value ?? "").replace(/[&<>"']/g, (char) => {
    switch (char) {
      case "&":
        return "&amp;";
      case "<":
        return "&lt;";
      case ">":
        return "&gt;";
      case '"':
        return "&quot;";
      default:
        return "&#39;";
    }
  });

const normalizeText = (value) =>
  String(value ?? "")
    .toLocaleLowerCase("el")
    .normalize("NFD")
    .replace(/[\u0300-\u036f]/g, "")
    .trim();

const pluralizeJobs = (count) => (count === 1 ? "αγγελία" : "αγγελίες");

const toneForSpecialty = (specialty) => {
  const index = SPECIALTIES.indexOf(specialty);
  return TONES[(index >= 0 ? index : 0) % TONES.length];
};

const getInitials = (company) => {
  const words = String(company)
    .replace(/[–—-]/g, " ")
    .split(/\s+/)
    .filter(Boolean);

  if (words.length >= 2) {
    return (words[0][0] + words[1][0]).toLocaleUpperCase("el");
  }

  return String(company).slice(0, 2).toLocaleUpperCase("el");
};

const getJobById = (id) => jobs.find((job) => job.id === id);

const scrollToJobs = () => {
  const reduced = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  document.getElementById("jobs").scrollIntoView({
    behavior: reduced ? "auto" : "smooth",
    block: "start"
  });
};

function persistSavedJobs() {
  /* Χωρίς σύνδεση δεν αποθηκεύουμε τίποτα τοπικά. */
  if (!IS_LOGGED_IN) {
    clearSavedJobsStorage();
    return;
  }

  try {
    localStorage.setItem(STORAGE_KEY, JSON.stringify([...savedIds]));
  } catch {
    /* Storage may be unavailable (private mode). Saving stays in-memory. */
  }
}

/* ---------- Toasts ---------- */

const TOAST_ICONS = {
  success: "i-check",
  info: "i-sparkles",
  warning: "i-zap"
};

function showErrorBanner(message) {
  document.querySelector(".page-banner")?.remove();

  const banner = document.createElement("div");
  banner.className = "flash flash--error page-banner";
  banner.setAttribute("role", "alert");
  banner.innerHTML = `
    <svg class="icon" aria-hidden="true"><use href="#i-close"></use></svg>
    <p>${escapeHTML(message)}</p>
    <button type="button" class="flash-close" aria-label="Κλείσιμο μηνύματος">
      <svg class="icon" aria-hidden="true"><use href="#i-close"></use></svg>
    </button>
  `;

  const remove = () => {
    banner.classList.add("is-leaving");
    window.setTimeout(() => banner.remove(), 200);
  };
  banner.querySelector(".flash-close").addEventListener("click", remove);
  window.setTimeout(remove, 8000);

  document.body.appendChild(banner);
}

function showToast({ title, message, variant = "success", duration = 6000 }) {
  if (!els.toastStack) return;

  while (els.toastStack.children.length >= 3) {
    els.toastStack.firstElementChild?.remove();
  }

  const toast = document.createElement("div");
  toast.className = `toast toast--${variant}`;
  toast.innerHTML = `
    <span class="toast-icon" aria-hidden="true">
      <svg class="icon"><use href="#${TOAST_ICONS[variant] || TOAST_ICONS.success}"></use></svg>
    </span>
    <div class="toast-content">
      <p class="toast-title">${escapeHTML(title)}</p>
      <p class="toast-message">${escapeHTML(message)}</p>
    </div>
    <button type="button" class="toast-close" aria-label="Κλείσιμο ειδοποίησης">
      <svg class="icon" aria-hidden="true"><use href="#i-close"></use></svg>
    </button>
    <span class="toast-progress" aria-hidden="true"></span>
  `;

  const progress = toast.querySelector(".toast-progress");
  progress.style.animationDuration = `${duration}ms`;

  const remove = () => {
    if (toast.dataset.closing === "true") return;
    toast.dataset.closing = "true";
    toast.classList.add("is-leaving");
    window.setTimeout(() => toast.remove(), 230);
  };

  toast.querySelector(".toast-close").addEventListener("click", remove);
  const timer = window.setTimeout(remove, duration);

  toast.addEventListener("mouseenter", () => {
    window.clearTimeout(timer);
    progress.style.animationPlayState = "paused";
  });

  toast.addEventListener("mouseleave", () => {
    progress.style.animationPlayState = "running";
  });

  els.toastStack.appendChild(toast);
}

/* ---------- Select options ---------- */

function fillSelect(select, values, groups) {
  if (!select) return;

  const makeOption = (entry) => {
    const value = typeof entry === "string" ? entry : entry.value;
    const label = typeof entry === "string" ? entry : entry.label;
    const option = document.createElement("option");
    option.value = value;
    option.textContent = label;
    return option;
  };

  if (Array.isArray(groups) && groups.length) {
    groups.forEach((group) => {
      const optgroup = document.createElement("optgroup");
      optgroup.label = group.label;
      group.options.forEach((value) => optgroup.appendChild(makeOption(value)));
      select.appendChild(optgroup);
    });
    return;
  }

  values.forEach((value) => select.appendChild(makeOption(value)));
}

function populateSelects() {
  const specialtyGroups = BOOT && BOOT.specialtyGroups;
  const locationGroups = BOOT && BOOT.locationGroups;

  /* Στο φίλτρο κάθε ενότητα έχει πρώτη την επιλογή «Όλη η Π.Ε. …». */
  const filterLocationGroups = (locationGroups || []).map((group) => ({
    label: group.label,
    options: [
      { value: PREFECTURE_PREFIX + group.id, label: prefectureLabels.get(PREFECTURE_PREFIX + group.id) },
      ...group.options
    ]
  }));

  fillSelect(els.specialtyFilter, SPECIALTIES, specialtyGroups);
  fillSelect(els.locationFilter, LOCATIONS, filterLocationGroups);
  fillSelect(els.applySpecialty, SPECIALTIES, specialtyGroups);
  fillSelect(els.postSpecialty, SPECIALTIES, specialtyGroups);
  fillSelect(els.postLocation, LOCATIONS, locationGroups);

  window.JobifySearchSelect?.enhanceAll();
}

/* ---------- Filtering ---------- */

function hasActiveFilters() {
  return Boolean(
    state.keyword ||
      state.specialty ||
      state.location ||
      state.apprenticeship ||
      state.onlySaved
  );
}

function getFilteredJobs() {
  const queryTokens = normalizeText(state.keyword).split(/\s+/).filter(Boolean);

  return jobs.filter((job) => {
    if (state.onlySaved && !savedIds.has(job.id)) return false;
    if (state.specialty && job.specialty !== state.specialty) return false;
    if (!matchesLocation(job, state.location)) return false;
    if (state.apprenticeship && job.type !== "Μαθητεία / Πρακτική") return false;

    if (queryTokens.length) {
      const haystack = normalizeText(
        [job.title, job.company, job.location, job.specialty, job.type, job.description].join(" ")
      );

      if (!queryTokens.every((token) => haystack.includes(token))) return false;
    }

    return true;
  });
}

/* ---------- Markup builders ---------- */

function typeBadgeFor(type) {
  if (type === "Μαθητεία / Πρακτική") {
    return { label: "Μαθητεία", className: "badge--green", icon: "i-sparkles" };
  }

  if (type === "Μερική") {
    return { label: "Μερική απασχόληση", className: "badge--slate", icon: "i-briefcase" };
  }

  return { label: "Πλήρης απασχόληση", className: "badge--slate", icon: "i-briefcase" };
}

function isOwnJob(job) {
  return Boolean(
    job &&
    job.isMine &&
    IS_LOGGED_IN &&
    BOOT.user &&
    BOOT.user.role === "employer"
  );
}

function ownJobApplicationsUrl(jobId) {
  return `dashboard.php?job=${encodeURIComponent(jobId)}#applications-received`;
}

function jobBadgesMarkup(job) {
  const typeBadge = typeBadgeFor(job.type);
  return `
    <span class="badge ${typeBadge.className}">
      <svg class="icon" aria-hidden="true"><use href="#${typeBadge.icon}"></use></svg>
      ${typeBadge.label}
    </span>
    ${
      job.urgent
        ? `<span class="badge badge--blue"><svg class="icon" aria-hidden="true"><use href="#i-zap"></use></svg> Απάντηση σύντομα</span>`
        : ""
    }
    ${
      job.licenseRequired
        ? `<span class="badge badge--license"><svg class="icon" aria-hidden="true"><use href="#i-shield"></use></svg> Απαιτείται άδεια</span>`
        : ""
    }
  `;
}

function jobCardMarkup(job) {
  const tone = toneForSpecialty(job.specialty);
  const initials = escapeHTML(getInitials(job.company));
  const isSaved = savedIds.has(job.id);
  const isApplied = appliedIds.has(job.id);
  const isNew = highlightJobId === job.id;
  const isOwn = isOwnJob(job);

  return `
    <article class="job-card${isNew ? " job-card--new" : ""}" data-job-id="${escapeHTML(job.id)}">
      <div class="job-card-head">
        <span class="company-logo" data-tone="${tone}" aria-hidden="true">${initials}</span>
        <div class="company-meta">
          <p class="company-name">${escapeHTML(job.company)}</p>
          <p class="company-loc">
            <svg class="icon" aria-hidden="true"><use href="#i-pin"></use></svg>
            <span>${escapeHTML(job.location)}</span>
            <span class="meta-sep" aria-hidden="true">·</span>
            <svg class="icon" aria-hidden="true"><use href="#i-clock"></use></svg>
            <span>${escapeHTML(job.postedAt)}</span>
          </p>
        </div>
        <button
          class="save-btn${isSaved ? " is-saved" : ""}"
          type="button"
          data-save-job="${escapeHTML(job.id)}"
          aria-pressed="${isSaved}"
          aria-label="${isSaved ? "Αφαίρεση από αποθηκευμένες" : "Αποθήκευση αγγελίας"}: ${escapeHTML(job.title)}"
        >
          <svg class="icon" aria-hidden="true"><use href="#i-bookmark"></use></svg>
        </button>
      </div>

      <button class="job-title-btn" type="button" data-open-job="${escapeHTML(job.id)}" aria-label="Δες λεπτομέρειες για ${escapeHTML(job.title)}">
        <span class="job-title">${escapeHTML(job.title)}</span>
      </button>
      <p class="job-desc">${escapeHTML(job.description)}</p>

      <div class="job-badges">
        ${jobBadgesMarkup(job)}
      </div>

      <div class="job-footer">
        <div>
          <span class="salary-label">Μισθός</span>
          <span class="salary-value">${escapeHTML(job.salary)}</span>
        </div>
        ${
          isOwn
            ? `<a class="btn-card" href="${escapeHTML(ownJobApplicationsUrl(job.id))}" aria-label="Δες τις αιτήσεις για τη θέση ${escapeHTML(job.title)}">
                 Δες αιτήσεις
                 <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"></use></svg>
               </a>`
            : isApplied
              ? `<span class="btn-card btn-card--applied">
                   Έχεις κάνει αίτηση
                   <svg class="icon" aria-hidden="true"><use href="#i-check"></use></svg>
                 </span>`
              : `<button
                   class="btn-card"
                   type="button"
                   data-apply-job="${escapeHTML(job.id)}"
                   aria-label="Άμεση αίτηση για τη θέση ${escapeHTML(job.title)}"
                 >
                   Άμεση αίτηση
                   <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"></use></svg>
                 </button>`
        }
      </div>
    </article>
  `;
}

function filterChipMarkup(label, value, clearKey) {
  return `
    <span class="filter-chip">
      <span>${escapeHTML(label)} <strong>${escapeHTML(value)}</strong></span>
      <button class="chip-clear" type="button" data-clear-filter="${clearKey}" aria-label="Αφαίρεση φίλτρου: ${escapeHTML(label)} ${escapeHTML(value)}">
        <svg class="icon" aria-hidden="true"><use href="#i-close"></use></svg>
      </button>
    </span>
  `;
}

function renderActiveFilters() {
  if (!els.activeFilters) return;

  const chips = [];

  if (state.keyword) {
    chips.push(filterChipMarkup("Αναζήτηση:", `«${state.keyword}»`, "keyword"));
  }

  if (state.specialty) {
    chips.push(filterChipMarkup("Ειδικότητα:", state.specialty, "specialty"));
  }

  if (state.location) {
    chips.push(filterChipMarkup("Περιοχή:", locationFilterLabel(state.location), "location"));
  }

  if (state.apprenticeship) {
    chips.push(filterChipMarkup("Τύπος:", "Μαθητεία / Πρακτική", "apprenticeship"));
  }

  if (state.onlySaved) {
    chips.push(filterChipMarkup("Προβολή:", "Αποθηκευμένες", "onlySaved"));
  }

  els.activeFilters.innerHTML = chips.join("");
  els.activeFilters.hidden = chips.length === 0;
}

function syncMenuBadge(badge, count) {
  if (!badge) return;
  badge.textContent = String(count);
  badge.hidden = count <= 0;
}

function updateFeedUI(count) {
  const currentJobs = jobs.length;
  const savedCount = [...savedIds].filter((id) => Boolean(getJobById(id))).length;

  els.resultCount.textContent = String(count);
  els.resultLabel.textContent = pluralizeJobs(count);
  els.resultsNote.textContent = state.onlySaved
    ? "στις αποθηκευμένες σου"
    : hasActiveFilters()
      ? "ταιριάζουν με τα φίλτρα σου"
      : "ενεργές σε όλη την Ελλάδα";

  els.clearFilters.hidden = !hasActiveFilters();
  els.savedToggle.classList.toggle("is-active", state.onlySaved);
  els.savedToggle.setAttribute("aria-pressed", String(state.onlySaved));
  els.savedCount.textContent = String(savedCount);
  syncMenuBadge(els.savedMenuBadge, savedCount);

  els.statJobs.textContent = String(currentJobs);
  els.liveCount.textContent = String(currentJobs);

  const cityCount = new Set(jobs.map((job) => job.location)).size;
  els.statCities.textContent = String(cityCount);
}

function renderJobs() {
  const results = getFilteredJobs();
  const count = results.length;

  els.jobsGrid.innerHTML = results.map(jobCardMarkup).join("");
  els.jobsGrid.hidden = count === 0;

  const onlySavedEmpty = state.onlySaved && count === 0 && !state.specialty && !state.location && !state.apprenticeship && !state.keyword;

  els.emptyState.hidden = count > 0;
  els.emptyTitle.textContent = onlySavedEmpty
    ? "Δεν έχεις αποθηκεύσει αγγελίες ακόμη"
    : "Δεν βρέθηκαν αγγελίες με αυτά τα κριτήρια";
  els.emptyText.textContent = onlySavedEmpty
    ? "Πάτησε το εικονίδιο σελιδοδείκτη σε μια αγγελία για να τη βρεις εδώ αργότερα."
    : "Δοκίμασε να αφαιρέσεις κάποιο φίλτρο ή να αλλάξεις τη λέξη-κλειδί. Οι νέες αγγελίες εμφανίζονται καθημερινά.";

  renderActiveFilters();
  updateFeedUI(count);
}

function renderHeroJobs() {
  if (!els.heroJobs) return;

  const latest = jobs.slice(0, 3);
  const shortType = (type) =>
    type === "Μαθητεία / Πρακτική" ? "Μαθητεία" : type === "Μερική" ? "Μερική" : "Πλήρης";

  els.heroJobs.innerHTML = latest
    .map((job) => {
      const salary = job.salary.replace(" καθαρά", "");
      return `
        <button class="live-job" type="button" data-live-job="${escapeHTML(job.id)}" aria-label="Άμεση αίτηση για ${escapeHTML(job.title)}">
          <span class="live-logo company-logo" data-tone="${toneForSpecialty(job.specialty)}" aria-hidden="true">${escapeHTML(getInitials(job.company))}</span>
          <span class="live-job-main">
            <span class="live-job-title">${escapeHTML(job.title)}</span>
            <span class="live-job-meta">${escapeHTML(job.location)} · ${shortType(job.type)}</span>
          </span>
          <span class="live-salary">${escapeHTML(salary)}</span>
        </button>
      `;
    })
    .join("");
}

function renderAll() {
  renderJobs();
  renderHeroJobs();
}

/* ---------- Filter mutations ---------- */

function clearAllFilters() {
  state.keyword = "";
  state.specialty = "";
  state.location = "";
  state.apprenticeship = false;
  state.onlySaved = false;

  els.keyword.value = "";
  els.specialtyFilter.value = "";
  els.locationFilter.value = "";
  els.apprenticeshipToggle.checked = false;

  renderJobs();
}

function clearOneFilter(key) {
  switch (key) {
    case "keyword":
      state.keyword = "";
      els.keyword.value = "";
      break;
    case "specialty":
      state.specialty = "";
      els.specialtyFilter.value = "";
      break;
    case "location":
      state.location = "";
      els.locationFilter.value = "";
      break;
    case "apprenticeship":
      state.apprenticeship = false;
      els.apprenticeshipToggle.checked = false;
      break;
    case "onlySaved":
      state.onlySaved = false;
      break;
    default:
      return;
  }

  renderJobs();
}

function focusSavedButton(id) {
  /* Re-rendering replaces the button, so restore keyboard focus deliberately. */
  const target = els.jobsGrid?.querySelector(`[data-save-job="${id}"]`) || els.savedToggle;
  target?.focus({ preventScroll: true });
}

async function toggleSavedJob(id) {
  const job = getJobById(id);
  if (!job) return;

  /* Οι αποθηκευμένες αγγελίες ανήκουν στον λογαριασμό χρήστη. */
  if (!IS_LOGGED_IN) {
    redirectToLogin();
    return;
  }

  const wasSaved = savedIds.has(id);
  const willSave = !wasSaved;

  /* Optimistic update: the heart responds instantly, then we confirm with the server. */
  if (willSave) savedIds.add(id);
  else savedIds.delete(id);
  persistSavedJobs();
  renderJobs();
  focusSavedButton(id);

  try {
    const data = await apiPost(API.saved, {
      jobId: id,
      action: willSave ? "add" : "remove"
    });

    if (Array.isArray(data.savedIds)) {
      savedIds = new Set(data.savedIds);
      persistSavedJobs();
      renderJobs();
      focusSavedButton(id);
    }

    showToast({
      title: willSave ? "Αποθηκεύτηκε" : "Αφαιρέθηκε από τις αποθηκευμένες",
      message: willSave
        ? `Η αγγελία «${job.title}» προστέθηκε στη λίστα σου.`
        : `Η αγγελία «${job.title}» δεν βρίσκεται πλέον στη λίστα σου.`,
      variant: willSave ? "success" : "info",
      duration: 4000
    });
  } catch (error) {
    /* Roll back the optimistic change. */
    if (wasSaved) savedIds.add(id);
    else savedIds.delete(id);
    persistSavedJobs();
    renderJobs();
    focusSavedButton(id);

    showToast({
      title: "Δεν αποθηκεύτηκε η αλλαγή",
      message: error.message,
      variant: "warning"
    });
  }
}

/* ---------- Modal management ---------- */

const FOCUSABLE_SELECTOR = [
  "a[href]",
  "button:not([disabled])",
  "input:not([disabled]):not([type='hidden'])",
  "select:not([disabled])",
  "textarea:not([disabled])",
  "[tabindex]:not([tabindex='-1'])"
].join(",");

let activeModal = null;
let lastFocusedElement = null;

function isVisible(element) {
  return Boolean(element && element.getClientRects().length);
}

function openModal(modal) {
  if (!modal || modal === activeModal) return;

  closeMobileNav();
  lastFocusedElement = document.activeElement;
  activeModal = modal;
  modal.hidden = false;

  /* Force a style flush so the entrance transition runs reliably. */
  void modal.offsetWidth;

  modal.classList.add("is-open");
  document.body.classList.add("modal-open");

  const target =
    modal.querySelector("[data-autofocus]") || modal.querySelector(FOCUSABLE_SELECTOR);
  target?.focus({ preventScroll: true });
}

function closeModal(modal = activeModal, restoreFocus = true) {
  if (!modal) return;

  modal.classList.remove("is-open");
  if (activeModal === modal) activeModal = null;

  const hasOpenModal = document.querySelector(".modal.is-open");
  if (!hasOpenModal) document.body.classList.remove("modal-open");

  window.setTimeout(() => {
    if (!modal.classList.contains("is-open")) modal.hidden = true;
  }, 240);

  if (restoreFocus && lastFocusedElement instanceof HTMLElement) {
    lastFocusedElement.focus({ preventScroll: true });
  }
}

function trapModalFocus(event) {
  if (!activeModal || event.key !== "Tab") return;

  const focusable = [...activeModal.querySelectorAll(FOCUSABLE_SELECTOR)].filter(isVisible);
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
}

/* ---------- Mobile navigation ---------- */

function closeMobileNav() {
  if (!els.mainNav.classList.contains("is-open")) return;

  els.mainNav.classList.remove("is-open");
  els.navToggle.setAttribute("aria-expanded", "false");
  els.navToggle.setAttribute("aria-label", "Άνοιγμα μενού");
  els.navToggle.querySelector("use")?.setAttribute("href", "#i-menu");
}

function toggleMobileNav() {
  const isOpen = els.mainNav.classList.toggle("is-open");
  els.navToggle.setAttribute("aria-expanded", String(isOpen));
  els.navToggle.setAttribute("aria-label", isOpen ? "Κλείσιμο μενού" : "Άνοιγμα μενού");
  els.navToggle.querySelector("use")?.setAttribute("href", isOpen ? "#i-close" : "#i-menu");
}

/* ---------- Event binding ---------- */

function bindEvents() {
  /* Καθάρισε τις τοπικές αποθηκευμένες αγγελίες κατά την αποσύνδεση. */
  document.querySelectorAll('form[action="logout.php"]').forEach((form) => {
    form.addEventListener("submit", clearSavedJobsStorage);
  });

  /* Keyword search */
  els.keyword.addEventListener("input", () => {
    state.keyword = els.keyword.value.trim();
    renderJobs();
  });

  /* Select filters */
  els.specialtyFilter.addEventListener("change", () => {
    state.specialty = els.specialtyFilter.value;
    renderJobs();
  });

  els.locationFilter.addEventListener("change", () => {
    state.location = els.locationFilter.value;
    renderJobs();
  });

  els.apprenticeshipToggle.addEventListener("change", () => {
    state.apprenticeship = els.apprenticeshipToggle.checked;
    renderJobs();
  });

  /* Submit scrolls to results */
  els.filterForm.addEventListener("submit", (event) => {
    event.preventDefault();
    renderJobs();
    els.keyword.blur();
    scrollToJobs();
  });

  /* Quick filters */
  document.querySelectorAll("[data-quick-filter]").forEach((button) => {
    button.addEventListener("click", () => {
      const filter = button.dataset.quickFilter;
      const value = button.dataset.quickValue || "";

      state.onlySaved = false;

      if (filter === "specialty") {
        state.specialty = value;
        els.specialtyFilter.value = value;
      } else if (filter === "location") {
        state.location = value;
        els.locationFilter.value = value;
      } else if (filter === "apprenticeship") {
        state.apprenticeship = true;
        els.apprenticeshipToggle.checked = true;
      }

      renderJobs();
      scrollToJobs();
    });
  });

  /* Apprenticeship shortcuts in nav/footer */
  document.querySelectorAll("[data-apprenticeship-link]").forEach((link) => {
    link.addEventListener("click", (event) => {
      event.preventDefault();
      state.apprenticeship = true;
      state.onlySaved = false;
      els.apprenticeshipToggle.checked = true;
      renderJobs();
      closeMobileNav();
      scrollToJobs();
    });
  });

  /* Clear all filters */
  els.clearFilters.addEventListener("click", clearAllFilters);

  /* Remove individual filter chips */
  els.activeFilters.addEventListener("click", (event) => {
    const clearButton = event.target.closest("[data-clear-filter]");
    if (!clearButton) return;
    clearOneFilter(clearButton.dataset.clearFilter);
  });

  /* Saved-only view */
  els.savedToggle.addEventListener("click", () => {
    state.onlySaved = !state.onlySaved;
    renderJobs();
  });

  /* Job feed actions (delegated) */
  els.jobsGrid.addEventListener("click", (event) => {
    const saveButton = event.target.closest("[data-save-job]");
    if (saveButton) {
      toggleSavedJob(saveButton.dataset.saveJob);
      return;
    }

    const applyButton = event.target.closest("[data-apply-job]");
    if (applyButton) {
      openApplyModal(applyButton.dataset.applyJob);
      return;
    }

    const openJobButton = event.target.closest("[data-open-job]");
    if (openJobButton) {
      openJobModal(openJobButton.dataset.openJob);
      return;
    }

    const card = event.target.closest(".job-card[data-job-id]");
    if (card && !event.target.closest("a, button, input, select, textarea, label")) {
      openJobModal(card.dataset.jobId);
    }
  });

  /* Hero live jobs */
  els.heroJobs.addEventListener("click", (event) => {
    const liveJob = event.target.closest("[data-live-job]");
    if (liveJob) openApplyModal(liveJob.dataset.liveJob);
  });

  /* Mobile nav */
  els.navToggle.addEventListener("click", toggleMobileNav);

  els.mainNav.addEventListener("click", (event) => {
    if (event.target.closest("a")) closeMobileNav();
  });

  document.addEventListener("click", (event) => {
    if (!els.mainNav.classList.contains("is-open")) return;
    if (!els.siteHeader.contains(event.target)) closeMobileNav();
  });

  /* Open post modal from all CTA locations */
  document.querySelectorAll("[data-open-post]").forEach((button) => {
    button.addEventListener("click", openPostModal);
  });

  /* Close modal via backdrop / close buttons */
  [els.applyModal, els.postModal, els.jobModal].forEach((modal) => {
    if (!modal) return;
    modal.addEventListener("click", (event) => {
      if (!event.target.closest("[data-close-modal]")) return;

      if (modal === els.applyModal) {
        closeApplyModal();
      } else if (modal === els.postModal) {
        closePostModal();
      } else if (modal === els.jobModal) {
        closeJobModal();
      }
    });
  });

  /* Global modal keyboard behavior */
  document.addEventListener("keydown", (event) => {
    if (!activeModal) return;

    if (event.key === "Escape") {
      event.preventDefault();
      if (activeModal === els.applyModal) {
        closeApplyModal();
      } else if (activeModal === els.postModal) {
        closePostModal();
      } else if (activeModal === els.jobModal) {
        closeJobModal();
      } else {
        closeModal();
      }
      return;
    }

    trapModalFocus(event);
  });

  /* Keep modals closed on orientation/resize if they overflow? Not needed. */
  if (els.year) els.year.textContent = String(new Date().getFullYear());
}

/* ---------- Form validation ---------- */

function getErrorElementFor(input) {
  const describedBy = input.getAttribute("aria-describedby") || "";
  const errorId = describedBy.split(/\s+/).find((id) => id.endsWith("Error"));
  return errorId ? document.getElementById(errorId) : null;
}

function setFieldError(input, message) {
  input.setAttribute("aria-invalid", "true");
  input.closest(".form-field")?.classList.add("has-error");
  const errorElement = getErrorElementFor(input);
  if (errorElement) errorElement.textContent = message;
}

function clearFieldError(input) {
  input.removeAttribute("aria-invalid");
  input.closest(".form-field")?.classList.remove("has-error");
  const errorElement = getErrorElementFor(input);
  if (errorElement) errorElement.textContent = "";
}

function clearFormErrors(form) {
  form.querySelectorAll(".form-control").forEach((control) => clearFieldError(control));
}

function focusFirstInvalid(form) {
  const firstInvalid = form.querySelector("[aria-invalid='true']");
  firstInvalid?.focus();
}

function isValidPhone(value) {
  let digits = value.replace(/\D/g, "");
  if (digits.startsWith("30") && digits.length > 10) digits = digits.slice(2);
  return /^\d{10}$/.test(digits);
}

function validateApplyForm() {
  clearFormErrors(els.applyForm);

  let isValid = true;
  const name = els.applyName.value.trim();
  const phone = els.applyPhone.value.trim();

  if (name.length < 3) {
    setFieldError(els.applyName, "Συμπλήρωσε το ονοματεπώνυμό σου.");
    isValid = false;
  }

  if (!phone) {
    setFieldError(els.applyPhone, "Συμπλήρωσε το τηλέφωνό σου.");
    isValid = false;
  } else if (!isValidPhone(phone)) {
    setFieldError(els.applyPhone, "Γράψε ένα έγκυρο τηλέφωνο με 10 ψηφία.");
    isValid = false;
  }

  if (!els.applySpecialty.value) {
    setFieldError(els.applySpecialty, "Επίλεξε την ειδικότητά σου.");
    isValid = false;
  }

  if (!isValid) focusFirstInvalid(els.applyForm);
  return isValid;
}

function validatePostForm() {
  clearFormErrors(els.postForm);

  let isValid = true;

  if (els.postTitleInput.value.trim().length < 4) {
    setFieldError(els.postTitleInput, "Γράψε τον τίτλο της θέσης (τουλάχιστον 4 χαρακτήρες).");
    isValid = false;
  }

  if (els.postCompany.value.trim().length < 2) {
    setFieldError(els.postCompany, "Γράψε την επωνυμία της επιχείρησης.");
    isValid = false;
  }

  if (!els.postSpecialty.value) {
    setFieldError(els.postSpecialty, "Επίλεξε ειδικότητα ΕΠΑΛ.");
    isValid = false;
  }

  if (!els.postLocation.value) {
    setFieldError(els.postLocation, "Επίλεξε περιοχή.");
    isValid = false;
  }

  if (!els.postType.value) {
    setFieldError(els.postType, "Επίλεξε τύπο απασχόλησης.");
    isValid = false;
  }

  if (els.postDescription.value.trim().length < 20) {
    setFieldError(els.postDescription, "Πρόσθεσε μια σύντομη περιγραφή με τουλάχιστον 20 χαρακτήρες.");
    isValid = false;
  }

  if (!isValid) focusFirstInvalid(els.postForm);
  return isValid;
}

/* ---------- Job details modal ---------- */

function jobPublicId(jobId) {
  const value = String(jobId ?? "");
  return value.startsWith("job-") ? value.slice(4) : value;
}

function resolveJobId(rawValue) {
  const value = String(rawValue ?? "").trim();
  if (!value) return null;
  if (getJobById(value)) return value;
  const prefixed = `job-${value}`;
  return getJobById(prefixed) ? prefixed : null;
}

function setJobUrl(jobId) {
  const url = new URL(window.location.href);
  url.search = "";
  url.hash = "";
  url.searchParams.set("job", jobPublicId(jobId));
  window.history.replaceState(null, "", url.pathname + "?" + url.searchParams.toString());
}

function clearJobUrl() {
  const params = new URLSearchParams(window.location.search);
  if (!params.has("job")) return;
  window.history.replaceState(null, "", window.location.pathname);
}

function openJobModal(jobId, options = {}) {
  const { updateUrl = true } = options;
  const job = getJobById(jobId);
  if (!job || !els.jobModal) return;

  activeJobModalId = job.id;

  if (updateUrl) setJobUrl(job.id);

  els.jobModalTitle.textContent = job.title;
  els.jobModalCompany.textContent = job.company;
  els.jobModalCompanyLine.textContent = job.company;
  els.jobModalLocation.textContent = job.location;
  els.jobModalPostedAt.textContent = job.postedAt;
  els.jobModalSalary.textContent = job.salary;
  els.jobModalLogo.dataset.tone = toneForSpecialty(job.specialty);
  els.jobModalLogoLetter.textContent = getInitials(job.company);
  els.jobModalBadges.innerHTML = jobBadgesMarkup(job);
  els.jobModalDescription.textContent = job.description || "Δεν υπάρχει περιγραφή.";

  if (isOwnJob(job)) {
    els.jobModalApplyBtn.classList.remove("is-applied");
    els.jobModalApplyBtn.innerHTML = `Δες αιτήσεις <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"></use></svg>`;
    els.jobModalApplyBtn.onclick = () => {
      window.location.href = ownJobApplicationsUrl(job.id);
    };
  } else if (appliedIds.has(job.id)) {
    els.jobModalApplyBtn.classList.add("is-applied");
    els.jobModalApplyBtn.innerHTML = `Έχεις κάνει αίτηση <svg class="icon" aria-hidden="true"><use href="#i-check"></use></svg>`;
    els.jobModalApplyBtn.onclick = () => {
      window.location.href = "dashboard.php#applications";
    };
  } else {
    els.jobModalApplyBtn.classList.remove("is-applied");
    els.jobModalApplyBtn.innerHTML = `Άμεση αίτηση <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"></use></svg>`;
    els.jobModalApplyBtn.onclick = () => {
      const id = activeJobModalId;
      closeJobModal({ restoreFocus: false, clearUrl: true });
      openApplyModal(id);
    };
  }

  const dialog = els.jobModal.querySelector(".modal-dialog");
  if (dialog) dialog.scrollTop = 0;

  openModal(els.jobModal);
}

function closeJobModal(options = {}) {
  const { restoreFocus = true, clearUrl = true } = options;
  if (!els.jobModal) return;
  closeModal(els.jobModal, restoreFocus);
  if (clearUrl) clearJobUrl();
  activeJobModalId = null;
}

/* ---------- Apply flow ---------- */

function openApplyModal(jobId) {
  const job = getJobById(jobId);
  if (!job) return;

  /* Ο εργοδότης δεν κάνει αίτηση στη δική του αγγελία· βλέπει τις αιτήσεις. */
  if (isOwnJob(job)) {
    window.location.href = ownJobApplicationsUrl(job.id);
    return;
  }

  /* Αν έχει ήδη σταλεί αίτηση, δεν ξανανοίγει η φόρμα. */
  if (appliedIds.has(job.id)) {
    showToast({
      title: "Έχεις ήδη κάνει αίτηση",
      message: "Μπορείς να δεις την αίτηση και την κατάστασή της στις «Αιτήσεις μου».",
      variant: "info",
      duration: 6000
    });
    return;
  }

  /* Χωρίς σύνδεση δεν ανοίγει φόρμα αίτησης. */
  if (!IS_LOGGED_IN) {
    redirectToLogin();
    return;
  }

  activeJobId = job.id;

  els.applyForm.reset();
  clearFormErrors(els.applyForm);
  els.applyFormView.hidden = false;
  els.applySuccess.hidden = true;

  if (IS_LOGGED_IN) {
    if (BOOT.user.fullName) els.applyName.value = BOOT.user.fullName;
    if (BOOT.user.phone) els.applyPhone.value = BOOT.user.phone;
  }

  els.applyJobTitle.textContent = job.title;
  els.applyJobCompany.textContent = job.company;
  els.applyJobLocation.textContent = job.location;
  els.applyJobSalary.textContent = job.salary;
  els.applyLogo.dataset.tone = toneForSpecialty(job.specialty);
  els.applyLogoLetter.textContent = getInitials(job.company);
  els.licenseNote.hidden = !job.licenseRequired;

  if (SPECIALTIES.includes(job.specialty)) {
    els.applySpecialty.value = job.specialty;
  }

  const dialog = els.applyModal.querySelector(".modal-dialog");
  if (dialog) dialog.scrollTop = 0;

  openModal(els.applyModal);
}

function closeApplyModal() {
  closeModal(els.applyModal);
}

async function submitApply(event) {
  event.preventDefault();

  if (!IS_LOGGED_IN) {
    redirectToLogin();
    return;
  }

  if (!validateApplyForm()) return;

  const job = getJobById(activeJobId);
  if (!job) return;

  if (!API) {
    showToast({
      title: "Η αποστολή δεν είναι διαθέσιμη",
      message: "Άνοιξε την εφαρμογή μέσω του τοπικού server (index.php) και δοκίμασε ξανά.",
      variant: "warning"
    });
    return;
  }

  const submitButton = els.applySubmit;
  const originalLabel = submitButton ? submitButton.innerHTML : "";
  if (submitButton) {
    submitButton.disabled = true;
    submitButton.textContent = "Αποστολή…";
  }

  try {
    await apiPost(API.apply, {
      jobId: job.id,
      name: els.applyName.value.trim(),
      phone: els.applyPhone.value.trim(),
      specialty: els.applySpecialty.value,
      license: els.applyLicense.checked,
      driving: els.applyDriving.checked
    });

    const applicantName = els.applyName.value.trim().split(/\s+/)[0] || "και καλή επιτυχία";

    const applicationsCount = Number(els.applicationsMenuBadge?.textContent || 0) + 1;
    syncMenuBadge(els.applicationsMenuBadge, applicationsCount);

    appliedIds.add(job.id);
    renderJobs();

    els.successJobTitle.textContent = job.title;
    els.successCompany.textContent = job.company;
    els.applyFormView.hidden = true;
    els.applySuccess.hidden = false;

    const dialog = els.applyModal.querySelector(".modal-dialog");
    if (dialog) dialog.scrollTop = 0;

    els.closeSuccess.focus({ preventScroll: true });

    showToast({
      title: "Η αίτησή σου στάλθηκε!",
      message: `${applicantName}, η ${job.company} θα επικοινωνήσει μαζί σου για τη θέση «${job.title}». Καλή επιτυχία!`,
      variant: "success",
      duration: 7000
    });
  } catch (error) {
    if (error.code === "already_applied") {
      appliedIds.add(job.id);
      renderJobs();
      showToast({
        title: "Έχεις ήδη κάνει αίτηση",
        message: "Μπορείς να δεις την αίτηση και την κατάστασή της στον πίνακα του λογαριασμού σου.",
        variant: "info",
        duration: 6500
      });
      return;
    }

    showToast({
      title: "Δεν στάλθηκε η αίτηση",
      message: error.message,
      variant: "warning"
    });
  } finally {
    if (submitButton) {
      submitButton.disabled = false;
      submitButton.innerHTML = originalLabel;
    }
  }
}

/* ---------- Post a job flow ---------- */

function openPostModal() {
  closeMobileNav();

  /* Χωρίς σύνδεση δεν ανοίγει φόρμα δημοσίευσης. */
  if (!IS_LOGGED_IN) {
    redirectToRegister();
    return;
  }

  /* Μόνο οι λογαριασμοί επιχειρήσεων δημοσιεύουν αγγελίες. */
  if (BOOT.user.role !== "employer") {
    showErrorBanner("Μόνο οι εργοδότες μπορούν να δημοσιεύσουν αγγελία.");
    return;
  }

  /* Keep an unfinished draft; only clear the form after a successful publish. */
  if (els.postForm.dataset.completed === "true") {
    els.postForm.reset();
    els.postDescCount.textContent = "0/240";
    delete els.postForm.dataset.completed;
  } else {
    els.postDescCount.textContent = `${els.postDescription.value.length}/240`;
  }

  /* Οι εργοδότες έχουν ήδη δηλώσει επωνυμία στην εγγραφή. */
  if (IS_LOGGED_IN && BOOT.user.companyName && !els.postCompany.value) {
    els.postCompany.value = BOOT.user.companyName;
  }

  clearFormErrors(els.postForm);

  const dialog = els.postModal.querySelector(".modal-dialog");
  if (dialog) dialog.scrollTop = 0;

  openModal(els.postModal);
}

function closePostModal() {
  closeModal(els.postModal);
}

async function submitPost(event) {
  event.preventDefault();

  if (!IS_LOGGED_IN) {
    redirectToRegister();
    return;
  }

  if (BOOT.user.role !== "employer") {
    showErrorBanner("Μόνο οι εργοδότες μπορούν να δημοσιεύσουν αγγελία.");
    return;
  }

  if (!validatePostForm()) return;

  if (!API) {
    showToast({
      title: "Η δημοσίευση δεν είναι διαθέσιμη",
      message: "Άνοιξε την εφαρμογή μέσω του τοπικού server (index.php) και δοκίμασε ξανά.",
      variant: "warning"
    });
    return;
  }

  const payload = {
    title: els.postTitleInput.value.trim(),
    company: els.postCompany.value.trim(),
    location: els.postLocation.value,
    specialty: els.postSpecialty.value,
    type: els.postType.value,
    salary: els.postSalary.value.trim() || "Κατόπιν συζήτησης",
    licenseRequired: els.postLicense.checked,
    description: els.postDescription.value.trim(),
    urgent: els.postUrgent.checked
  };

  const submitButton = els.postForm.querySelector('button[type="submit"]');
  const originalLabel = submitButton ? submitButton.innerHTML : "";
  if (submitButton) {
    submitButton.disabled = true;
    submitButton.textContent = "Δημοσίευση…";
  }

  let newJob = null;
  try {
    const data = await apiPost(API.jobs, payload);
    newJob = data.job || {
      ...payload,
      id: `job-${Date.now()}`,
      postedAt: "Μόλις τώρα"
    };
  } catch (error) {
    showToast({
      title: "Δεν δημοσιεύθηκε η αγγελία",
      message: error.message,
      variant: "warning"
    });
    return;
  } finally {
    if (submitButton) {
      submitButton.disabled = false;
      submitButton.innerHTML = originalLabel;
    }
  }

  jobs.unshift(newJob);
  newJob.isMine = true;

  /* Reset filters so the new job is always visible at the top. */
  state.keyword = "";
  state.specialty = "";
  state.location = "";
  state.apprenticeship = false;
  state.onlySaved = false;
  els.keyword.value = "";
  els.specialtyFilter.value = "";
  els.locationFilter.value = "";
  els.apprenticeshipToggle.checked = false;

  highlightJobId = newJob.id;
  els.postForm.dataset.completed = "true";
  renderAll();
  closePostModal();
  scrollToJobs();

  showToast({
    title: "Η αγγελία δημοσιεύθηκε",
    message: `«${newJob.title}» εμφανίζεται τώρα στην κορυφή του feed.`,
    variant: "success",
    duration: 6500
  });

  window.setTimeout(() => {
    highlightJobId = null;
    els.jobsGrid.querySelector(".job-card--new")?.classList.remove("job-card--new");
  }, 4200);
}

/* ---------- Form event wiring ---------- */

function bindFormEvents() {
  els.applyForm.addEventListener("submit", submitApply);
  els.postForm.addEventListener("submit", submitPost);

  els.closeSuccess.addEventListener("click", closeApplyModal);

  els.postDescription.addEventListener("input", () => {
    els.postDescCount.textContent = `${els.postDescription.value.length}/240`;
  });

  [els.applyForm, els.postForm].forEach((form) => {
    form.addEventListener("input", (event) => {
      if (event.target.matches(".form-control")) clearFieldError(event.target);
    });

    form.addEventListener("change", (event) => {
      if (event.target.matches(".form-control")) clearFieldError(event.target);
    });
  });
}

/* ---------- Init ---------- */

function highlightJob(jobId) {
  const job = getJobById(jobId);
  if (!job) return;

  /* Reset filters so the linked job is visible. */
  state.keyword = "";
  state.specialty = "";
  state.location = "";
  state.apprenticeship = false;
  state.onlySaved = false;
  if (els.keyword) els.keyword.value = "";
  if (els.specialtyFilter) els.specialtyFilter.value = "";
  if (els.locationFilter) els.locationFilter.value = "";
  if (els.apprenticeshipToggle) els.apprenticeshipToggle.checked = false;

  highlightJobId = jobId;
  renderJobs();

  const scrollToHighlightedCard = () => {
    const card = [...(els.jobsGrid?.querySelectorAll("[data-job-id]") || [])].find(
      (el) => el.dataset.jobId === jobId
    );

    if (card) {
      const reduced = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
      card.scrollIntoView({ behavior: reduced ? "auto" : "smooth", block: "center" });
      return true;
    }

    scrollToJobs();
    return false;
  };

  window.requestAnimationFrame(() => {
    if (!scrollToHighlightedCard()) {
      window.setTimeout(scrollToHighlightedCard, 120);
    }
  });

  window.setTimeout(() => {
    if (highlightJobId === jobId) {
      highlightJobId = null;
      const activeCard = [...(els.jobsGrid?.querySelectorAll("[data-job-id]") || [])].find(
        (el) => el.dataset.jobId === jobId
      );
      activeCard?.classList.remove("job-card--new");
    }
  }, 4200);
}

function openFromQuery() {
  const params = new URLSearchParams(window.location.search);

  if (params.get("post") === "1") {
    window.history.replaceState(null, "", window.location.pathname);
    openPostModal();
    return;
  }

  const applyId = resolveJobId(params.get("apply"));
  if (applyId) {
    window.history.replaceState(null, "", window.location.pathname);
    window.setTimeout(() => openApplyModal(applyId), 120);
    return;
  }

  const jobId = resolveJobId(params.get("job"));
  if (jobId) {
    window.setTimeout(() => openJobModal(jobId, { updateUrl: true }), 120);
  }
}

function init() {
  populateSelects();

  /* Drop stale saved ids that no longer exist in the feed. */
  savedIds = new Set([...savedIds].filter((id) => Boolean(getJobById(id))));

  renderAll();
  bindEvents();
  bindFormEvents();
  openFromQuery();
}

init();
