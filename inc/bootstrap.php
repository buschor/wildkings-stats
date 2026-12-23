<?php
// Gemeinsame Basis: Konfiguration, Datenbank, Session, Sicherheits-Header.

ob_start();
ini_set('display_errors', '0');
ini_set('log_errors', '1');
date_default_timezone_set('Europe/Zurich');

set_exception_handler(function ($ex) {
  error_log((string)$ex);
  while (ob_get_level() > 0) ob_end_clean();
  http_response_code(500);
  header('Content-Type: text/html; charset=utf-8');
  echo '<!DOCTYPE html><html lang="de"><meta charset="utf-8"><title>Fehler</title>'
    . '<p>Es ist ein Fehler aufgetreten. Bitte versuche es später nochmals.</p>';
});

require __DIR__ . '/config.inc.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/stats.php';
require __DIR__ . '/chart.php';
require __DIR__ . '/layout.php';

header('Content-Type: text/html; charset=utf-8');
header("Content-Security-Policy: default-src 'self'; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: private, no-store');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$GLOBALS['db'] = new mysqli(SQLSERVER, SQLUSER, SQLPWD, SQLDB);
$GLOBALS['db']->set_charset('utf8mb4');

ini_set('session.use_strict_mode', '1');
session_name('wkstats');
session_set_cookie_params([
  'lifetime' => 0,
  'path' => app_path(),
  'secure' => is_https(),
  'httponly' => true,
  'samesite' => 'Lax',
]);
session_start();
