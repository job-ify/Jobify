<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

require_method('POST');

if (!is_employer()) {
    json_response(['ok' => false, 'error' => 'forbidden', 'message' => 'Μόνο εργοδότες μπορούν να δημοσιεύσουν αγγελία.'], 403);
}

require_csrf_header();
$payload = request_payload();

$title = trim((string) ($payload['title'] ?? ''));
$company = trim((string) ($payload['company'] ?? ''));
$specialty = (string) ($payload['specialty'] ?? '');
$location = (string) ($payload['location'] ?? '');
$type = (string) ($payload['type'] ?? '');
$salary = trim((string) ($payload['salary'] ?? ''));
$description = trim((string) ($payload['description'] ?? ''));

$errors = [];
if (mb_strlen($title) < 4 || mb_strlen($title) > 120) {
    $errors['title'] = 'Γράψε τον τίτλο της θέσης (τουλάχιστον 4 χαρακτήρες).';
}
if (mb_strlen($company) < 2 || mb_strlen($company) > 120) {
    $errors['company'] = 'Γράψε την επωνυμία της επιχείρησης.';
}
if (!in_array($specialty, JOBIFY_SPECIALTIES, true)) {
    $errors['specialty'] = 'Επίλεξε ειδικότητα ΕΠΑΛ.';
}
if (!in_array($location, JOBIFY_LOCATIONS, true)) {
    $errors['location'] = 'Επίλεξε περιοχή.';
}
if (!in_array($type, JOBIFY_TYPES, true)) {
    $errors['type'] = 'Επίλεξε τύπο απασχόλησης.';
}
if (mb_strlen($description) < 20 || mb_strlen($description) > 240) {
    $errors['description'] = 'Η περιγραφή πρέπει να έχει 20–240 χαρακτήρες.';
}
if (mb_strlen($salary) > 50) {
    $errors['salary'] = 'Ο μισθός δεν μπορεί να υπερβαίνει τους 50 χαρακτήρες.';
}

if ($errors !== []) {
    json_response([
        'ok' => false,
        'error' => 'validation',
        'message' => reset($errors),
        'errors' => $errors,
    ], 422);
}

$jobId = 'job-' . substr(bin2hex(random_bytes(8)), 0, 12);
$salary = $salary !== '' ? $salary : 'Κατόπιν συζήτησης';

$insert = $pdo->prepare('INSERT INTO jobs
    (id, title, company, location, specialty, type, salary, description, license_required, urgent, posted_by)
    VALUES (:id, :title, :company, :location, :specialty, :type, :salary, :description, :license_required, :urgent, :posted_by)');
$insert->execute([
    ':id' => $jobId,
    ':title' => $title,
    ':company' => $company,
    ':location' => $location,
    ':specialty' => $specialty,
    ':type' => $type,
    ':salary' => $salary,
    ':description' => $description,
    ':license_required' => bool_field($payload, 'licenseRequired') ? 1 : 0,
    ':urgent' => bool_field($payload, 'urgent') ? 1 : 0,
    ':posted_by' => current_user_id(),
]);

$stmt = $pdo->prepare('SELECT * FROM jobs WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $jobId]);
$row = $stmt->fetch();

json_response([
    'ok' => true,
    'message' => 'Η αγγελία δημοσιεύθηκε.',
    'job' => $row ? array_merge(job_to_client($row), ['isMine' => true]) : null,
], 201);
