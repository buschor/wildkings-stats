<?php
require __DIR__ . '/inc/bootstrap.php';

drop_legacy_cookies();
$ready = schema_ready();
if ($ready && current_user()) redirect('main.php');

$error = '';
$name = '';
if ($ready && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = param($_POST, 'logonuser');
  if (!csrf_ok()) {
    $error = 'Die Seite war zu lange offen. Bitte nochmals anmelden.';
  } else {
    $error = login($name, param($_POST, 'logonpass'), isset($_POST['logoncookie'])) ?? '';
    if ($error === '') redirect('main.php');
  }
}
if (!$ready) http_response_code(503);

page_head('Anmelden');
?>
<body class="login">
<div class="login-tools"><?php theme_button() ?></div>
<main class="login-card">
  <div class="login-logo"><img src="wildkings_logo.jpg" alt="Wild Kings Pokerbrigade" width="521" height="107"></div>
<?php if (!$ready): ?>
  <div class="login-body">
    <h1>Wartung</h1>
    <p>Die Datenbank ist noch nicht vorbereitet. Bitte <code>sql/migration.sql</code> ausführen.</p>
  </div>
<?php else: ?>
  <form class="login-body" method="post" action="index.php">
    <h1>Anmelden</h1>
    <?= csrf_field() ?>
<?php if ($error !== ''): ?>    <p class="errors" role="alert"><?= e($error) ?></p>
<?php endif ?>
    <label class="field"><span>Nickname</span>
      <input name="logonuser" value="<?= e($name) ?>" autocomplete="username" autocapitalize="none" spellcheck="false" required<?= $name === '' ? ' autofocus' : '' ?>></label>
    <label class="field"><span>Passwort</span>
      <span class="password"><input type="password" name="logonpass" autocomplete="current-password" required<?= $name !== '' ? ' autofocus' : '' ?>><button type="button" data-reveal hidden aria-pressed="false">Anzeigen</button></span></label>
    <label class="check"><input type="checkbox" name="logoncookie"> Angemeldet bleiben</label>
    <button class="btn primary wide">Anmelden</button>
  </form>
<?php endif ?>
</main>
</body>
</html>
