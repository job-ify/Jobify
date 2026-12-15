<?php
declare(strict_types=1);

require_once __DIR__ . '/constants.php';
if (!function_exists('e')) {
    require_once __DIR__ . '/auth.php';
}

$pageTitle = $pageTitle ?? 'Jobify — Αγγελίες εργασίας & μαθητείας για αποφοίτους ΕΠΑΛ';
$pageDescription = $pageDescription ?? 'Βρες δουλειά ή μαθητεία στην ειδικότητά σου. Αγγελίες από τεχνικά συνεργεία, εργοστάσια και επιχειρήσεις σε όλη την Ελλάδα. Άμεση αίτηση, χωρίς βιογραφικό.';
$navActive = $navActive ?? '';
$bodyClass = $bodyClass ?? '';
$mainClass = $mainClass ?? '';
$loadAppJs = $loadAppJs ?? false;
$showSiteFooter = $showSiteFooter ?? true;

$authUser = isset($pdo) ? current_user($pdo) : null;
$savedBadge = 0;
if ($authUser !== null && isset($pdo)) {
    $savedCountStmt = $pdo->prepare('SELECT COUNT(*) FROM saved_jobs WHERE user_id = :id');
    $savedCountStmt->execute([':id' => (int) $authUser['id']]);
    $savedBadge = (int) $savedCountStmt->fetchColumn();
}

$isEmployerUser = $authUser !== null && ($authUser['role'] ?? 'graduate') === 'employer';
$isGraduateUser = $authUser !== null && !$isEmployerUser;

$applicationsBadge = 0;
if ($isGraduateUser && isset($pdo)) {
    $applicationsCountStmt = $pdo->prepare('SELECT COUNT(*) FROM applications WHERE user_id = :id');
    $applicationsCountStmt->execute([':id' => (int) $authUser['id']]);
    $applicationsBadge = (int) $applicationsCountStmt->fetchColumn();
}

$displayName = $authUser['full_name'] ?? '';
if (trim((string) $displayName) === '') {
    $displayName = $authUser['username'] ?? '';
}
?>
<!DOCTYPE html>
<html lang="el">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <meta name="description" content="<?= e($pageDescription) ?>">
  <meta name="theme-color" content="#0F172A">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='16' fill='%23F59E0B'/%3E%3Cpath d='M35 8 17 36h12l-2 20 20-30H35l2-18Z' fill='%230F172A'/%3E%3C/svg%3E">
  <script src="theme.js"></script>
  <link rel="stylesheet" href="style.css">
  <?= $headExtra ?? '' ?>
</head>
<body<?= $bodyClass !== '' ? ' class="' . e($bodyClass) . '"' : '' ?>>
  <a class="skip-link" href="#main">Μετάβαση στο περιεχόμενο</a>

  <?php require __DIR__ . '/icons.php'; ?>

  <header class="site-header" id="siteHeader">
    <div class="container header-inner">
      <a class="brand" href="index.php" aria-label="Jobify — Αρχική">
        <span class="brand-mark"><svg class="icon" aria-hidden="true"><use href="#i-bolt"></use></svg></span>
        <span class="brand-name">Job<span>ify</span></span>
      </a>

      <nav class="main-nav" id="mainNav" aria-label="Κύρια πλοήγηση">
        <a href="index.php#jobs" class="<?= $navActive === 'jobs' ? 'is-active' : '' ?>">Αγγελίες</a>
        <a href="index.php#jobs" data-apprenticeship-link>Μαθητεία</a>
        <?php if (!$isGraduateUser): ?>
          <a href="index.php#employers" class="<?= $navActive === 'employers' ? 'is-active' : '' ?>">Για Επιχειρήσεις</a>
        <?php endif; ?>
        <?php if ($authUser !== null): ?>
          <a href="dashboard.php" class="<?= $navActive === 'dashboard' ? 'is-active' : '' ?>">Ο λογαριασμός μου</a>
        <?php endif; ?>
      </nav>

      <div class="header-actions">
        <?php if ($authUser !== null): ?>
          <?php if ($isGraduateUser): ?>
            <?php /* Οι απόφοιτοι δεν δημοσιεύουν αγγελίες. */ ?>
          <?php elseif ($loadAppJs): ?>
            <button class="btn btn-primary btn-sm" type="button" data-open-post>
              <svg class="icon" aria-hidden="true"><use href="#i-plus"></use></svg>
              <span class="cta-label-full">Ανέβασε Αγγελία</span>
              <span class="cta-label-short">Αγγελία</span>
            </button>
          <?php else: ?>
            <a class="btn btn-primary btn-sm" href="index.php?post=1">
              <svg class="icon" aria-hidden="true"><use href="#i-plus"></use></svg>
              <span class="cta-label-full">Ανέβασε Αγγελία</span>
              <span class="cta-label-short">Αγγελία</span>
            </a>
          <?php endif; ?>

          <details class="account-menu">
            <summary class="account-chip" aria-label="Μενού λογαριασμού: <?= e($displayName) ?>">
              <span class="avatar" aria-hidden="true"><?= e(avatar_initials($displayName, mb_strtoupper(mb_substr((string) $authUser['username'], 0, 2), 'UTF-8'))) ?></span>
              <span class="account-chip-text">
                <span class="account-name"><?= e($displayName) ?></span>
                <span class="account-role"><?= $isEmployerUser ? 'Εργοδότης' : 'Απόφοιτος ΕΠΑΛ' ?></span>
              </span>
              <svg class="icon account-chevron" aria-hidden="true"><use href="#i-chevron-down"></use></svg>
            </summary>

            <div class="account-dropdown">
              <p class="account-dropdown-head">
                Συνδεδεμένος ως <strong>@<?= e($authUser['username']) ?></strong>
              </p>
              <a href="dashboard.php"><svg class="icon" aria-hidden="true"><use href="#i-grid"></use></svg> Ο πίνακας μου</a>
              <?php if ($isEmployerUser): ?>
                <a href="dashboard.php#my-jobs"><svg class="icon" aria-hidden="true"><use href="#i-briefcase"></use></svg> Οι αγγελίες μου</a>
                <a href="dashboard.php#applications-received"><svg class="icon" aria-hidden="true"><use href="#i-inbox"></use></svg> Αιτήσεις που έλαβα</a>
              <?php else: ?>
                <a href="dashboard.php#applications">
                  <svg class="icon" aria-hidden="true"><use href="#i-briefcase"></use></svg> Αιτήσεις μου
                  <span class="menu-badge" id="applicationsMenuBadge"<?= $applicationsBadge > 0 ? '' : ' hidden' ?>><?= $applicationsBadge ?></span>
                </a>
                <a href="dashboard.php#saved">
                  <svg class="icon" aria-hidden="true"><use href="#i-bookmark"></use></svg> Αποθηκευμένες
                  <span class="menu-badge" id="savedMenuBadge"<?= $savedBadge > 0 ? '' : ' hidden' ?>><?= $savedBadge ?></span>
                </a>
              <?php endif; ?>
              <a href="dashboard.php#profile"><svg class="icon" aria-hidden="true"><use href="#i-user"></use></svg> Το προφίλ μου</a>
              <a href="dashboard.php?password=1"><svg class="icon" aria-hidden="true"><use href="#i-lock"></use></svg> Αλλαγή Κωδικού</a>
              <form method="post" action="logout.php" class="account-logout">
                <?= csrf_input() ?>
                <button type="submit"><svg class="icon" aria-hidden="true"><use href="#i-log-out"></use></svg> Αποσύνδεση</button>
              </form>
            </div>
          </details>
        <?php else: ?>
          <a class="btn btn-ghost btn-sm" href="login.php">Σύνδεση</a>
          <a class="btn btn-primary btn-sm" href="register.php">Εγγραφή</a>
        <?php endif; ?>

        <button class="nav-toggle" id="navToggle" type="button" aria-expanded="false" aria-controls="mainNav" aria-label="Άνοιγμα μενού">
          <svg class="icon" aria-hidden="true"><use href="#i-menu"></use></svg>
        </button>
      </div>
    </div>
  </header>

  <main id="main"<?= $mainClass !== '' ? ' class="' . e($mainClass) . '"' : '' ?>>
