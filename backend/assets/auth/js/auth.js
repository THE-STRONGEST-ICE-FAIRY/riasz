/* RIAS auth flow — legal modal + sign in / OTP / forgot modal.
 * Depends on js/common.js (window.RIAS). */
(function () {
  'use strict';

  var RIAS = window.RIAS;
  var $ = RIAS.$, $$ = RIAS.$$;
  var store = RIAS.store, KEY = RIAS.KEY;
  var nowSec = RIAS.nowSec;
  var api = RIAS.api;
  var fmtWait = RIAS.fmtWait;
  var trapBackdrop = RIAS.trapBackdrop;
  var DOMAINS = RIAS.DOMAINS;
  var setBusy = RIAS.setBusy;
  var clearOtpState = RIAS.clearOtpState;

  /* ======================================================================
   * Legal modal (privacy policy + terms, shown before first sign-in)
   * ==================================================================== */
  var legal = (function () {
    var modal = $('#privacy-policy-modal');
    var box = $('.scrollable-box', modal);
    var agree = $('#agree-checkbox');
    var proceed = $('#proceed-btn');
    var hint = $('#scroll-hint');

    function scrolledToEnd() {
      return box.scrollHeight <= box.clientHeight + 1 ||
        box.scrollTop + box.clientHeight >= box.scrollHeight - 2;
    }

    function refresh() {
      var done = scrolledToEnd();
      agree.disabled = !done;
      hint.hidden = done;
      if (!done) { agree.checked = false; }
      proceed.disabled = !(done && agree.checked);
    }

    function open() {
      agree.checked = false;
      modal.classList.add('open');
      document.body.classList.add('modal-open');
      box.scrollTop = 0;
      refresh();
    }

    function close() {
      modal.classList.remove('open');
      document.body.classList.remove('modal-open');
    }

    box.addEventListener('scroll', refresh);
    window.addEventListener('resize', refresh);
    agree.addEventListener('change', refresh);
    $('.close-btn', modal).addEventListener('click', close);
    trapBackdrop(modal, close);

    proceed.addEventListener('click', function () {
      store.set(KEY.legal, '1');
      close();
      auth.open();
    });

    return { open: open, close: close, isOpen: function () { return modal.classList.contains('open'); } };
  })();

  /* ======================================================================
   * Auth modal (sign in / OTP / forgot password)
   * ==================================================================== */
  var auth = (function () {
    var modal = $('#sign-in-modal');
    var content = $('.modal-content', modal);
    var timers = [];

    function every(fn, ms) {
      var id = setInterval(fn, ms);
      timers.push(id);
      fn();
      return id;
    }
    function clearTimers() {
      timers.forEach(clearInterval);
      timers = [];
    }

    function show(name, ctx) {
      clearTimers();
      var tpl = $('#tpl-' + name);
      content.innerHTML = '';
      content.appendChild(tpl.content.cloneNode(true));

      content.scrollTop = 0;
      $('[data-close]', content).addEventListener('click', close);
      $$('[data-goto]', content).forEach(function (a) {
        a.addEventListener('click', function (e) { e.preventDefault(); route(a.dataset.goto); });
      });

      var form = $('[data-form]', content);
      views[name](content, form, ctx || {});

      var first = $('input', content);
      if (first && !first.disabled) first.focus();
    }

    function route(name) {
      if (name === 'otp') {
        var live = store.get(KEY.otpEmail) && store.int(KEY.otpExpires) > nowSec();
        show(live ? 'otp-verify' : 'otp-request');
      } else {
        show(name);
      }
    }

    function open() {
      if (!store.get(KEY.legal)) {
        legal.open();
        return;
      }
      modal.classList.add('open');
      document.body.classList.add('modal-open', 'auth-open');
      show('signin');
    }

    function close() {
      clearTimers();
      modal.classList.remove('open');
      document.body.classList.remove('modal-open', 'auth-open');
    }

    function isOpen() { return modal.classList.contains('open'); }

    function err(root, name, msg) {
      var el = $('[data-error="' + name + '"]', root);
      if (el) el.textContent = msg || '';
      var input = $('[name="' + name + '"]', root);
      if (input) input.classList.toggle('invalid', !!msg);
    }
    function clearErrors(root) {
      $$('[data-error]', root).forEach(function (el) { el.textContent = ''; });
      $$('input.invalid', root).forEach(function (i) { i.classList.remove('invalid'); });
    }
    function submitLabel(btn, text) {
      if (text) { btn.dataset.label = btn.dataset.label || btn.textContent; btn.textContent = text; }
      else if (btn.dataset.label) { btn.textContent = btn.dataset.label; }
    }
    function goTo(url) { window.location.replace(url); }

    function showApiError(root, res, fallbackField) {
      var field = res.field && $('[data-error="' + res.field + '"]', root) ? res.field : fallbackField || 'form';
      err(root, field, res.message || 'An error occurred. Please try again.');
    }

    function wireToggle(root) {
      var btn = $('.toggle-password', root);
      if (!btn) return;
      var input = $('input[type="password"], input[data-pw]', root);
      btn.addEventListener('click', function () {
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        input.dataset.pw = '1';
        $('img', btn).src = show ? btn.dataset.srcShow : btn.dataset.srcHide;
        btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
      });
    }

    var views = {};

    views.signin = function (root, form) {
      $('[data-tooltip]', root).textContent = 'Allowed: ' + DOMAINS.join(', ');
      wireToggle(root);

      form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (RIAS.busy) return;
        clearErrors(form);

        var email = form.email.value.trim();
        var password = form.password.value;
        var ok = true;

        if (!email || !RIAS.emailAllowed(email)) { err(form, 'email', RIAS.domainMessage()); ok = false; }
        if (!password) { err(form, 'password', 'Please enter your password.'); ok = false; }
        if (!ok) return;

        var btn = $('button[type="submit"]', form);
        btn.disabled = true;
        submitLabel(btn, 'Signing in...');
        setBusy(true);

        api('login', { email: email, password: password }).then(function (res) {
          setBusy(false);
          if (res.status === 'success' && res.redirect) {
            clearOtpState();
            goTo(res.redirect);
            return;
          }
          btn.disabled = false;
          submitLabel(btn);
          showApiError(form, res, 'password');
          form.password.value = '';
        });
      });
    };

    views['otp-request'] = function (root, form, ctx) {
      if (ctx.message) err(form, 'form', ctx.message);

      form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (RIAS.busy) return;
        clearErrors(form);

        var email = form.email.value.trim();
        if (!email || !RIAS.emailAllowed(email)) { err(form, 'email', RIAS.domainMessage()); return; }

        var btn = $('button[type="submit"]', form);
        btn.disabled = true;
        submitLabel(btn, 'Sending...');
        setBusy(true);

        api('sendotp', { email: email }).then(function (res) {
          setBusy(false);
          btn.disabled = false;
          submitLabel(btn);

          if (res.status === 'success') {
            store.set(KEY.otpEmail, email);
            store.set(KEY.otpExpires, nowSec() + (res.expires_in || 600));
            store.set(KEY.otpResend, nowSec() + (res.resend_after || 60));
            show('otp-verify');
          } else {
            if (res.code === 'throttled' && res.retry_after) {
              store.set(KEY.otpLock, nowSec() + res.retry_after);
            }
            showApiError(form, res, 'email');
          }
        });
      });
    };

    views['otp-verify'] = function (root, form) {
      var email = store.get(KEY.otpEmail) || '';
      var input = form.otp;
      var verifyBtn = $('[data-verify]', form);
      var resendBtn = $('[data-resend]', form);

      $('[data-notice]', root).textContent =
        'If ' + email + ' is registered, a 6-digit code was sent. Check your inbox.';

      $('[data-action="change-email"]', root).addEventListener('click', function (e) {
        e.preventDefault();
        clearOtpState();
        show('otp-request');
      });

      input.addEventListener('input', function () {
        input.value = input.value.replace(/\D/g, '').slice(0, 6);
      });

      every(function () {
        var now = nowSec();
        var left = store.int(KEY.otpExpires) - now;
        var lock = store.int(KEY.otpLock) - now;
        var resendIn = store.int(KEY.otpResend) - now;

        if (left <= 0) {
          clearOtpState();
          show('otp-request', { message: 'That code expired. Request a new one.' });
          return;
        }

        if (lock > 0) {
          input.disabled = true;
          verifyBtn.disabled = true;
          resendBtn.disabled = true;
          submitLabel(verifyBtn, 'VERIFY OTP');
          err(form, 'form', 'Too many failed attempts. Wait ' + fmtWait(lock) + '.');
          return;
        }

        if (input.disabled && !RIAS.busy) {
          input.disabled = false;
          err(form, 'form', '');
          clearOtpState();
          show('otp-request', { message: 'You can request a new code now.' });
          return;
        }

        if (!RIAS.busy) verifyBtn.disabled = false;
        submitLabel(verifyBtn, 'VERIFY OTP (' + fmtWait(left) + ')');
        resendBtn.disabled = resendIn > 0;
        resendBtn.textContent = resendIn > 0 ? 'Resend OTP (' + resendIn + 's)' : 'Resend OTP';
      }, 1000);

      form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (RIAS.busy || input.disabled) return;
        clearErrors(form);

        var code = input.value.trim();
        if (!/^\d{6}$/.test(code)) { err(form, 'otp', 'Enter the 6-digit code.'); return; }

        verifyBtn.disabled = true;
        setBusy(true);

        api('useotp', { otp: code }).then(function (res) {
          setBusy(false);

          if (res.status === 'success' && res.redirect) {
            clearOtpState();
            goTo(res.redirect);
            return;
          }

          if (res.code === 'throttled' && res.retry_after) {
            store.set(KEY.otpLock, nowSec() + res.retry_after);
          } else if (res.code === 'no_pending') {
            clearOtpState();
            show('otp-request', { message: res.message });
            return;
          }
          verifyBtn.disabled = false;
          input.value = '';
          input.focus();
          showApiError(form, res, 'otp');
        });
      });

      resendBtn.addEventListener('click', function () {
        if (RIAS.busy || resendBtn.disabled) return;
        clearErrors(form);
        resendBtn.disabled = true;
        resendBtn.textContent = 'Sending...';
        setBusy(true);

        api('sendotp', { email: email }).then(function (res) {
          setBusy(false);
          if (res.status === 'success') {
            store.set(KEY.otpExpires, nowSec() + (res.expires_in || 600));
            store.set(KEY.otpResend, nowSec() + (res.resend_after || 60));
            show('otp-verify');
          } else {
            if (res.code === 'throttled' && res.retry_after) {
              store.set(KEY.otpResend, nowSec() + res.retry_after);
            }
            showApiError(form, res, 'form');
          }
        });
      });
    };

    views.forgot = function (root, form) {
      var emailInput = form.email;
      var btn = $('button[type="submit"]', form);
      var sent = $('[data-sent]', root);
      var intro = $('[data-intro]', root);

      every(function () {
        var wait = store.int(KEY.forgot) - nowSec();
        if (wait > 0) {
          emailInput.disabled = true;
          btn.disabled = true;
          err(form, 'form', 'Please wait ' + fmtWait(wait) + ' before trying again.');
        } else if (emailInput.disabled && !RIAS.busy) {
          emailInput.disabled = false;
          btn.disabled = false;
          err(form, 'form', '');
          store.del(KEY.forgot);
          sent.hidden = true;
          intro.hidden = false;
        }
      }, 1000);

      form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (RIAS.busy || emailInput.disabled) return;
        clearErrors(form);

        var email = emailInput.value.trim();
        if (!email || !RIAS.emailAllowed(email)) { err(form, 'email', RIAS.domainMessage()); return; }

        btn.disabled = true;
        submitLabel(btn, 'Sending...');
        setBusy(true);

        api('resetp', { email: email }).then(function (res) {
          setBusy(false);
          submitLabel(btn);

          if (res.status === 'success') {
            store.set(KEY.forgot, nowSec() + (res.retry_after || 300));
            intro.hidden = true;
            sent.hidden = false;
            sent.textContent = res.message + ' Check your inbox (and spam folder).';
          } else {
            btn.disabled = false;
            if (res.code === 'throttled' && res.retry_after) {
              store.set(KEY.forgot, nowSec() + res.retry_after);
            }
            showApiError(form, res, 'email');
          }
        });
      });
    };

    document.addEventListener('keydown', function (e) {
      if (e.key !== 'Escape' || RIAS.busy) return;
      if (isOpen()) close();
      else if (legal.isOpen()) legal.close();
    });

    trapBackdrop(modal, close);

    return { open: open, close: close, isOpen: isOpen };
  })();

  RIAS.legal = legal;
  RIAS.auth = auth;
})();