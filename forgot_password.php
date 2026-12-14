<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/mail.php';
require_once __DIR__ . '/includes/password_reset.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

ob_start();

$errors = [];
$sent = false;
$email = '';
$afterResponse = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));

    if (!csrf_valid($_POST['csrf'] ?? null)) {
        $errors[] = 'Η συνεδρία έληξε. Δοκιμάστε ξανά.';
    } elseif ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100) {
        $errors[] = 'Παρακαλώ εισάγετε έγκυρη διεύθυνση email.';
    } else {
        /* Ίδια απάντηση είτε υπάρχει ο λογαριασμός είτε όχι. */
        $sent = true;

        $pdo->exec('DELETE FROM password_resets WHERE expires_at < (NOW() - INTERVAL 1 DAY)');

        $stmt = $pdo->prepare('SELECT id, email FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if ($user) {
            $recent = $pdo->prepare('SELECT COUNT(*) FROM password_resets WHERE user_id = :id AND created_at > (NOW() - INTERVAL ' . PASSWORD_RESET_COOLDOWN_SECONDS . ' SECOND)');
            $recent->execute([':id' => $user['id']]);

            if ((int) $recent->fetchColumn() === 0) {
                $token = bin2hex(random_bytes(32));

                $pdo->beginTransaction();
                $pdo->prepare('DELETE FROM password_resets WHERE user_id = :id')->execute([':id' => $user['id']]);
                $pdo->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (:id, :hash, NOW() + INTERVAL ' . PASSWORD_RESET_TTL_MINUTES . ' MINUTE)')
                    ->execute([':id' => $user['id'], ':hash' => password_reset_hash($token)]);
                $pdo->commit();

                $link = app_url('reset_password.php?token=' . $token);
                $to = (string) $user['email'];
                $minutes = PASSWORD_RESET_TTL_MINUTES;
                $afterResponse = static function () use ($to, $link, $minutes): void {
                    send_mail(
                        $to,
                        'Επαναφορά κωδικού πρόσβασης — Jobify',
                        "Λάβαμε αίτημα επαναφοράς του κωδικού σου στο Jobify.\n\n"
                        . "Πάτησε τον παρακάτω σύνδεσμο για να ορίσεις νέο κωδικό (ισχύει για {$minutes} λεπτά και μπορεί να χρησιμοποιηθεί μία φορά):\n\n"
                        . "{$link}\n\n"
                        . "Αν δεν ζήτησες εσύ την επαναφορά, αγνόησε αυτό το μήνυμα — ο κωδικός σου δεν αλλάζει.\n"
                    );
                };
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="el">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Επαναφορά κωδικού | Jobify</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page">
    <main class="auth-container">
        <div class="auth-card">
            <a class="auth-back" href="login.php">← Επιστροφή στη σύνδεση</a>
            <h1>Ξέχασες τον κωδικό;</h1>
            <p class="auth-subtitle">Γράψε το email του λογαριασμού σου και θα σου στείλουμε σύνδεσμο επαναφοράς.</p>

            <?php if ($sent): ?>
                <div class="auth-alert auth-alert-success" role="alert">
                    Αν υπάρχει λογαριασμός με αυτό το email, στάλθηκε σύνδεσμος επαναφοράς. Ο σύνδεσμος ισχύει για <?= PASSWORD_RESET_TTL_MINUTES ?> λεπτά.
                </div>
            <?php else: ?>
                <?php if (!empty($errors)): ?>
                    <div class="auth-alert auth-alert-error" role="alert">
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" action="forgot_password.php" novalidate>
                    <?= csrf_input() ?>
                    <div class="auth-form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" placeholder="Εισάγετε το email σας" autocomplete="email" maxlength="100" required autofocus value="<?= e($email) ?>">
                    </div>

                    <button type="submit" class="auth-btn">Αποστολή συνδέσμου</button>
                </form>
            <?php endif; ?>

            <p class="auth-footer-text">Το θυμήθηκες; <a href="login.php">Σύνδεση</a></p>
        </div>
    </main>
</body>
</html>
<?php
if ($afterResponse !== null) {
    run_after_response($afterResponse);
} else {
    ob_end_flush();
}
