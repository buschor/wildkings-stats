<?php

function totals_page(string $game): string {
  $site = $game . '_stat';
  $columns = total_columns($game);
  $years = game_years($game);
  $year = resolve_year((int)param($_GET, 'year'), $years);
  $part = (int)param($_GET, 'part');
  if (!isset(PARTS[$part]) || $year === ALL_YEARS) $part = 0;
  $filter = max(0, min(2, (int)param($_GET, 'pl')));
  $sort = param($_GET, 'sort');
  if (!isset($columns[$sort])) $sort = GAMES[$game]['order'];
  $dir = param($_GET, 'dir');
  $asc = $dir === '' ? $columns[$sort][2] : $dir === 'asc';

  $link = function (array $change) use ($site, $year, $part, $filter, $sort, $dir) {
    return e(url(array_merge(['site' => $site, 'year' => $year, 'part' => $part ?: null, 'pl' => $filter ?: null, 'sort' => $sort, 'dir' => $dir], $change)));
  };
  $rows = game_totals($game, $year, $part, $filter, $sort, $asc); ?>
<div class="page-head"><h1><?= e(GAMES[$game]['title']) ?></h1><?php game_tabs($game, 'stat') ?></div>
<div id="stats">
<div class="filters">
  <?php year_select($site, $years, $year, true, ['pl' => $filter, 'sort' => $sort, 'dir' => $dir]) ?>
<?php if ($year !== ALL_YEARS): ?>
  <form method="get" action="main.php" class="inline" data-autosubmit>
    <input type="hidden" name="site" value="<?= $site ?>"><input type="hidden" name="year" value="<?= $year ?>">
    <input type="hidden" name="pl" value="<?= $filter ?>"><input type="hidden" name="sort" value="<?= $sort ?>"><input type="hidden" name="dir" value="<?= e($dir) ?>">
    <label class="field-inline"><span>Zeitraum</span><select name="part">
<?php foreach (PARTS as $key => $label): ?>      <option value="<?= $key ?>"<?= $key === $part ? ' selected' : '' ?>><?= $label ?></option>
<?php endforeach ?>
    </select></label>
    <noscript><button class="btn">Anzeigen</button></noscript>
  </form>
<?php endif ?>
  <nav class="segmented" aria-label="Spieler filtern">
<?php foreach (['Alle', 'Member', 'Goldmember'] as $key => $label): ?>
    <a data-swap href="<?= $link(['pl' => $key ?: null]) ?>"<?= $key === $filter ? ' aria-current="true"' : '' ?>><?= $label ?></a>
<?php endforeach ?>
  </nav>
</div>
<h2><?= e(period_label($year, $part)) ?></h2>
<?php if (!$rows): ?>
<p class="empty">Keine Resultate in diesem Zeitraum.</p>
<?php else: ?>
<div class="table-wrap" tabindex="0" role="region" aria-label="Gesamttabelle">
<table class="stats">
<thead><tr><th class="n">#</th>
<?php foreach ($columns as $key => $col):
      $active = $key === $sort;
      $next = $active ? ($asc ? 'desc' : 'asc') : null; ?>
<th scope="col" class="<?= $key === 'name' ? 'name' : ($col[3] === null ? '' : 'n') ?>"<?= $active ? ' aria-sort="' . ($asc ? 'ascending' : 'descending') . '"' : '' ?>><a data-swap href="<?= $link(['sort' => $key, 'dir' => $next]) ?>"><?= e($col[0]) ?></a></th>
<?php endforeach ?></tr></thead>
<tbody>
<?php foreach ($rows as $i => $row):
      $query = ['pid' => $row['pid'], 'typ' => $game, 'year' => $year, 'part' => $part]; ?>
<tr><td class="n rank"><?= $i + 1 ?></td>
<?php foreach ($columns as $key => $col):
        if ($key === 'name'): ?>
<th scope="row" class="name<?= $row['status'] >= 2 ? ' gold' : '' ?>"><a href="<?= e(url(['site' => 'pl_stat', 'pid' => $row['pid']])) ?>" data-quick="<?= e(url(['site' => 'pl_quick'] + $query)) ?>"><?= e($row['pname']) ?></a></th>
<?php elseif ($col[3] === null): ?>
<td><?= e($row[$key]) ?></td>
<?php else: ?>
<td class="n<?= neg_class($row[$key]) ?><?= $key === $sort ? ' sorted' : '' ?>"><?= num($row[$key], $col[3]) . ($row[$key] === null ? '' : $col[4]) ?></td>
<?php endif;
      endforeach ?>
</tr>
<?php endforeach ?>
</tbody></table></div>
<p class="hint">Auf einen Namen tippen für Verlauf und Grafik. Auf eine Zeile tippen, um sie zu markieren.</p>
<?php endif ?>
</div>
<?php
  return GAMES[$game]['title'] . ' ' . period_label($year, $part);
}
