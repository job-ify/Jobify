<?php
declare(strict_types=1);

require_once __DIR__ . '/constants.php';

/* ---------- helpers για την προβολή αγγελιών ---------- */

function job_tone(string $specialty): string
{
    $index = array_search($specialty, JOBIFY_SPECIALTIES, true);

    return JOBIFY_TONES[($index === false ? 0 : $index) % count(JOBIFY_TONES)];
}

function job_initials(string $company): string
{
    $clean = str_replace(['–', '—', '-'], ' ', $company);
    $words = array_values(array_filter(preg_split('/\s+/u', trim($clean)) ?: []));

    if (count($words) >= 2) {
        return mb_strtoupper(mb_substr($words[0], 0, 1) . mb_substr($words[1], 0, 1), 'UTF-8');
    }

    return mb_strtoupper(mb_substr($company, 0, 2), 'UTF-8');
}

/**
 * @return array{label:string,class:string,icon:string}
 */
function job_type_badge(string $type): array
{
    if ($type === 'Μαθητεία / Πρακτική') {
        return ['label' => 'Μαθητεία', 'class' => 'badge--green', 'icon' => 'i-sparkles'];
    }

    if ($type === 'Μερική') {
        return ['label' => 'Μερική απασχόληση', 'class' => 'badge--slate', 'icon' => 'i-briefcase'];
    }

    return ['label' => 'Πλήρης απασχόληση', 'class' => 'badge--slate', 'icon' => 'i-briefcase'];
}

/**
 * Μετατρέπει DB row σε μορφή που περιμένει το app.js.
 */
function job_to_client(array $row): array
{
    return [
        'id' => (string) $row['id'],
        'title' => (string) $row['title'],
        'company' => (string) $row['company'],
        'location' => (string) $row['location'],
        'specialty' => (string) $row['specialty'],
        'type' => (string) $row['type'],
        'salary' => (string) $row['salary'],
        'licenseRequired' => (bool) $row['license_required'],
        'postedAt' => relative_time((string) $row['created_at']),
        'description' => (string) $row['description'],
        'urgent' => (bool) $row['urgent'],
    ];
}

/**
 * @return list<array>
 */
function fetch_jobs(PDO $pdo, ?int $limit = null): array
{
    $sql = 'SELECT * FROM jobs ORDER BY created_at DESC';
    if ($limit !== null) {
        $sql .= ' LIMIT ' . max(1, $limit);
    }

    return $pdo->query($sql)->fetchAll();
}

/**
 * @return array{saved:int,applications:int,pending:int,accepted:int}
 */
function dashboard_counts(PDO $pdo, int $userId): array
{
    $saved = $pdo->prepare('SELECT COUNT(*) FROM saved_jobs WHERE user_id = :id');
    $saved->execute([':id' => $userId]);

    $apps = $pdo->prepare("SELECT
            COUNT(*) AS total,
            COALESCE(SUM(status = 'pending'), 0) AS pending,
            COALESCE(SUM(status = 'accepted'), 0) AS accepted
        FROM applications WHERE user_id = :id");
    $apps->execute([':id' => $userId]);
    $row = $apps->fetch() ?: ['total' => 0, 'pending' => 0, 'accepted' => 0];

    return [
        'saved' => (int) $saved->fetchColumn(),
        'applications' => (int) $row['total'],
        'pending' => (int) $row['pending'],
        'accepted' => (int) $row['accepted'],
    ];
}

/**
 * Στατιστικά πίνακα εργοδότη: αγγελίες και αιτήσεις που αφορούν τις αγγελίες του.
 */
function employer_dashboard_counts(PDO $pdo, int $userId): array
{
    $jobs = $pdo->prepare('SELECT COUNT(*) FROM jobs WHERE posted_by = :id');
    $jobs->execute([':id' => $userId]);

    $apps = $pdo->prepare("SELECT
            COUNT(a.id) AS total,
            COALESCE(SUM(a.status = 'pending'), 0) AS pending,
            COALESCE(SUM(a.status = 'accepted'), 0) AS accepted
        FROM applications a
        JOIN jobs j ON j.id = a.job_id
        WHERE j.posted_by = :id");
    $apps->execute([':id' => $userId]);
    $row = $apps->fetch() ?: ['total' => 0, 'pending' => 0, 'accepted' => 0];

    return [
        'jobs' => (int) $jobs->fetchColumn(),
        'applications' => (int) $row['total'],
        'pending' => (int) $row['pending'],
        'accepted' => (int) $row['accepted'],
    ];
}

function profile_completeness(array $user): int
{
    $fields = ($user['role'] ?? 'graduate') === 'employer'
        ? ['full_name', 'email', 'phone', 'company_name']
        : ['full_name', 'email', 'phone', 'specialty', 'city'];
    $filled = 0;

    foreach ($fields as $field) {
        if (trim((string) ($user[$field] ?? '')) !== '') {
            $filled++;
        }
    }

    return (int) round(($filled / count($fields)) * 100);
}

function greeting(): string
{
    $hour = (int) date('G');

    if ($hour < 12) {
        return 'Καλημέρα';
    }
    if ($hour < 18) {
        return 'Καλησπέρα';
    }

    return 'Καλό βράδυ';
}
