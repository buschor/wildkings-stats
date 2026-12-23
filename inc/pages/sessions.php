<?php

/** Eingabefelder pro Spieler: Titel, Minimum (null = beliebig), Minimum ausgeschlossen, Pflicht. */
const RESULT_FIELDS = [
  'mh' => [
    'saldo' => ['Saldo', null, false, true],
    'handswon' => ['Hands Won', 0, false, true],
    'buyins' => ["Buy-In's", 0, false, true],
    'plays' => ['Games Played', 0, true, true],
    'penalty' => ['Penalty', null, false, false],
  ],
  'sg' => [
    'points' => ['Punkte', null, false, true],
    'saldo' => ['Preisgeld', null, false, false],
  ],
];
const EMPTY_ROWS = 6;

function sessions_page(string $game): string {
  $site = $game . '_sess';
  $sid = (int)param($_GET, 'sid');
  $action = param($_GET, 'action');
  $session = $sid > 0 ? game_session($game, $sid) : null;
  $input = null;
  $errors = [];

  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_admin() || ($sid > 0 && !$session)) redirect(url(['site' => $site]));
    if (param($_POST, 'do') === 'delete') delete_session($game, $sid);
    $input = read_session_input($game);
    $errors = save_session($game, $sid, $input);
    $action = $sid > 0 ? 'edit' : 'add';
  }

  $years = game_years($game);
  $year = $session ? (int)substr($session['day'], 0, 4) : resolve_year((int)param($_GET, 'year'), $years);
  $form = is_admin() && ($action === 'add' || ($action === 'edit' && $session));

  if ($form) {
    if ($input === null) $input = $action === 'edit' ? stored_session_input($game, $session) : blank_session_input($game);
    session_form($game, $action === 'edit' ? $sid : 0, $input, $errors);
    return $action === 'edit' ? 'Session bearbeiten' : 'Neue Session';
  } ?>
<div class="page-head"><h1><?= e(GAMES[$game]['title']) ?></h1><?php game_tabs($game, 'sess') ?></div>
<div class="filters">
  <?php year_select($site, $years, $year, false) ?>
<?php if (is_admin()): ?>
  <a class="btn primary" href="<?= e(url(['site' => $site, 'action' => 'add'])) ?>"><?= icon('plus') ?>Session eintragen</a>
<?php endif ?>
</div>
<div class="split<?= $session ? ' has-detail' : '' ?>">
  <aside class="split-list">
    <ul class="linklist">
<?php $sessions = game_sessions($game, $year);
  foreach ($sessions as $s): ?>
      <li><a href="<?= e(url(['site' => $site, 'year' => $year, 'sid' => $s['sid']])) ?>"<?= (int)$s['sid'] === $sid ? ' aria-current="page"' : '' ?>><span><?= format_date($s['day']) ?></span><span><?= e($s['location']) ?><?php if (!empty($s['wkpn'])): ?> <abbr class="badge" title="Wild Kings Poker Night">WKPN</abbr><?php endif ?></span><small><?= (int)$s['players'] ?> Spieler</small></a></li>
<?php endforeach ?>
    </ul>
<?php if (!$sessions): ?><p class="empty">Keine Sessions in diesem Jahr.</p><?php endif ?>
  </aside>
  <div class="split-detail">
<?php if ($session): ?>
    <a class="back" href="<?= e(url(['site' => $site, 'year' => $year])) ?>"><?= icon('back') ?>Alle Sessions</a>
<?php session_detail($game, $session);
  else: ?>
    <p class="empty">Wähle eine Session aus der Liste.</p>
<?php endif ?>
  </div>
</div>
<?php
  return GAMES[$game]['title'] . ' Sessions';
}

function session_detail(string $game, array $session): void {
  $labels = RESULT_FIELDS[$game];
  $sid = (int)$session['sid']; ?>
<section class="card">
  <header class="card-head"><h2><?= format_date($session['day']) ?> · <?= e($session['location']) ?></h2></header>
<?php if ($game === 'sg'): ?>
  <p class="sub">Buy-In Fr. <?= num($session['buyin'], 2) ?><?= $session['wkpn'] ? ' · Wild Kings Poker Night' : '' ?></p>
<?php endif;
  if ((string)$session['comment'] !== ''): ?>  <p><?= e($session['comment']) ?></p>
<?php endif ?>
  <div class="table-wrap" tabindex="0" role="region" aria-label="Resultate"><table>
  <thead><tr><th class="n">Rang</th><th>Name</th><?php if ($game === 'sg'): ?><th>Team</th><?php endif;
  foreach ($labels as $field): ?><th class="n"><?= $field[0] ?></th><?php endforeach ?></tr></thead><tbody>
<?php foreach (session_results($game, $sid) as $i => $row): ?>
  <tr><td class="n rank"><?= $i + 1 ?></td><td><a href="<?= e(url(['site' => 'pl_stat', 'pid' => $row['pid']])) ?>"><?= e($row['pname']) ?></a></td>
<?php if ($game === 'sg'): ?><td><?= e($row['team']) ?></td><?php endif;
    foreach ($labels as $key => $field): ?><td class="n<?= neg_class($row[$key]) ?>"><?= $key === 'saldo' ? num($row[$key], 2) : num_auto($row[$key]) ?></td><?php endforeach ?></tr>
<?php endforeach ?>
  </tbody></table></div>
<?php if (is_admin()): ?>
  <div class="actions">
    <a class="btn" href="<?= e(url(['site' => $game . '_sess', 'action' => 'edit', 'sid' => $sid])) ?>">Bearbeiten</a>
    <?php delete_form(['site' => $game . '_sess', 'sid' => $sid], 'Löschen', 'Die Session wirklich löschen?') ?>
  </div>
<?php endif ?>
</section>
<?php }

// ---------- Eingabe ----------

function blank_session_input(string $game): array {
  $blank = ['pid' => ''] + array_fill_keys(array_keys(RESULT_FIELDS[$game]), '');
  return ['date' => date('Y-m-d'), 'location' => '', 'comment' => '', 'buyin' => '10', 'wkpn' => false,
    'rows' => array_fill(0, EMPTY_ROWS, $blank)];
}

function stored_session_input(string $game, array $session): array {
  $fields = array_flip(array_merge(['pid'], array_keys(RESULT_FIELDS[$game])));
  $rows = array_map(function ($row) use ($fields) { return array_intersect_key($row, $fields); }, session_results($game, (int)$session['sid']));
  return ['date' => $session['day'], 'location' => $session['location'], 'comment' => (string)$session['comment'],
    'buyin' => $session['buyin'] ?? '', 'wkpn' => !empty($session['wkpn']), 'rows' => $rows];
}

/** Liest beliebig viele Spielerzeilen; vollständig leere Zeilen fallen weg. */
function read_session_input(string $game): array {
  $input = [
    'date' => trim(param($_POST, 'date')),
    'location' => trim(param($_POST, 'location')),
    'comment' => trim(param($_POST, 'comment')),
    'buyin' => str_replace(',', '.', trim(param($_POST, 'buyin'))),
    'wkpn' => isset($_POST['wkpn']),
    'rows' => [],
  ];
  $posted = isset($_POST['rows']) && is_array($_POST['rows']) ? $_POST['rows'] : [];
  foreach ($posted as $raw) {
    if (!is_array($raw)) continue;
    $row = ['pid' => param($raw, 'pid')];
    foreach (RESULT_FIELDS[$game] as $key => $field) $row[$key] = str_replace(',', '.', trim(param($raw, $key)));
    if (implode('', $row) !== '') $input['rows'][] = $row;
  }
  return $input;
}

function validate_session(string $game, array $input): array {
  $errors = csrf_ok() ? [] : ['Die Sitzung wurde erneuert. Bitte nochmals speichern.'];
  $complete = param($_POST, 'complete') === '1';
  if (!$complete) $errors[] = 'Es wurden nicht alle Zeilen übertragen. Bitte die Liste prüfen.';
  if (!preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $input['date'], $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) $errors[] = 'Ungültiges Datum.';
  if ($input['location'] === '') $errors[] = 'Location fehlt.';
  if (mb_strlen($input['location'], 'UTF-8') > 20) $errors[] = 'Location ist zu lang (maximal 20 Zeichen).';
  if (mb_strlen($input['comment'], 'UTF-8') > 80) $errors[] = 'Kommentar ist zu lang (maximal 80 Zeichen).';
  if ($game === 'sg' && (!is_numeric($input['buyin']) || $input['buyin'] < 0)) $errors[] = 'Ungültiger Buy-In.';
  if (count($input['rows']) < 2) $errors[] = 'Mindestens zwei Spieler eintragen.';

  $names = array_column(db_all('SELECT pid, pname FROM players'), 'pname', 'pid');
  $seen = [];
  foreach ($input['rows'] as $i => $row) {
    $label = 'Zeile ' . ($i + 1);
    if (!isset($names[$row['pid']])) {
      $errors[] = $label . ': Spieler fehlt.';
    } else {
      $label .= ' (' . $names[$row['pid']] . ')';
      if (isset($seen[$row['pid']])) $errors[] = $label . ': Spieler ist mehrfach eingetragen.';
      $seen[$row['pid']] = true;
    }
    foreach (RESULT_FIELDS[$game] as $key => $field) {
      $value = $row[$key];
      if ($value === '' && !$field[3]) continue;
      if (!is_numeric($value) || ($field[1] !== null && ($value < $field[1] || ($field[2] && $value == $field[1])))) {
        $errors[] = $label . ': ' . $field[0] . ($value === '' ? ' fehlt.' : ' ist ungültig.');
      }
    }
  }
  return $errors;
}

/** Speichert und leitet weiter; liefert bei ungültigen Eingaben die Fehler. */
function save_session(string $game, int $sid, array $input): array {
  $errors = validate_session($game, $input);
  if ($errors) return $errors;

  $g = GAMES[$game];
  $values = ['sessdate' => $input['date'], 'location' => $input['location'], 'comment' => $input['comment']];
  if ($game === 'sg') $values += ['buyin' => $input['buyin'], 'wkpn' => $input['wkpn'] ? 1 : 0];
  $fields = array_keys(RESULT_FIELDS[$game]);

  db()->begin_transaction();
  try {
    if ($sid > 0) {
      db_run("UPDATE {$g['sessions']} SET " . implode(' = ?, ', array_keys($values)) . ' = ? WHERE sid = ?', array_merge(array_values($values), [$sid]));
      db_run("DELETE FROM {$g['data']} WHERE sid = ?", [$sid]);
    } else {
      db_run("INSERT INTO {$g['sessions']} (" . implode(', ', array_keys($values)) . ') VALUES (' . implode(', ', array_fill(0, count($values), '?')) . ')', array_values($values));
      $sid = (int)db()->insert_id;
    }
    // Alle Zeilen in einer Anweisung, damit auch MyISAM-Tabellen keine halben Listen erhalten.
    $params = [];
    foreach ($input['rows'] as $row) {
      array_push($params, $sid, $row['pid']);
      foreach ($fields as $key) $params[] = $row[$key] === '' ? 0 : $row[$key];
    }
    $marks = '(' . implode(', ', array_fill(0, count($fields) + 2, '?')) . ')';
    db_run("INSERT INTO {$g['data']} (sid, pid, " . implode(', ', $fields) . ') VALUES ' . implode(', ', array_fill(0, count($input['rows']), $marks)), $params);
    db()->commit();
  } catch (mysqli_sql_exception $ex) {
    db()->rollback();
    error_log((string)$ex);
    return ['Speichern fehlgeschlagen. Sind alle Werte im erlaubten Bereich?'];
  }
  flash('Session wurde gespeichert.');
  redirect(url(['site' => $game . '_sess', 'year' => substr($input['date'], 0, 4), 'sid' => $sid]));
  return [];
}

function delete_session(string $game, int $sid): void {
  $g = GAMES[$game];
  if (csrf_ok()) {
    db()->begin_transaction();
    db_run("DELETE FROM {$g['data']} WHERE sid = ?", [$sid]);
    db_run("DELETE FROM {$g['sessions']} WHERE sid = ?", [$sid]);
    db()->commit();
    flash('Session wurde gelöscht.');
  } else {
    flash('Die Session wurde nicht gelöscht. Bitte nochmals versuchen.');
  }
  redirect(url(['site' => $game . '_sess']));
}

function session_form(string $game, int $sid, array $input, array $errors): void {
  $fields = RESULT_FIELDS[$game];
  $players = db_all('SELECT pid, pname, pname_first, pname_last, status FROM players ORDER BY pname');
  $groups = ['Goldmember' => [], 'Weitere Spieler' => []];
  foreach ($players as $p) $groups[$p['status'] >= 2 ? 'Goldmember' : 'Weitere Spieler'][] = $p;

  $renderRow = function (string $index, array $row) use ($fields, $groups) { ?>
<div class="entry" data-row>
  <span class="entry-no" aria-hidden="true"></span>
  <div class="entry-player"><select name="rows[<?= $index ?>][pid]" data-player aria-label="Spieler"><option value="">Spieler wählen</option>
<?php foreach ($groups as $label => $list): if (!$list) continue; ?><optgroup label="<?= $label ?>">
<?php foreach ($list as $p): $realName = trim($p['pname_first'] . ' ' . $p['pname_last']); ?><option value="<?= (int)$p['pid'] ?>" data-nick="<?= e($p['pname']) ?>" data-name="<?= e($realName) ?>"<?= (string)$p['pid'] === (string)($row['pid'] ?? '') ? ' selected' : '' ?>><?= e($p['pname'] . ' – ' . $realName) ?></option>
<?php endforeach ?></optgroup><?php endforeach ?></select></div>
<?php foreach ($fields as $key => $field): ?>
  <label><span><?= $field[0] ?></span><input type="number" step="any" name="rows[<?= $index ?>][<?= $key ?>]" value="<?= e($row[$key] ?? '') ?>" data-field="<?= $key ?>"<?= $field[1] !== null ? ' min="' . $field[1] . '" inputmode="numeric"' : '' ?><?= $field[3] ? '' : ' placeholder="0"' ?>></label>
<?php endforeach ?>
  <button type="button" class="icon-btn small" data-remove aria-label="Spieler entfernen" title="Spieler entfernen"><?= icon('close') ?></button>
</div>
<?php }; ?>
<form class="form session-form" method="post" action="<?= e(url(['site' => $game . '_sess', 'sid' => $sid ?: null])) ?>" data-session-form>
  <h1><?= e(GAMES[$game]['title']) ?>: <?= $sid ? 'Session bearbeiten' : 'Neue Session' ?></h1>
  <?= csrf_field() ?>
  <?php error_list($errors) ?>
  <div class="card grid2">
    <label class="field"><span>Datum</span><input type="date" name="date" value="<?= e($input['date']) ?>" required></label>
    <label class="field"><span>Location</span><input name="location" value="<?= e($input['location']) ?>" maxlength="20" required></label>
<?php if ($game === 'sg'): ?>
    <label class="field"><span>Buy-In (Fr.)</span><input type="number" step="any" min="0" name="buyin" value="<?= e($input['buyin']) ?>" required></label>
    <label class="check"><input type="checkbox" name="wkpn"<?= $input['wkpn'] ? ' checked' : '' ?>> Wild Kings Poker Night</label>
<?php endif ?>
    <label class="field full"><span>Kommentar</span><input name="comment" value="<?= e($input['comment']) ?>" maxlength="80"></label>
  </div>
  <div class="card entries entries-<?= $game ?>">
    <header class="card-head"><h2>Spieler</h2><?php if ($game === 'sg'): ?><a href="ptscalc.php" target="_blank" rel="noopener">Punkterechner</a><?php endif ?></header>
    <div class="entry entry-head" aria-hidden="true"><span></span><span>Spieler</span><?php foreach ($fields as $field): ?><span><?= $field[0] ?></span><?php endforeach ?><span></span></div>
    <div data-rows>
<?php foreach (array_values($input['rows']) as $i => $row) $renderRow((string)$i, $row); ?>
    </div>
    <button type="button" class="btn" data-add><?= icon('plus') ?>Spieler hinzufügen</button>
  </div>
  <template data-template><?php $renderRow('__i__', []) ?></template>
  <input type="hidden" name="complete" value="1">
  <div class="savebar"><p data-summary aria-live="polite"></p><a class="btn" href="<?= e(url(['site' => $game . '_sess', 'sid' => $sid ?: null])) ?>">Abbrechen</a><button class="btn primary">Speichern</button></div>
</form>
<?php }
