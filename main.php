<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/pages/home.php';
require __DIR__ . '/inc/pages/totals.php';
require __DIR__ . '/inc/pages/sessions.php';
require __DIR__ . '/inc/pages/players.php';

require_user();

if (param($_POST, 'do') === 'logout') {
  if (csrf_ok()) {
    logout();
    redirect('index.php');
  }
  redirect('main.php');
}

$site = param($_GET, 'site');
if ($site === 'ping') { // hält die Session während der Eingabe am Leben
  http_response_code(204);
  exit;
}
if ($site === 'pl_quick') {
  player_quick_view();
  exit;
}

// Jede Seite gibt ihren Inhalt aus und liefert den Titel zurück.
ob_start();
switch ($site) {
  case 'mh_stat': $section = 'mh'; $title = totals_page('mh'); break;
  case 'sg_stat': $section = 'sg'; $title = totals_page('sg'); break;
  case 'mh_sess': $section = 'mh'; $title = sessions_page('mh'); break;
  case 'sg_sess': $section = 'sg'; $title = sessions_page('sg'); break;
  case 'pl_stat': $section = 'pl'; $title = players_page(); break;
  default: $section = 'home'; $title = home_page();
}
$content = ob_get_clean();
render_page($title, $section, $content);
