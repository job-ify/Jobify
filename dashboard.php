<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/constants.php';
require_once __DIR__ . '/includes/job-view.php';

require_login();

$user = current_user($pdo);
if ($user === null) {
    redirect('login.php');
}

$userId = (int) $user['id'];
$isEmployer = ($user['role'] ?? 'graduate') === 'employer';
$errors = [];
$old = [];

/* --------------------------------------------------------------------------
   POST actions (PRG)
   -------------------------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf($_POST['csrf'] ?? null);
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'update_profile') {
        $old = [
            'full_name' => trim((string) ($_POST['full_name'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'phone' => trim((string) ($_POST['phone'] ?? '')),
            'specialty' => (string) ($_POST['specialty'] ?? ''),
            'city' => (string) ($_POST['city'] ?? ''),
            'company_name' => trim((string) ($_POST['company_name'] ?? '')),
            'github_url' => trim((string) ($_POST['github_url'] ?? '')),
            'linkedin_url' => trim((string) ($_POST['linkedin_url'] ?? '')),
        ];

        if ($isEmployer) {
            /* Οι εργοδότες δεν έχουν ειδικότητα/περιοχή ΕΠΑΛ· κρατάμε ό,τι υπάρχει στη βάση. */
            $old['specialty'] = (string) ($user['specialty'] ?? '');
            $old['city'] = (string) ($user['city'] ?? '');

            if (mb_strlen($old['company_name']) < 2 || mb_strlen($old['company_name']) > 120) {
                $errors['company_name'] = 'Γράψε την επωνυμία της επιχείρησης (2–120 χαρακτήρες).';
            }
        }

        if (mb_strlen($old['full_name']) < 3 || mb_strlen($old['full_name']) > 100) {
            $errors['full_name'] = 'Γράψε το ονοματεπώνυμό σου (3–100 χαρακτήρες).';
        }

        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['email']) > 100) {
            $errors['email'] = 'Γράψε μια έγκυρη διεύθυνση email.';
        } else {
            $check = $pdo->prepare('SELECT id FROM users WHERE email = :email AND id <> :id LIMIT 1');
            $check->execute([':email' => $old['email'], ':id' => $userId]);
            if ($check->fetch()) {
                $errors['email'] = 'Το email χρησιμοποιείται ήδη από άλλον λογαριασμό.';
            }
        }

        $phone = null;
        if ($old['phone'] !== '') {
            $phone = normalize_phone($old['phone']);
            if (strlen($phone) !== 10) {
                $errors['phone'] = 'Το τηλέφωνο πρέπει να έχει 10 ψηφία.';
            }
        }

        if ($old['specialty'] !== '' && !in_array($old['specialty'], JOBIFY_SPECIALTIES, true)) {
            $errors['specialty'] = 'Άγνωστη ειδικότητα.';
        }

        if ($old['city'] !== '' && !in_array($old['city'], JOBIFY_LOCATIONS, true)) {
            $errors['city'] = 'Άγνωστη περιοχή.';
        }

        $githubUrl = null;
        $linkedinUrl = null;
        if ($isEmployer) {
            /* Τα links προφίλ αφορούν τους αποφοίτους· κρατάμε ό,τι υπάρχει ήδη. */
            $old['github_url'] = (string) ($user['github_url'] ?? '');
            $old['linkedin_url'] = (string) ($user['linkedin_url'] ?? '');
            $githubUrl = $old['github_url'] !== '' ? $old['github_url'] : null;
            $linkedinUrl = $old['linkedin_url'] !== '' ? $old['linkedin_url'] : null;
        } else {
            if ($old['github_url'] !== '') {
                $githubUrl = normalize_profile_link($old['github_url'], 'github.com');
                if ($githubUrl === null) {
                    $errors['github_url'] = 'Βάλε ένα έγκυρο link GitHub (π.χ. https://github.com/username).';
                }
            }

            if ($old['linkedin_url'] !== '') {
                $linkedinUrl = normalize_profile_link($old['linkedin_url'], 'linkedin.com');
                if ($linkedinUrl === null) {
                    $errors['linkedin_url'] = 'Βάλε ένα έγκυρο link LinkedIn (π.χ. https://www.linkedin.com/in/username).';
                }
            }
        }

        if ($errors === []) {
            $update = $pdo->prepare('UPDATE users
                SET full_name = :full_name, email = :email, phone = :phone, specialty = :specialty, city = :city,
                    company_name = :company_name, github_url = :github_url, linkedin_url = :linkedin_url
                WHERE id = :id');
            $update->execute([
                ':full_name' => $old['full_name'],
                ':email' => $old['email'],
                ':phone' => $phone,
                ':specialty' => $old['specialty'] !== '' ? $old['specialty'] : null,
                ':city' => $old['city'] !== '' ? $old['city'] : null,
                ':company_name' => $isEmployer ? $old['company_name'] : ($user['company_name'] ?? null),
                ':github_url' => $githubUrl,
                ':linkedin_url' => $linkedinUrl,
                ':id' => $userId,
            ]);

            $_SESSION['email'] = $old['email'];
            $_SESSION['full_name'] = $old['full_name'];
            flash('success', 'Το προφίλ σου ενημερώθηκε με επιτυχία.');
            redirect('dashboard.php#profile');
        }
    }

    if ($action === 'change_password') {
        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        $passwordErrors = [];
        if ($currentPassword === '') {
            $passwordErrors[] = 'Συμπλήρωσε τον τρέχοντα κωδικό σου.';
        }
        if (strlen($newPassword) < 6) {
            $passwordErrors[] = 'Ο νέος κωδικός πρέπει να έχει τουλάχιστον 6 χαρακτήρες.';
        }
        if ($newPassword !== $confirmPassword) {
            $passwordErrors[] = 'Οι νέοι κωδικοί δεν ταιριάζουν.';
        }

        if ($passwordErrors === []) {
            $stmt = $pdo->prepare('SELECT password FROM users WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => $userId]);
            $hash = (string) $stmt->fetchColumn();

            if (!password_verify($currentPassword, $hash)) {
                $passwordErrors[] = 'Ο τρέχων κωδικός δεν είναι σωστός.';
            }
        }

        if ($passwordErrors === []) {
            $update = $pdo->prepare('UPDATE users SET password = :password WHERE id = :id');
            $update->execute([
                ':password' => password_hash($newPassword, PASSWORD_DEFAULT),
                ':id' => $userId,
            ]);

            session_regenerate_id(true);
            flash('success', 'Ο κωδικός πρόσβασης άλλαξε.');
            redirect('dashboard.php');
        }

        $errors['password'] = $passwordErrors;
    }

    if ($action === 'unsave' && !$isEmployer) {
        $jobId = (string) ($_POST['job_id'] ?? '');
        $delete = $pdo->prepare('DELETE FROM saved_jobs WHERE user_id = :user_id AND job_id = :job_id');
        $delete->execute([':user_id' => $userId, ':job_id' => $jobId]);

        flash('info', 'Η αγγελία αφαιρέθηκε από τις αποθηκευμένες.');
        redirect('dashboard.php#saved');
    }

    if ($action === 'withdraw_application' && !$isEmployer) {
        $applicationId = (int) ($_POST['application_id'] ?? 0);
        $delete = $pdo->prepare('DELETE FROM applications WHERE id = :id AND user_id = :user_id');
        $delete->execute([':id' => $applicationId, ':user_id' => $userId]);

        flash('info', 'Η αίτηση αποσύρθηκε.');
        redirect('dashboard.php#applications');
    }
}

/* --------------------------------------------------------------------------
   Data
   -------------------------------------------------------------------------- */
$flashes = consume_flashes();
$counts = $isEmployer ? employer_dashboard_counts($pdo, $userId) : dashboard_counts($pdo, $userId);

$savedJobs = [];
$applications = [];
$recommended = [];
$myJobs = [];
$receivedApplications = [];
$selectedJob = null;
$selectedJobId = '';

if ($isEmployer) {
    $myJobsStmt = $pdo->prepare('SELECT j.*, COUNT(a.id) AS applications_count,
            COALESCE(SUM(a.status = \'pending\'), 0) AS pending_count
        FROM jobs j
        LEFT JOIN applications a ON a.job_id = j.id
        WHERE j.posted_by = :user_id
        GROUP BY j.id
        ORDER BY j.created_at DESC');
    $myJobsStmt->execute([':user_id' => $userId]);
    $myJobs = $myJobsStmt->fetchAll();

    /* Αιτήσεις που έχουν γίνει πάνω στις αγγελίες του εργοδότη. */
    $selectedJobId = is_string($_GET['job'] ?? null) ? trim((string) $_GET['job']) : '';
    $selectedJob = null;

    if ($selectedJobId !== '') {
        foreach ($myJobs as $myJob) {
            if ((string) $myJob['id'] === $selectedJobId) {
                $selectedJob = $myJob;
                break;
            }
        }

        /* Αγνοούμε αγγελίες που δεν ανήκουν στον συγκεκριμένο εργοδότη. */
        if ($selectedJob === null) {
            $selectedJobId = '';
        }
    }

    $receivedSql = 'SELECT a.*, j.title AS job_title, j.company AS job_company,
            j.location AS job_location, j.type AS job_type, j.specialty AS job_specialty,
            u.email AS applicant_email, u.city AS applicant_city,
            u.github_url AS applicant_github_url, u.linkedin_url AS applicant_linkedin_url
        FROM applications a
        JOIN jobs j ON j.id = a.job_id
        LEFT JOIN users u ON u.id = a.user_id
        WHERE j.posted_by = :user_id';
    $receivedParams = [':user_id' => $userId];

    if ($selectedJobId !== '') {
        $receivedSql .= ' AND a.job_id = :job_id';
        $receivedParams[':job_id'] = $selectedJobId;
    }

    $receivedSql .= ' ORDER BY a.created_at DESC';
    $receivedStmt = $pdo->prepare($receivedSql);
    $receivedStmt->execute($receivedParams);
    $receivedApplications = $receivedStmt->fetchAll();
} else {
$savedStmt = $pdo->prepare('SELECT j.*, s.created_at AS saved_at
    FROM saved_jobs s
    JOIN jobs j ON j.id = s.job_id
    WHERE s.user_id = :user_id
    ORDER BY s.created_at DESC');
$savedStmt->execute([':user_id' => $userId]);
$savedJobs = $savedStmt->fetchAll();

$appsStmt = $pdo->prepare('SELECT a.*, j.title, j.company, j.location, j.type, j.specialty, j.salary
    FROM applications a
    JOIN jobs j ON j.id = a.job_id
    WHERE a.user_id = :user_id
    ORDER BY a.created_at DESC');
$appsStmt->execute([':user_id' => $userId]);
$applications = $appsStmt->fetchAll();

$savedIds = array_column($savedJobs, 'id');
$appliedIds = array_column($applications, 'job_id');

$recommended = array_slice(array_values(array_filter(
    fetch_jobs($pdo),
    static fn (array $job): bool => !in_array($job['id'], $savedIds, true) && !in_array($job['id'], $appliedIds, true)
)), 0, 3);
}

$completeness = profile_completeness($user);

$profile = [
    'full_name' => $old['full_name'] ?? (string) ($user['full_name'] ?? ''),
    'email' => $old['email'] ?? (string) $user['email'],
    'phone' => $old['phone'] ?? (string) ($user['phone'] ?? ''),
    'specialty' => $old['specialty'] ?? (string) ($user['specialty'] ?? ''),
    'city' => $old['city'] ?? (string) ($user['city'] ?? ''),
    'company_name' => $old['company_name'] ?? (string) ($user['company_name'] ?? ''),
    'github_url' => $old['github_url'] ?? (string) ($user['github_url'] ?? ''),
    'linkedin_url' => $old['linkedin_url'] ?? (string) ($user['linkedin_url'] ?? ''),
];

$displayName = trim((string) ($user['full_name'] ?? '')) !== '' ? (string) $user['full_name'] : (string) $user['username'];
$firstName = preg_split('/\s+/u', $displayName)[0] ?? $displayName;

$statusMap = [
    'pending' => ['label' => 'Σε αναμονή', 'class' => 'is-pending'],
    'reviewed' => ['label' => 'Εξετάζεται', 'class' => 'is-review'],
    'accepted' => ['label' => 'Έγινε δεκτή', 'class' => 'is-accepted'],
    'rejected' => ['label' => 'Απορρίφθηκε', 'class' => 'is-rejected'],
];

/* --------------------------------------------------------------------------
   View helpers
   -------------------------------------------------------------------------- */
function dash_logo(array $job): string
{
    return '<span class="company-logo" data-tone="' . e(job_tone((string) $job['specialty'])) . '" aria-hidden="true">'
        . e(job_initials((string) $job['company'])) . '</span>';
}

function dash_badges(array $job, ?array $status = null): string
{
    $type = job_type_badge((string) $job['type']);
    $html = '<div class="job-badges">';
    $html .= '<span class="badge ' . e($type['class']) . '"><svg class="icon" aria-hidden="true"><use href="#' . e($type['icon']) . '"></use></svg> ' . e($type['label']) . '</span>';

    if (!empty($job['urgent'])) {
        $html .= '<span class="badge badge--blue"><svg class="icon" aria-hidden="true"><use href="#i-zap"></use></svg> Απάντηση σύντομα</span>';
    }
    if (!empty($job['license_required'])) {
        $html .= '<span class="badge badge--license"><svg class="icon" aria-hidden="true"><use href="#i-shield"></use></svg> Απαιτείται άδεια</span>';
    }
    if ($status !== null) {
        $html .= '<span class="status-pill ' . e($status['class']) . '">' . e($status['label']) . '</span>';
    }

    return $html . '</div>';
}

$pageTitle = 'Ο πίνακας μου | Jobify';
$pageDescription = $isEmployer
    ? 'Δες τις αγγελίες σου, τις αιτήσεις που έχεις λάβει και το προφίλ της επιχείρησής σου στο Jobify.'
    : 'Δες τις αιτήσεις, τις αποθηκευμένες αγγελίες και το προφίλ σου στο Jobify.';
$navActive = 'dashboard';
$passwordModalOpen = isset($_GET['password']) || isset($errors['password']);
$bodyClass = $passwordModalOpen ? 'dash-page modal-open' : 'dash-page';
$showSiteFooter = false;
$pageScripts = ['dashboard.js'];

require __DIR__ . '/includes/header.php';
?>

<section class="dash-hero">
  <div class="container dash-hero-inner">
    <span class="avatar avatar--lg" aria-hidden="true"><?= e(avatar_initials($displayName, mb_strtoupper(mb_substr((string) $user['username'], 0, 2), 'UTF-8'))) ?></span>
    <div class="dash-hero-copy">
      <p class="dash-eyebrow"><span class="eyebrow-dot" aria-hidden="true"></span> Ο λογαριασμός μου</p>
      <h1><?= e(greeting()) ?>, <?= e($firstName) ?>.</h1>
      <?php if ($isEmployer): ?>
        <p>Δες τις αγγελίες της επιχείρησής σου, πόσες αιτήσεις έχεις λάβει και δημοσίευσε νέες θέσεις για αποφοίτους ΕΠΑΛ.</p>
      <?php else: ?>
        <p>Δες πού έχεις κάνει αίτηση, κράτησε τις αγγελίες που σε ενδιαφέρουν και συμπλήρωσε το προφίλ σου για να ξεχωρίζεις.</p>
      <?php endif; ?>
      <div class="dash-hero-chips">
        <?php if ($isEmployer && trim((string) ($user['company_name'] ?? '')) !== ''): ?>
          <span class="dash-chip"><svg class="icon" aria-hidden="true"><use href="#i-building"></use></svg> <?= e($user['company_name']) ?></span>
        <?php endif; ?>
        <span class="dash-chip"><svg class="icon" aria-hidden="true"><use href="#i-calendar"></use></svg> Μέλος από <?= e(greek_date((string) $user['created_at'])) ?></span>
        <span class="dash-chip"><svg class="icon" aria-hidden="true"><use href="#i-mail"></use></svg> <?= e($user['email']) ?></span>
        <span class="dash-chip"><svg class="icon" aria-hidden="true"><use href="#i-user"></use></svg> @<?= e($user['username']) ?></span>
      </div>
    </div>
  </div>
</section>

<div class="container dash-body">
  <?php foreach ($flashes as $flash): ?>
    <div class="flash flash--<?= e($flash['type']) ?>" role="status">
      <svg class="icon" aria-hidden="true"><use href="#<?= $flash['type'] === 'error' ? 'i-close' : 'i-check' ?>"></use></svg>
      <p><?= e($flash['message']) ?></p>
      <button type="button" class="flash-close" aria-label="Κλείσιμο μηνύματος">
        <svg class="icon" aria-hidden="true"><use href="#i-close"></use></svg>
      </button>
    </div>
  <?php endforeach; ?>

  <?php if ($isEmployer): ?>
  <div class="dash-stats">
    <a class="dash-stat" href="#my-jobs">
      <span class="dash-stat-icon" data-tone="amber"><svg class="icon" aria-hidden="true"><use href="#i-briefcase"></use></svg></span>
      <span class="dash-stat-value"><?= $counts['jobs'] ?></span>
      <span class="dash-stat-label">Αγγελίες μου</span>
    </a>
    <a class="dash-stat" href="#applications-received">
      <span class="dash-stat-icon" data-tone="blue"><svg class="icon" aria-hidden="true"><use href="#i-inbox"></use></svg></span>
      <span class="dash-stat-value"><?= $counts['applications'] ?></span>
      <span class="dash-stat-label">Αιτήσεις που έλαβα</span>
    </a>
    <a class="dash-stat" href="#applications-received">
      <span class="dash-stat-icon" data-tone="slate"><svg class="icon" aria-hidden="true"><use href="#i-clock"></use></svg></span>
      <span class="dash-stat-value"><?= $counts['pending'] ?></span>
      <span class="dash-stat-label">Σε αναμονή</span>
    </a>
    <a class="dash-stat" href="#applications-received">
      <span class="dash-stat-icon" data-tone="green"><svg class="icon" aria-hidden="true"><use href="#i-check"></use></svg></span>
      <span class="dash-stat-value"><?= $counts['accepted'] ?></span>
      <span class="dash-stat-label">Αποδεκτές</span>
    </a>
  </div>
  <?php else: ?>
  <div class="dash-stats">
    <a class="dash-stat" href="#saved">
      <span class="dash-stat-icon" data-tone="amber"><svg class="icon" aria-hidden="true"><use href="#i-bookmark"></use></svg></span>
      <span class="dash-stat-value"><?= $counts['saved'] ?></span>
      <span class="dash-stat-label">Αποθηκευμένες</span>
    </a>
    <a class="dash-stat" href="#applications">
      <span class="dash-stat-icon" data-tone="blue"><svg class="icon" aria-hidden="true"><use href="#i-briefcase"></use></svg></span>
      <span class="dash-stat-value"><?= $counts['applications'] ?></span>
      <span class="dash-stat-label">Σύνολο αιτήσεων</span>
    </a>
    <a class="dash-stat" href="#applications">
      <span class="dash-stat-icon" data-tone="slate"><svg class="icon" aria-hidden="true"><use href="#i-clock"></use></svg></span>
      <span class="dash-stat-value"><?= $counts['pending'] ?></span>
      <span class="dash-stat-label">Σε αναμονή</span>
    </a>
    <a class="dash-stat" href="#applications">
      <span class="dash-stat-icon" data-tone="green"><svg class="icon" aria-hidden="true"><use href="#i-check"></use></svg></span>
      <span class="dash-stat-value"><?= $counts['accepted'] ?></span>
      <span class="dash-stat-label">Αποδεκτές</span>
    </a>
  </div>
  <?php endif; ?>

  <div class="dash-grid">
    <div class="dash-main">
      <?php if ($isEmployer): ?>
      <!-- Οι αγγελίες μου (εργοδότης) -->
      <section class="dash-panel" id="my-jobs" aria-labelledby="myJobsTitle">
        <div class="dash-panel-head">
          <div>
            <p class="dash-panel-kicker">Δημοσιεύσεις</p>
            <h2 id="myJobsTitle">Οι αγγελίες μου</h2>
          </div>
          <span class="dash-count"><?= count($myJobs) ?></span>
        </div>

        <?php if ($myJobs === []): ?>
          <div class="dash-empty">
            <span class="dash-empty-icon"><svg class="icon" aria-hidden="true"><use href="#i-briefcase"></use></svg></span>
            <h3>Δεν έχεις δημοσιεύσει αγγελία ακόμη</h3>
            <p>Δημοσίευσε την πρώτη σου θέση σε 2 λεπτά και δέξου αιτήσεις από απόφοιτους ΕΠΑΛ.</p>
            <a class="btn btn-dark btn-sm" href="index.php?post=1">Δημοσίευση αγγελίας</a>
          </div>
        <?php else: ?>
          <div class="dash-list">
            <?php foreach ($myJobs as $job): ?>
              <article class="dash-item">
                <?= dash_logo($job) ?>
                <div class="dash-item-main">
                  <h3><a href="dashboard.php?job=<?= e($job['id']) ?>#applications-received"><?= e($job['title']) ?></a></h3>
                  <p class="dash-item-meta"><?= e($job['company']) ?> · <?= e($job['location']) ?> · <?= e($job['salary']) ?></p>
                  <?= dash_badges($job) ?>
                  <p class="dash-item-date"><svg class="icon" aria-hidden="true"><use href="#i-clock"></use></svg> Δημοσιεύθηκε: <?= e(greek_date((string) $job['created_at'])) ?></p>
                </div>
                <div class="dash-item-side">
                  <a class="dash-applicants<?= (int) $job['applications_count'] > 0 ? ' has-applicants' : '' ?>"
                     href="dashboard.php?job=<?= e($job['id']) ?>#applications-received"
                     aria-label="Δες τις αιτήσεις για «<?= e($job['title']) ?>»">
                    <strong><?= (int) $job['applications_count'] ?></strong>
                    <?= (int) $job['applications_count'] === 1 ? 'αίτηση' : 'αιτήσεις' ?>
                  </a>
                  <?php if ((int) $job['pending_count'] > 0): ?>
                    <span class="mini-note mini-note--pending"><?= (int) $job['pending_count'] ?> σε αναμονή</span>
                  <?php endif; ?>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>

      <!-- Αιτήσεις που έλαβα (εργοδότης) -->
      <section class="dash-panel" id="applications-received" aria-labelledby="receivedTitle">
        <div class="dash-panel-head">
          <div>
            <p class="dash-panel-kicker">Υποψήφιοι</p>
            <h2 id="receivedTitle">
              <?= $selectedJob !== null
                  ? 'Αιτήσεις για «' . e((string) $selectedJob['title']) . '»'
                  : 'Αιτήσεις που έλαβα' ?>
            </h2>
          </div>
          <div class="dash-panel-head-side">
            <?php if ($selectedJob !== null): ?>
              <a class="dash-panel-link" href="dashboard.php#applications-received">
                Όλες οι αιτήσεις
                <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"></use></svg>
              </a>
            <?php endif; ?>
            <span class="dash-count"><?= count($receivedApplications) ?></span>
          </div>
        </div>

        <?php if ($receivedApplications === []): ?>
          <div class="dash-empty">
            <span class="dash-empty-icon"><svg class="icon" aria-hidden="true"><use href="#i-inbox"></use></svg></span>
            <h3><?= $selectedJob !== null ? 'Καμία αίτηση ακόμη για αυτή την αγγελία' : 'Δεν έχεις λάβει αιτήσεις ακόμη' ?></h3>
            <p><?= $selectedJob !== null
                ? 'Μόλις ένας απόφοιτος κάνει αίτηση σε αυτή τη θέση, θα εμφανιστεί εδώ με τα στοιχεία επικοινωνίας του.'
                : 'Οι αιτήσεις στις αγγελίες σου θα εμφανίζονται εδώ με όνομα, τηλέφωνο και ειδικότητα.' ?></p>
            <?php if ($selectedJob !== null): ?>
              <a class="btn btn-ghost btn-sm" href="dashboard.php#applications-received">Δες όλες τις αιτήσεις</a>
            <?php else: ?>
              <a class="btn btn-dark btn-sm" href="index.php?post=1">Δημοσίευση αγγελίας</a>
            <?php endif; ?>
          </div>
        <?php else: ?>
          <div class="dash-list">
            <?php foreach ($receivedApplications as $application): ?>
              <?php
                $status = $statusMap[$application['status']] ?? $statusMap['pending'];
                /* Πρώτα τα τρέχοντα links του προφίλ και ως εφεδρεία ό,τι είχε «παγώσει» στην αίτηση. */
                $githubHref = safe_profile_link($application['applicant_github_url'] ?? null, 'github.com')
                    ?? safe_profile_link($application['github_url'] ?? null, 'github.com');
                $linkedinHref = safe_profile_link($application['applicant_linkedin_url'] ?? null, 'linkedin.com')
                    ?? safe_profile_link($application['linkedin_url'] ?? null, 'linkedin.com');
                $applicantData = [
                    'name' => (string) $application['full_name'],
                    'phone' => (string) $application['phone'],
                    'email' => trim((string) ($application['applicant_email'] ?? '')),
                    'city' => trim((string) ($application['applicant_city'] ?? '')),
                    'specialty' => (string) $application['specialty'],
                    'job' => (string) $application['job_title'],
                    'status' => (string) $status['label'],
                    'applied' => greek_date((string) $application['created_at']),
                    'github' => $githubHref,
                    'linkedin' => $linkedinHref,
                    'license' => (int) $application['has_license'] === 1,
                    'driving' => (int) $application['has_driving_license'] === 1,
                ];
                $applicantJson = json_encode(
                    $applicantData,
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
                ) ?: '{}';
              ?>
              <article class="dash-item">
                <span class="company-logo" data-tone="<?= e(job_tone((string) $application['specialty'])) ?>" aria-hidden="true">
                  <?= e(job_initials((string) $application['full_name'])) ?>
                </span>
                <div class="dash-item-main">
                  <h3>
                    <button class="applicant-name-btn" type="button" data-applicant="<?= e($applicantJson) ?>" aria-label="Προβολή προφίλ του <?= e($application['full_name']) ?>">
                      <?= e($application['full_name']) ?>
                      <svg class="icon" aria-hidden="true"><use href="#i-user"></use></svg>
                    </button>
                  </h3>
                  <p class="dash-item-meta">
                    <a class="dash-contact" href="tel:<?= e($application['phone']) ?>"><?= e($application['phone']) ?></a>
                    · <?= e($application['specialty']) ?>
                  </p>
                  <p class="dash-item-meta">
                    Για «<a href="dashboard.php?job=<?= e($application['job_id']) ?>#applications-received"><?= e($application['job_title']) ?></a>»
                  </p>
                  <?php if ($githubHref !== null || $linkedinHref !== null): ?>
                    <p class="dash-item-meta dash-item-social">
                      <?php if ($githubHref !== null): ?>
                        <a href="<?= e($githubHref) ?>" target="_blank" rel="noopener noreferrer">GitHub</a>
                      <?php endif; ?>
                      <?php if ($githubHref !== null && $linkedinHref !== null): ?>
                        <span aria-hidden="true">·</span>
                      <?php endif; ?>
                      <?php if ($linkedinHref !== null): ?>
                        <a href="<?= e($linkedinHref) ?>" target="_blank" rel="noopener noreferrer">LinkedIn</a>
                      <?php endif; ?>
                    </p>
                  <?php endif; ?>
                  <?php if ((int) $application['has_license'] === 1 || (int) $application['has_driving_license'] === 1): ?>
                    <div class="job-badges">
                      <?php if ((int) $application['has_license'] === 1): ?>
                        <span class="badge badge--license"><svg class="icon" aria-hidden="true"><use href="#i-shield"></use></svg> Άδεια άσκησης</span>
                      <?php endif; ?>
                      <?php if ((int) $application['has_driving_license'] === 1): ?>
                        <span class="badge badge--slate"><svg class="icon" aria-hidden="true"><use href="#i-car"></use></svg> Δίπλωμα οδήγησης</span>
                      <?php endif; ?>
                    </div>
                  <?php endif; ?>
                  <p class="dash-item-date"><svg class="icon" aria-hidden="true"><use href="#i-clock"></use></svg> Υποβολή: <?= e(greek_date((string) $application['created_at'])) ?></p>
                </div>
                <div class="dash-item-side">
                  <span class="status-pill <?= e($status['class']) ?>"><?= e($status['label']) ?></span>
                  <button class="btn btn-ghost btn-sm" type="button" data-applicant="<?= e($applicantJson) ?>">
                    <svg class="icon" aria-hidden="true"><use href="#i-user"></use></svg>
                    Προφίλ
                  </button>
                  <a class="btn btn-ghost btn-sm" href="tel:<?= e($application['phone']) ?>">
                    <svg class="icon" aria-hidden="true"><use href="#i-phone"></use></svg>
                    Κάλεσε
                  </a>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
      <?php else: ?>
      <!-- Αιτήσεις -->
      <section class="dash-panel" id="applications" aria-labelledby="applicationsTitle">
        <div class="dash-panel-head">
          <div>
            <p class="dash-panel-kicker">Δραστηριότητα</p>
            <h2 id="applicationsTitle">Οι αιτήσεις μου</h2>
          </div>
          <span class="dash-count"><?= count($applications) ?></span>
        </div>

        <?php if ($applications === []): ?>
          <div class="dash-empty">
            <span class="dash-empty-icon"><svg class="icon" aria-hidden="true"><use href="#i-inbox"></use></svg></span>
            <h3>Δεν έχεις κάνει αίτηση ακόμη</h3>
            <p>Βρες μια θέση που σου ταιριάζει και κάνε αίτηση σε 30 δευτερόλεπτα — χωρίς βιογραφικό.</p>
            <a class="btn btn-dark btn-sm" href="index.php#jobs">Δες τις αγγελίες</a>
          </div>
        <?php else: ?>
          <div class="dash-list">
            <?php foreach ($applications as $application): ?>
              <?php $status = $statusMap[$application['status']] ?? $statusMap['pending']; ?>
              <article class="dash-item">
                <?= dash_logo($application) ?>
                <div class="dash-item-main">
                  <h3><a href="index.php?job=<?= e($application['job_id']) ?>"><?= e($application['title']) ?></a></h3>
                  <p class="dash-item-meta"><?= e($application['company']) ?> · <?= e($application['location']) ?> · <?= e(JOBIFY_TYPE_LABELS[$application['type']] ?? $application['type']) ?></p>
                  <p class="dash-item-date"><svg class="icon" aria-hidden="true"><use href="#i-clock"></use></svg> Υποβολή: <?= e(greek_date((string) $application['created_at'])) ?></p>
                </div>
                <div class="dash-item-side">
                  <span class="status-pill <?= e($status['class']) ?>"><?= e($status['label']) ?></span>
                  <form method="post" data-confirm="Να αποσύρεις την αίτηση για «<?= e($application['title']) ?>»; Η ενέργεια δεν αναιρείται.">
                    <?= csrf_input() ?>
                    <input type="hidden" name="action" value="withdraw_application">
                    <input type="hidden" name="application_id" value="<?= (int) $application['id'] ?>">
                    <button type="submit" class="dash-link-danger">Απόσυρση</button>
                  </form>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>

      <!-- Αποθηκευμένες -->
      <section class="dash-panel" id="saved" aria-labelledby="savedTitle">
        <div class="dash-panel-head">
          <div>
            <p class="dash-panel-kicker">Η λίστα σου</p>
            <h2 id="savedTitle">Αποθηκευμένες αγγελίες</h2>
          </div>
          <span class="dash-count"><?= count($savedJobs) ?></span>
        </div>

        <?php if ($savedJobs === []): ?>
          <div class="dash-empty">
            <span class="dash-empty-icon"><svg class="icon" aria-hidden="true"><use href="#i-bookmark"></use></svg></span>
            <h3>Καμία αποθηκευμένη αγγελία</h3>
            <p>Πάτησε το εικονίδιο σελιδοδείκτη σε μια αγγελία στην αρχική σελίδα και θα τη βρεις εδώ.</p>
            <a class="btn btn-dark btn-sm" href="index.php#jobs">Αναζήτηση αγγελιών</a>
          </div>
        <?php else: ?>
          <div class="dash-list">
            <?php foreach ($savedJobs as $job): ?>
              <article class="dash-item">
                <?= dash_logo($job) ?>
                <div class="dash-item-main">
                  <h3><a href="index.php?job=<?= e($job['id']) ?>"><?= e($job['title']) ?></a></h3>
                  <p class="dash-item-meta"><?= e($job['company']) ?> · <?= e($job['location']) ?> · <?= e($job['salary']) ?></p>
                  <?= dash_badges($job) ?>
                </div>
                <div class="dash-item-side">
                  <?php if (in_array($job['id'], $appliedIds, true)): ?>
                    <span class="mini-note"><svg class="icon" aria-hidden="true"><use href="#i-check"></use></svg> Έχεις κάνει αίτηση</span>
                  <?php else: ?>
                    <a class="btn btn-primary btn-sm" href="index.php?apply=<?= e($job['id']) ?>">Άμεση αίτηση</a>
                  <?php endif; ?>
                  <form method="post" data-confirm="Να αφαιρέσεις την αγγελία «<?= e($job['title']) ?>» από τις αποθηκευμένες;">
                    <?= csrf_input() ?>
                    <input type="hidden" name="action" value="unsave">
                    <input type="hidden" name="job_id" value="<?= e($job['id']) ?>">
                    <button type="submit" class="icon-btn icon-btn--danger" aria-label="Αφαίρεση από τις αποθηκευμένες">
                      <svg class="icon" aria-hidden="true"><use href="#i-trash"></use></svg>
                    </button>
                  </form>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>

      <!-- Προτεινόμενες -->
      <?php if ($recommended !== []): ?>
        <section class="dash-panel" id="recommended" aria-labelledby="recommendedTitle">
          <div class="dash-panel-head">
            <div>
              <p class="dash-panel-kicker">Για εσένα</p>
              <h2 id="recommendedTitle">Προτεινόμενες θέσεις</h2>
            </div>
            <a class="dash-panel-link" href="index.php#jobs">Όλες οι αγγελίες <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"></use></svg></a>
          </div>
          <div class="dash-list">
            <?php foreach ($recommended as $job): ?>
              <article class="dash-item">
                <?= dash_logo($job) ?>
                <div class="dash-item-main">
                  <h3><a href="index.php?job=<?= e($job['id']) ?>"><?= e($job['title']) ?></a></h3>
                  <p class="dash-item-meta"><?= e($job['company']) ?> · <?= e($job['location']) ?> · <?= e($job['salary']) ?></p>
                  <?= dash_badges($job) ?>
                </div>
                <div class="dash-item-side">
                  <a class="btn btn-ghost btn-sm" href="index.php?job=<?= e($job['id']) ?>">Δες θέση</a>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endif; ?>
      <?php endif; ?>
    </div>

    <aside class="dash-side">
      <!-- Προφίλ -->
      <section class="dash-panel" id="profile" aria-labelledby="profileTitle">
        <div class="dash-panel-head">
          <div>
            <p class="dash-panel-kicker">Τα στοιχεία σου</p>
            <h2 id="profileTitle">Το προφίλ μου</h2>
          </div>
          <span class="dash-count"><?= $completeness ?>%</span>
        </div>

        <div class="completeness">
          <div class="completeness-head">
            <span>Ολοκλήρωση προφίλ</span>
            <strong><?= $completeness ?>%</strong>
          </div>
          <div class="completeness-track" role="progressbar" aria-valuenow="<?= $completeness ?>" aria-valuemin="0" aria-valuemax="100">
            <span style="width:<?= $completeness ?>%"></span>
          </div>
          <?php if ($completeness < 100): ?>
            <p>Συμπλήρωσε όλα τα πεδία για να ξεχωρίζεις στις αιτήσεις σου.</p>
          <?php else: ?>
            <p class="completeness-done"><svg class="icon" aria-hidden="true"><use href="#i-check"></use></svg> Το προφίλ σου είναι πλήρες.</p>
          <?php endif; ?>
        </div>

        <form method="post" class="dash-form<?= isset($errors['full_name']) || isset($errors['email']) || isset($errors['phone']) || isset($errors['company_name']) || isset($errors['specialty']) || isset($errors['city']) || isset($errors['github_url']) || isset($errors['linkedin_url']) ? ' is-editing' : '' ?>" id="profileForm" action="dashboard.php#profile" novalidate>
          <?= csrf_input() ?>
          <input type="hidden" name="action" value="update_profile">
          <fieldset class="dash-fields" id="profileFields">

          <div class="form-field<?= isset($errors['full_name']) ? ' has-error' : '' ?>">
            <label for="fullName">Ονοματεπώνυμο</label>
            <input class="form-control" type="text" id="fullName" name="full_name" value="<?= e($profile['full_name']) ?>" autocomplete="name" maxlength="100" required>
            <p class="field-error"><?= e($errors['full_name'] ?? '') ?></p>
          </div>

          <div class="form-field<?= isset($errors['email']) ? ' has-error' : '' ?>">
            <label for="profileEmail">Email</label>
            <input class="form-control" type="email" id="profileEmail" name="email" value="<?= e($profile['email']) ?>" autocomplete="email" maxlength="100" required>
            <p class="field-error"><?= e($errors['email'] ?? '') ?></p>
          </div>

          <div class="form-field<?= isset($errors['phone']) ? ' has-error' : '' ?>">
            <label for="profilePhone">Τηλέφωνο</label>
            <input class="form-control" type="tel" id="profilePhone" name="phone" value="<?= e($profile['phone']) ?>" autocomplete="tel" inputmode="tel" placeholder="π.χ. 691 234 5678">
            <p class="field-error"><?= e($errors['phone'] ?? '') ?></p>
          </div>

          <?php if ($isEmployer): ?>
          <div class="form-field<?= isset($errors['company_name']) ? ' has-error' : '' ?>">
            <label for="profileCompany">Επωνυμία επιχείρησης</label>
            <input class="form-control" type="text" id="profileCompany" name="company_name" value="<?= e($profile['company_name']) ?>" autocomplete="organization" maxlength="120" required>
            <p class="field-error"><?= e($errors['company_name'] ?? '') ?></p>
          </div>
          <?php else: ?>
          <div class="form-field<?= isset($errors['specialty']) ? ' has-error' : '' ?>">
            <label for="profileSpecialty">Ειδικότητα ΕΠΑΛ</label>
            <select class="form-control" id="profileSpecialty" data-search name="specialty">
              <option value="">Επίλεξε ειδικότητα</option>
              <?= jobify_grouped_options(JOBIFY_SPECIALTY_GROUPS, (string) $profile['specialty']) ?>
            </select>
            <p class="field-error"><?= e($errors['specialty'] ?? '') ?></p>
          </div>

          <div class="form-field<?= isset($errors['city']) ? ' has-error' : '' ?>">
            <label for="profileCity">Περιοχή</label>
            <select class="form-control" id="profileCity" data-search name="city">
              <option value="">Επίλεξε περιοχή</option>
              <?= jobify_grouped_options(JOBIFY_LOCATION_GROUPS, (string) $profile['city']) ?>
            </select>
            <p class="field-error"><?= e($errors['city'] ?? '') ?></p>
          </div>

          <div class="form-field<?= isset($errors['github_url']) ? ' has-error' : '' ?>">
            <label for="profileGithub">GitHub (προαιρετικό)</label>
            <input class="form-control" type="url" id="profileGithub" name="github_url" value="<?= e($profile['github_url']) ?>" placeholder="https://github.com/username" maxlength="255" inputmode="url">
            <p class="field-error"><?= e($errors['github_url'] ?? '') ?></p>
          </div>

          <div class="form-field<?= isset($errors['linkedin_url']) ? ' has-error' : '' ?>">
            <label for="profileLinkedin">LinkedIn (προαιρετικό)</label>
            <input class="form-control" type="url" id="profileLinkedin" name="linkedin_url" value="<?= e($profile['linkedin_url']) ?>" placeholder="https://www.linkedin.com/in/username" maxlength="255" inputmode="url">
            <p class="field-error"><?= e($errors['linkedin_url'] ?? '') ?></p>
          </div>
          <?php endif; ?>
          </fieldset>

          <button class="btn btn-ghost btn-block" type="button" id="profileEdit" data-profile-edit>
            Επεξεργασία
          </button>
          <div class="dash-form-actions" id="profileActions">
            <button class="btn btn-primary" type="submit">
              <svg class="icon" aria-hidden="true"><use href="#i-check"></use></svg>
              Αποθήκευση αλλαγών
            </button>
            <button class="btn btn-ghost" type="button" data-profile-cancel>Άκυρο</button>
          </div>
        </form>
      </section>

      <!-- Προτιμήσεις -->
      <section class="dash-panel" id="preferences" aria-labelledby="preferencesTitle">
        <div class="dash-panel-head">
          <div>
            <p class="dash-panel-kicker">Προτιμήσεις</p>
            <h2 id="preferencesTitle">Εμφάνιση</h2>
          </div>
        </div>
        <fieldset class="theme-options">
          <legend class="sr-only">Θέμα εμφάνισης</legend>
          <label class="theme-option">
            <input type="radio" name="theme" value="system" data-theme-option checked>
            <span class="theme-option-card"><svg class="icon" aria-hidden="true"><use href="#i-monitor"></use></svg>Σύστημα</span>
          </label>
          <label class="theme-option">
            <input type="radio" name="theme" value="light" data-theme-option>
            <span class="theme-option-card"><svg class="icon" aria-hidden="true"><use href="#i-sun"></use></svg>Φωτεινό</span>
          </label>
          <label class="theme-option">
            <input type="radio" name="theme" value="dark" data-theme-option>
            <span class="theme-option-card"><svg class="icon" aria-hidden="true"><use href="#i-moon"></use></svg>Σκούρο</span>
          </label>
        </fieldset>
        <p class="theme-note">Η επιλογή αποθηκεύεται σε αυτή τη συσκευή. Με το «Σύστημα» ακολουθείται η ρύθμιση του υπολογιστή ή του κινητού σου.</p>
      </section>

      <!-- Στοιχεία λογαριασμού -->
      <section class="dash-panel dash-account" aria-labelledby="accountTitle">
        <div class="dash-panel-head">
          <div>
            <p class="dash-panel-kicker">Λογαριασμός</p>
            <h2 id="accountTitle">Στοιχεία σύνδεσης</h2>
          </div>
        </div>
        <dl class="account-list">
          <div><dt>Όνομα χρήστη</dt><dd>@<?= e($user['username']) ?></dd></div>
          <div><dt>Email</dt><dd><?= e($user['email']) ?></dd></div>
          <div><dt>Τύπος λογαριασμού</dt><dd><?= $isEmployer ? 'Εργοδότης' : 'Απόφοιτος ΕΠΑΛ' ?></dd></div>
          <div><dt>Μέλος από</dt><dd><?= e(greek_date((string) $user['created_at'])) ?></dd></div>
        </dl>
        <form method="post" action="logout.php">
          <?= csrf_input() ?>
          <button class="btn btn-ghost btn-block" type="submit">
            <svg class="icon" aria-hidden="true"><use href="#i-log-out"></use></svg>
            Αποσύνδεση
          </button>
        </form>
      </section>
    </aside>
  </div>
</div>

<!-- Αλλαγή κωδικού (ανοίγει από το μενού λογαριασμού) -->
<?php if ($passwordModalOpen): ?>
  <div class="modal is-open" id="passwordModal">
    <a class="modal-backdrop" href="dashboard.php" data-close-password tabindex="-1" aria-hidden="true"></a>
    <div class="modal-dialog modal-dialog--narrow" role="dialog" aria-modal="true" aria-labelledby="passwordTitle">
      <div class="modal-head">
        <div>
          <p class="modal-kicker">Ασφάλεια</p>
          <h2 id="passwordTitle">Αλλαγή κωδικού</h2>
        </div>
        <a class="icon-btn" href="dashboard.php" data-close-password aria-label="Κλείσιμο">
          <svg class="icon" aria-hidden="true"><use href="#i-close"></use></svg>
        </a>
      </div>

      <div class="modal-body">
        <?php if (isset($errors['password'])): ?>
          <div class="flash flash--error flash--inline" role="alert">
            <svg class="icon" aria-hidden="true"><use href="#i-close"></use></svg>
            <div>
              <?php foreach ($errors['password'] as $passwordError): ?>
                <p><?= e($passwordError) ?></p>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <form method="post" class="dash-form" action="dashboard.php?password=1" novalidate>
          <?= csrf_input() ?>
          <input type="hidden" name="action" value="change_password">

          <div class="form-field">
            <label for="currentPassword">Τρέχων κωδικός</label>
            <input class="form-control" type="password" id="currentPassword" name="current_password" autocomplete="current-password" required autofocus>
          </div>

          <div class="form-field">
            <label for="newPassword">Νέος κωδικός</label>
            <input class="form-control" type="password" id="newPassword" name="new_password" autocomplete="new-password" minlength="6" required>
            <p class="field-hint">Τουλάχιστον 6 χαρακτήρες.</p>
          </div>

          <div class="form-field">
            <label for="confirmPassword">Επιβεβαίωση νέου κωδικού</label>
            <input class="form-control" type="password" id="confirmPassword" name="confirm_password" autocomplete="new-password" required>
          </div>

          <button class="btn btn-dark btn-block" type="submit">Αλλαγή κωδικού</button>
        </form>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php if ($isEmployer): ?>
<!-- Modal: Προφίλ υποψηφίου (εργοδότης) -->
<div class="modal" id="applicantModal" hidden>
  <div class="modal-backdrop" data-close-applicant></div>
  <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="applicantModalTitle">
    <div class="modal-head">
      <div class="modal-head-copy">
        <p class="modal-kicker"><svg class="icon" aria-hidden="true"><use href="#i-user"></use></svg> Προφίλ υποψηφίου</p>
        <h2 id="applicantModalTitle">Στοιχεία αποφοίτου</h2>
        <p class="modal-sub" id="applicantModalSub">Όπως δηλώθηκαν στην αίτησή του και στο προφίλ του.</p>
      </div>
      <div class="modal-head-actions">
        <button type="button" class="icon-btn" data-close-applicant aria-label="Κλείσιμο προφίλ υποψηφίου">
          <svg class="icon" aria-hidden="true"><use href="#i-close"></use></svg>
        </button>
      </div>
    </div>

    <div class="modal-body">
      <div class="applicant-profile">
        <div class="applicant-profile-head">
          <span class="company-logo" id="applicantLogo" data-tone="slate" aria-hidden="true"></span>
          <div>
            <p class="applicant-profile-name" id="applicantName">—</p>
            <p class="applicant-profile-meta" id="applicantMeta">—</p>
          </div>
        </div>

        <dl class="applicant-profile-grid">
          <div class="applicant-profile-field">
            <dt>Τηλέφωνο</dt>
            <dd><a id="applicantPhone" href="tel:"></a></dd>
          </div>
          <div class="applicant-profile-field">
            <dt>Email</dt>
            <dd><a id="applicantEmail" href="mailto:"></a></dd>
          </div>
          <div class="applicant-profile-field">
            <dt>Περιοχή</dt>
            <dd id="applicantCity">—</dd>
          </div>
          <div class="applicant-profile-field">
            <dt>Ειδικότητα ΕΠΑΛ</dt>
            <dd id="applicantSpecialty">—</dd>
          </div>
          <div class="applicant-profile-field">
            <dt>Αγγελία</dt>
            <dd id="applicantJob">—</dd>
          </div>
          <div class="applicant-profile-field">
            <dt>Κατάσταση αίτησης</dt>
            <dd id="applicantStatus">—</dd>
          </div>
          <div class="applicant-profile-field applicant-profile-field--full">
            <dt>Ημερομηνία υποβολής</dt>
            <dd id="applicantApplied">—</dd>
          </div>
        </dl>

        <div class="applicant-profile-badges" id="applicantBadges" hidden>
          <span class="badge badge--license" id="applicantLicense" hidden><svg class="icon" aria-hidden="true"><use href="#i-shield"></use></svg> Άδεια άσκησης</span>
          <span class="badge badge--slate" id="applicantDriving" hidden><svg class="icon" aria-hidden="true"><use href="#i-car"></use></svg> Δίπλωμα οδήγησης</span>
        </div>

        <div class="applicant-profile-section">
          <p class="applicant-profile-label">Σύνδεσμοι προφίλ</p>
          <div class="applicant-profile-links" id="applicantLinks">
            <a id="applicantGithub" href="#" target="_blank" rel="noopener noreferrer" hidden>GitHub</a>
            <a id="applicantLinkedin" href="#" target="_blank" rel="noopener noreferrer" hidden>LinkedIn</a>
            <p id="applicantLinksEmpty" hidden>Δεν έχει δηλώσει συνδέσμους προφίλ.</p>
          </div>
        </div>

        <div class="applicant-profile-actions">
          <a class="btn btn-primary" id="applicantCall" href="tel:">
            <svg class="icon" aria-hidden="true"><use href="#i-phone"></use></svg> Κλήση
          </a>
          <a class="btn btn-ghost" id="applicantMail" href="mailto:">
            <svg class="icon" aria-hidden="true"><use href="#i-mail"></use></svg> Email
          </a>
        </div>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php';
