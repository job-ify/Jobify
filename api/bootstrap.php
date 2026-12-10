<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/constants.php';
require_once dirname(__DIR__) . '/includes/job-view.php';

function require_method(string $method): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== $method) {
        json_response(['ok' => false, 'message' => 'Μη υποστηριζόμενη μέθοδος.'], 405);
    }
}

function bool_field(array $payload, string $key): bool
{
    return !empty($payload[$key]);
}
