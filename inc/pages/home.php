<?php

function home_page(): string {
  $user = current_user(); ?>
<h1>Hallo <?= e($user['pname_first'] !== '' ? $user['pname_first'] : $user['pname']) ?></h1>
<div class="cols">
<?php foreach (GAMES as $game => $g):
    $year = resolve_year(0, game_years($game));
    $key = $g['order'];
    $rows = array_slice(game_totals($game, $year, 0, 0, $key, false), 0, 5);
    $sessions = array_slice(game_sessions($game, $year), 0, 4); ?>
  <section class="card">
    <header class="card-head"><h2><?= e($g['title']) ?> <?= $year ?></h2><a href="<?= e(url(['site' => $game . '_stat'])) ?>">Ganze Tabelle</a></header>
<?php if (!$rows): ?>
    <p class="empty">Noch keine Resultate.</p>
<?php else: ?>
    <ol class="leaders">
<?php foreach ($rows as $row): ?>
      <li><a href="<?= e(url(['site' => 'pl_stat', 'pid' => $row['pid']])) ?>"><?= e($row['pname']) ?></a><span class="n<?= neg_class($row[$key]) ?>"><?= $game === 'mh' ? num($row[$key], 2) : num($row[$key]) . ' Pkt.' ?></span></li>
<?php endforeach ?>
    </ol>
    <h3>Letzte Sessions</h3>
    <ul class="linklist">
<?php foreach ($sessions as $s): ?>
      <li><a href="<?= e(url(['site' => $game . '_sess', 'year' => $year, 'sid' => $s['sid']])) ?>"><span><?= format_date($s['day']) ?></span><span><?= e($s['location']) ?></span><small><?= (int)$s['players'] ?> Spieler</small></a></li>
<?php endforeach ?>
    </ul>
<?php endif;
    if (is_admin()): ?>
    <a class="btn" href="<?= e(url(['site' => $game . '_sess', 'action' => 'add'])) ?>"><?= icon('plus') ?>Session eintragen</a>
<?php endif ?>
  </section>
<?php endforeach ?>
</div>
<?php
  return 'Übersicht';
}
