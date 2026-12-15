<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/constants.php';
require_once __DIR__ . '/includes/job-view.php';

$allJobs = fetch_jobs($pdo);
$jobCount = count($allJobs);
$cityCount = count(array_unique(array_column($allJobs, 'location')));
$authUser = current_user($pdo);

$navActive = 'jobs';
$loadAppJs = true;
$showSiteFooter = true;
$pageTitle = 'Jobify — Αγγελίες εργασίας & μαθητείας για αποφοίτους ΕΠΑΛ';
$pageDescription = 'Βρες δουλειά ή μαθητεία στην ειδικότητά σου. Αγγελίες από τεχνικά συνεργεία, εργοστάσια και επιχειρήσεις σε όλη την Ελλάδα. Άμεση αίτηση, χωρίς βιογραφικό.';
$headExtra = <<<HTML
  <meta property="og:title" content="Jobify — Δουλειά και μαθητεία για αποφοίτους ΕΠΑΛ">
  <meta property="og:description" content="Αληθινές τεχνικές θέσεις σε όλη την Ελλάδα. Κάνε αίτηση σε 30 δευτερόλεπτα, χωρίς CV.">
  <meta property="og:type" content="website">
  <meta property="og:locale" content="el_GR">
HTML;

$appData = [
    'user' => $authUser !== null ? [
        'id' => (int) $authUser['id'],
        'username' => (string) $authUser['username'],
        'fullName' => (string) ($authUser['full_name'] ?? ''),
        'specialty' => (string) ($authUser['specialty'] ?? ''),
        'city' => (string) ($authUser['city'] ?? ''),
        'phone' => (string) ($authUser['phone'] ?? ''),
        'role' => (string) ($authUser['role'] ?? 'graduate'),
        'companyName' => (string) ($authUser['company_name'] ?? ''),
    ] : null,
    'csrf' => csrf_token(),
    'savedIds' => $authUser !== null ? saved_job_ids($pdo, (int) $authUser['id']) : [],
    'appliedIds' => $authUser !== null ? applied_job_ids($pdo, (int) $authUser['id']) : [],
    'jobs' => array_map(static function (array $job) use ($authUser): array {
        $client = job_to_client($job);
        $client['isMine'] = $authUser !== null
            && ($authUser['role'] ?? 'graduate') === 'employer'
            && (int) ($job['posted_by'] ?? 0) === (int) $authUser['id'];

        return $client;
    }, $allJobs),
    'specialties' => JOBIFY_SPECIALTIES,
    'locations' => JOBIFY_LOCATIONS,
    'specialtyGroups' => JOBIFY_SPECIALTY_GROUPS,
    'locationGroups' => JOBIFY_LOCATION_GROUPS,
    'types' => JOBIFY_TYPES,
    'typeLabels' => JOBIFY_TYPE_LABELS,
    'endpoints' => [
        'saved' => 'api/saved-jobs.php',
        'apply' => 'api/applications.php',
        'jobs' => 'api/jobs.php',
    ],
];

require __DIR__ . '/includes/header.php';
?>






    <section class="hero" id="top" aria-labelledby="heroTitle">
      <div class="container hero-grid">
        <div class="hero-copy">
          <p class="hero-eyebrow"><span class="eyebrow-dot" aria-hidden="true"></span> Αποκλειστικά για αποφοίτους ΕΠΑΛ</p>
          <h1 id="heroTitle">
            Βρες δουλειά ή μαθητεία στην ειδικότητά σου —
            <span class="hero-highlight">χωρίς βαρετά βιογραφικά</span>
          </h1>
          <p class="hero-lede">
            Πραγματικές θέσεις από συνεργεία, εργοστάσια και επιχειρήσεις σε όλη την Ελλάδα.
            Φίλτραρε με βάση αυτό που ξέρεις και κάνε αίτηση σε 30 δευτερόλεπτα.
          </p>
          <ul class="hero-checks" aria-label="Πλεονεκτήματα πλατφόρμας">
            <li><svg class="icon" aria-hidden="true"><use href="#i-check"></use></svg> Χωρίς βιογραφικό</li>
            <li><svg class="icon" aria-hidden="true"><use href="#i-check"></use></svg> Δωρεάν για απόφοιτους</li>
          </ul>
          <div class="hero-stats">
            <div class="stat">
              <strong id="statJobs"><?= $jobCount ?></strong>
              <span>ενεργές αγγελίες</span>
            </div>
            <div class="stat">
              <strong id="statCities"><?= $cityCount ?></strong>
              <span>πόλεις σε όλη την Ελλάδα</span>
            </div>
            <div class="stat">
              <strong>30″</strong>
              <span>για μια αίτηση</span>
            </div>
          </div>
        </div>

        <aside class="hero-aside" aria-label="Πρόσφατες αγγελίες">
          <div class="live-board">
            <div class="live-board-head">
              <div>
                <p class="live-kicker"><span class="pulse-dot" aria-hidden="true"></span> Ζωντανά τώρα</p>
                <h2>Νέες θέσεις κοντά σου</h2>
              </div>
              <span class="live-count" id="liveCount"><?= $jobCount ?></span>
            </div>
            <div class="live-jobs" id="heroJobs"></div>
            <div class="live-board-foot">
              <span>Ενημερώνεται σε πραγματικό χρόνο</span>
              <a href="#jobs">Δες όλες <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"></use></svg></a>
            </div>
          </div>
          <div class="floating-badge" aria-hidden="true">
            <span class="floating-badge-icon"><svg class="icon"><use href="#i-zap"></use></svg></span>
            <span><strong>Άμεση αίτηση</strong><small>σε 30 δευτερόλεπτα</small></span>
          </div>
        </aside>
      </div>
    </section>

    <section class="search-wrap" aria-labelledby="searchHeading">
      <div class="container">
        <div class="search-panel">
          <form class="search-form" id="filterForm">
            <div class="search-form-top">
              <p class="search-eyebrow" id="searchHeading">
                <span class="pulse-dot" aria-hidden="true"></span> Έξυπνη αναζήτηση
              </p>
              <p class="search-hint">Τα αποτελέσματα φιλτράρονται ζωντανά</p>
            </div>

            <div class="search-fields">
              <div class="field field-keyword">
                <label for="keyword">Λέξη-κλειδί</label>
                <div class="input-shell">
                  <svg class="icon" aria-hidden="true"><use href="#i-search"></use></svg>
                  <input type="search" id="keyword" name="keyword" placeholder="π.χ. ηλεκτρολόγος, κλιματισμός…" autocomplete="off">
                </div>
              </div>

              <div class="field">
                <label for="specialtyFilter">Ειδικότητα ΕΠΑΛ</label>
                <div class="select-shell">
                  <svg class="icon" aria-hidden="true"><use href="#i-briefcase"></use></svg>
                  <select id="specialtyFilter" data-search name="specialty">
                    <option value="">Όλες οι ειδικότητες</option>
                  </select>
                  <svg class="icon chevron" aria-hidden="true"><use href="#i-chevron-down"></use></svg>
                </div>
              </div>

              <div class="field">
                <label for="locationFilter">Περιοχή</label>
                <div class="select-shell">
                  <svg class="icon" aria-hidden="true"><use href="#i-pin"></use></svg>
                  <select id="locationFilter" data-search name="location">
                    <option value="">Όλη η Ελλάδα</option>
                  </select>
                  <svg class="icon chevron" aria-hidden="true"><use href="#i-chevron-down"></use></svg>
                </div>
              </div>

              <div class="field field-toggle">
                <span class="field-label" id="apprenticeshipLabel">Τύπος απασχόλησης</span>
                <label class="switch" for="apprenticeshipToggle">
                  <input type="checkbox" id="apprenticeshipToggle" name="apprenticeship" aria-describedby="apprenticeshipLabel">
                  <span class="switch-track" aria-hidden="true"></span>
                  <span class="switch-text">Μόνο Μαθητεία / Πρακτική</span>
                </label>
              </div>

              <button class="btn btn-primary search-submit" type="submit">
                <svg class="icon" aria-hidden="true"><use href="#i-search"></use></svg>
                Αναζήτηση
              </button>
            </div>

            <div class="search-extras">
              <p class="secure-note"><svg class="icon" aria-hidden="true"><use href="#i-lock"></use></svg> Δωρεάν για απόφοιτους — χωρίς εγγραφή</p>
            </div>
          </form>
        </div>
      </div>
    </section>

    <section class="jobs-section" id="jobs" aria-labelledby="jobsTitle">
      <div class="container">
        <div class="section-head">
          <div>
            <p class="section-eyebrow"><span class="eyebrow-line" aria-hidden="true"></span> Ενεργές αγγελίες</p>
            <h2 id="jobsTitle">Βρες την επόμενη θέση σου</h2>
            <p class="section-sub">Επιλεγμένες θέσεις από επιχειρήσεις που προσλαμβάνουν τώρα. Φίλτραρε και κάνε αίτηση με ένα κλικ.</p>
          </div>
          <div class="feed-actions">
            <button class="saved-btn" id="savedToggle" type="button" aria-pressed="false">
              <svg class="icon" aria-hidden="true"><use href="#i-bookmark"></use></svg>
              <span>Αποθηκευμένες</span>
              <span class="saved-count" id="savedCount">0</span>
            </button>
            <button class="btn btn-ghost" id="clearFilters" type="button" hidden>
              <svg class="icon" aria-hidden="true"><use href="#i-close"></use></svg>
              Καθαρισμός φίλτρων
            </button>
          </div>
        </div>

        <div class="feed-meta">
          <p class="results-count" aria-live="polite">
            <strong id="resultCount"><?= $jobCount ?></strong>
            <span id="resultLabel">αγγελίες</span>
            <span class="results-sep" aria-hidden="true">·</span>
            <span id="resultsNote">ενεργές σε όλη την Ελλάδα</span>
          </p>
          <p class="live-note"><span class="live-dot" aria-hidden="true"></span> Ενημερώνεται σε πραγματικό χρόνο</p>
        </div>

        <div class="active-filters" id="activeFilters" aria-label="Ενεργά φίλτρα" hidden></div>

        <div class="jobs-grid" id="jobsGrid"></div>

        <div class="empty-state" id="emptyState" hidden>
          <span class="empty-icon"><svg class="icon" aria-hidden="true"><use href="#i-inbox"></use></svg></span>
          <h3 id="emptyTitle">Δεν βρέθηκαν αγγελίες με αυτά τα κριτήρια</h3>
          <p id="emptyText">Δοκίμασε να αφαιρέσεις κάποιο φίλτρο ή να αλλάξεις τη λέξη-κλειδί. Οι νέες αγγελίες εμφανίζονται καθημερινά.</p>
        </div>

        <p class="feed-trust">
          <svg class="icon" aria-hidden="true"><use href="#i-shield"></use></svg>
          Κάθε αγγελία ελέγχεται από την ομάδα μας πριν δημοσιευθεί.
        </p>
      </div>
    </section>

    <section class="steps-section" aria-labelledby="stepsTitle">
      <div class="container">
        <div class="steps-header">
          <p class="section-eyebrow"><span class="eyebrow-line" aria-hidden="true"></span> Πώς λειτουργεί</p>
          <h2 id="stepsTitle">Τρία βήματα. Καμία γραφειοκρατία.</h2>
        </div>
        <div class="steps-grid">
          <article class="step-card" data-step="01">
            <span class="step-icon"><svg class="icon" aria-hidden="true"><use href="#i-filter"></use></svg></span>
            <h3>Φίλτραρε έξυπνα</h3>
            <p>Διάλεξε ειδικότητα, περιοχή και τύπο απασχόλησης. Βλέπεις μόνο θέσεις που έχουν νόημα για εσένα.</p>
          </article>
          <article class="step-card" data-step="02">
            <span class="step-icon"><svg class="icon" aria-hidden="true"><use href="#i-zap"></use></svg></span>
            <h3>Κάνε αίτηση σε 30″</h3>
            <p>Μόνο όνομα, τηλέφωνο και τα βασικά σου προσόντα. Χωρίς CV, χωρίς αναμονή.</p>
          </article>
          <article class="step-card" data-step="03">
            <span class="step-icon"><svg class="icon" aria-hidden="true"><use href="#i-phone"></use></svg></span>
            <h3>Μίλα απευθείας</h3>
            <p>Η επιχείρηση σε καλεί στο κινητό σου. Χωρίς ενδιάμεσους, χωρίς χαμένες ημέρες.</p>
          </article>
        </div>
      </div>
    </section>

    <section class="employer-section" id="employers" aria-labelledby="employersTitle">
      <div class="container">
        <div class="employer-panel">
          <div class="employer-copy">
            <p class="section-eyebrow section-eyebrow--light"><span class="eyebrow-line" aria-hidden="true"></span> Για επιχειρήσεις</p>
            <h2 id="employersTitle">Ψάχνεις άνθρωπο που ξέρει τη δουλειά;</h2>
            <p class="employer-lede">Δημοσίευσε δωρεάν αγγελία και δέξου αιτήσεις από απόφοιτους ΕΠΑΛ με πραγματική εκπαίδευση στην ειδικότητα. Χωρίς μεσάζοντες και περιττά βιογραφικά.</p>
            <ul class="employer-list">
              <li><span class="check-dot"><svg class="icon" aria-hidden="true"><use href="#i-check"></use></svg></span> Αγγελία έτοιμη σε 2 λεπτά — χωρίς λογιστήρια</li>
              <li><span class="check-dot"><svg class="icon" aria-hidden="true"><use href="#i-check"></use></svg></span> Στοχευμένο κοινό σε τεχνικές ειδικότητες</li>
              <li><span class="check-dot"><svg class="icon" aria-hidden="true"><use href="#i-check"></use></svg></span> Άμεση ειδοποίηση με κάθε αίτηση</li>
            </ul>
            <div class="employer-actions">
              <button class="btn btn-primary" type="button" data-open-post>
                <svg class="icon" aria-hidden="true"><use href="#i-plus"></use></svg>
                Δημοσίευση αγγελίας
              </button>
              <a class="btn btn-outline-light" href="#stepsTitle">Δες πώς λειτουργεί</a>
            </div>
          </div>

          <aside class="employer-aside" aria-label="Μαρτυρία επιχείρησης">
            <span class="quote-mark" aria-hidden="true">“</span>
            <blockquote>
              <p>Δημοσιεύσαμε την αγγελία το πρωί και μέχρι το απόγευμα είχαμε τρεις σοβαρές αιτήσεις. Ο ψυκτικός ξεκίνησε σε δύο ημέρες.</p>
              <footer class="quote-author">
                <span class="author-avatar" aria-hidden="true">ΘΚ</span>
                <span>
                  <strong>Θανάσης Κ.</strong>
                  <small>Ιδιοκτήτης, ThermoCool · Θεσσαλονίκη</small>
                </span>
              </footer>
            </blockquote>
            <div class="employer-stats">
              <div><strong>48 ώρες</strong><span>μέση πρώτη επικοινωνία</span></div>
              <div><strong>0€</strong><span>κόστος δημοσίευσης</span></div>
            </div>
          </aside>
        </div>

        <div class="faq-block" aria-labelledby="faqTitle">
          <div class="faq-head">
            <p class="section-eyebrow section-eyebrow--light"><span class="eyebrow-line" aria-hidden="true"></span> Γιατί Jobify</p>
            <h2 id="faqTitle">Συχνές ερωτήσεις</h2>
            <p class="faq-lede">Μερικές σύντομες απαντήσεις για να ξεκινήσετε με σιγουριά.</p>
          </div>

          <div class="faq-list">
            <div class="faq-col">
              <details class="faq-item" name="jobify-faq">
                <summary class="faq-question">
                  <span>Τι είναι το Jobify;</span>
                  <svg class="icon faq-icon" aria-hidden="true"><use href="#i-chevron-down"></use></svg>
                </summary>
                <div class="faq-answer">
                  <p>Το Jobify είναι μια φιλική ψηφιακή πλατφόρμα που συνδέει αποφοίτους ΕΠΑΛ με την αγορά εργασίας, φέρνοντας κοντά υποψηφίους και επιχειρήσεις με απλό και διαφανή τρόπο.</p>
                </div>
              </details>

              <details class="faq-item" name="jobify-faq">
                <summary class="faq-question">
                  <span>Χρειάζεται να έχω βιογραφικό;</span>
                  <svg class="icon faq-icon" aria-hidden="true"><use href="#i-chevron-down"></use></svg>
                </summary>
                <div class="faq-answer">
                  <p>Όχι, δεν απαιτείται βιογραφικό. Μπορείτε να κάνετε αίτηση συμπληρώνοντας λίγα βασικά στοιχεία, ώστε η διαδικασία να είναι γρήγορη και απλή για όλους.</p>
                </div>
              </details>

              <details class="faq-item" name="jobify-faq">
                <summary class="faq-question">
                  <span>Πώς θα επικοινωνήσει η επιχείρηση μαζί μου;</span>
                  <svg class="icon faq-icon" aria-hidden="true"><use href="#i-chevron-down"></use></svg>
                </summary>
                <div class="faq-answer">
                  <p>Η επικοινωνία γίνεται απευθείας μέσω τηλεφώνου ή email, ώστε η επιχείρηση και ο υποψήφιος να συνεννοούνται εύκολα και χωρίς καθυστερήσεις.</p>
                </div>
              </details>
            </div>

            <div class="faq-col">
              <details class="faq-item" name="jobify-faq">
                <summary class="faq-question">
                  <span>Σε ποιους απευθύνεται;</span>
                  <svg class="icon faq-icon" aria-hidden="true"><use href="#i-chevron-down"></use></svg>
                </summary>
                <div class="faq-answer">
                  <p>Το Jobify απευθύνεται σε αποφοίτους ΕΠΑΛ που αναζητούν την επόμενη επαγγελματική τους ευκαιρία, καθώς και σε επιχειρήσεις που θέλουν να προσλάβουν άτομα με τις πρακτικές δεξιότητες που προσφέρει η εκπαίδευση των ΕΠΑΛ.</p>
                </div>
              </details>

              <details class="faq-item" name="jobify-faq">
                <summary class="faq-question">
                  <span>Τι σημαίνει «Μαθητεία / Πρακτική»;</span>
                  <svg class="icon faq-icon" aria-hidden="true"><use href="#i-chevron-down"></use></svg>
                </summary>
                <div class="faq-answer">
                  <p>Πρόκειται για θέσεις που απευθύνονται σε άτομα που θέλουν να αποκτήσουν εργασιακή εμπειρία στον κλάδο τους. Μπορούν να κάνουν αίτηση όποιοι πληρούν τις απαιτήσεις της συγκεκριμένης αγγελίας.</p>
                </div>
              </details>

              <details class="faq-item" name="jobify-faq">
                <summary class="faq-question">
                  <span>Πώς μπορώ να επικοινωνήσω με το Jobify;</span>
                  <svg class="icon faq-icon" aria-hidden="true"><use href="#i-chevron-down"></use></svg>
                </summary>
                <div class="faq-answer">
                  <p>Μπορείτε να μας στείλετε μήνυμα στο <a class="faq-link" href="mailto:info@jobify.gr">info@jobify.gr</a> και θα χαρούμε να σας βοηθήσουμε.</p>
                </div>
              </details>
            </div>
          </div>
        </div>
      </div>
    </section>

<?php require __DIR__ . '/includes/footer.php';
