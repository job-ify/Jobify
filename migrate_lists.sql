-- ==========================================================================
--  Jobify — μετατροπή παλιών ειδικοτήτων σε επίσημες (specialties.json)
--  Τρέξε το ΜΟΝΟ αν η βάση σου έχει δεδομένα με τις παλιές τιμές
--  (π.χ. «Ηλεκτρολόγος», «Αισθητικός – Κομμωτής»). Είναι ασφαλές να ξανατρέξει.
--  Εκτέλεση (μετά το database.sql):  mysql -u root --default-character-set=utf8mb4 < migrate_lists.sql
--  Οι πόλεις (Αθήνα, Θεσσαλονίκη, Σέρρες, Πάτρα, Λάρισα, Ηράκλειο) υπάρχουν και στη νέα λίστα.
-- ==========================================================================

USE user_auth_db;

DROP TEMPORARY TABLE IF EXISTS specialty_map;
CREATE TEMPORARY TABLE specialty_map (old_name VARCHAR(80) PRIMARY KEY, new_name VARCHAR(120) NOT NULL)
  DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO specialty_map (old_name, new_name) VALUES
  ('Ηλεκτρολόγος', 'Τεχνικός Ηλεκτρολογικών Συστημάτων, Εγκαταστάσεων και Δικτύων'),
  ('Ψυκτικός – Κλιματισμού', 'Τεχνικός Εγκαταστάσεων Ψύξης, Αερισμού και Κλιματισμού'),
  ('Μηχανικός Αυτοκινήτων', 'Τεχνικός Οχημάτων'),
  ('Τεχνικός Δικτύων & Υπολογιστών', 'Τεχνικός Η/Υ και Δικτύων Η/Υ'),
  ('Τεχνικός Ανελκυστήρων', 'Τεχνικός Μηχανολογικών Εγκαταστάσεων και Κατασκευών'),
  ('Μηχανοτεχνίτης – Συγκολλητής', 'Τεχνικός Μηχανολογικών Εγκαταστάσεων και Κατασκευών'),
  ('Αισθητικός – Κομμωτής', 'Κομμωτικής Τέχνης');

UPDATE jobs         t JOIN specialty_map m ON t.specialty = m.old_name SET t.specialty = m.new_name;
UPDATE users        t JOIN specialty_map m ON t.specialty = m.old_name SET t.specialty = m.new_name;
UPDATE applications t JOIN specialty_map m ON t.specialty = m.old_name SET t.specialty = m.new_name;

DROP TEMPORARY TABLE specialty_map;
