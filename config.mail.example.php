<?php
/**
 * Ρυθμίσεις email. Αντίγραψε αυτό το αρχείο σε config.mail.php (αγνοείται από το git)
 * και συμπλήρωσε τα στοιχεία του SMTP server σου. Μην κάνεις commit κωδικούς.
 *
 * Χωρίς config.mail.php το Jobify γράφει τα email στο αρχείο
 * (προσωρινός φάκελος του συστήματος)/jobify-mail.log — χρήσιμο για τοπική δοκιμή.
 */
return [
    'driver' => 'smtp',                       // 'smtp' ή 'log'
    'env' => 'prod',                          // 'dev' (localhost:8000) ή 'prod' (https://jobify.gr)
    // Τα URL ανά περιβάλλον είναι ήδη ορισμένα στο includes/mail.php. Για άλλο URL:
    // 'base_urls' => ['dev' => 'http://localhost:8000', 'prod' => 'https://jobify.gr'],

    'host' => 'smtp.example.com',
    'port' => 587,
    'encryption' => 'tls',                    // 'tls' (STARTTLS, 587) ή 'ssl' (465)
    'username' => 'user@example.com',
    'password' => 'APP_PASSWORD_HERE',
    'from_email' => 'no-reply@example.com',
    'from_name' => 'Jobify',
];
