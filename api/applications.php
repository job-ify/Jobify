<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

require_method('POST');

if (!is_graduate()) {
    json_response(['ok' => false, 'error' => 'forbidden', 'message' => 'Μόνο απόφοιτοι ΕΠΑΛ μπορούν να υποβάλουν αίτηση.'], 403);
}

require_csrf_header();
$payload = request_payload();

$jobId = (string) ($payload['jobId'] ?? '');
$name = trim((string) ($payload['name'] ?? ''));
$phoneRaw = trim((string) ($payload['phone'] ?? ''));
$specialty = (string) ($payload['specialty'] ?? '');

$check = $pdo->prepare('SELECT id FROM jobs WHERE id = :id LIMIT 1');
$check->execute([':id' => $jobId]);
if (!$check->fetch()) {
    json_response(['ok' => false, 'error' => 'not_found', 'message' => 'Η αγγελία δεν βρέθηκε.'], 404);
}

$errors = [];
if (mb_strlen($name) < 3 || mb_strlen($name) > 100) {
    $errors['name'] = 'Συμπλήρωσε το ονοματεπώνυμό σου.';
}

$phone = normalize_phone($phoneRaw);
if (strlen($phone) !== 10) {
    $errors['phone'] = 'Γράψε ένα έγκυρο τηλέφωνο με 10 ψηφία.';
}

if (!in_array($specialty, JOBIFY_SPECIALTIES, true)) {
    $errors['specialty'] = 'Επίλεξε την ειδικότητά σου.';
}

if ($errors !== []) {
    json_response([
        'ok' => false,
        'error' => 'validation',
        'message' => reset($errors),
        'errors' => $errors,
    ], 422);
}

$userId = current_user_id();

/* Τα links του προφίλ μπαίνουν ως snapshot στην αίτηση, ώστε να τα βλέπει ο εργοδότης. */
$linksStmt = $pdo->prepare('SELECT github_url, linkedin_url FROM users WHERE id = :id LIMIT 1');
$linksStmt->execute([':id' => $userId]);
$linksRow = $linksStmt->fetch() ?: [];

$safeProfileLink = static function (mixed $value, string $host): ?string {
    $value = trim((string) ($value ?? ''));
    if ($value === '' || mb_strlen($value) > 255) {
        return null;
    }

    $parts = parse_url($value);
    if (!is_array($parts)) {
        return null;
    }

    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
    $linkHost = strtolower((string) ($parts['host'] ?? ''));
    $linkHost = preg_replace('/^www\./', '', $linkHost) ?? $linkHost;

    if (!in_array($scheme, ['http', 'https'], true)) {
        return null;
    }
    if ($linkHost !== $host && !str_ends_with($linkHost, '.' . $host)) {
        return null;
    }

    return $value;
};

$githubUrl = $safeProfileLink($linksRow['github_url'] ?? null, 'github.com');
$linkedinUrl = $safeProfileLink($linksRow['linkedin_url'] ?? null, 'linkedin.com');

$exists = $pdo->prepare('SELECT id FROM applications WHERE user_id = :user_id AND job_id = :job_id LIMIT 1');
$exists->execute([':user_id' => $userId, ':job_id' => $jobId]);
if ($exists->fetch()) {
    json_response([
        'ok' => false,
        'error' => 'already_applied',
        'message' => 'Έχεις ήδη κάνει αίτηση για αυτή τη θέση. Μπορείς να τη δεις στον πίνακα σου.',
    ], 409);
}

try {
    $insert = $pdo->prepare('INSERT INTO applications
        (user_id, job_id, full_name, phone, specialty, has_license, has_driving_license, github_url, linkedin_url)
        VALUES (:user_id, :job_id, :full_name, :phone, :specialty, :has_license, :has_driving_license, :github_url, :linkedin_url)');
    $insert->execute([
        ':user_id' => $userId,
        ':job_id' => $jobId,
        ':full_name' => $name,
        ':phone' => $phone,
        ':specialty' => $specialty,
        ':has_license' => bool_field($payload, 'license') ? 1 : 0,
        ':has_driving_license' => bool_field($payload, 'driving') ? 1 : 0,
        ':github_url' => $githubUrl,
        ':linkedin_url' => $linkedinUrl,
    ]);
} catch (PDOException $exception) {
    if ((string) $exception->getCode() === '23000') {
        json_response([
            'ok' => false,
            'error' => 'already_applied',
            'message' => 'Έχεις ήδη κάνει αίτηση για αυτή τη θέση.',
        ], 409);
    }

    json_response(['ok' => false, 'error' => 'server_error', 'message' => 'Δεν ήταν δυνατή η υποβολή. Δοκίμασε ξανά.'], 500);
}

json_response([
    'ok' => true,
    'message' => 'Η αίτησή σου καταχωρήθηκε.',
    'application' => [
        'id' => (int) $pdo->lastInsertId(),
        'jobId' => $jobId,
    ],
], 201);
