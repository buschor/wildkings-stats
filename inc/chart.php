<?php

/** Runde Achsenwerte, die [min, max] umschliessen. */
function axis_ticks(float $min, float $max, int $count): array {
  $raw = ($max - $min) / $count;
  $power = pow(10, floor(log10($raw)));
  $step = 10 * $power;
  foreach ([1, 2, 5] as $factor) {
    if ($raw <= $factor * $power) {
      $step = $factor * $power;
      break;
    }
  }
  $ticks = [];
  for ($i = (int)floor($min / $step); $i <= (int)ceil($max / $step); $i++) $ticks[] = $i * $step;
  return $ticks;
}

/**
 * Verlaufsgrafik als SVG. Eingebettet kommen die Farben aus app.css, als eigene
 * Datei ($standalone) bringt die Grafik ihre Farben selbst mit: $theme 'light' oder
 * 'dark', sonst gemäss Systemeinstellung.
 */
function chart_svg(array $series, string $title, int $width, int $height, bool $standalone = false, string $theme = ''): string {
  $top = $standalone ? 48 : 14;
  $right = 16;
  $bottom = 30;
  $values = array_column($series, 'total');
  $ticks = axis_ticks(min(-10, min($values)), max(10, max($values)), $height < 260 ? 4 : 6);
  $labels = array_map('num_auto', $ticks);
  $left = 16 + 7 * max(array_map(function ($l) { return mb_strlen($l, 'UTF-8'); }, $labels));
  $low = $ticks[0];
  $high = end($ticks);
  $plotW = $width - $left - $right;
  $plotH = $height - $top - $bottom;
  $last = count($series) - 1;
  $x = function (int $i) use ($left, $plotW, $last) { return round($left + ($last > 0 ? $i * $plotW / $last : $plotW / 2), 1); };
  $y = function (float $v) use ($top, $plotH, $low, $high) { return round($top + ($high - $v) / ($high - $low) * $plotH, 1); };

  $points = [];
  $path = '';
  foreach ($series as $i => $p) {
    $points[] = [$x($i), $y($p['total']), format_date($p['day']), num_auto($p['total']), $p['value'] === null ? null : num_auto($p['value'])];
    $path .= ($i ? 'L' : 'M') . $x($i) . ' ' . $y($p['total']);
  }

  $svg = '<svg xmlns="http://www.w3.org/2000/svg" class="chart" viewBox="0 0 ' . $width . ' ' . $height . '" role="img" aria-label="' . e($title) . '"';
  if ($standalone) {
    $light = '.chart{--surface:#fff;--ink:#191919;--ink-2:#666;--grid:#e7e7e7;--zero:#999;--series:#257de0}';
    $dark = '.chart{--surface:#191919;--ink:#efefef;--ink-2:#9c9c9c;--grid:#303030;--zero:#777;--series:#338ced}';
    $svg .= ' width="' . $width . '" height="' . $height . '"><title>' . e($title) . '</title><style>'
      . ($theme === 'dark' ? $dark : $light) . ($theme === '' ? '@media(prefers-color-scheme:dark){' . $dark . '}' : '')
      . '.chart{font-family:system-ui,sans-serif}'
      . '.c-bg{fill:var(--surface)}.c-title{fill:var(--ink);font-size:16px;font-weight:600}.c-grid{stroke:var(--grid)}.c-zero{stroke:var(--zero)}'
      . '.c-label{fill:var(--ink-2);font-size:12px}.c-line{fill:none;stroke:var(--series);stroke-width:2;stroke-linejoin:round;stroke-linecap:round}'
      . '.c-dot{fill:var(--series);stroke:var(--surface);stroke-width:2}</style>'
      . '<rect class="c-bg" width="100%" height="100%"/><text class="c-title" x="16" y="28">' . e($title) . '</text>';
  } else {
    $svg .= ' tabindex="0" data-points="' . e(json_encode($points)) . '">';
  }

  foreach ($ticks as $i => $tick) {
    $ty = $y($tick);
    $svg .= '<line class="' . ($tick == 0 ? 'c-zero' : 'c-grid') . '" x1="' . $left . '" x2="' . ($width - $right) . '" y1="' . $ty . '" y2="' . $ty . '"/>'
      . '<text class="c-label" x="' . ($left - 8) . '" y="' . ($ty + 4) . '" text-anchor="end">' . $labels[$i] . '</text>';
  }

  $marks = min($last, max(1, (int)floor($plotW / 140)));
  for ($k = 0; $k <= $marks; $k++) {
    $i = $marks > 0 ? (int)round($k * $last / $marks) : 0;
    $anchor = $last === 0 ? 'middle' : ($k === 0 ? 'start' : ($k === $marks ? 'end' : 'middle'));
    $svg .= '<text class="c-label" x="' . $x($i) . '" y="' . ($height - 8) . '" text-anchor="' . $anchor . '">' . format_date($series[$i]['day']) . '</text>';
  }

  $svg .= '<path class="c-line" d="' . $path . '"/>'
    . '<circle class="c-dot" cx="' . $x($last) . '" cy="' . $y($series[$last]['total']) . '" r="5"/>';
  if (!$standalone) $svg .= '<g class="c-hover" hidden><line class="c-cross" y1="' . $top . '" y2="' . ($height - $bottom) . '"/><circle class="c-dot" r="5"/></g>';
  return $svg . '</svg>';
}

function chart_title(string $game, array $player, int $year, int $part): string {
  return $player['pname'] . ' – ' . ($game === 'mh' ? "Saldo Monday Hold'em" : 'Turnierpunkte') . ', '
    . ($year === ALL_YEARS ? 'alle Jahre' : period_label($year, $part));
}

/** Grafik in zwei Grössen (Desktop/Mobile), damit die Beschriftung lesbar bleibt. */
function chart_block(string $game, array $player, int $year, int $part): string {
  $series = player_series($game, (int)$player['pid'], $year, $part);
  if (!array_filter($series, function ($p) { return $p['value'] !== null; })) return '<p class="empty">Keine Resultate in diesem Zeitraum.</p>';
  $title = chart_title($game, $player, $year, $part);
  $href = 'graph.php?' . http_build_query(['pid' => $player['pid'], 'typ' => GAMES[$game]['chart'], 'year' => $year, 'part' => $part]);
  return '<figure class="chart-box"><figcaption>' . ($game === 'mh' ? 'Saldo' : 'Punkte') . ' kumuliert'
    . '<a href="' . e($href) . '" target="_blank" rel="noopener">Als SVG öffnen</a></figcaption>'
    . '<div class="chart-wide">' . chart_svg($series, $title, 720, 300) . '</div>'
    . '<div class="chart-narrow">' . chart_svg($series, $title, 350, 230) . '</div></figure>';
}
