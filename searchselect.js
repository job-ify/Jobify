/* ==========================================================================
   Jobify — αναζητήσιμο dropdown (progressive enhancement πάνω σε <select>)
   Χρήση: <select data-search> ή JobifySearchSelect.enhance(select).
   Το αρχικό <select> μένει στη σελίδα (τιμή, φόρμες, validation) και
   συγχρονίζεται με το νέο στοιχείο, ακόμα και όταν αλλάζει από κώδικα.
   ========================================================================== */

"use strict";

(function () {
  const valueDescriptor = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, "value");
  let counter = 0;

  const fold = (text) =>
    String(text)
      .toLowerCase()
      .normalize("NFD")
      .replace(/[̀-ͯ]/g, "")
      .replace(/ς/g, "σ")
      .trim();

  function readItems(select) {
    const items = [];

    Array.from(select.children).forEach((child) => {
      if (child.tagName === "OPTGROUP") {
        Array.from(child.children).forEach((option) => {
          items.push({ value: option.value, label: option.textContent, group: child.label });
        });
      } else if (child.tagName === "OPTION") {
        items.push({ value: child.value, label: child.textContent, group: "" });
      }
    });

    return items;
  }

  function enhance(select) {
    if (!select || select.dataset.searchReady === "true") return;
    select.dataset.searchReady = "true";

    const id = ++counter;
    const listId = `ss-list-${id}`;
    const valueId = `ss-value-${id}`;
    const inHero = Boolean(select.closest(".hero"));

    const wrap = document.createElement("div");
    wrap.className = "ss";

    const trigger = document.createElement("button");
    trigger.type = "button";
    trigger.className = "ss-trigger" + (select.classList.contains("form-control") ? " form-control" : "");
    trigger.setAttribute("aria-haspopup", "listbox");
    trigger.setAttribute("aria-expanded", "false");
    trigger.setAttribute("aria-controls", listId);

    const valueText = document.createElement("span");
    valueText.className = "ss-value";
    valueText.id = valueId;
    trigger.appendChild(valueText);

    const label = select.id ? document.querySelector(`label[for="${select.id}"]`) : null;
    if (label) {
      if (!label.id) label.id = `ss-label-${id}`;
      trigger.setAttribute("aria-labelledby", `${label.id} ${valueId}`);
      label.addEventListener("click", (event) => {
        event.preventDefault();
        trigger.focus();
      });
    }

    const panel = document.createElement("div");
    panel.className = "ss-panel" + (inHero ? " ss-panel--fixed" : "");
    panel.hidden = true;

    const search = document.createElement("input");
    search.type = "search";
    search.className = "ss-search";
    search.placeholder = "Αναζήτηση…";
    search.autocomplete = "off";
    search.setAttribute("aria-label", "Αναζήτηση στη λίστα");
    search.setAttribute("aria-controls", listId);

    const list = document.createElement("ul");
    list.className = "ss-list";
    list.id = listId;
    list.setAttribute("role", "listbox");

    const empty = document.createElement("p");
    empty.className = "ss-empty";
    empty.textContent = "Δεν βρέθηκε αποτέλεσμα.";
    empty.hidden = true;

    panel.append(search, list, empty);
    wrap.append(trigger, panel);

    select.classList.add("ss-native");
    select.tabIndex = -1;
    select.setAttribute("aria-hidden", "true");
    select.insertAdjacentElement("afterend", wrap);

    let items = [];
    let visible = [];
    let active = -1;

    function refresh() {
      const selected = select.options[select.selectedIndex];
      valueText.textContent = selected ? selected.textContent : "";
      valueText.classList.toggle("is-placeholder", !select.value);
    }

    /* Η τιμή μπορεί να αλλάζει από κώδικα (select.value = …): ανανεώνουμε και την οθόνη. */
    Object.defineProperty(select, "value", {
      configurable: true,
      get() {
        return valueDescriptor.get.call(select);
      },
      set(next) {
        valueDescriptor.set.call(select, next);
        refresh();
      }
    });

    select.form?.addEventListener("reset", () => window.setTimeout(refresh, 0));

    function setActive(index, scroll = true) {
      visible.forEach((li, i) => li.classList.toggle("is-active", i === index));
      active = index;

      const current = visible[index];
      if (current) {
        search.setAttribute("aria-activedescendant", current.id);
        if (scroll) current.scrollIntoView({ block: "nearest" });
      } else {
        search.removeAttribute("aria-activedescendant");
      }
    }

    function render(query) {
      const needle = fold(query);
      list.textContent = "";
      visible = [];
      let lastGroup = null;
      let count = 0;

      items.forEach((item, index) => {
        const isPlaceholder = item.value === "";
        const matches =
          !needle
            ? true
            : !isPlaceholder && (fold(item.label).includes(needle) || fold(item.group).includes(needle));
        if (!matches) return;

        if (item.group && item.group !== lastGroup) {
          const heading = document.createElement("li");
          heading.className = "ss-group";
          heading.setAttribute("role", "presentation");
          heading.textContent = item.group;
          list.appendChild(heading);
        }
        lastGroup = item.group;

        const li = document.createElement("li");
        li.className = "ss-option" + (isPlaceholder ? " is-placeholder" : "");
        li.id = `${listId}-${index}`;
        li.setAttribute("role", "option");
        li.dataset.value = item.value;
        li.textContent = item.label;
        const isSelected = item.value === select.value;
        li.setAttribute("aria-selected", isSelected ? "true" : "false");
        list.appendChild(li);
        visible.push(li);
        count += 1;
      });

      empty.hidden = count > 0;

      const selectedIndex = visible.findIndex((li) => li.getAttribute("aria-selected") === "true");
      setActive(needle ? (visible.length ? 0 : -1) : selectedIndex, !needle);
    }

    function placeFixedPanel() {
      if (!inHero) return;
      const rect = trigger.getBoundingClientRect();
      const below = window.innerHeight - rect.bottom;
      panel.style.left = `${rect.left}px`;
      panel.style.width = `${Math.max(rect.width, 240)}px`;
      if (below < 300 && rect.top > below) {
        panel.style.top = "auto";
        panel.style.bottom = `${window.innerHeight - rect.top + 6}px`;
      } else {
        panel.style.bottom = "auto";
        panel.style.top = `${rect.bottom + 6}px`;
      }
    }

    function open() {
      if (!panel.hidden) return;
      items = readItems(select);
      panel.hidden = false;
      trigger.setAttribute("aria-expanded", "true");
      search.value = "";
      placeFixedPanel();
      render("");
      search.focus({ preventScroll: true });
    }

    function close(returnFocus = false) {
      if (panel.hidden) return;
      panel.hidden = true;
      trigger.setAttribute("aria-expanded", "false");
      if (returnFocus) trigger.focus();
    }

    function choose(value) {
      const changed = select.value !== value;
      select.value = value;
      close(true);

      if (changed) {
        select.dispatchEvent(new Event("input", { bubbles: true }));
        select.dispatchEvent(new Event("change", { bubbles: true }));
      }
    }

    trigger.addEventListener("click", () => (panel.hidden ? open() : close()));

    trigger.addEventListener("keydown", (event) => {
      if (event.key === "ArrowDown" || event.key === "ArrowUp") {
        event.preventDefault();
        open();
      }
    });

    search.addEventListener("input", () => render(search.value));

    search.addEventListener("keydown", (event) => {
      if (event.key === "ArrowDown") {
        event.preventDefault();
        if (visible.length) setActive((active + 1) % visible.length);
      } else if (event.key === "ArrowUp") {
        event.preventDefault();
        if (visible.length) setActive((active - 1 + visible.length) % visible.length);
      } else if (event.key === "Home" && !search.value) {
        event.preventDefault();
        setActive(0);
      } else if (event.key === "End" && !search.value) {
        event.preventDefault();
        setActive(visible.length - 1);
      } else if (event.key === "Enter") {
        event.preventDefault();
        if (visible[active]) choose(visible[active].dataset.value);
      } else if (event.key === "Escape") {
        event.preventDefault();
        event.stopPropagation();
        close(true);
      } else if (event.key === "Tab") {
        close();
      }
    });

    list.addEventListener("pointermove", (event) => {
      const li = event.target.closest(".ss-option");
      if (li) setActive(visible.indexOf(li), false);
    });

    list.addEventListener("click", (event) => {
      const li = event.target.closest(".ss-option");
      if (li) choose(li.dataset.value);
    });

    document.addEventListener("pointerdown", (event) => {
      if (!wrap.contains(event.target)) close();
    });

    if (inHero) {
      window.addEventListener("scroll", () => close(), { passive: true });
      window.addEventListener("resize", () => close());
    }

    refresh();
  }

  function enhanceAll(root = document) {
    root.querySelectorAll("select[data-search]").forEach(enhance);
  }

  window.JobifySearchSelect = { enhance, enhanceAll };

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", () => enhanceAll());
  } else {
    enhanceAll();
  }
})();
