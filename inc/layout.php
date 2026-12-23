<?php

function page_head(string $title): void { ?>
<!DOCTYPE html>
<html lang="de-CH">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="color-scheme" content="light dark">
  <title><?= e($title) ?> · Wild Kings</title>
  <link rel="icon" href="assets/emblem.svg" type="image/svg+xml">
  <script src="<?= asset('theme.js') ?>"></script>
  <link rel="stylesheet" href="<?= asset('app.css') ?>">
  <script src="<?= asset('app.js') ?>" defer></script>
</head>
<?php }

function theme_button(): void { ?>
<button type="button" class="icon-btn" data-theme-toggle aria-label="Dark Mode umschalten" title="Dark Mode umschalten"><?= icon('theme') ?></button>
<?php }

/** Vollständige Seite um den bereits erzeugten Inhalt. */
function render_page(string $title, string $section, string $content): void {
  $user = current_user();
  $nav = [
    'home' => ['Übersicht', 'home', url()],
    'mh' => ["Hold'em", 'cards', url(['site' => 'mh_stat'])],
    'sg' => ['Turniere', 'trophy', url(['site' => 'sg_stat'])],
    'pl' => ['Spieler', 'users', url(['site' => 'pl_stat'])],
  ];
  $flash = $_SESSION['flash'] ?? '';
  unset($_SESSION['flash']);
  page_head($title); ?>
<body>
<a class="skip" href="#content">Zum Inhalt</a>
<header class="topbar">
  <div class="topbar-in">
    <a class="brand" href="main.php"><img src="assets/emblem.svg" alt="" width="34" height="34"><span>Wild Kings</span></a>
    <nav class="mainnav" aria-label="Hauptnavigation">
<?php foreach ($nav as $key => $item): ?>
      <a href="<?= e($item[2]) ?>"<?= $key === $section ? ' aria-current="true"' : '' ?>><?= icon($item[1]) ?><span><?= e($item[0]) ?></span></a>
<?php endforeach ?>
    </nav>
    <div class="tools">
      <?php theme_button() ?>
      <a class="icon-btn" href="<?= e(url(['site' => 'pl_stat', 'action' => 'edit', 'pid' => $user['pid']])) ?>" title="Mein Konto" aria-label="Mein Konto"><?= icon('user') ?></a>
      <form method="post" action="main.php">
        <?= csrf_field() ?>
        <button class="icon-btn" name="do" value="logout" title="Abmelden" aria-label="Abmelden"><?= icon('logout') ?></button>
      </form>
    </div>
  </div>
</header>
<main id="content">
<?php if ($flash !== ''): ?>
  <p class="notice" role="status"><?= e($flash) ?></p>
<?php endif ?>
<?= $content ?>
</main>
<dialog id="quick" aria-label="Spielerdetails"><button type="button" class="icon-btn dialog-close" data-close aria-label="Schliessen"><?= icon('close') ?></button><div id="quick-body"></div></dialog>
</body>
</html>
<?php }

function error_list(array $errors): void {
  if (!$errors) return; ?>
<div class="errors" role="alert"><strong>Bitte korrigieren:</strong><ul>
<?php foreach ($errors as $error): ?>  <li><?= e($error) ?></li>
<?php endforeach ?></ul></div>
<?php }

/** Umschalter "Statistik / Sessions" eines Spiels. */
function game_tabs(string $game, string $active): void { ?>
<nav class="segmented" aria-label="Ansicht">
  <a href="<?= e(url(['site' => $game . '_stat'])) ?>"<?= $active === 'stat' ? ' aria-current="page"' : '' ?>>Statistik</a>
  <a href="<?= e(url(['site' => $game . '_sess'])) ?>"<?= $active === 'sess' ? ' aria-current="page"' : '' ?>>Sessions</a>
</nav>
<?php }

/** Jahresauswahl als Dropdown; ohne JavaScript mit Knopf. */
function year_select(string $site, array $years, int $year, bool $withTotal, array $keep = []): void {
  $years = $years ?: [(int)date('Y')];
  if ($year !== ALL_YEARS && !in_array($year, $years, true)) {
    $years[] = $year;
    rsort($years);
  } ?>
<form method="get" action="main.php" class="inline" data-autosubmit>
  <input type="hidden" name="site" value="<?= e($site) ?>">
<?php foreach ($keep as $key => $value): ?>  <input type="hidden" name="<?= e($key) ?>" value="<?= e($value) ?>">
<?php endforeach ?>
  <label class="field-inline"><span>Jahr</span>
    <select name="year">
<?php if ($withTotal): ?>      <option value="<?= ALL_YEARS ?>"<?= $year === ALL_YEARS ? ' selected' : '' ?>>Alle Jahre</option>
<?php endif;
  foreach ($years as $y): ?>      <option<?= $y === $year ? ' selected' : '' ?>><?= $y ?></option>
<?php endforeach ?>
    </select></label>
  <noscript><button class="btn">Anzeigen</button></noscript>
</form>
<?php }

function delete_form(array $params, string $label, string $question): void { ?>
<form method="post" action="<?= e(url($params)) ?>" data-confirm="<?= e($question) ?>">
  <?= csrf_field() ?>
  <button class="btn danger" name="do" value="delete"><?= e($label) ?></button>
</form>
<?php }
