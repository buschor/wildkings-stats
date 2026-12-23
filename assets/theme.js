// Wird vor dem CSS geladen, damit die Seite nicht im falschen Modus aufblitzt.
(function () {
  try {
    var saved = localStorage.getItem('wk-theme');
    if (saved === 'dark' || saved === 'light') document.documentElement.dataset.theme = saved;
  } catch (e) { /* Speicher gesperrt: Systemeinstellung gilt */ }
})();
