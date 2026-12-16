(() => {
  const root = document.documentElement;
  const toggle = document.querySelector('.app-theme-toggle');

  const readStoredTheme = () => {
    try {
      const value = window.localStorage.getItem('theme');

      return value === 'light' || value === 'dark' ? value : null;
    } catch {
      return null;
    }
  };

  const preferredTheme = () => {
    const stored = readStoredTheme();

    if (stored !== null) {
      return stored;
    }

    return window.matchMedia('(prefers-color-scheme: light)').matches
      ? 'light'
      : 'dark';
  };

  const applyTheme = (theme) => {
    root.dataset.theme = theme;

    if (toggle !== null) {
      const nextLabel = theme === 'dark'
        ? 'Switch to light appearance'
        : 'Switch to dark appearance';

      toggle.setAttribute('aria-label', nextLabel);
      toggle.setAttribute('title', nextLabel);
    }
  };

  applyTheme(preferredTheme());

  if (toggle === null) {
    return;
  }

  toggle.addEventListener('click', () => {
    const current = root.dataset.theme === 'light' ? 'light' : 'dark';
    const next = current === 'dark' ? 'light' : 'dark';

    try {
      window.localStorage.setItem('theme', next);
    } catch {
      // The selected theme remains active for the current page.
    }

    applyTheme(next);
  });
})();
