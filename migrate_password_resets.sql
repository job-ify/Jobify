-- ==========================================================================
--  Jobify — πίνακας για την επαναφορά κωδικού (ξέχασα τον κωδικό μου)
--  Για υπάρχουσες βάσεις. Είναι ασφαλές να ξανατρέξει.
--  Εκτέλεση:  mysql -u root < migrate_password_resets.sql
-- ==========================================================================

USE user_auth_db;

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
