<?php
declare(strict_types=1);

/**
 * Jobify — αποστολή email.
 *
 * Driver 'smtp' (PHPMailer, μέσω Composer) για πραγματική αποστολή.
 * Driver 'log' (προεπιλογή όταν δεν υπάρχει config.mail.php) γράφει το email σε
 * αρχείο ΕΚΤΟΣ του φακέλου του project, ώστε να μην είναι προσβάσιμο από τον browser.
 * Ρυθμίσεις: αντίγραψε το config.mail.example.php σε config.mail.php (δεν μπαίνει στο git).
 */

function mail_config(): array
{
    static $config = null;

    if ($config === null) {
        $config = [
            'driver' => 'log',
            'env' => 'dev',
            'base_urls' => [
                'dev' => 'http://localhost:8000',
                'prod' => 'https://jobify.gr',
            ],
            'log_file' => sys_get_temp_dir() . '/jobify-mail.log',
        ];

        $file = __DIR__ . '/../config.mail.php';
        if (is_file($file)) {
            $loaded = require $file;
            if (is_array($loaded)) {
                $config = array_merge($config, $loaded);
            }
        }

        // Το base_url προκύπτει από το περιβάλλον (env): 'dev' ή 'prod'.
        // Ένα ρητό 'base_url' στο config.mail.php έχει προτεραιότητα.
        if (!isset($config['base_url'])) {
            $env = (string) $config['env'];
            $config['base_url'] = $config['base_urls'][$env] ?? $config['base_urls']['dev'];
        }
    }

    return $config;
}

/**
 * Απόλυτο URL της εφαρμογής. Χρησιμοποιεί ΜΟΝΟ το base_url από τις ρυθμίσεις
 * (όχι το Host header, που μπορεί να παραποιηθεί).
 */
function app_url(string $path): string
{
    return rtrim((string) mail_config()['base_url'], '/') . '/' . ltrim($path, '/');
}

function send_mail(string $to, string $subject, string $body, ?string $html = null): bool
{
    $config = mail_config();

    if (($config['driver'] ?? 'log') === 'smtp') {
        $autoload = __DIR__ . '/../vendor/autoload.php';
        if (!is_file($autoload)) {
            error_log('Jobify mail: λείπει το PHPMailer. Τρέξε "composer install".');
            return false;
        }
        require_once $autoload;

        try {
            $mailer = new PHPMailer\PHPMailer\PHPMailer(true);
            $mailer->isSMTP();
            $mailer->Host = (string) ($config['host'] ?? '');
            $mailer->Port = (int) ($config['port'] ?? 587);
            $mailer->SMTPAuth = true;
            $mailer->Username = (string) ($config['username'] ?? '');
            $mailer->Password = (string) ($config['password'] ?? '');
            $mailer->SMTPSecure = ($config['encryption'] ?? 'tls') === 'ssl'
                ? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
                : PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mailer->CharSet = 'UTF-8';
            $mailer->setFrom((string) ($config['from_email'] ?? ''), (string) ($config['from_name'] ?? 'Jobify'));
            $mailer->addAddress($to);
            $mailer->Subject = $subject;
            if ($html !== null) {
                $mailer->isHTML(true);
                $mailer->Body = $html;
                $mailer->AltBody = $body;
            } else {
                $mailer->isHTML(false);
                $mailer->Body = $body;
            }
            $mailer->send();

            return true;
        } catch (Throwable $e) {
            error_log('Jobify mail: αποτυχία αποστολής (' . $e::class . ').');
            return false;
        }
    }

    $file = (string) $config['log_file'];
    $entry = '[' . date('Y-m-d H:i:s') . "] To: {$to}\nSubject: {$subject}\n\n{$body}\n" . str_repeat('-', 60) . "\n";
    $ok = @file_put_contents($file, $entry, FILE_APPEND | LOCK_EX) !== false;
    if ($ok) {
        @chmod($file, 0600);
    }

    return $ok;
}

/**
 * Στέλνει πρώτα την απάντηση στον browser και τρέχει μετά την εργασία (π.χ. αποστολή email),
 * ώστε ο χρόνος απόκρισης να μην αποκαλύπτει αν υπάρχει ο λογαριασμός.
 * Απαιτεί ob_start() στην αρχή της σελίδας.
 */
function run_after_response(callable $task): void
{
    ignore_user_abort(true);
    @set_time_limit(60);

    if (function_exists('fastcgi_finish_request')) {
        while (ob_get_level() > 0) {
            ob_end_flush();
        }
        fastcgi_finish_request();
    } else {
        header('Connection: close');
        header('Content-Length: ' . (string) ob_get_length());
        while (ob_get_level() > 0) {
            ob_end_flush();
        }
        flush();
    }

    $task();
}
