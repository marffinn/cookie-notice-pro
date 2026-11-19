(function () {
  'use strict';
  function init() {
    var root = document.getElementById('cnp-root');
    if (!root) return;
    var dialog = root.querySelector('.cnp-dialog');
    var reopen = document.getElementById('cnp-reopen');
    var cfg = window.CNPSettings || {};
    var cookieName = cfg.cookieName || 'cnp_consent';
    var previousFocus = null;

    function readConsent() {
      var prefix = cookieName + '=';
      var item = document.cookie.split(';').map(function (v) { return v.trim(); }).filter(function (v) { return v.indexOf(prefix) === 0; })[0];
      if (!item) return null;
      try { return JSON.parse(decodeURIComponent(item.substring(prefix.length))); } catch (e) { return null; }
    }
    function writeConsent(consent) {
      var days = Math.max(1, parseInt(cfg.days, 10) || 180);
      var secure = location.protocol === 'https:' ? '; Secure' : '';
      document.cookie = cookieName + '=' + encodeURIComponent(JSON.stringify(consent)) + '; Max-Age=' + (days * 86400) + '; Path=/; SameSite=Lax' + secure;
    }
    function activateScripts(consent) {
      ['preferences', 'analytics', 'marketing'].forEach(function (category) {
        if (!consent[category]) return;
        document.querySelectorAll('script[type="text/plain"][data-cookie-category="' + category + '"]').forEach(function (oldScript) {
          if (oldScript.dataset.cnpActivated === '1') return;
          var fresh = document.createElement('script');
          Array.prototype.forEach.call(oldScript.attributes, function (attr) {
            if (attr.name !== 'type' && attr.name !== 'data-cookie-category' && attr.name !== 'data-cnp-activated') fresh.setAttribute(attr.name, attr.value);
          });
          fresh.text = oldScript.textContent;
          oldScript.dataset.cnpActivated = '1';
          oldScript.parentNode.replaceChild(fresh, oldScript);
        });
      });
    }
    function showView(view) {
      root.querySelector('[data-cnp-view="main"]').hidden = view !== 'main';
      root.querySelector('[data-cnp-view="preferences"]').hidden = view !== 'preferences';
      var close = root.querySelector('.cnp-close');
      if (close) close.hidden = view === 'main';
      dialog.setAttribute('aria-labelledby', view === 'main' ? 'cnp-title' : 'cnp-preferences-title');
    }
    function openSettings() {
      previousFocus = document.activeElement;
      root.hidden = false;
      showView('preferences');
      var current = readConsent() || {};
      ['preferences', 'analytics', 'marketing'].forEach(function (key) {
        var input = root.querySelector('[data-cnp-category="' + key + '"]');
        if (input) input.checked = !!current[key];
      });
      if (reopen) reopen.hidden = true;
      window.setTimeout(function () { dialog.focus(); }, 0);
    }
    function applyConsent(consent) {
      consent.necessary = true;
      consent.updated = Date.now();
      writeConsent(consent);
      root.hidden = true;
      if (reopen && cfg.showReopen) reopen.hidden = false;
      activateScripts(consent);
      window.dispatchEvent(new CustomEvent('cnp_consent_changed', { detail: consent }));
      if (previousFocus && typeof previousFocus.focus === 'function') previousFocus.focus();
    }
    function openNotice() {
      previousFocus = document.activeElement;
      root.hidden = false;
      showView('main');
      if (reopen) reopen.hidden = true;
      window.setTimeout(function () { dialog.focus(); }, 0);
    }
    root.addEventListener('click', function (event) {
      var actionEl = event.target.closest('[data-cnp-action]');
      if (!actionEl) return;
      var action = actionEl.getAttribute('data-cnp-action');
      if (action === 'accept') applyConsent({ necessary:true, preferences:true, analytics:true, marketing:true });
      if (action === 'reject') applyConsent({ necessary:true, preferences:false, analytics:false, marketing:false });
      if (action === 'open-settings') openSettings();
      if (action === 'close' || action === 'backdrop') {
        if (readConsent()) { root.hidden = true; if (reopen && cfg.showReopen) reopen.hidden = false; }
        else showView('main');
      }
      if (action === 'save') {
        var consent = { necessary:true };
        ['preferences','analytics','marketing'].forEach(function (key) {
          var input = root.querySelector('[data-cnp-category="' + key + '"]');
          consent[key] = !!(input && input.checked);
        });
        applyConsent(consent);
      }
    });
    if (reopen) reopen.addEventListener('click', openSettings);
    document.addEventListener('click', function (event) {
      if (event.target.closest('[data-cnp-open-settings]')) { event.preventDefault(); openSettings(); }
    });
    document.addEventListener('keydown', function (event) {
      if (root.hidden) return;
      if (event.key === 'Escape') {
        if (readConsent()) { root.hidden = true; if (reopen && cfg.showReopen) reopen.hidden = false; }
        else showView('main');
      }
      if (event.key === 'Tab') {
        var focusable = Array.prototype.slice.call(dialog.querySelectorAll('button:not([hidden]),a[href],input:not([disabled]):not([type="hidden"])')).filter(function (el) { return el.offsetParent !== null; });
        if (!focusable.length) return;
        var first = focusable[0], last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
        else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
      }
    });
    window.CNPOpenSettings = openSettings;
    var existing = readConsent();
    if (existing && existing.necessary) {
      root.hidden = true;
      if (reopen && cfg.showReopen) reopen.hidden = false;
      activateScripts(existing);
    } else {
      root.hidden = false;
      showView('main');
      if (reopen) reopen.hidden = true;
    }
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
