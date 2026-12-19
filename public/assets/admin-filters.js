(() => {
  const forms = [...document.querySelectorAll('form[data-live-filter]')];
  if (!forms.length) return;

  let requestController;

  function formUrl(form) {
    const url = new URL(form.action || window.location.href, window.location.href);
    url.search = new URLSearchParams(new FormData(form)).toString();
    return url;
  }

  async function refresh(form, url = formUrl(form)) {
    const selector = form.dataset.results;
    const current = selector && document.querySelector(selector);
    if (!current) return;

    requestController?.abort();
    requestController = new AbortController();
    current.setAttribute('aria-busy', 'true');

    try {
      const response = await fetch(url, {
        credentials: 'same-origin',
        headers: { 'Accept': 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
        signal: requestController.signal,
      });
      if (!response.ok) throw new Error('Không thể tải danh sách.');

      const html = await response.text();
      const documentFromResponse = new DOMParser().parseFromString(html, 'text/html');
      const updated = documentFromResponse.querySelector(selector);
      if (!updated) throw new Error('Không tìm thấy danh sách kết quả.');
      current.replaceWith(updated);
    } catch (error) {
      if (error.name !== 'AbortError') window.location.assign(url);
    } finally {
      document.querySelector(selector)?.removeAttribute('aria-busy');
    }
  }

  const timers = new WeakMap();
  for (const form of forms) {
    const schedule = (delay = 250) => {
      clearTimeout(timers.get(form));
      const timer = setTimeout(() => refresh(form), delay);
      timers.set(form, timer);
    };

    form.addEventListener('submit', (event) => {
      event.preventDefault();
      clearTimeout(timers.get(form));
      refresh(form);
    });
    form.addEventListener('input', (event) => {
      if (!event.target.validity.valid) return;
      schedule(event.target.matches('input[type="search"], input:not([type]), input[type="text"]') ? 300 : 150);
    });
    form.addEventListener('change', () => schedule(100));
  }

  document.addEventListener('click', (event) => {
    const target = event.target instanceof Element ? event.target : event.target.parentElement;
    const reset = target?.closest('[data-reset-filters]');
    if (reset) {
      const form = forms.find((item) => item.dataset.results === reset.dataset.results);
      if (!form) return;
      event.preventDefault();
      form.reset();
      const url = new URL(form.action || window.location.pathname, window.location.href);
      url.search = '';
      refresh(form, url);
      return;
    }

    const link = target?.closest('.pagination a');
    const container = link?.closest('[data-live-results]');
    if (!container) return;
    const form = forms.find((item) => item.dataset.results === `#${container.id}`);
    if (!form || link.origin !== window.location.origin) return;
    event.preventDefault();
    refresh(form, new URL(link.href));
  });
})();
