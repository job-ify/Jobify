<?php
declare(strict_types=1);

$showSiteFooter = $showSiteFooter ?? true;
$loadAppJs = $loadAppJs ?? false;
$appData = $appData ?? null;
$pageScripts = $pageScripts ?? [];
?>
  </main>

  <?php if ($showSiteFooter): ?>
  <footer class="site-footer" id="footer">
    <div class="container">
      <div class="footer-grid">
        <div class="footer-brand">
          <a class="brand" href="index.php#top" aria-label="Jobify — Αρχική">
            <span class="brand-mark"><svg class="icon" aria-hidden="true"><use href="#i-bolt"></use></svg></span>
            <span class="brand-name">Job<span>ify</span></span>
          </a>
          <p>Η πλατφόρμα που φέρνει κοντά αποφοίτους ΕΠΑΛ και επιχειρήσεις που εκτιμούν την πραγματική τεχνική γνώση.</p>
          <p class="footer-badge"><span class="live-dot" aria-hidden="true"></span> Νέες αγγελίες κάθε εβδομάδα</p>
        </div>

        <nav class="footer-col" aria-label="Πλοήγηση υποσέλιδου">
          <h3>Πλοήγηση</h3>
          <a href="index.php#jobs">Όλες οι αγγελίες</a>
          <a href="index.php#jobs" data-apprenticeship-link>Μαθητεία &amp; πρακτική</a>
          <a href="index.php#stepsTitle">Πώς λειτουργεί</a>
        </nav>

        <?php if (!($isGraduateUser ?? false)): ?>
        <nav class="footer-col" aria-label="Σύνδεσμοι επιχειρήσεων">
          <h3>Για επιχειρήσεις</h3>
          <a href="index.php?post=1">Δημοσίευση αγγελίας</a>
          <a href="index.php#employers">Γιατί Jobify</a>
          <a href="mailto:info@jobify.gr">Επικοινωνία</a>
        </nav>
        <?php endif; ?>

        <div class="footer-col footer-contact">
          <h3>Επικοινωνία</h3>
          <a href="mailto:info@jobify.gr" class="contact-line">
            <svg class="icon" aria-hidden="true"><use href="#i-user"></use></svg>
            info@jobify.gr
          </a>
          <p class="contact-line">
            <svg class="icon" aria-hidden="true"><use href="#i-pin"></use></svg>
            Αθήνα, Ελλάδα
          </p>
        </div>
      </div>

      <div class="footer-bottom">
        <p>© <span id="year"><?= date('Y') ?></span> Jobify. Όλα τα δικαιώματα διατηρούνται.</p>
        <p>Φτιαγμένο για τα τεχνικά επαγγέλματα της Ελλάδας.</p>
      </div>
    </div>
  </footer>
  <?php endif; ?>

  <?php if ($loadAppJs): ?>
    <?php require __DIR__ . '/modals.php'; ?>
  <?php endif; ?>

  <?php if ($appData !== null): ?>
  <script>
    window.JOBIFY = <?= json_encode($appData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  </script>
  <?php endif; ?>

  <?php foreach ($pageScripts as $script): ?>
    <script src="<?= e($script) ?>" defer></script>
  <?php endforeach; ?>

  <script src="searchselect.js" defer></script>

  <?php if ($loadAppJs): ?>
    <script src="app.js" defer></script>
  <?php endif; ?>
</body>
</html>
