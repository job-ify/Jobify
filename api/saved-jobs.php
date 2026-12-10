<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

require_method('POST');

if (!is_logged_in()) {
    json_response([
        'ok' => false,
        'error' => 'auth_required',
        'message' => 'Συνδέσου στον λογαριασμό σου για να αποθηκεύσεις αγγελίες.',
    ], 401);
}

require_csrf_header();
$payload = request_payload();

$jobId = (string) ($payload['jobId'] ?? '');
$action = (string) ($payload['action'] ?? 'toggle');

$check = $pdo->prepare('SELECT id FROM jobs WHERE id = :id LIMIT 1');
$check->execute([':id' => $jobId]);
if (!$check->fetch()) {
    json_response(['ok' => false, 'error' => 'not_found', 'message' => 'Η αγγελία δεν βρέθηκε.'], 404);
}

$userId = (int) current_user_id();

$exists = $pdo->prepare('SELECT 1 FROM saved_jobs WHERE user_id = :user_id AND job_id = :job_id LIMIT 1');
$exists->execute([':user_id' => $userId, ':job_id' => $jobId]);
$isSaved = (bool) $exists->fetchColumn();

$shouldSave = match ($action) {
    'add' => true,
    'remove' => false,
    default => !$isSaved,
};

if ($shouldSave) {
    $insert = $pdo->prepare('INSERT IGNORE INTO saved_jobs (user_id, job_id) VALUES (:user_id, :job_id)');
    $insert->execute([':user_id' => $userId, ':job_id' => $jobId]);
} else {
    $delete = $pdo->prepare('DELETE FROM saved_jobs WHERE user_id = :user_id AND job_id = :job_id');
    $delete->execute([':user_id' => $userId, ':job_id' => $jobId]);
}

json_response([
    'ok' => true,
    'saved' => $shouldSave,
    'savedIds' => saved_job_ids($pdo, $userId),
]);
