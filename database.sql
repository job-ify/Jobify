-- ==========================================================================
--  Jobify — πλήρες schema (idempotent)
--  Εκτέλεση:  mysql -u root < database.sql
-- ==========================================================================

CREATE DATABASE IF NOT EXISTS user_auth_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE user_auth_db;

-- --------------------------------------------------------------------------
-- Χρήστες (auth + προφίλ)
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  full_name VARCHAR(100) NULL,
  phone VARCHAR(20) NULL,
  specialty VARCHAR(80) NULL,
  city VARCHAR(80) NULL,
  role ENUM('graduate', 'employer') NOT NULL DEFAULT 'graduate',
  company_name VARCHAR(120) NULL,
  github_url VARCHAR(255) NULL,
  linkedin_url VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- Επαναφορά κωδικού (αποθηκεύεται μόνο το SHA-256 hash του token)
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS password_resets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_password_resets_user (user_id),
  CONSTRAINT fk_password_resets_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- Αγγελίες
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS jobs (
  id VARCHAR(40) PRIMARY KEY,
  title VARCHAR(120) NOT NULL,
  company VARCHAR(120) NOT NULL,
  location VARCHAR(80) NOT NULL,
  specialty VARCHAR(80) NOT NULL,
  type VARCHAR(40) NOT NULL,
  salary VARCHAR(80) NOT NULL DEFAULT 'Κατόπιν συζήτησης',
  description TEXT NOT NULL,
  license_required TINYINT(1) NOT NULL DEFAULT 0,
  urgent TINYINT(1) NOT NULL DEFAULT 0,
  posted_by INT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_jobs_created (created_at),
  INDEX idx_jobs_specialty (specialty),
  INDEX idx_jobs_location (location),
  CONSTRAINT fk_jobs_user FOREIGN KEY (posted_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- Αποθηκευμένες αγγελίες
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS saved_jobs (
  user_id INT NOT NULL,
  job_id VARCHAR(40) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, job_id),
  CONSTRAINT fk_saved_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_saved_job FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- Αιτήσεις
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS applications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  job_id VARCHAR(40) NOT NULL,
  full_name VARCHAR(100) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  specialty VARCHAR(80) NOT NULL,
  has_license TINYINT(1) NOT NULL DEFAULT 0,
  has_driving_license TINYINT(1) NOT NULL DEFAULT 0,
  github_url VARCHAR(255) NULL,
  linkedin_url VARCHAR(255) NULL,
  status ENUM('pending','reviewed','accepted','rejected') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_application_user_job (user_id, job_id),
  INDEX idx_applications_user (user_id),
  CONSTRAINT fk_application_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_application_job FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- Seed: 8 αγγελίες ΕΠΑΛ (ίδια ids με το παλιό mock feed)
-- --------------------------------------------------------------------------
INSERT IGNORE INTO jobs
  (id, title, company, location, specialty, type, salary, description, license_required, urgent, created_at)
VALUES
  ('job-1', 'Ηλεκτρολόγος Εγκαταστάσεων', 'Παπαδόπουλος Ηλεκτρολογική', 'Αθήνα', 'Τεχνικός Ηλεκτρολογικών Συστημάτων, Εγκαταστάσεων και Δικτύων', 'Πλήρης', '950€ – 1.200€ καθαρά',
   'Εγκατάσταση και συντήρηση ηλεκτρολογικών πινάκων σε κατοικίες και επαγγελματικούς χώρους. Παρέχονται εταιρικό όχημα, εξοπλισμός και εκπαίδευση δίπλα σε έμπειρη ομάδα.',
   1, 1, NOW() - INTERVAL 2 DAY),
  ('job-2', 'Ψυκτικός / Τεχνικός Κλιματισμού', 'ThermoCool', 'Θεσσαλονίκη', 'Τεχνικός Εγκαταστάσεων Ψύξης, Αερισμού και Κλιματισμού', 'Πλήρης', '1.000€ – 1.300€ καθαρά',
   'Εγκατάσταση, συντήρηση και service κλιματιστικών σε κατοικίες και καταστήματα. Επιθυμητό δίπλωμα οδήγησης· προσφέρονται bonus παραγωγικότητας και κινητό εργασίας.',
   1, 0, NOW() - INTERVAL 5 DAY),
  ('job-3', 'Μηχανικός Αυτοκινήτων – Βοηθός', 'AutoService Σέρρες', 'Σέρρες', 'Τεχνικός Οχημάτων', 'Μαθητεία / Πρακτική', 'Αμοιβή Μαθητείας',
   'Μαθητεία δίπλα σε έμπειρο μηχανικό για service και διαγνωστικά Ι.Χ. Ιδανική ευκαιρία για απόφοιτο ΕΠΑΛ που θέλει να χτίσει εμπειρία σε πραγματικό συνεργείο.',
   0, 0, NOW() - INTERVAL 1 DAY),
  ('job-4', 'Βοηθός Νοσηλευτή', 'Κλινική Αγία Ειρήνη', 'Πάτρα', 'Βοηθός Νοσηλευτή', 'Πλήρης', '900€ – 1.050€ καθαρά',
   'Υποστήριξη του νοσηλευτικού προσωπικού σε κλινική βραχείας νοσηλείας. Πρωινές και απογευματινές βάρδιες, εκπαίδευση στην αρχή και ασφαλές περιβάλλον εργασίας.',
   1, 1, NOW() - INTERVAL 3 DAY),
  ('job-5', 'Τεχνικός Η/Υ και Δικτύων Η/Υ', 'NetPro IT Solutions', 'Αθήνα', 'Τεχνικός Η/Υ και Δικτύων Η/Υ', 'Μαθητεία / Πρακτική', 'Αμοιβή Μαθητείας',
   'Εγκατάσταση δικτύων, στήσιμο υπολογιστών και τεχνική υποστήριξη πρώτου επιπέδου σε μικρές επιχειρήσεις. Πρόγραμμα 6 μηνών με δυνατότητα πρόσληψης στο τέλος.',
   0, 0, NOW() - INTERVAL 6 HOUR),
  ('job-6', 'Τεχνικός Μηχανολογικών Εγκαταστάσεων και Κατασκευών', 'Μακεδονία Lift', 'Θεσσαλονίκη', 'Τεχνικός Μηχανολογικών Εγκαταστάσεων και Κατασκευών', 'Πλήρης', '1.100€ – 1.400€ καθαρά',
   'Προληπτική συντήρηση και επισκευές ανελκυστήρων σε πολυκατοικίες και ξενοδοχεία. Απαιτείται άδεια ασκήσεως επαγγέλματος και διάθεση για μετακινήσεις.',
   1, 1, NOW() - INTERVAL 8 DAY),
  ('job-7', 'Μηχανοτεχνίτης / Συγκολλητής', 'Μεταλλικές Κατασκευές Λάρισα', 'Λάρισα', 'Τεχνικός Μηχανολογικών Εγκαταστάσεων και Κατασκευών', 'Πλήρης', '1.050€ – 1.250€ καθαρά',
   'Κατασκευή μεταλλικών σκελετών και συγκολλήσεις MIG/MAG σε βιομηχανικό περιβάλλον. Πλήρες ωράριο, υπερωρίες με προσαύξηση και σταθερή συνεργασία.',
   0, 0, NOW() - INTERVAL 4 DAY),
  ('job-8', 'Αισθητικός / Κομμώτρια', 'Beauty Studio Ηράκλειο', 'Ηράκλειο', 'Κομμωτικής Τέχνης', 'Μερική', '650€ – 800€ καθαρά',
   'Υποδοχή πελατών, περιποιήσεις προσώπου και βασικές υπηρεσίες κομμωτηρίου. Ευέλικτο ωράριο 5 ημέρες την εβδομάδα, φιλικό περιβάλλον και συνεχής εκπαίδευση.',
   1, 0, NOW() - INTERVAL 12 HOUR);
