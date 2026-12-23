<?php
// Statistik-Grafik als eigenständige SVG-Datei.
require __DIR__ . '/inc/bootstrap.php';
require_user();

$game = param($_GET, 'typ') === 'gm' ? 'mh' : 'sg';
$year = resolve_year((int)param($_GET, 'year'), game_years($game));
$part = (int)param($_GET, 'part');
if (!isset(PARTS[$part])) $part = 0;

$player = find_player((int)param($_GET, 'pid'));
$series = $player ? player_series($game, (int)$player['pid'], $year, $part) : [];
if (!$series) {
  http_response_code(404);
  exit('Keine Daten vorhanden.');
}

$theme = param($_GET, 'theme');
if (!in_array($theme, ['light', 'dark'], true)) $theme = '';
header('Content-Type: image/svg+xml; charset=utf-8');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'");
echo chart_svg($series, chart_title($game, $player, $year, $part), max(720, min(1600, count($series) * 12)), 420, true, $theme);
