-- ==========================================================================
--  Jobify — migration για υπάρχουσα βάση user_auth_db
--  Χρησιμοποίησέ το ΜΟΝΟ αν έχεις ήδη τον παλιό πίνακα users και δεν θέλεις
--  να ξανατρέξεις το database.sql από την αρχή.
--  Εκτέλεση:  mysql -u root < migrate.sql
-- ==========================================================================

USE user_auth_db;

DROP PROCEDURE IF EXISTS jobify_add_column;
DROP PROCEDURE IF EXISTS jobify_add_index;

DELIMITER //

CREATE PROCEDURE jobify_add_column(IN tbl VARCHAR(64), IN col VARCHAR(64), IN definition TEXT)
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = tbl AND column_name = col
  ) THEN
    SET @jobify_sql = CONCAT('ALTER TABLE `', tbl, '` ADD COLUMN `', col, '` ', definition);
    PREPARE jobify_stmt FROM @jobify_sql;
    EXECUTE jobify_stmt;
    DEALLOCATE PREPARE jobify_stmt;
  END IF;
END //

DELIMITER ;

CALL jobify_add_column('users', 'full_name', 'VARCHAR(100) NULL AFTER password');
CALL jobify_add_column('users', 'phone', 'VARCHAR(20) NULL AFTER full_name');
CALL jobify_add_column('users', 'specialty', 'VARCHAR(80) NULL AFTER phone');
CALL jobify_add_column('users', 'city', 'VARCHAR(80) NULL AFTER specialty');
-- Ρόλοι: οι υπάρχοντες χρήστες παίρνουν αυτόματα role = 'graduate'.
CALL jobify_add_column('users', 'role', "ENUM('graduate', 'employer') NOT NULL DEFAULT 'graduate' AFTER city");
CALL jobify_add_column('users', 'company_name', 'VARCHAR(120) NULL AFTER role');
CALL jobify_add_column('users', 'github_url', 'VARCHAR(255) NULL AFTER company_name');
CALL jobify_add_column('users', 'linkedin_url', 'VARCHAR(255) NULL AFTER github_url');

CALL jobify_add_column('applications', 'github_url', 'VARCHAR(255) NULL AFTER has_driving_license');
CALL jobify_add_column('applications', 'linkedin_url', 'VARCHAR(255) NULL AFTER github_url');

DROP PROCEDURE IF EXISTS jobify_add_column;

-- Οι νέοι πίνακες δημιουργούνται με το database.sql (CREATE TABLE IF NOT EXISTS),
-- οπότε μπορείς να το τρέξεις και μετά από αυτό το αρχείο για τα υπόλοιπα.
