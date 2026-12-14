<?php
declare(strict_types=1);

/** Διάρκεια ισχύος του συνδέσμου επαναφοράς, σε λεπτά. */
const PASSWORD_RESET_TTL_MINUTES = 15;

/** Ελάχιστος χρόνος (δευτ.) ανάμεσα σε δύο αιτήματα για τον ίδιο λογαριασμό. */
const PASSWORD_RESET_COOLDOWN_SECONDS = 60;

function password_reset_token_is_well_formed(string $token): bool
{
    return (bool) preg_match('/^[0-9a-f]{64}$/', $token);
}

/** Στη βάση αποθηκεύεται μόνο το hash του token, ποτέ το ίδιο το token. */
function password_reset_hash(string $token): string
{
    return hash('sha256', $token);
}
