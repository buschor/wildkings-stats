<?php

// ---------- Datenbank ----------

function db(): mysqli {
  return $GLOBALS['db'];
}

/** Führt eine Abfrage mit gebundenen Parametern aus. */
function db_run(string $sql, array $params = []): mysqli_stmt {
  $stmt = db()->prepare($sql);
  if ($params) {
    $stmt->bind_param(str_repeat('s', count($params)), ...$params);
  }
  $stmt->execute();
  return $stmt;
}

function db_all(string $sql, array $params = []): array {
  return db_run($sql, $params)->get_result()->fetch_all(MYSQLI_ASSOC);
}

function db_row(string $sql, array $params = []): ?array {
  $rows = db_all($sql, $params);
  return $rows ? $rows[0] : null;
}

function db_value(string $sql, array $params = []) {
  $row = db_row($sql, $params);
  return $row ? reset($row) : null;
}

// ---------- Ausgabe ----------

function e($value): string {
  return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Baut eine Adresse auf main.php; leere Parameter werden weggelassen. */
function url(array $params = []): string {
  $params = array_filter($params, function ($v) { return $v !== null && $v !== ''; });
  return 'main.php' . ($params ? '?' . http_build_query($params) : '');
}

function num($value, int $decimals = 0): string {
  if ($value === null) return '–';
  $value = round((float)$value, $decimals);
  return ($value < 0 ? '−' : '') . number_format(abs($value), $decimals, '.', '’');
}

/** Ganze Zahlen ohne, andere mit zwei Nachkommastellen. */
function num_auto($value): string {
  if ($value === null) return '–';
  return num($value, floor((float)$value) == (float)$value ? 0 : 2);
}

function neg_class($value): string {
  return $value !== null && (float)$value < 0 ? ' neg' : '';
}

function format_date(string $isoDate): string {
  return substr($isoDate, 8, 2) . '.' . substr($isoDate, 5, 2) . '.' . substr($isoDate, 0, 4);
}

function asset(string $file): string {
  return 'assets/' . $file . '?v=' . filemtime(__DIR__ . '/../assets/' . $file);
}

function icon(string $name): string {
  static $paths = [
    'home' => '<path d="M3 11l9-8 9 8v10h-6v-7H9v7H3z"/>',
    'cards' => '<rect x="3" y="5" width="11" height="16" rx="2"/><path d="M9 5l1-2 11 3-4 14-3-1"/>',
    'trophy' => '<path d="M7 3h10v7a5 5 0 01-10 0zM7 5H3v2a4 4 0 004 4M17 5h4v2a4 4 0 01-4 4M12 15v4M8 21h8"/>',
    'users' => '<circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-6 7-6s7 2 7 6M16 4a4 4 0 010 8M18 15c3 .6 4 3 4 6"/>',
    'plus' => '<path d="M12 5v14M5 12h14"/>',
    'close' => '<path d="M6 6l12 12M18 6L6 18"/>',
    'back' => '<path d="M15 5l-7 7 7 7"/>',
    'theme' => '<circle cx="12" cy="12" r="9"/><path d="M12 3a9 9 0 010 18z" fill="currentColor"/>',
    'logout' => '<path d="M10 3H4v18h6M15 7l5 5-5 5M20 12H9"/>',
    'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3-6 8-6s8 2 8 6"/>',
  ];
  return '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true">' . $paths[$name] . '</svg>';
}

// ---------- Anfrage ----------

/** Liest einen Parameter als String; Arrays werden ignoriert. */
function param(array $source, string $key, string $default = ''): string {
  return isset($source[$key]) && is_string($source[$key]) ? $source[$key] : $default;
}

function is_https(): bool {
  return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

/** Verzeichnis der Applikation, damit Cookies nur dort gelten. */
function app_path(): string {
  return rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') . '/';
}

function redirect(string $location): void {
  header('Location: ' . $location, true, 303);
  exit;
}

function flash(string $message): void {
  $_SESSION['flash'] = $message;
}

function csrf_token(): string {
  if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
  return $_SESSION['csrf'];
}

function csrf_field(): string {
  return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_ok(): bool {
  return hash_equals(csrf_token(), param($_POST, 'csrf'));
}
