<?php

const ALL_YEARS = 9999;

const GAMES = [
  'mh' => ['title' => "Monday Hold'em", 'sessions' => 'mh_sessions', 'data' => 'mh_sessdata', 'chart' => 'gm', 'order' => 'saldo'],
  'sg' => ['title' => 'Turniere', 'sessions' => 'sg_sessions', 'data' => 'sg_sessdata', 'chart' => 'gs', 'order' => 'points'],
];

const PARTS = [
  0 => 'Ganzes Jahr', 5 => '1. Semester', 6 => '2. Semester',
  1 => '1. Quartal', 2 => '2. Quartal', 3 => '3. Quartal', 4 => '4. Quartal',
];

const STATUS_NAMES = [0 => 'Mitspieler', 1 => 'Wild Kings Member', 2 => 'WK Goldmember', 3 => 'Administrator'];

/** SQL-Bedingung (inkl. "AND") und Parameter für Jahr und Quartal/Semester. */
function period_where(int $year, int $part): array {
  if ($year === ALL_YEARS) return ['', []];
  $months = [0 => [1, 12], 1 => [1, 3], 2 => [4, 6], 3 => [7, 9], 4 => [10, 12], 5 => [1, 6], 6 => [7, 12]][$part];
  $from = sprintf('%04d-%02d-01', $year, $months[0]);
  $to = $months[1] === 12 ? sprintf('%04d-01-01', $year + 1) : sprintf('%04d-%02d-01', $year, $months[1] + 1);
  return [' AND se.sessdate >= ? AND se.sessdate < ?', [$from, $to]];
}

function period_label(int $year, int $part): string {
  if ($year === ALL_YEARS) return 'Ewige Tabelle';
  return $year . ($part > 0 ? ' · ' . PARTS[$part] : '');
}

function game_years(string $game): array {
  $rows = db_all('SELECT DISTINCT YEAR(sessdate) y FROM ' . GAMES[$game]['sessions'] . ' ORDER BY y DESC');
  return array_map('intval', array_column($rows, 'y'));
}

/** Gewünschtes Jahr, sonst das aktuelle bzw. das letzte mit Daten. */
function resolve_year(int $requested, array $years): int {
  if ($requested > 2000 && $requested <= ALL_YEARS) return $requested;
  $current = (int)date('Y');
  return !$years || in_array($current, $years, true) ? $current : $years[0];
}

/**
 * Spalten der Gesamttabellen: Titel, SQL-Ausdruck, aufsteigend als Standard,
 * Nachkommastellen (null = Text) und Einheit.
 */
function total_columns(string $game): array {
  if ($game === 'mh') {
    return [
      'name' => ['Name', 'pl.pname', true, null, ''],
      'sessions' => ['Sessions', 'COUNT(*)', false, 0, ''],
      'saldo' => ['Saldo', 'SUM(sd.saldo)', false, 2, ''],
      'handswon' => ['Hands Won', 'SUM(sd.handswon)', false, 0, ''],
      'buyins' => ["Buy-In's", 'SUM(sd.buyins)', false, 0, ''],
      'plays' => ['Plays', 'SUM(sd.plays)', false, 0, ''],
      'penalty' => ['Penalty', 'SUM(sd.penalty)', true, 2, ''],
      'saldohand' => ['ø $/Hand', 'SUM(sd.saldo)/NULLIF(SUM(sd.handswon),0)', false, 2, ''],
      'dwonh' => ['% Won H.', 'SUM(sd.handswon)/NULLIF(SUM(sd.plays),0)*100', false, 2, '%'],
      'buysess' => ['Buy-In/Sess.', 'SUM(sd.buyins)/COUNT(*)', false, 2, ''],
      'saldosess' => ['ø $/Sess.', 'SUM(sd.saldo)/COUNT(*)', false, 2, ''],
      'maxsaldo' => ['High Win', 'MAX(sd.saldo)', false, 2, ''],
      'minsaldo' => ['High Lost', 'MIN(sd.saldo)', true, 2, ''],
      'daywins' => ['Day Wins', null, false, 0, ''],
    ];
  }
  return [
    'name' => ['Name', 'pl.pname', true, null, ''],
    'team' => ['Team', 'pl.team', true, null, ''],
    'sessions' => ['Turniere', 'COUNT(*)', false, 0, ''],
    'points' => ['Punkte', 'SUM(sd.points)', false, 0, ''],
    'sesspoints' => ['ø Punkte', 'SUM(sd.points)/COUNT(*)', false, 1, ''],
    'wkpnpts' => ['WKPN-Pkt.', 'SUM(IF(se.wkpn = 1, sd.points, 0))', false, 0, ''],
    'wsoppts' => ['WSOP-Pkt.', 'SUM(IF(se.wkpn = 1, 0, sd.points))', false, 0, ''],
    'itm' => ['ITM', 'SUM(IF(sd.saldo > 0, 1, 0))', false, 0, ''],
    'saldo' => ['Preisgeld', 'SUM(sd.saldo)', false, 2, ''],
    'buyin' => ['Davon Buy-In', 'SUM(se.buyin)', false, 2, ''],
    'netto' => ['Netto', 'SUM(sd.saldo) - SUM(se.buyin)', false, 2, ''],
  ];
}

/** Gesamttabelle. $sort muss ein Schlüssel aus total_columns() sein. */
function game_totals(string $game, int $year, int $part, int $minStatus, string $sort, bool $asc): array {
  $g = GAMES[$game];
  [$where, $params] = period_where($year, $part);
  $select = [];
  foreach (total_columns($game) as $key => $col) {
    if ($col[3] !== null && $col[1] !== null) $select[] = $col[1] . ' AS ' . $key;
  }
  $direction = $asc ? 'ASC' : 'DESC';
  $order = [
    'name' => "pl.pname $direction",
    'team' => "pl.team $direction",
    'daywins' => GAMES[$game]['order'] . ' DESC',
  ][$sort] ?? "`$sort` $direction";

  $rows = db_all('SELECT pl.pid, pl.pname, pl.pname_first, pl.pname_last, pl.team, pl.status, ' . implode(', ', $select)
    . " FROM players pl JOIN {$g['data']} sd ON pl.pid = sd.pid JOIN {$g['sessions']} se ON sd.sid = se.sid"
    . ' WHERE pl.status >= ?' . $where
    . ' GROUP BY pl.pid, pl.pname, pl.pname_first, pl.pname_last, pl.team, pl.status'
    . " ORDER BY $order, pl.pname", array_merge([$minStatus], $params));

  if ($game === 'mh') {
    $wins = day_wins($year, $part);
    foreach ($rows as &$row) $row['daywins'] = $wins[$row['pid']] ?? 0;
    unset($row);
    if ($sort === 'daywins') {
      usort($rows, function ($a, $b) use ($asc) {
        return $asc ? $a['daywins'] <=> $b['daywins'] : $b['daywins'] <=> $a['daywins'];
      });
    }
  }
  return $rows;
}

/** Anzahl gewonnener Sessions (höchster Saldo) pro Spieler. */
function day_wins(int $year, int $part): array {
  [$where, $params] = period_where($year, $part);
  $rows = db_all('SELECT sd.sid, sd.pid FROM mh_sessdata sd JOIN mh_sessions se ON sd.sid = se.sid WHERE 1 = 1' . $where
    . ' ORDER BY sd.sid, sd.saldo DESC, sd.pid', $params);
  $wins = [];
  $last = null;
  foreach ($rows as $row) {
    if ($row['sid'] !== $last) $wins[$row['pid']] = ($wins[$row['pid']] ?? 0) + 1;
    $last = $row['sid'];
  }
  return $wins;
}

function game_sessions(string $game, int $year): array {
  $g = GAMES[$game];
  [$where, $params] = period_where($year, 0);
  return db_all("SELECT se.*, DATE_FORMAT(se.sessdate, '%Y-%m-%d') day, "
    . "(SELECT COUNT(*) FROM {$g['data']} sd WHERE sd.sid = se.sid) players "
    . "FROM {$g['sessions']} se WHERE 1 = 1" . $where . ' ORDER BY se.sessdate DESC, se.sid DESC', $params);
}

function game_session(string $game, int $sid): ?array {
  return db_row("SELECT se.*, DATE_FORMAT(se.sessdate, '%Y-%m-%d') day FROM " . GAMES[$game]['sessions'] . ' se WHERE se.sid = ?', [$sid]);
}

function session_results(string $game, int $sid): array {
  $g = GAMES[$game];
  return db_all("SELECT sd.*, pl.pname, pl.pname_first, pl.pname_last, pl.team FROM {$g['data']} sd "
    . "JOIN players pl ON sd.pid = pl.pid WHERE sd.sid = ? ORDER BY sd.{$g['order']} DESC, sd.pid", [$sid]);
}

function player_history(string $game, int $pid, int $year, int $part): array {
  $g = GAMES[$game];
  [$where, $params] = period_where($year, $part);
  $rank = $game === 'sg'
    ? ', (SELECT COUNT(*) FROM sg_sessdata x WHERE x.sid = sd.sid) players'
      . ', (SELECT COUNT(*) + 1 FROM sg_sessdata x WHERE x.sid = sd.sid AND (x.points > sd.points OR (x.points = sd.points AND x.pid < sd.pid))) place'
    : '';
  return db_all("SELECT sd.*, DATE_FORMAT(se.sessdate, '%Y-%m-%d') day" . $rank
    . " FROM {$g['data']} sd JOIN {$g['sessions']} se ON sd.sid = se.sid WHERE sd.pid = ?" . $where
    . ' ORDER BY se.sessdate DESC, se.sid DESC', array_merge([$pid], $params));
}

/** Kumulierter Verlauf über alle Sessions des Zeitraums; Abwesenheit lässt den Stand gleich. */
function player_series(string $game, int $pid, int $year, int $part): array {
  $g = GAMES[$game];
  [$where, $params] = period_where($year, $part);
  $rows = db_all("SELECT DATE_FORMAT(se.sessdate, '%Y-%m-%d') day, sd.{$g['order']} value FROM {$g['sessions']} se "
    . "LEFT JOIN {$g['data']} sd ON se.sid = sd.sid AND sd.pid = ? WHERE 1 = 1" . $where
    . ' ORDER BY se.sessdate, se.sid', array_merge([$pid], $params));
  $total = 0.0;
  $series = [];
  foreach ($rows as $row) {
    $total += (float)$row['value'];
    $series[] = ['day' => $row['day'], 'total' => round($total, 2), 'value' => $row['value'] === null ? null : (float)$row['value']];
  }
  return $series;
}

function find_player(int $pid): ?array {
  return db_row('SELECT pid, pname, pname_first, pname_last, team, status, UNIX_TIMESTAMP(last_login) lastlog FROM players WHERE pid = ?', [$pid]);
}

function player_session_count(int $pid): int {
  return (int)db_value('SELECT (SELECT COUNT(*) FROM mh_sessdata WHERE pid = ?) + (SELECT COUNT(*) FROM sg_sessdata WHERE pid = ?)', [$pid, $pid]);
}
