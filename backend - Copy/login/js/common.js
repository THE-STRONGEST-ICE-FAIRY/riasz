/* RIAS login page — shared helpers used by auth.js and landing.js.
 * Load order: common.js -> auth.js -> landing.js
 * Cross-file access goes through window.RIAS. */
(function () {
  'use strict';

  var $ = function (sel, root) { return (root || document).querySelector(sel); };
  var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };
  var nowSec = function () { return Math.floor(Date.now() / 1000); };

  var store = {
    get: function (k) { try { return sessionStorage.getItem(k); } catch (e) { return null; } },
    set: function (k, v) { try { sessionStorage.setItem(k, String(v)); } catch (e) { /* private mode */ } },
    del: function (k) { try { sessionStorage.removeItem(k); } catch (e) { /* ignore */ } },
    int: function (k) { var n = parseInt(store.get(k), 10); return isNaN(n) ? 0 : n; }
  };

  var KEY = {
    legal: 'rias.legalAccepted',
    otpEmail: 'rias.otpEmail',
    otpExpires: 'rias.otpExpiresAt',
    otpResend: 'rias.otpResendAt',
    otpLock: 'rias.otpLockUntil',
    forgot: 'rias.forgotUntil'
  };

  var DOMAINS = (document.body.dataset.domains || '').split(',').filter(Boolean);
  var CSRF = ($('meta[name="csrf-token"]') || {}).content || '';

  function getTabId() {
    var id = store.get('tabId');
    if (!id) {
      if (window.crypto && crypto.randomUUID) {
        id = crypto.randomUUID();
      } else if (window.crypto && crypto.getRandomValues) {
        var b = new Uint8Array(16);
        crypto.getRandomValues(b);
        id = Array.prototype.map.call(b, function (x) { return ('0' + x.toString(16)).slice(-2); }).join('');
      } else {
        // Very old browser: still deterministic enough for a session key.
        id = 'tab-' + Date.now() + '-' + Math.random().toString(36).slice(2, 10);
      }
      store.set('tabId', id);
    }
    return id;
  }

  function emailAllowed(email) {
    if (!DOMAINS.length) return true;
    email = email.toLowerCase();
    return DOMAINS.some(function (d) { return email.slice(-d.length) === d.toLowerCase(); });
  }

  function domainMessage() {
    return 'Invalid email address. Please use ' + DOMAINS.join(' or ') + '.';
  }

  function fmtWait(sec) {
    sec = Math.max(0, sec);
    var m = Math.floor(sec / 60), s = sec % 60;
    return m ? m + 'm ' + (s < 10 ? '0' : '') + s + 's' : s + 's';
  }

  function trapBackdrop(modalEl, closeFn) {
    var downOn = false;
    modalEl.addEventListener('mousedown', function (e) { downOn = (e.target === modalEl); });
    modalEl.addEventListener('mouseup', function (e) {
      if (downOn && e.target === modalEl) closeFn();
      downOn = false;
    });
  }

  /* One request helper: always resolves to an object {status, message, ...}. */
  function api(action, payload) {
    var body = Object.assign({ action: action, tabId: getTabId() }, payload || {});
    return fetch('handler.php', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
      body: JSON.stringify(body)
    }).then(function (res) {
      return res.json().catch(function () { return { status: 'error', message: 'Unexpected server response.' }; })
        .then(function (data) { data.httpStatus = res.status; return data; });
    }).catch(function () {
      return { status: 'error', code: 'network', message: 'Connection error. Please try again later.' };
    });
  }

  var blocker = document.getElementById('click-blocker');

  function clearOtpState() {
    [KEY.otpEmail, KEY.otpExpires, KEY.otpResend, KEY.otpLock].forEach(store.del);
  }

  window.RIAS = {
    $: $,
    $$: $$,
    nowSec: nowSec,
    store: store,
    KEY: KEY,
    DOMAINS: DOMAINS,
    CSRF: CSRF,
    getTabId: getTabId,
    emailAllowed: emailAllowed,
    domainMessage: domainMessage,
    fmtWait: fmtWait,
    trapBackdrop: trapBackdrop,
    api: api,
    clearOtpState: clearOtpState,
    busy: false,
    setBusy: function (on) {
      window.RIAS.busy = on;
      if (blocker) blocker.hidden = !on;
    }
  };
})();