/* From Uiverse.io by ilkhoeri - https://uiverse.io/ilkhoeri/thin-bobcat-83
MIT License, Copyright (c) ilkhoeri (ilkhoeri) */
(() => {
  const consent = document.querySelector('[data-cookie-consent]');
  if (!consent) return;

  const summary = consent.querySelector('[data-cookie-panel="summary"]');
  const preferences = consent.querySelector('[data-cookie-panel="preferences"]');
  const analytics = consent.querySelector('[data-cookie-analytics]');
  const status = consent.querySelector('[data-cookie-status]');
  const cookieName = 'skillbridge_cookie_consent';
  let returnFocus = null;

  function readConsent() {
    try {
      const cookie = document.cookie.split(';').map((part) => part.trim())
        .find((part) => part.startsWith(cookieName + '='));
      if (!cookie) return null;

      const saved = JSON.parse(decodeURIComponent(cookie.slice(cookieName.length + 1)));
      if (saved?.version === 1 && saved.necessary === true && typeof saved.analytics === 'boolean') {
        return saved;
      }
    } catch (error) {
      return null;
    }

    return null;
  }

  function showPreferences(trigger) {
    returnFocus = trigger && !consent.contains(trigger)
      ? trigger
      : document.querySelector('[data-cookie-settings]');
    analytics.checked = readConsent()?.analytics === true;
    status.textContent = '';
    summary.hidden = true;
    preferences.hidden = false;
    consent.setAttribute('aria-labelledby', 'cookie-preferences-title');
    consent.setAttribute('aria-describedby', 'cookie-preferences-description');
    consent.hidden = false;
    consent.querySelector('#cookie-preferences-title').focus();
  }

  function showSummary() {
    preferences.hidden = true;
    summary.hidden = false;
    consent.setAttribute('aria-labelledby', 'cookie-title');
    consent.setAttribute('aria-describedby', 'cookie-description');
    consent.querySelector('[data-cookie-open-settings]').focus();
  }

  function saveConsent(allowAnalytics) {
    const value = {
      version: 1,
      necessary: true,
      analytics: Boolean(allowAnalytics),
    };
    const secure = window.location.protocol === 'https:' ? '; Secure' : '';
    try {
      document.cookie = cookieName + '=' + encodeURIComponent(JSON.stringify(value))
        + '; Max-Age=15552000; Path=/; SameSite=Lax' + secure;
    } catch (error) {
      status.textContent = 'Your browser did not allow us to save this choice. Check your cookie settings and try again.';
      return;
    }

    const saved = readConsent();
    if (!saved) {
      status.textContent = 'Your browser did not allow us to save this choice. Check your cookie settings and try again.';
      return;
    }

    status.textContent = '';
    consent.hidden = true;
    if (returnFocus instanceof HTMLElement && returnFocus.isConnected) returnFocus.focus();
  }

  const savedConsent = readConsent();
  if (savedConsent) {
    consent.hidden = true;
  } else {
    consent.hidden = false;
  }

  document.addEventListener('click', (event) => {
    const target = event.target;
    if (!(target instanceof Element)) return;

    const settingsTrigger = target.closest('[data-cookie-settings]');
    if (settingsTrigger) {
      showPreferences(settingsTrigger);
      return;
    }

    if (target.closest('[data-cookie-open-settings]')) {
      showPreferences(consent.querySelector('[data-cookie-open-settings]'));
      return;
    }

    if (target.closest('[data-cookie-accept]')) {
      returnFocus = null;
      saveConsent(true);
      return;
    }

    if (target.closest('[data-cookie-save]')) {
      saveConsent(analytics.checked);
      return;
    }

    if (target.closest('[data-cookie-back]')) showSummary();
  });

  consent.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && !preferences.hidden) {
      event.preventDefault();
      showSummary();
    }
  });
})();
