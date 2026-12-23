<?php

function can_edit_player(int $pid): bool {
  return is_admin() || ($pid > 0 && $pid === (int)current_user()['pid']);
}

function players_page(): string {
  $action = param($_GET, 'action');
  $pid = (int)param($_GET, 'pid');
  $errors = [];

  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (param($_POST, 'do') === 'delete') delete_player($pid);
    if (!can_edit_player($pid)) redirect(url(['site' => 'pl_stat']));
    $errors = save_player($pid);
    $action = $pid > 0 ? 'edit' : 'add';
  }

  $player = $pid > 0 ? find_player($pid) : null;
  $form = ($action === 'add' && is_admin()) || ($action === 'edit' && $player && can_edit_player($pid));
  $detail = $form || $player;
  $players = db_all('SELECT pid, pname, pname_first, pname_last FROM players ORDER BY pname'); ?>
<div class="page-head"><h1>Spieler</h1>
<?php if (is_admin()): ?><a class="btn primary" href="<?= e(url(['site' => 'pl_stat', 'action' => 'add'])) ?>"><?= icon('plus') ?>Neuer Spieler</a><?php endif ?></div>
<div class="split<?= $detail ? ' has-detail' : '' ?>">
  <aside class="split-list">
    <input type="search" data-filter="#players" placeholder="Spieler suchen" aria-label="Spieler suchen">
    <ul class="linklist" id="players">
<?php foreach ($players as $p): ?>
      <li><a href="<?= e(url(['site' => 'pl_stat', 'pid' => $p['pid']])) ?>"<?= (int)$p['pid'] === $pid ? ' aria-current="page"' : '' ?>><span><?= e($p['pname']) ?></span><small><?= e(trim($p['pname_first'] . ' ' . $p['pname_last'])) ?></small></a></li>
<?php endforeach ?>
    </ul>
  </aside>
  <div class="split-detail">
<?php if ($detail): ?>
    <a class="back" href="<?= e(url(['site' => 'pl_stat'])) ?>"><?= icon('back') ?>Alle Spieler</a>
<?php endif;
  if ($form) player_form($action === 'edit' ? $player : null, $errors);
  elseif ($player) player_detail($player);
  else echo '<p class="empty">Wähle einen Spieler aus der Liste.</p>'; ?>
  </div>
</div>
<?php
  return $player ? $player['pname'] : 'Spieler';
}

function player_detail(array $player): void {
  $pid = (int)$player['pid']; ?>
<section class="card">
  <header class="card-head"><h2><?= e($player['pname']) ?></h2></header>
  <dl class="facts">
    <div><dt>Name</dt><dd><?= e(trim($player['pname_first'] . ' ' . $player['pname_last'])) ?></dd></div>
    <div><dt>Team</dt><dd><?= e($player['team'] ?: '–') ?></dd></div>
<?php if (is_admin()): ?>
    <div><dt>Status</dt><dd><?= e(STATUS_NAMES[$player['status']] ?? $player['status']) ?></dd></div>
    <div><dt>Letzter Login</dt><dd><?= $player['lastlog'] > 0 ? date('d.m.Y H:i', (int)$player['lastlog']) : 'Nie' ?></dd></div>
<?php endif ?>
  </dl>
<?php if (can_edit_player($pid)): ?>
  <div class="actions">
    <a class="btn" href="<?= e(url(['site' => 'pl_stat', 'action' => 'edit', 'pid' => $pid])) ?>">Bearbeiten</a>
<?php if (is_admin() && $pid !== (int)current_user()['pid'] && player_session_count($pid) === 0)
      delete_form(['site' => 'pl_stat', 'pid' => $pid], 'Löschen', 'Den Spieler wirklich löschen?'); ?>
  </div>
<?php endif ?>
</section>
<?php foreach (GAMES as $game => $g): ?>
<section class="card">
  <header class="card-head"><h2><?= e($g['title']) ?></h2></header>
  <?= chart_block($game, $player, ALL_YEARS, 0) ?>
  <?php history_table($game, player_history($game, $pid, ALL_YEARS, 0)) ?>
</section>
<?php endforeach;
}

function history_table(string $game, array $rows): void {
  if (!$rows) return; ?>
<div class="table-wrap history" tabindex="0" role="region" aria-label="Verlauf"><table>
<thead><tr><th>Datum</th>
<?php foreach ($game === 'mh' ? ['Saldo', 'Hands Won', "Buy-In's", 'Games Played'] : ['Rang', 'Punkte', 'Preisgeld'] as $label): ?><th class="n"><?= $label ?></th><?php endforeach ?></tr></thead>
<tbody>
<?php foreach ($rows as $row): ?>
<tr><td><a href="<?= e(url(['site' => $game . '_sess', 'year' => substr($row['day'], 0, 4), 'sid' => $row['sid']])) ?>"><?= format_date($row['day']) ?></a></td>
<?php if ($game === 'mh'): ?>
<td class="n<?= neg_class($row['saldo']) ?>"><?= num($row['saldo'], 2) ?></td><td class="n"><?= num_auto($row['handswon']) ?></td><td class="n"><?= num_auto($row['buyins']) ?></td><td class="n"><?= num_auto($row['plays']) ?></td></tr>
<?php else: ?>
<td class="n"><?= (int)$row['place'] ?> / <?= (int)$row['players'] ?></td><td class="n<?= neg_class($row['points']) ?>"><?= num_auto($row['points']) ?></td><td class="n"><?= num($row['saldo'], 2) ?></td></tr>
<?php endif;
  endforeach ?>
</tbody></table></div>
<?php }

/** Inhalt des Dialogs in den Gesamttabellen: Grafik und Verlauf des Zeitraums. */
function player_quick_view(): void {
  $game = param($_GET, 'typ') === 'mh' ? 'mh' : 'sg';
  $year = resolve_year((int)param($_GET, 'year'), game_years($game));
  $part = (int)param($_GET, 'part');
  if (!isset(PARTS[$part])) $part = 0;
  $player = find_player((int)param($_GET, 'pid'));
  if (!$player) {
    http_response_code(404);
    return;
  } ?>
<h2><?= e($player['pname']) ?> <span class="realname"><?= e(trim($player['pname_first'] . ' ' . $player['pname_last'])) ?></span></h2>
<p class="sub"><?= e(GAMES[$game]['title']) ?> · <?= $year === ALL_YEARS ? 'Alle Jahre' : e(period_label($year, $part)) ?></p>
<?= chart_block($game, $player, $year, $part) ?>
<?php history_table($game, player_history($game, (int)$player['pid'], $year, $part)) ?>
<p><a href="<?= e(url(['site' => 'pl_stat', 'pid' => $player['pid']])) ?>">Zum Spielerprofil</a></p>
<?php }

function player_form(?array $player, array $errors): void {
  $post = $_SERVER['REQUEST_METHOD'] === 'POST';
  $value = function (string $field, string $column) use ($post, $player) {
    return e($post ? param($_POST, $field) : ($player[$column] ?? ''));
  };
  $status = (int)($post ? param($_POST, 'plstatus') : ($player['status'] ?? 0)); ?>
<form class="card form" method="post" action="<?= e(url(['site' => 'pl_stat', 'pid' => $player['pid'] ?? null])) ?>">
  <h2><?= $player ? e($player['pname']) . ' bearbeiten' : 'Neuer Spieler' ?></h2>
  <?= csrf_field() ?>
  <?php error_list($errors) ?>
  <div class="grid2">
    <label class="field"><span>Nickname (Login)</span><input name="plname" value="<?= $value('plname', 'pname') ?>" maxlength="15" required autocomplete="username"></label>
    <label class="field"><span>Passwort</span><input type="password" name="plpwd" minlength="<?= MIN_PASSWORD ?>" maxlength="<?= MAX_PASSWORD ?>" autocomplete="new-password"<?= $player ? '' : ' required' ?>><small><?= $player ? 'Leer lassen, wenn keine Änderung. ' : '' ?>Mindestens <?= MIN_PASSWORD ?> Zeichen.</small></label>
    <label class="field"><span>Vorname</span><input name="plnamefirst" value="<?= $value('plnamefirst', 'pname_first') ?>" maxlength="30" required></label>
    <label class="field"><span>Nachname</span><input name="plnamelast" value="<?= $value('plnamelast', 'pname_last') ?>" maxlength="30" required></label>
    <label class="field"><span>Team</span><input name="plteam" value="<?= $value('plteam', 'team') ?>" maxlength="20"></label>
<?php if (is_admin()): ?>
    <label class="field"><span>Status</span><select name="plstatus">
<?php foreach (STATUS_NAMES as $key => $label): ?>      <option value="<?= $key ?>"<?= $key === $status ? ' selected' : '' ?>><?= $label ?></option>
<?php endforeach ?>
    </select></label>
<?php endif ?>
  </div>
  <div class="actions"><button class="btn primary">Speichern</button><a class="btn" href="<?= e(url(['site' => 'pl_stat', 'pid' => $player['pid'] ?? null])) ?>">Abbrechen</a></div>
</form>
<?php }

/** Speichert und leitet weiter; liefert bei ungültigen Eingaben die Fehler. */
function save_player(int $pid): array {
  $data = [];
  $errors = csrf_ok() ? [] : ['Die Sitzung wurde erneuert. Bitte nochmals speichern.'];
  foreach (['plname' => ['Nickname', 15, true], 'plnamefirst' => ['Vorname', 30, true], 'plnamelast' => ['Nachname', 30, true], 'plteam' => ['Team', 20, false]] as $field => $rule) {
    $data[$field] = trim(param($_POST, $field));
    if ($rule[2] && $data[$field] === '') $errors[] = $rule[0] . ' fehlt.';
    if (mb_strlen($data[$field], 'UTF-8') > $rule[1]) $errors[] = $rule[0] . ' ist zu lang (maximal ' . $rule[1] . ' Zeichen).';
  }
  $password = param($_POST, 'plpwd');
  if ($pid === 0 || $password !== '') {
    if (mb_strlen($password, 'UTF-8') < MIN_PASSWORD) $errors[] = 'Das Passwort braucht mindestens ' . MIN_PASSWORD . ' Zeichen.';
    if (strlen($password) > MAX_PASSWORD) $errors[] = 'Das Passwort ist zu lang.';
  }
  $status = (int)param($_POST, 'plstatus');
  if (is_admin() && !isset(STATUS_NAMES[$status])) $errors[] = 'Ungültiger Status.';
  if (is_admin() && $pid === (int)current_user()['pid'] && $status < 3) $errors[] = 'Du kannst dir die Administratorrechte nicht selbst entziehen.';
  if ($data['plname'] !== '' && db_value('SELECT COUNT(*) FROM players WHERE pname = ? AND pid <> ?', [$data['plname'], $pid]) > 0) {
    $errors[] = 'Dieser Nickname ist schon vergeben.';
  }
  if ($errors) return $errors;

  $values = array_values($data);
  if ($pid > 0) {
    db_run('UPDATE players SET pname = ?, pname_first = ?, pname_last = ?, team = ? WHERE pid = ?', array_merge($values, [$pid]));
    if (is_admin()) db_run('UPDATE players SET status = ? WHERE pid = ?', [$status, $pid]);
    if ($password !== '') change_password($pid, $password);
  } else {
    db_run('INSERT INTO players (pname, pname_first, pname_last, team, ppass, status) VALUES (?, ?, ?, ?, ?, ?)',
      array_merge($values, [password_hash($password, PASSWORD_DEFAULT), $status]));
    $pid = (int)db()->insert_id;
  }
  flash('Spieler wurde gespeichert.');
  redirect(url(['site' => 'pl_stat', 'pid' => $pid]));
  return [];
}

function delete_player(int $pid): void {
  if (!is_admin() || !csrf_ok()) {
    flash('Der Spieler wurde nicht gelöscht. Bitte nochmals versuchen.');
  } elseif ($pid === (int)current_user()['pid'] || player_session_count($pid) > 0) {
    flash('Spieler kann nicht gelöscht werden, da er in Sessions vorhanden ist.');
  } else {
    db_run('DELETE FROM auth_tokens WHERE pid = ?', [$pid]);
    db_run('DELETE FROM players WHERE pid = ?', [$pid]);
    flash('Spieler wurde gelöscht.');
  }
  redirect(url(['site' => 'pl_stat']));
}
