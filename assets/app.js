'use strict';

// ---------- Dark Mode ----------
document.addEventListener('click', (ev) => {
  if (!ev.target.closest('[data-theme-toggle]')) return;
  const root = document.documentElement;
  const current = root.dataset.theme || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
  root.dataset.theme = current === 'dark' ? 'light' : 'dark';
  try { localStorage.setItem('wk-theme', root.dataset.theme); } catch (e) { /* gilt nur für diese Seite */ }
});

// SVG-Dateien im gewählten Modus öffnen
document.addEventListener('click', (ev) => {
  const link = ev.target.closest('a[href*="graph.php?"]');
  const theme = document.documentElement.dataset.theme;
  if (!link || !theme) return;
  const url = new URL(link.href);
  url.searchParams.set('theme', theme);
  link.href = url.pathname + url.search;
}, true);

// ---------- Kleine Helfer ----------
document.querySelectorAll('[data-reveal]').forEach((button) => {
  const input = button.previousElementSibling;
  button.hidden = false;
  button.addEventListener('click', () => {
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    button.textContent = show ? 'Verbergen' : 'Anzeigen';
    button.setAttribute('aria-pressed', show);
  });
});

document.addEventListener('submit', (ev) => {
  const question = ev.target.dataset.confirm;
  if (question && !confirm(question)) ev.preventDefault();
});

document.addEventListener('change', (ev) => {
  const form = ev.target.closest('[data-autosubmit]');
  if (form) form.submit();
});

document.querySelectorAll('[data-filter]').forEach((input) => {
  const items = document.querySelectorAll(input.dataset.filter + ' li');
  input.addEventListener('input', () => {
    const term = input.value.trim().toLowerCase();
    items.forEach((li) => { li.hidden = !li.textContent.toLowerCase().includes(term); });
  });
});

async function load(url) {
  const res = await fetch(url);
  if (res.redirected) { location.href = res.url; throw new Error('abgemeldet'); }
  if (!res.ok) throw new Error(res.status);
  return res.text();
}

// ---------- Gesamttabelle: Sortieren, Filtern, Markieren, Dialog ----------
document.addEventListener('click', async (ev) => {
  if (ev.defaultPrevented || ev.ctrlKey || ev.metaKey || ev.shiftKey) return;

  const swap = ev.target.closest('a[data-swap]');
  if (swap) {
    ev.preventDefault();
    const left = document.querySelector('#stats .table-wrap')?.scrollLeft || 0;
    try {
      const doc = new DOMParser().parseFromString(await load(swap.href), 'text/html');
      document.getElementById('stats').replaceWith(doc.getElementById('stats'));
      history.replaceState(null, '', swap.href);
      const wrap = document.querySelector('#stats .table-wrap');
      if (wrap) wrap.scrollLeft = left;
    } catch (e) { location.href = swap.href; }
    return;
  }

  const quick = ev.target.closest('a[data-quick]');
  if (quick) {
    ev.preventDefault();
    try {
      const html = await load(quick.dataset.quick);
      document.getElementById('quick-body').innerHTML = html;
      const dialog = document.getElementById('quick');
      if (!dialog.open) dialog.showModal();
      dialog.scrollTop = 0;
    } catch (e) { location.href = quick.href; }
    return;
  }

  const dialog = document.getElementById('quick');
  if (ev.target.closest('[data-close]') || ev.target === dialog) { dialog.close(); return; }

  const row = ev.target.closest('table.stats tbody tr');
  if (row && !ev.target.closest('a')) row.classList.toggle('marked');
});

// ---------- Grafik: Fadenkreuz mit Werten ----------
const tip = document.createElement('div');
tip.className = 'tip';
tip.hidden = true;

function showPoint(svg, index) {
  const points = svg.pointsCache || (svg.pointsCache = JSON.parse(svg.dataset.points));
  index = Math.max(0, Math.min(points.length - 1, index));
  svg.activePoint = index;
  const [x, y, day, total, value] = points[index];
  const hover = svg.querySelector('.c-hover');
  hover.removeAttribute('hidden');
  const line = hover.querySelector('line');
  line.setAttribute('x1', x);
  line.setAttribute('x2', x);
  hover.querySelector('circle').setAttribute('cx', x);
  hover.querySelector('circle').setAttribute('cy', y);

  const box = svg.parentElement;
  box.append(tip);
  tip.replaceChildren();
  const strong = document.createElement('strong');
  strong.textContent = total;
  tip.append(strong, day, document.createElement('br'), value === null ? 'nicht dabei' : 'Session: ' + value);
  tip.hidden = false;
  const scale = svg.clientWidth / svg.viewBox.baseVal.width;
  const left = x * scale + (x * scale > box.clientWidth / 2 ? -tip.offsetWidth - 12 : 12);
  tip.style.left = Math.max(0, left) + 'px';
  tip.style.top = '8px';
}

function hidePoint(svg) {
  svg.querySelector('.c-hover').setAttribute('hidden', '');
  svg.activePoint = undefined;
  tip.hidden = true;
}

for (const type of ['pointermove', 'pointerdown']) {
  document.addEventListener(type, (ev) => {
    const svg = ev.target.closest?.('svg.chart');
    if (!svg) return;
    const points = svg.pointsCache || (svg.pointsCache = JSON.parse(svg.dataset.points));
    const rect = svg.getBoundingClientRect();
    const x = (ev.clientX - rect.left) * svg.viewBox.baseVal.width / rect.width;
    let best = 0;
    points.forEach((p, i) => { if (Math.abs(p[0] - x) < Math.abs(points[best][0] - x)) best = i; });
    showPoint(svg, best);
  });
}
document.addEventListener('pointerout', (ev) => {
  const svg = ev.target.closest?.('svg.chart');
  if (svg && !svg.contains(ev.relatedTarget)) hidePoint(svg);
});
document.addEventListener('focusout', (ev) => { if (ev.target.matches?.('svg.chart')) hidePoint(ev.target); });
document.addEventListener('keydown', (ev) => {
  if (!ev.target.matches?.('svg.chart')) return;
  const step = { ArrowLeft: -1, ArrowRight: 1 }[ev.key];
  if (!step) return;
  ev.preventDefault();
  const last = JSON.parse(ev.target.dataset.points).length;
  showPoint(ev.target, (ev.target.activePoint ?? last) + step);
});

// ---------- Spielerauswahl mit Suche ----------
// Das <select> bleibt als Träger des Werts im Formular, bedient wird der Knopf mit Liste.
const picker = (() => {
  const panel = document.createElement('div');
  panel.className = 'picker';
  const search = document.createElement('input');
  search.type = 'search';
  search.placeholder = 'Spieler suchen';
  search.autocomplete = 'off';
  search.setAttribute('role', 'combobox');
  search.setAttribute('aria-label', 'Spieler suchen');
  search.setAttribute('aria-expanded', 'true');
  search.setAttribute('aria-controls', 'picker-list');
  const list = document.createElement('ul');
  list.id = 'picker-list';
  list.setAttribute('role', 'listbox');
  panel.append(search, list);
  let select = null;
  let button = null;
  let active = null;

  function label(target, option) {
    const nick = document.createElement('span');
    nick.className = 'pick-nick';
    nick.textContent = option.dataset.nick;
    const name = document.createElement('span');
    name.className = 'pick-name';
    name.textContent = option.dataset.name;
    target.replaceChildren(nick, name);
  }

  function setActive(item) {
    active?.classList.remove('active');
    active = item || null;
    active?.classList.add('active');
    active?.scrollIntoView({ block: 'nearest' });
    if (active) search.setAttribute('aria-activedescendant', active.id);
    else search.removeAttribute('aria-activedescendant');
  }

  function render() {
    const terms = search.value.trim().toLowerCase().split(/\s+/);
    list.replaceChildren();
    for (const group of select.querySelectorAll('optgroup')) {
      const options = [...group.children].filter((o) => {
        const text = (o.dataset.nick + ' ' + o.dataset.name).toLowerCase();
        return terms.every((t) => text.includes(t));
      });
      if (!options.length) continue;
      const head = document.createElement('li');
      head.className = 'group';
      head.setAttribute('role', 'presentation');
      head.textContent = group.label;
      list.append(head);
      for (const option of options) {
        const item = document.createElement('li');
        item.id = 'pick-' + option.value;
        item.setAttribute('role', 'option');
        item.setAttribute('aria-selected', option.selected);
        item.dataset.value = option.value;
        if (option.disabled) {
          item.setAttribute('aria-disabled', 'true');
          item.title = 'Bereits eingetragen';
        }
        label(item, option);
        list.append(item);
      }
    }
    if (!list.children.length) {
      const none = document.createElement('li');
      none.className = 'group';
      none.textContent = 'Kein Spieler gefunden';
      list.append(none);
    }
    const free = '[role=option]:not([aria-disabled])';
    setActive((!search.value && list.querySelector('[aria-selected=true]')) || list.querySelector(free));
  }

  function open(target, text = '') {
    close();
    button = target;
    select = button.previousElementSibling;
    button.setAttribute('aria-expanded', 'true');
    button.after(panel);
    search.value = text;
    const rect = button.getBoundingClientRect();
    const below = innerHeight - rect.bottom - 90; // Platz für die Speichern-Leiste
    const above = rect.top - 70;
    panel.classList.toggle('above', below < 260 && above > below);
    panel.style.maxHeight = Math.max(200, Math.min(360, Math.max(below, above))) + 'px';
    render();
    search.focus({ preventScroll: true });
  }

  function close() {
    if (!button) return;
    button.setAttribute('aria-expanded', 'false');
    button = select = null;
    panel.remove();
  }

  function choose(item) {
    if (!item || item.hasAttribute('aria-disabled')) return;
    const field = select;
    field.value = item.dataset.value;
    close();
    field.dispatchEvent(new Event('input', { bubbles: true }));
    field.dispatchEvent(new Event('change', { bubbles: true }));
    field.closest('[data-row]').querySelector('input[data-field]').focus();
  }

  search.addEventListener('input', (ev) => { ev.stopPropagation(); render(); });
  search.addEventListener('keydown', (ev) => {
    if (ev.key === 'ArrowDown' || ev.key === 'ArrowUp') {
      const items = [...list.querySelectorAll('[role=option]:not([aria-disabled])')];
      const next = items.indexOf(active) + (ev.key === 'ArrowDown' ? 1 : -1);
      if (items[next]) setActive(items[next]);
    } else if (ev.key === 'Enter') {
      choose(active);
    } else if (ev.key === 'Escape') {
      const back = button;
      close();
      back.focus();
    } else {
      return;
    }
    ev.preventDefault();
  });
  list.addEventListener('pointerdown', (ev) => { if (ev.pointerType === 'mouse') ev.preventDefault(); });
  list.addEventListener('click', (ev) => choose(ev.target.closest('[role=option]')));
  document.addEventListener('pointerdown', (ev) => {
    if (button && !panel.contains(ev.target) && !button.contains(ev.target)) close();
  });
  panel.addEventListener('focusout', (ev) => {
    if (ev.relatedTarget && !panel.contains(ev.relatedTarget) && ev.relatedTarget !== button) close();
  });

  return {
    /** Ersetzt die sichtbare Bedienung eines <select>. */
    attach(field) {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'pick-btn';
      btn.setAttribute('aria-haspopup', 'listbox');
      btn.setAttribute('aria-expanded', 'false');
      field.hidden = true;
      field.after(btn);
      btn.addEventListener('click', () => { if (button === btn) close(); else open(btn); });
      btn.addEventListener('keydown', (ev) => {
        const typed = ev.key.length === 1 && ev.key !== ' ' && !ev.ctrlKey && !ev.metaKey && !ev.altKey;
        if (!typed && ev.key !== 'ArrowDown') return;
        ev.preventDefault();
        open(btn, typed ? ev.key : '');
      });
    },
    /** Zeigt den aktuellen Wert des <select> im Knopf an. */
    sync(field) {
      const btn = field.nextElementSibling;
      const option = field.selectedOptions[0];
      const chosen = Boolean(option && option.value);
      btn.classList.toggle('placeholder', !chosen);
      if (chosen) { label(btn, option); btn.classList.remove('invalid'); } else btn.textContent = 'Spieler wählen';
    },
  };
})();

// ---------- Resultate erfassen: beliebig viele Spieler ----------
document.querySelectorAll('[data-session-form]').forEach((form) => {
  const list = form.querySelector('[data-rows]');
  const template = form.querySelector('[data-template]');
  const summary = form.querySelector('[data-summary]');
  let next = list.children.length;
  let dirty = false;

  const rows = () => [...list.children];
  const isEmpty = (row) => [...row.querySelectorAll('select, input[data-field]')].every((f) => f.value === '');

  function addRow() {
    const holder = document.createElement('div');
    holder.innerHTML = template.innerHTML.replaceAll('__i__', next++);
    const row = holder.firstElementChild;
    list.append(row);
    picker.attach(row.querySelector('[data-player]'));
    return row;
  }

  function refresh() {
    const selects = [...list.querySelectorAll('[data-player]')];
    const used = new Set(selects.map((s) => s.value).filter(Boolean));
    selects.forEach((select) => {
      for (const option of select.options) option.disabled = option.value !== select.value && used.has(option.value);
    });
    const filled = rows().filter((row) => !isEmpty(row));
    rows().forEach((row, i) => {
      row.querySelector('.entry-no').textContent = i + 1;
      const active = filled.includes(row);
      picker.sync(row.querySelector('[data-player]'));
      row.querySelectorAll('input[data-field]').forEach((input) => { input.required = active && !input.placeholder; });
    });
    const total = filled.reduce((sum, row) => sum + (parseFloat(row.querySelector('[data-field=saldo]').value) || 0), 0);
    const label = list.querySelector('[data-field=points]') ? 'Preisgeld' : 'Summe Saldo';
    summary.textContent = `${used.size} Spieler · ${label} ${total.toFixed(2).replace('-', '−')}`;
  }

  form.addEventListener('input', () => { dirty = true; refresh(); });
  form.addEventListener('change', (ev) => {
    // Sobald die letzte Zeile benutzt wird, steht die nächste bereit.
    if (ev.target.matches('[data-player]') && ev.target.value && !isEmpty(list.lastElementChild)) { addRow(); refresh(); }
  });
  form.addEventListener('click', (ev) => {
    if (ev.target.closest('[data-add]')) {
      const row = addRow();
      refresh();
      row.querySelector('.pick-btn').focus();
    } else if (ev.target.closest('[data-remove]')) {
      ev.target.closest('[data-row]').remove();
      if (!list.children.length) addRow();
      dirty = true;
      refresh();
    }
  });
  form.addEventListener('submit', (ev) => {
    const missing = rows().filter((row) => !isEmpty(row) && !row.querySelector('[data-player]').value)
      .map((row) => row.querySelector('.pick-btn'));
    if (missing.length) {
      ev.preventDefault();
      missing.forEach((btn) => btn.classList.add('invalid'));
      missing[0].focus();
      summary.textContent = 'Bitte bei den markierten Zeilen einen Spieler wählen.';
      return;
    }
    dirty = false;
  });
  window.addEventListener('beforeunload', (ev) => { if (dirty) ev.preventDefault(); });
  setInterval(() => { fetch('main.php?site=ping').catch(() => {}); }, 300000);

  list.querySelectorAll('[data-player]').forEach((field) => picker.attach(field));
  if (!next) addRow();
  refresh();
});
