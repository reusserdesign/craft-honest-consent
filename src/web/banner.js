(function () {
  var root = document.getElementById('cookie-consent');
  if (!root) return;
  var KEY = 'cookie_consent';
  var panel = root.querySelector('[data-cc-categories]');

  function signal(on) { return on ? 'granted' : 'denied'; }

  function save(choice) {
    document.cookie = KEY + '=' + encodeURIComponent(JSON.stringify(choice)) +
      '; max-age=' + 60 * 60 * 24 * 365 + '; path=/; SameSite=Lax';
    document.documentElement.setAttribute('data-consent', 'set');
    if (typeof window.gtag === 'function') {
      window.gtag('consent', 'update', {
        analytics_storage: signal(choice.analytics),
        ad_storage: signal(choice.marketing),
        ad_user_data: signal(choice.marketing),
        ad_personalization: signal(choice.marketing),
      });
    }
    root.hidden = true;
    document.dispatchEvent(new CustomEvent('cookie-consent:change', { detail: choice }));
  }

  function checkbox(name) { return root.querySelector('[data-cc-category="' + name + '"]'); }

  root.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-cc-action]');
    if (!btn) return;
    var action = btn.getAttribute('data-cc-action');
    if (action === 'accept') save({ analytics: true, marketing: true });
    if (action === 'reject') save({ analytics: false, marketing: false });
    if (action === 'save') save({ analytics: checkbox('analytics').checked, marketing: checkbox('marketing').checked });
    if (action === 'customize') {
      panel.hidden = false;
      btn.hidden = true;
      root.querySelector('[data-cc-action="save"]').hidden = false;
    }
  });

  // Any element with data-cookie-settings (e.g. a footer link) reopens the banner.
  document.addEventListener('click', function (e) {
    if (!e.target.closest('[data-cookie-settings]')) return;
    e.preventDefault();
    document.documentElement.removeAttribute('data-consent');
    root.hidden = false;
    root.focus();
  });
})();
