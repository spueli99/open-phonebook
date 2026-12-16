'use strict';
/* Standalone WEG theme switch: same light/dark behavior as Network Monitor.
 * No external network calls, no third-party assets. */
(() => {
  const button = document.getElementById('theme-toggle');
  if (!button) return;
  const key = 'weg-open-phonebook-theme';
  let saved = null;
  try { saved = window.localStorage.getItem(key); } catch (_) { /* private mode */ }
  const darkPreferred = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
  const light = saved === 'light' || (saved !== 'dark' && !darkPreferred);
  document.body.classList.toggle('light', light);
  button.setAttribute('aria-pressed', light ? 'true' : 'false');
  button.addEventListener('click', () => {
    const nextLight = !document.body.classList.contains('light');
    document.body.classList.toggle('light', nextLight);
    button.setAttribute('aria-pressed', nextLight ? 'true' : 'false');
    try { window.localStorage.setItem(key, nextLight ? 'light' : 'dark'); } catch (_) { /* optional */ }
  });
})();
