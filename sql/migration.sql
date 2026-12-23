-- Einmalig ausführen (z.B. in phpMyAdmin), BEVOR die neue Version online geht.
-- Vorher ein Backup der Datenbank erstellen!
-- Die alte Version funktioniert nach der Migration weiter, bis sich jemand in der
-- neuen Version anmeldet: Dann wird das Passwort dieses Spielers gehasht.

-- Platz für Passwort-Hashes (bisher Klartext)
ALTER TABLE players MODIFY ppass VARCHAR(255) NULL;

-- "Angemeldet bleiben"
CREATE TABLE IF NOT EXISTS auth_tokens (
  selector   CHAR(24)  CHARACTER SET ascii NOT NULL PRIMARY KEY,
  token_hash CHAR(64)  CHARACTER SET ascii NOT NULL,
  pid        INT       NOT NULL,
  expires    INT UNSIGNED NOT NULL,
  KEY idx_auth_pid (pid)
);

-- Schutz gegen das Durchprobieren von Passwörtern
CREATE TABLE IF NOT EXISTS login_attempts (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  ip_hash    CHAR(64) CHARACTER SET ascii NOT NULL,
  name_hash  CHAR(64) CHARACTER SET ascii NOT NULL,
  attempted  INT UNSIGNED NOT NULL,
  KEY idx_attempt (ip_hash, attempted)
);
