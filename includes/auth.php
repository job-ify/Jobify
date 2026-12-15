<?php
declare(strict_types=1);

/**
 * Jobify — session, CSRF, flash & rendering helpers.
 * Απαιτεί το config.php (και το $pdo) να έχει ήδη φορτωθεί.
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

/* ------------------------------------------------------------------ output */

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Επιστρέφει ένα ασφαλές http(s) link μόνο αν ο host ανήκει στο επιτρεπόμενο site
 * (π.χ. github.com / linkedin.com). Χρησιμοποιείται τόσο στο προφίλ όσο και στις αιτήσεις.
 */
function safe_profile_link(mixed $value, string $host): ?string
{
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
}

/**
 * Κανονικοποιεί ένα link προφίλ που έχει δώσει ο χρήστης: προσθέτει https://
 * αν λείπει scheme και ελέγχει τον host. Επιστρέφει null αν δεν είναι έγκυρο.
 */
function normalize_profile_link(string $value, string $host): ?string
{
    $value = trim($value);
    if ($value === '') {
        return null;
    }
    if (!preg_match('#^https?://#i', $value)) {
        $value = 'https://' . ltrim($value, '/');
    }

    return safe_profile_link($value, $host);
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

/* ------------------------------------------------------------------- auth */

function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

function current_user_id(): ?int
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
}

/**
 * Ρόλος του συνδεδεμένου χρήστη ('graduate' | 'employer') από το session.
 */
function current_user_role(): ?string
{
    $role = $_SESSION['role'] ?? null;

    return in_array($role, ['graduate', 'employer'], true) ? $role : null;
}

function is_employer(): bool
{
    return current_user_role() === 'employer';
}

function is_graduate(): bool
{
    return current_user_role() === 'graduate';
}

/**
 * Φρέσκια εγγραφή χρήστη από τη βάση (cached ανά request).
 */
function current_user(?PDO $pdo = null): ?array
{
    static $cached = null;
    static $loaded = false;

    if ($loaded) {
        return $cached;
    }

    $loaded = true;
    $id = current_user_id();
    if ($id === null || $pdo === null) {
        return $cached = null;
    }

    $stmt = $pdo->prepare('SELECT id, username, email, full_name, phone, specialty, city, role, company_name, github_url, linkedin_url, created_at FROM users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $user = $stmt->fetch();

    if (!$user) {
        /* Το session δείχνει σε χρήστη που δεν υπάρχει πια. */
        $_SESSION = [];
        return $cached = null;
    }

    /* Κρατάμε το session συγχρονισμένο με τη βάση (π.χ. χρήστες που συνδέθηκαν πριν το migration). */
    $_SESSION['role'] = $user['role'];

    return $cached = $user;
}

function require_login(string $redirectTo = 'login.php'): void
{
    if (!is_logged_in()) {
        redirect($redirectTo);
    }
}

/* ------------------------------------------------------------------- csrf */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_input(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(?string $token): bool
{
    return is_string($token)
        && $token !== ''
        && hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

/**
 * Για κλασικά form posts: σε αποτυχία σταματά με 419.
 */
function require_csrf(?string $token): void
{
    if (!csrf_valid($token)) {
        http_response_code(419);
        exit('Μη έγκυρο αίτημα (CSRF). Ανανέωσε τη σελίδα και δοκίμασε ξανά.');
    }
}

/**
 * Για JSON endpoints: δέχεται X-CSRF-Token header ή πεδίο csrf στο body.
 */
function require_csrf_header(): void
{
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf'] ?? null);
    if (!csrf_valid(is_string($token) ? $token : null)) {
        http_response_code(419);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => 'invalid_csrf', 'message' => 'Μη έγκυρο αίτημα. Ανανέωσε τη σελίδα.']);
        exit;
    }
}

/* ------------------------------------------------------------------ flash */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/**
 * @return list<array{type:string,message:string}>
 */
function consume_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return is_array($messages) ? $messages : [];
}

/* ------------------------------------------------------------------ dates */

function relative_time(string $timestamp): string
{
    $time = strtotime($timestamp);
    if ($time === false) {
        return '';
    }

    $diff = max(0, time() - $time);

    if ($diff < 60) {
        return 'Μόλις τώρα';
    }
    if ($diff < 3600) {
        $minutes = (int) floor($diff / 60);
        return 'Πριν από ' . $minutes . ($minutes === 1 ? ' λεπτό' : ' λεπτά');
    }
    if ($diff < 86400) {
        $hours = (int) floor($diff / 3600);
        return 'Πριν από ' . $hours . ($hours === 1 ? ' ώρα' : ' ώρες');
    }
    if ($diff < 604800) {
        $days = (int) floor($diff / 86400);
        return 'Πριν από ' . $days . ($days === 1 ? ' ημέρα' : ' ημέρες');
    }
    if ($diff < 2592000) {
        $weeks = (int) floor($diff / 604800);
        return 'Πριν από ' . $weeks . ($weeks === 1 ? ' εβδομάδα' : ' εβδομάδες');
    }

    return date('d/m/Y', $time);
}

function greek_date(string $timestamp): string
{
    $time = strtotime($timestamp);

    return $time === false ? '' : date('d/m/Y', $time);
}

/* ------------------------------------------------------------------ misc */

function avatar_initials(?string $name, string $fallback = 'ΧΡ'): string
{
    $name = trim((string) $name);
    if ($name === '') {
        return $fallback;
    }

    $parts = preg_split('/\s+/u', $name) ?: [];
    $parts = array_values(array_filter($parts, static fn (string $part): bool => $part !== ''));

    if (count($parts) >= 2) {
        return mb_strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[1], 0, 1), 'UTF-8');
    }

    return mb_strtoupper(mb_substr($name, 0, 2), 'UTF-8');
}

function normalize_phone(string $phone): string
{
    $digits = preg_replace('/\D+/', '', $phone) ?? '';
    if (str_starts_with($digits, '30') && strlen($digits) > 10) {
        $digits = substr($digits, 2);
    }

    return $digits;
}

/**
 * @return list<string>
 */
function saved_job_ids(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare('SELECT job_id FROM saved_jobs WHERE user_id = :user_id ORDER BY created_at DESC');
    $stmt->execute([':user_id' => $userId]);

    return array_map(static fn (array $row): string => (string) $row['job_id'], $stmt->fetchAll());
}

/**
 * @return list<string>
 */
function applied_job_ids(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare('SELECT job_id FROM applications WHERE user_id = :user_id ORDER BY created_at DESC');
    $stmt->execute([':user_id' => $userId]);

    return array_map(static fn (array $row): string => (string) $row['job_id'], $stmt->fetchAll());
}

function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
    exit;
}

/**
 * Διαβάζει JSON body ή form-encoded POST και επιστρέφει associative array.
 */
function request_payload(): array
{
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

    if (str_contains($contentType, 'application/json')) {
        $raw = file_get_contents('php://input') ?: '';
        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    return $_POST;
}
