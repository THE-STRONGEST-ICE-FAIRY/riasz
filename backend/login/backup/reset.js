/* Small enhancements for reset.php. The server re-validates everything. */
(function () {
  'use strict';

  var form = document.getElementById('reset-form');
  if (!form) return;

  var pw = document.getElementById('password');
  var confirmPw = document.getElementById('confirm_password');
  var matchError = document.getElementById('match-error');
  var passwordError = document.getElementById('password-error');
  var minLength = parseInt(pw.getAttribute('minlength'), 10) || 12;
  var maxBytes = parseInt(pw.dataset.maxBytes, 10) || 72;
  var email = (form.dataset.email || '').toLowerCase();

  // Give each password field its own show / hide control.
  form.querySelectorAll('.toggle-password').forEach(function (toggle) {
    var input = document.getElementById(toggle.dataset.target);
    if (!input) return;

    toggle.addEventListener('click', function () {
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      toggle.querySelector('img').src = show ? toggle.dataset.srcShow : toggle.dataset.srcHide;
      toggle.setAttribute('aria-label', show ? toggle.dataset.labelHide : toggle.dataset.labelShow);
    });
  });

  function utf8Bytes(value) {
    if (window.TextEncoder) {
      return new TextEncoder().encode(value).length;
    }
    return unescape(encodeURIComponent(value)).length;
  }

  function hasObviousSequence(value) {
    var lower = value.toLowerCase();
    var sequences = [
      '0123456789',
      'abcdefghijklmnopqrstuvwxyz',
      'qwertyuiop',
      'asdfghjkl',
      'zxcvbnm',
      'qazwsx',
      '1234567890'
    ];

    for (var s = 0; s < sequences.length; s++) {
      var seq = sequences[s];
      for (var i = 0; i <= seq.length - 4; i++) {
        var part = seq.slice(i, i + 4);
        var reversed = part.split('').reverse().join('');
        if (lower.indexOf(part) !== -1 || lower.indexOf(reversed) !== -1) {
          return true;
        }
      }
    }
    return false;
  }

  function hasRepeatedPattern(value) {
    var len = Array.from(value).length;
    if (len < 8) return false;
    if (/^(.)\1+$/u.test(value)) return true;

    var max = Math.min(4, Math.floor(len / 2));
    for (var size = 1; size <= max; size++) {
      if (len % size !== 0) continue;
      var chunk = value.slice(0, size);
      if (chunk && chunk.repeat(len / size) === value) {
        return true;
      }
    }
    return false;
  }

  function passwordIssues(value) {
    var issues = [];
    var length = Array.from(value).length;
    var lower = value.toLowerCase();
    var local = email.split('@')[0] || '';

    if (length < minLength) {
      issues.push('Password must be at least ' + minLength + ' characters.');
    }
    if (utf8Bytes(value) > maxBytes) {
      issues.push('Password is too long (maximum ' + maxBytes + ' bytes).');
    }
    if (email && lower === email) {
      issues.push('Password must not be the same as your email.');
    }
    if (local.length >= 4 && lower.indexOf(local) !== -1) {
      issues.push('Password must not contain your email name.');
    }
    if (/^(.)\1+$/u.test(value)) {
      issues.push('Password must not be a single repeated character.');
    }
    if (hasRepeatedPattern(value)) {
      issues.push('Password must not repeat a short pattern.');
    }
    if (hasObviousSequence(value)) {
      issues.push('Password must not contain obvious sequences like 1234 or abcd.');
    }

    return issues;
  }

  function showPasswordProblems() {
    if (!passwordError) return [];
    var issues = passwordIssues(pw.value);
    passwordError.textContent = issues.length ? issues[0] : '';
    pw.classList.toggle('invalid', issues.length > 0);
    return issues;
  }

  function checkMatch() {
    var mismatch = confirmPw.value && pw.value !== confirmPw.value;
    matchError.textContent = mismatch ? 'Passwords do not match.' : '';
    confirmPw.classList.toggle('invalid', !!mismatch);
    return mismatch;
  }

  pw.addEventListener('input', function () {
    showPasswordProblems();
    checkMatch();
  });

  confirmPw.addEventListener('input', checkMatch);

  form.addEventListener('submit', function (e) {
    var issues = showPasswordProblems();
    if (issues.length) {
      e.preventDefault();
      passwordError.textContent = issues[0];
      pw.focus();
      return;
    }

    if (!confirmPw.value) {
      e.preventDefault();
      matchError.textContent = 'Please confirm your password.';
      confirmPw.focus();
      return;
    }

    if (checkMatch()) {
      e.preventDefault();
      confirmPw.focus();
    }
  });
})();