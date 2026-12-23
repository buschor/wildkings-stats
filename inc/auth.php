<?php

const REMEMBER_COOKIE = 'wkstats_remember';
const REMEMBER_SECONDS = 5184000; // 60 Tage
const MIN_PASSWORD = 8;
const MAX_PASSWORD = 72;          // Grenze von bcrypt (Bytes)
const ATTEMPT_WINDOW = 900;       // 15 Minuten
const ATTEMPTS_PER_NAME = 5;
const ATTEMPTS_PER_IP = 30;       // höher, weil am Pokerabend alle im selben WLAN sind

/** Wurde sql/migration.sql ausgeführt? Zu kurze Spalten würden Hashes abschneiden. */
function schema_ready(): bool {
  $length = db_value("SELECT CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS "
    . "WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'players' AND COLUMN_NAME = 'ppass'");
  $tables = db_value("SELECT COUNT(*) FROM information_schema.TABLES "
    . "WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('auth_tokens', 'login_attempts')");
  return (int)$length >= 255 && (int)$tables === 2;
}

/** Bindet die Session ans Passwort: Nach einer Änderung sind andere Sessions ungültig. */
function password_fingerprint(string $stored): string {
  return hash('sha256', $stored);
}

function start_user_session(array $row): void {
  session_regenerate_id(true);
  $_SESSION['uid'] = (int)$row['pid'];
  $_SESSION['pwfp'] = password_fingerprint((string)$row['ppass']);
  unset($_SESSION['csrf']);
}

/** Meldet einen Spieler an. Liefert null bei Erfolg, sonst die Fehlermeldung. */
function login(string $name, string $password, bool $remember): ?string {
  $now = time();
  $ip = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? '');
  $nameHash = hash('sha256', mb_strtolower(trim($name), 'UTF-8'));

  db_run('DELETE FROM login_attempts WHERE attempted < ?', [$now - ATTEMPT_WINDOW]);
  $count = db_row('SELECT COUNT(*) total, COALESCE(SUM(name_hash = ?), 0) same_name FROM login_attempts WHERE ip_hash = ?',
    [$nameHash, $ip]);
  if ($count['same_name'] >= ATTEMPTS_PER_NAME || $count['total'] >= ATTEMPTS_PER_IP) {
    return 'Zu viele Fehlversuche. Bitte warte 15 Minuten.';
  }

  $rows = $password === '' ? [] : db_all('SELECT pid, ppass FROM players WHERE pname = ?', [trim($name)]);
  $row = count($rows) === 1 ? $rows[0] : null;

  if (!$row || !verify_password($row, $password)) {
    db_run('INSERT INTO login_attempts (ip_hash, name_hash, attempted) VALUES (?, ?, ?)', [$ip, $nameHash, $now]);
    return 'Benutzername oder Passwort ist falsch.';
  }

  if (password_needs_rehash((string)$row['ppass'], PASSWORD_DEFAULT)) {
    $row['ppass'] = password_hash($password, PASSWORD_DEFAULT);
    db_run('UPDATE players SET ppass = ? WHERE pid = ?', [$row['ppass'], $row['pid']]);
  }

  db_run('DELETE FROM login_attempts WHERE ip_hash = ? AND name_hash = ?', [$ip, $nameHash]);
  db_run('UPDATE players SET last_login = NOW() WHERE pid = ?', [$row['pid']]);
  start_user_session($row);
  if ($remember) create_remember_token((int)$row['pid']);
  return null;
}

function verify_password(array $row, string $password): bool {
  $stored = (string)$row['ppass'];
  if ($stored === '') return false;
  if (!empty(password_get_info($stored)['algo'])) return password_verify($password, $stored);
  // Altbestand im Klartext: Vergleich wie bisher durch MySQL (je nach Kollation ohne
  // Gross-/Kleinschreibung), damit niemand ausgesperrt wird. Danach wird gehasht.
  return (bool)db_value('SELECT ppass = ? FROM players WHERE pid = ?', [$password, $row['pid']]);
}

function set_app_cookie(string $name, string $value, int $expires, string $path = ''): void {
  setcookie($name, $value, [
    'expires' => $expires,
    'path' => $path !== '' ? $path : app_path(),
    'secure' => is_https(),
    'httponly' => true,
    'samesite' => 'Lax',
  ]);
}

function create_remember_token(int $pid): void {
  $selector = bin2hex(random_bytes(12));
  $token = bin2hex(random_bytes(32));
  $expires = time() + REMEMBER_SECONDS;
  db_run('DELETE FROM auth_tokens WHERE expires < ?', [time()]);
  db_run('INSERT INTO auth_tokens (selector, token_hash, pid, expires) VALUES (?, ?, ?, ?)',
    [$selector, hash('sha256', $token), $pid, $expires]);
  set_app_cookie(REMEMBER_COOKIE, $selector . ':' . $token, $expires);
}

/** Zeile zum gültigen "Angemeldet bleiben"-Cookie oder null. */
function remembered_user(): ?array {
  $parts = explode(':', param($_COOKIE, REMEMBER_COOKIE));
  if (count($parts) !== 2) return null;
  $row = db_row('SELECT t.token_hash, p.pid, p.ppass FROM auth_tokens t JOIN players p ON p.pid = t.pid '
    . 'WHERE t.selector = ? AND t.expires > ?', [$parts[0], time()]);
  return $row && hash_equals($row['token_hash'], hash('sha256', $parts[1])) ? $row : null;
}

function forget_device(): void {
  $selector = explode(':', param($_COOKIE, REMEMBER_COOKIE))[0];
  if ($selector !== '') db_run('DELETE FROM auth_tokens WHERE selector = ?', [$selector]);
  set_app_cookie(REMEMBER_COOKIE, '', 1);
}

/** Die alte Version speicherte Benutzername und Passwort im Klartext als Cookie. */
function drop_legacy_cookies(): void {
  foreach (['wildkingsstatsuser', 'wildkingsstatspass'] as $name) {
    if (isset($_COOKIE[$name])) set_app_cookie($name, '', 1);
  }
}

/** Angemeldeter Spieler oder null. */
function current_user(): ?array {
  static $user = false;
  if ($user !== false) return $user;

  $user = null;
  if (empty($_SESSION['uid'])) {
    $row = remembered_user();
    if (!$row) return null;
    start_user_session($row);
    db_run('UPDATE players SET last_login = NOW() WHERE pid = ?', [$row['pid']]);
  }
  $row = db_row('SELECT pid, pname, pname_first, pname_last, status, ppass FROM players WHERE pid = ?', [$_SESSION['uid']]);
  if (!$row || !hash_equals($_SESSION['pwfp'] ?? '', password_fingerprint((string)$row['ppass']))) {
    unset($_SESSION['uid'], $_SESSION['pwfp']);
    return null;
  }
  unset($row['ppass']);
  $user = $row;
  return $user;
}

function require_user(): array {
  $user = current_user();
  if (!$user) redirect('index.php');
  return $user;
}

function is_admin(): bool {
  $user = current_user();
  return $user !== null && (int)$user['status'] >= 3;
}

function change_password(int $pid, string $password): void {
  $hash = password_hash($password, PASSWORD_DEFAULT);
  db_run('UPDATE players SET ppass = ? WHERE pid = ?', [$hash, $pid]);
  db_run('DELETE FROM auth_tokens WHERE pid = ?', [$pid]);
  if ($pid === (int)$_SESSION['uid']) $_SESSION['pwfp'] = password_fingerprint($hash);
}

function logout(): void {
  forget_device();
  $_SESSION = [];
  session_regenerate_id(true);
}
