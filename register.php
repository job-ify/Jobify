<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$errors = [];
$success = '';
$username = '';
$email = '';
$role = 'graduate';
$companyName = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role = (string) ($_POST['role'] ?? '');
    $companyName = trim((string) ($_POST['company_name'] ?? ''));

    if (!csrf_valid($_POST['csrf'] ?? null)) {
        $errors[] = 'Η συνεδρία έληξε. Δοκιμάστε ξανά.';
    }

    if (!in_array($role, ['graduate', 'employer'], true)) {
        $errors[] = 'Επιλέξτε έγκυρο τύπο λογαριασμού.';
        $role = 'graduate';
    } elseif ($role === 'employer') {
        if ($companyName === '') {
            $errors[] = 'Η επωνυμία της επιχείρησης είναι υποχρεωτική.';
        } elseif (mb_strlen($companyName) < 2 || mb_strlen($companyName) > 120) {
            $errors[] = 'Η επωνυμία της επιχείρησης πρέπει να έχει από 2 έως 120 χαρακτήρες.';
        }
    }

    if ($username === '' || $email === '' || $password === '' || $confirm_password === '') {
        $errors[] = 'Όλα τα πεδία είναι υποχρεωτικά.';
    }

    if ($username !== '' && (mb_strlen($username) < 3 || mb_strlen($username) > 50)) {
        $errors[] = 'Το όνομα χρήστη πρέπει να έχει από 3 έως 50 χαρακτήρες.';
    }

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Παρακαλώ εισάγετε έγκυρη διεύθυνση email.';
    } elseif ($email !== '' && mb_strlen($email) > 100) {
        $errors[] = 'Το email δεν μπορεί να υπερβαίνει τους 100 χαρακτήρες.';
    }

    if ($password !== '' && strlen($password) < 6) {
        $errors[] = 'Ο κωδικός πρόσβασης πρέπει να έχει τουλάχιστον 6 χαρακτήρες.';
    }

    if ($password !== $confirm_password) {
        $errors[] = 'Οι κωδικοί πρόσβασης δεν ταιριάζουν.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE username = :username OR email = :email LIMIT 1');
        $stmt->execute([
            ':username' => $username,
            ':email' => $email,
        ]);
        $existing = $stmt->fetch();

        if ($existing) {
            $errors[] = 'Το όνομα χρήστη ή το email χρησιμοποιείται ήδη.';
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $insert = $pdo->prepare('INSERT INTO users (username, email, password, role, company_name) VALUES (:username, :email, :password, :role, :company_name)');
            $insert->execute([
                ':username' => $username,
                ':email' => $email,
                ':password' => $hashedPassword,
                ':role' => $role,
                ':company_name' => $role === 'employer' ? $companyName : null,
            ]);

            redirect('login.php?registered=1');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="el">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Εγγραφή | Jobify</title>
    <script src="theme.js"></script>
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page">
    <main class="auth-container">
        <div class="auth-card">
            <a class="auth-back" href="index.php">← Επιστροφή στην αρχική</a>
            <h1>Δημιουργία λογαριασμού</h1>
            <p class="auth-subtitle">Συμπληρώστε τα στοιχεία σας για να εγγραφείτε.</p>

            <?php if (!empty($errors)): ?>
                <div class="auth-alert auth-alert-error" role="alert">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post" action="register.php" novalidate>
                <?= csrf_input() ?>
                <fieldset class="auth-role-toggle">
                    <legend class="auth-role-legend">Τύπος λογαριασμού</legend>
                    <label class="auth-role-option">
                        <input type="radio" name="role" value="graduate"<?php echo $role === 'graduate' ? ' checked' : ''; ?>>
                        <span>Είμαι Απόφοιτος ΕΠΑΛ</span>
                    </label>
                    <label class="auth-role-option">
                        <input type="radio" name="role" value="employer"<?php echo $role === 'employer' ? ' checked' : ''; ?>>
                        <span>Είμαι Εργοδότης</span>
                    </label>
                </fieldset>

                <div class="auth-form-group">
                    <label for="username">Όνομα χρήστη</label>
                    <input type="text" id="username" name="username" placeholder="Εισάγετε όνομα χρήστη" autocomplete="username" maxlength="50" required
                           value="<?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>">
                </div>

                <div class="auth-form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="Εισάγετε email" autocomplete="email" maxlength="100" required
                           value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>">
                </div>

                <div class="auth-form-group">
                    <label for="password">Κωδικός πρόσβασης</label>
                    <input type="password" id="password" name="password" placeholder="Εισάγετε κωδικό πρόσβασης" autocomplete="new-password" minlength="6" required>
                </div>

                <div class="auth-form-group">
                    <label for="confirm_password">Επιβεβαίωση κωδικού</label>
                    <input type="password" id="confirm_password" name="confirm_password" placeholder="Επαναλάβετε τον κωδικό" autocomplete="new-password" minlength="6" required>
                </div>

                <div class="auth-form-group" id="companyField"<?php echo $role === 'employer' ? '' : ' hidden'; ?>>
                    <label for="company_name">Επωνυμία επιχείρησης</label>
                    <input type="text" id="company_name" name="company_name" placeholder="π.χ. Παπαδόπουλος Ηλεκτρολογική" autocomplete="organization" minlength="2" maxlength="120"
                           value="<?php echo htmlspecialchars($companyName, ENT_QUOTES, 'UTF-8'); ?>"<?php echo $role === 'employer' ? ' required' : ' disabled'; ?>>
                </div>

                <p class="auth-forgot"><a href="forgot_password.php">Ξέχασες τον κωδικό;</a></p>

                <button type="submit" class="auth-btn">Εγγραφή</button>
            </form>

            <p class="auth-footer-text">Έχετε ήδη λογαριασμό; <a href="login.php">Σύνδεση</a></p>
        </div>
    </main>

    <script>
    (function () {
        var radios = document.querySelectorAll('input[name="role"]');
        var field = document.getElementById('companyField');
        var input = document.getElementById('company_name');

        function sync() {
            var isEmployer = document.querySelector('input[name="role"]:checked').value === 'employer';
            field.hidden = !isEmployer;
            input.disabled = !isEmployer;
            input.required = isEmployer;
        }

        radios.forEach(function (radio) { radio.addEventListener('change', sync); });
        sync();
    })();
    </script>
</body>
</html>
