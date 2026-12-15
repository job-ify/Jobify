<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/password_reset.php';

/* Το token υπάρχει στο URL: μην το διαρρεύσεις μέσω Referer και μην αποθηκευτεί σε cache. */
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');

if (is_logged_in()) {
    redirect('dashboard.php');
}

$errors = [];
$token = (string) ($_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['token'] ?? '') : ($_GET['token'] ?? ''));

/** Βρίσκει έγκυρο (μη χρησιμοποιημένο, μη ληγμένο) αίτημα για το token. */
function find_valid_reset(PDO $pdo, string $token, bool $lock = false): ?array
{
    if (!password_reset_token_is_well_formed($token)) {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT pr.id, pr.user_id, u.password AS password_hash
         FROM password_resets pr
         JOIN users u ON u.id = pr.user_id
         WHERE pr.token_hash = :hash AND pr.used_at IS NULL AND pr.expires_at > NOW()
         LIMIT 1' . ($lock ? ' FOR UPDATE' : '')
    );
    $stmt->execute([':hash' => password_reset_hash($token)]);

    return $stmt->fetch() ?: null;
}

$valid = find_valid_reset($pdo, $token) !== null;

if ($valid && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');

    if (!csrf_valid($_POST['csrf'] ?? null)) {
        $errors[] = 'Η συνεδρία έληξε. Δοκιμάστε ξανά.';
    }

    if ($password === '' || $confirm === '') {
        $errors[] = 'Όλα τα πεδία είναι υποχρεωτικά.';
    } else {
        if (strlen($password) < 6) {
            $errors[] = 'Ο κωδικός πρόσβασης πρέπει να έχει τουλάχιστον 6 χαρακτήρες.';
        }
        if ($password !== $confirm) {
            $errors[] = 'Οι κωδικοί πρόσβασης δεν ταιριάζουν.';
        }
    }

    if ($errors === []) {
        $pdo->beginTransaction();
        $reset = find_valid_reset($pdo, $token, true);

        if ($reset === null) {
            $pdo->rollBack();
            $valid = false;
        } elseif (password_verify($password, (string) $reset['password_hash'])) {
            $pdo->rollBack();
            $errors[] = 'Ο νέος κωδικός δεν μπορεί να είναι ίδιος με τον προηγούμενο.';
        } else {
            $pdo->prepare('UPDATE users SET password = :password WHERE id = :id')
                ->execute([':password' => password_hash($password, PASSWORD_DEFAULT), ':id' => $reset['user_id']]);
            /* Μίας χρήσης: σβήνουμε όλα τα αιτήματα του χρήστη. */
            $pdo->prepare('DELETE FROM password_resets WHERE user_id = :id')->execute([':id' => $reset['user_id']]);
            $pdo->commit();

            redirect('login.php?reset=1');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="el">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="referrer" content="no-referrer">
    <title>Νέος κωδικός | Jobify</title>
    <script src="theme.js"></script>
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page">
    <main class="auth-container">
        <div class="auth-card">
            <a class="auth-back" href="login.php">← Επιστροφή στη σύνδεση</a>

            <?php if (!$valid): ?>
                <h1>Μη έγκυρος σύνδεσμος</h1>
                <p class="auth-subtitle">Ο σύνδεσμος επαναφοράς δεν είναι έγκυρος ή έχει λήξει. Ζήτησε νέο.</p>
                <a class="auth-btn" href="forgot_password.php" style="display:block;text-align:center;text-decoration:none">Νέος σύνδεσμος</a>
            <?php else: ?>
                <h1>Νέος κωδικός</h1>
                <p class="auth-subtitle">Ορίστε τον νέο κωδικό πρόσβασής σας.</p>

                <?php if (!empty($errors)): ?>
                    <div class="auth-alert auth-alert-error" role="alert">
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" action="reset_password.php" novalidate>
                    <?= csrf_input() ?>
                    <input type="hidden" name="token" value="<?= e($token) ?>">

                    <div class="auth-form-group">
                        <label for="password">Νέος κωδικός</label>
                        <input type="password" id="password" name="password" placeholder="Τουλάχιστον 6 χαρακτήρες" autocomplete="new-password" minlength="6" required autofocus>
                    </div>

                    <div class="auth-form-group">
                        <label for="confirm_password">Επιβεβαίωση κωδικού</label>
                        <input type="password" id="confirm_password" name="confirm_password" placeholder="Επαναλάβετε τον κωδικό" autocomplete="new-password" required>
                    </div>

                    <button type="submit" class="auth-btn">Αλλαγή κωδικού</button>
                </form>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
