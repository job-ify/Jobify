# Jobify

Πλατφόρμα αγγελιών εργασίας και μαθητείας για αποφοίτους ΕΠΑΛ.
Καθαρό PHP + MySQL + vanilla JavaScript — χωρίς frameworks και χωρίς build step.

## Απαιτήσεις

- PHP 8.1+ (με επεκτάσεις `pdo_mysql`, `mbstring`)
- MySQL 8+ / MariaDB 10.4+

## Εγκατάσταση

1. **Βάση δεδομένων** — δημιουργεί τη βάση `user_auth_db`, τους πίνακες και 8 αρχικές αγγελίες:

   ```bash
   mysql -u root < database.sql
   ```

   Αν έχεις ήδη παλιά βάση με τον πίνακα `users`, τρέξε πρώτα:

   ```bash
   mysql -u root < migrate.sql
   mysql -u root < database.sql
   ```

   Αν η βάση σου έχει ήδη αγγελίες/προφίλ με τις παλιές ειδικότητες (π.χ. «Ηλεκτρολόγος»), μετέτρεψέ τες στις επίσημες:

   ```bash
   mysql -u root --default-character-set=utf8mb4 < migrate_lists.sql
   ```

2. **Στοιχεία σύνδεσης** — άνοιξε το `config.php` και προσάρμοσε `$dbUser` / `$dbPass` αν δεν ισχύει το `root` χωρίς κωδικό.

3. **Εκκίνηση** — από τον φάκελο του project:

   ```bash
   php -S localhost:8000
   ```

   Άνοιξε το <http://localhost:8000/index.php>.

4. **Επαναφορά κωδικού («Ξέχασες τον κωδικό;»)** — χρειάζεται ο πίνακας `password_resets` (τον δημιουργεί το `database.sql`, ή για υπάρχουσα βάση: `mysql -u root < migrate_password_resets.sql`).
   Ο σύνδεσμος επαναφοράς ισχύει 15 λεπτά και χρησιμοποιείται μία φορά.

   - **Τοπική δοκιμή (χωρίς ρυθμίσεις):** το email δεν στέλνεται· το μήνυμα με τον σύνδεσμο γράφεται στο `jobify-mail.log` μέσα στον προσωρινό φάκελο του συστήματος (εκτός project), π.χ. `cat "$(php -r 'echo sys_get_temp_dir();')/jobify-mail.log"`.
   - **Πραγματική αποστολή (SMTP):** τρέξε `composer install`, αντίγραψε το `config.mail.example.php` σε `config.mail.php` και συμπλήρωσε τα στοιχεία SMTP και το `base_url`. Το `config.mail.php` αγνοείται από το git — μην το κάνεις commit.

> Το project χρειάζεται PHP server. Το `index.html` απλώς ανακατευθύνει στο `index.php`.

## Ροή χρήσης

1. **Εγγραφή** (`register.php`) → **Σύνδεση** (`login.php`).
2. Στην αρχική (`index.php`) οι αγγελίες φορτώνονται από τη βάση.
3. Ο σελιδοδείκτης αποθηκεύει την αγγελία στον λογαριασμό (`saved_jobs`).
4. Η αίτηση καταχωρείται (`applications`) και εμφανίζεται στον πίνακα.
5. Ο **πίνακας** (`dashboard.php`) δείχνει στατιστικά, αιτήσεις, αποθηκευμένες και προτεινόμενες θέσεις, με φόρμες για προφίλ και αλλαγή κωδικού.
6. Η δημοσίευση αγγελίας γράφει στο `jobs` και μένει μετά το reload.

## Δομή

| Αρχείο | Ρόλος |
| --- | --- |
| `index.php` | Αρχική σελίδα (hero, φίλτρα, feed, modals) |
| `dashboard.php` | Πίνακας συνδεδεμένου χρήστη |
| `login.php`, `register.php`, `logout.php` | Αυθεντικοποίηση |
| `config.php` | Σύνδεση PDO |
| `includes/header.php`, `includes/footer.php` | Κοινό layout |
| `includes/auth.php` | Session, CSRF, flash, helpers |
| `includes/icons.php` | SVG sprite |
| `includes/modals.php` | Παράθυρα αίτησης & δημοσίευσης, ειδοποιήσεις |
| `includes/constants.php` | Ειδικότητες, περιοχές, τύποι |
| `includes/job-view.php` | Μορφοποίηση αγγελιών & στατιστικά |
| `api/saved-jobs.php` | Toggle αποθήκευσης (JSON) |
| `api/applications.php` | Υποβολή αίτησης (JSON) |
| `api/jobs.php` | Δημοσίευση αγγελίας (JSON) |
| `app.js` | Frontend της αρχικής |
| `dashboard.js` | Μικρές συμπεριφορές του πίνακα |
| `style.css` | Όλο το design system |
| `database.sql`, `migrate.sql`, `migrate_lists.sql` | Schema & migrations |
| `specialties.json`, `prefectures.json` | Επίσημες ειδικότητες ΕΠΑΛ (ανά τομέα) και περιοχές (ανά Π.Ε.) — τροφοδοτούν όλα τα dropdown |

## Ασφάλεια

- Prepared statements παντού (PDO, `ATTR_EMULATE_PREPARES = false`).
- `password_hash()` / `password_verify()`.
- CSRF token σε κάθε POST (φόρμες + `X-CSRF-Token` header στα JSON endpoints).
- `htmlspecialchars()` σε κάθε έξοδο μέσω του `e()` helper.
- `session_regenerate_id(true)` στη σύνδεση και στην αλλαγή κωδικού.
- Οι ενέργειες διαγραφής γίνονται μόνο με POST και ελέγχουν `user_id` (δεν μπορείς να πειράξεις αίτηση άλλου).
