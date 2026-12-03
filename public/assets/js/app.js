document.addEventListener('DOMContentLoaded', () => {
  const root = document.documentElement;
  const themeToggle = document.querySelector('.theme-toggle');

  /* ---------- Theme ---------- */
  const applyTheme = (theme) => {
    root.setAttribute('data-theme', theme === 'dark' ? 'dark' : 'light');
    if (themeToggle) {
      const dark = root.getAttribute('data-theme') === 'dark';
      const icon = themeToggle.querySelector('.theme-toggle-icon');
      if (icon) icon.textContent = dark ? '☀️' : '🌙';
      themeToggle.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
    }
  };
  let storedTheme = 'light';
  try { storedTheme = localStorage.getItem('edutricity-theme') || 'light'; } catch (e) { /* storage blocked */ }
  applyTheme(storedTheme);
  if (themeToggle) {
    themeToggle.addEventListener('click', () => {
      const next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      applyTheme(next);
      try { localStorage.setItem('edutricity-theme', next); } catch (e) { /* ignore */ }
    });
  }

  /* ---------- Smooth in-page navigation (keeps the sticky header clear) ---------- */
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const header = document.querySelector('.topbar');
  const scrollToHash = (hash, push) => {
    const target = hash.length > 1 ? document.getElementById(decodeURIComponent(hash.slice(1))) : null;
    if (!target) return false;
    const offset = (header ? header.offsetHeight : 0) + 16;
    const top = target.getBoundingClientRect().top + window.pageYOffset - offset;
    window.scrollTo({ top, behavior: reduceMotion ? 'auto' : 'smooth' });
    if (push && history.pushState) history.pushState(null, '', hash);
    if (!target.hasAttribute('tabindex')) target.setAttribute('tabindex', '-1');
    target.focus({ preventScroll: true });
    return true;
  };

  document.querySelectorAll('a[data-scroll]').forEach((link) => {
    link.addEventListener('click', (event) => {
      const url = new URL(link.href, window.location.href);
      if (url.pathname.replace(/\/$/, '') !== window.location.pathname.replace(/\/$/, '') &&
          !(window.location.pathname === '/' && url.pathname === '/index.php')) {
        return; // different page: let the browser navigate normally
      }
      if (scrollToHash(url.hash, true)) event.preventDefault();
    });
  });

  // Highlight the sidebar link of the section currently in view
  const sideLinks = [...document.querySelectorAll('.side-nav a[href^="#"]')];
  if (sideLinks.length && 'IntersectionObserver' in window) {
    const map = new Map();
    sideLinks.forEach((a) => {
      const el = document.getElementById(a.getAttribute('href').slice(1));
      if (el) map.set(el, a);
    });
    const observer = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          sideLinks.forEach((a) => a.classList.remove('is-active'));
          map.get(entry.target).classList.add('is-active');
        }
      });
    }, { rootMargin: '-30% 0px -60% 0px' });
    map.forEach((_, el) => observer.observe(el));
  }

  /* ---------- Compare selection (max 3, remembered while filtering) ---------- */
  const form = document.getElementById('compare-form');
  if (form) {
    const MAX = parseInt(form.dataset.compareMax || '3', 10);
    const tray = document.getElementById('compare-tray');
    const countEl = document.getElementById('tray-count');
    const namesEl = document.getElementById('tray-names');
    const clearBtn = document.getElementById('tray-clear');
    const goBtn = document.getElementById('tray-go');
    const boxes = [...form.querySelectorAll('input[name="ids[]"]')];
    const KEY = 'edutricity-compare';

    let selected = {}; // id -> name
    try { selected = JSON.parse(sessionStorage.getItem('edutricity-compare') || '{}') || {}; } catch (e) { selected = {}; }
    selected = Object.fromEntries(Object.entries(selected).slice(0, MAX));

    const save = () => { try { sessionStorage.setItem(KEY, JSON.stringify(selected)); } catch (e) { /* ignore */ } };

    const render = () => {
      const ids = Object.keys(selected);
      boxes.forEach((b) => {
        b.checked = ids.includes(b.value);
        b.disabled = !b.checked && ids.length >= MAX;
      });
      tray.hidden = ids.length === 0;
      countEl.textContent = `${ids.length} of ${MAX} selected`;
      namesEl.textContent = ids.map((i) => selected[i]).join(' · ');
      goBtn.disabled = ids.length < 1;
      goBtn.textContent = ids.length < 2 ? 'Compare (pick 2 or 3)' : 'Compare selected';
    };

    boxes.forEach((b) => b.addEventListener('change', () => {
      if (b.checked) {
        if (Object.keys(selected).length >= MAX) { b.checked = false; return; }
        selected[b.value] = b.dataset.name || ('Institution ' + b.value);
      } else {
        delete selected[b.value];
      }
      save();
      render();
    }));

    clearBtn.addEventListener('click', () => { selected = {}; save(); render(); });

    // Build the URL from the stored selection so it also works for institutions hidden by a filter.
    form.addEventListener('submit', (event) => {
      event.preventDefault();
      const ids = Object.keys(selected);
      if (!ids.length) return;
      window.location.href = '/compare.php?' + ids.map((i) => 'ids[]=' + encodeURIComponent(i)).join('&');
    });

    render();
  }

  /* ---------- Images: fall back to a placeholder when a remote photo fails ---------- */
  const PLACEHOLDER = '/assets/img/placeholder-campus.svg';
  const imageFailed = (img) => {
    if (img.dataset.fallback === 'remove') {            // extra gallery photos: just drop them
      const f = img.closest('figure'); if (f) f.remove();
      return;
    }
    if (img.dataset.failed) return;                     // avoid loops
    img.dataset.failed = '1';
    img.src = PLACEHOLDER;
    img.alt = 'Campus photograph not available';
    const cap = img.closest('figure') && img.closest('figure').querySelector('figcaption');
    if (cap) cap.remove();
  };
  document.querySelectorAll('img[data-fallback]').forEach((img) => {
    img.addEventListener('error', () => imageFailed(img));
    if (img.complete && img.naturalWidth === 0 && img.currentSrc) imageFailed(img);  // failed before JS ran
  });

  /* ---------- Smooth page-to-page transitions ---------- */
  if (!reduceMotion) {
    // Coming back with the browser's Back button must never leave the page faded out.
    window.addEventListener('pageshow', () => root.classList.remove('is-leaving'));

    document.addEventListener('click', (event) => {
      if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
      const link = event.target.closest('a[href]');
      if (!link || link.target === '_blank' || link.hasAttribute('download')) return;
      const url = new URL(link.href, window.location.href);
      if (url.origin !== window.location.origin || !/^https?:$/.test(url.protocol)) return;
      const samePath = url.pathname === window.location.pathname && url.search === window.location.search;
      if (samePath) return; // in-page anchor: smooth scroll handles it
      event.preventDefault();
      root.classList.add('is-leaving');
      window.setTimeout(() => { window.location.href = url.href; }, 190);
    });
  }
});
