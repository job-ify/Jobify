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
    'base_url' => 'https://example.com/jobify', // το δημόσιο URL της εφαρμογής (χωρίς / στο τέλος)

    'host' => 'smtp.example.com',
    'port' => 587,
    'encryption' => 'tls',                    // 'tls' (STARTTLS, 587) ή 'ssl' (465)
    'username' => 'user@example.com',
    'password' => 'APP_PASSWORD_HERE',
    'from_email' => 'no-reply@example.com',
    'from_name' => 'Jobify',
];
