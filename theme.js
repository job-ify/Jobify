/* ==========================================================================
   Jobify — theme (light / dark / system)
   Φορτώνεται σύγχρονα στο <head> ώστε να μη «αναβοσβήνει» η σελίδα.
   Η επιλογή αποθηκεύεται στο localStorage ("jobify-theme"): light | dark | system.
   ========================================================================== */

(function () {
  "use strict";

  var KEY = "jobify-theme";
  var root = document.documentElement;
  var query = window.matchMedia ? window.matchMedia("(prefers-color-scheme: dark)") : null;

  function readPreference() {
    try {
      var value = window.localStorage.getItem(KEY);
      return value === "light" || value === "dark" ? value : "system";
    } catch (error) {
      return "system";
    }
  }

  function apply(preference) {
    var dark = preference === "dark" || (preference === "system" && query !== null && query.matches);
    root.setAttribute("data-theme", dark ? "dark" : "light");
    root.setAttribute("data-theme-pref", preference);

    var meta = document.querySelector('meta[name="theme-color"]');
    if (meta) meta.setAttribute("content", dark ? "#0B1220" : "#0F172A");
  }

  function savePreference(preference) {
    try {
      if (preference === "system") window.localStorage.removeItem(KEY);
      else window.localStorage.setItem(KEY, preference);
    } catch (error) {
      /* Ιδιωτική περιήγηση: η επιλογή ισχύει μόνο για αυτή τη σελίδα. */
    }
    apply(preference);
  }

  apply(readPreference());

  if (query) {
    var onSystemChange = function () {
      if (readPreference() === "system") apply("system");
    };
    if (query.addEventListener) query.addEventListener("change", onSystemChange);
    else if (query.addListener) query.addListener(onSystemChange);
  }

  /* Συγχρονισμός ανάμεσα σε ανοιχτές καρτέλες. */
  window.addEventListener("storage", function (event) {
    if (event.key === KEY || event.key === null) {
      apply(readPreference());
      syncControls();
    }
  });

  function syncControls() {
    var current = readPreference();
    var inputs = document.querySelectorAll("input[data-theme-option]");
    for (var i = 0; i < inputs.length; i++) {
      inputs[i].checked = inputs[i].value === current;
    }
  }

  document.addEventListener("DOMContentLoaded", function () {
    var inputs = document.querySelectorAll("input[data-theme-option]");
    if (!inputs.length) return;

    syncControls();
    for (var i = 0; i < inputs.length; i++) {
      inputs[i].addEventListener("change", function (event) {
        if (event.target.checked) savePreference(event.target.value);
      });
    }
  });
})();
