/* RIAS landing page — nav scroll, collapsible content, boot.
 * Depends on js/common.js and js/auth.js (window.RIAS). */
(function () {
  'use strict';

  var RIAS = window.RIAS;
  var $ = RIAS.$, $$ = RIAS.$$;
  var auth = RIAS.auth;

  /* ======================================================================
   * Landing page
   * ==================================================================== */
  var nav = $('.nav');
  var header = $('.header');
  var headerH = header.offsetHeight;
  var indicator = $('.scroll-indicator');

  var scrollTick = false;
  var indicatorArmed = false;

  function onScroll() {
    if (scrollTick) return;
    scrollTick = true;
    requestAnimationFrame(function () {
      scrollTick = false;
      nav.classList.toggle('fixed', window.scrollY > headerH);
      indicator.classList.toggle('visible', indicatorArmed && window.scrollY === 0);
    });
  }
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  window.addEventListener('load', function () {
    setTimeout(function () { indicatorArmed = true; onScroll(); }, 3000);
  });

  $('.hero-content').classList.add('float-in');

  function setSectionExpanded(section, expanded) {
    if (expanded) {
      if (section.classList.contains('active')) return;
      section.classList.add('active');
      section.style.maxHeight = section.scrollHeight + 'px';
      var finishExpansion = function (event) {
        if (event.target !== section || event.propertyName !== 'max-height') return;
        section.removeEventListener('transitionend', finishExpansion);
        if (section.classList.contains('active')) section.style.maxHeight = 'none';
      };
      section.addEventListener('transitionend', finishExpansion);
      return;
    }
    if (!section.classList.contains('active')) return;
    section.style.maxHeight = section.scrollHeight + 'px';
    void section.offsetHeight;
    section.classList.remove('active');
    section.style.maxHeight = '50px';
  }

  $$('.content').forEach(function (section) {
    var h = $('h1', section);
    h.tabIndex = 0;
    h.setAttribute('role', 'button');
    h.setAttribute('aria-expanded', 'false');

    function toggle() {
      var open = !section.classList.contains('active');
      setSectionExpanded(section, open);
      h.setAttribute('aria-expanded', String(open));
    }
    h.addEventListener('click', toggle);
    h.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggle(); }
    });
  });

  function openSection(id) {
    var section = document.getElementById(id);
    if (!section) return;
    setSectionExpanded(section, true);
    $('h1', section).setAttribute('aria-expanded', 'true');
    setTimeout(function () {
      var top = section.getBoundingClientRect().top + window.scrollY - headerH - 10;
      window.scrollTo({ top: top, behavior: 'smooth' });
    }, 300);
  }

  document.addEventListener('click', function (e) {
    var link = e.target.closest('a[href^="#"]');
    if (!link || link.id === 'open-sign-in') return;

    var id = link.getAttribute('href').slice(1);
    if (!id || !document.getElementById(id)) return;

    e.preventDefault();
    if (auth.isOpen()) {
      auth.close();
      setTimeout(function () { openSection(id); }, 350);
    } else {
      openSection(id);
    }
  });

  /* ======================================================================
   * Boot
   * ==================================================================== */
  $('#open-sign-in').addEventListener('click', function (e) {
    e.preventDefault();
    if (window.scrollY === 0) { auth.open(); return; }

    window.scrollTo({ top: 0, behavior: 'smooth' });
    var started = Date.now();
    (function wait() {
      if (window.scrollY === 0 || Date.now() - started > 1500) auth.open();
      else requestAnimationFrame(wait);
    })();
  });

  RIAS.api('whoami').then(function (res) {
    if (res.authenticated && res.redirect) window.location.replace(res.redirect);
  });
})();