'use strict';

/* ==========================================================================
   main.js — Menü, Modals, Popover, FAQ, 2-Klick-Karte, globale Escape-Handlung
   ========================================================================== */

(function () {
  /* Mobilmenü */
  var burgerBtn = document.getElementById('burgerBtn');
  var mobileDrawer = document.getElementById('mobileDrawer');

  function setDrawerOpen(isOpen) {
    if (!burgerBtn || !mobileDrawer) return;
    mobileDrawer.classList.toggle('is-open', isOpen);
    mobileDrawer.setAttribute('aria-hidden', String(!isOpen));
    burgerBtn.setAttribute('aria-expanded', String(isOpen));
    burgerBtn.setAttribute('aria-label', isOpen ? 'Menü schließen' : 'Menü öffnen');
  }

  if (burgerBtn) {
    burgerBtn.addEventListener('click', function () {
      setDrawerOpen(!mobileDrawer.classList.contains('is-open'));
    });
  }

  document.querySelectorAll('.mobile-link').forEach(function (link) {
    link.addEventListener('click', function () {
      setDrawerOpen(false);
    });
  });

  /* Google-(i)-Popover */
  var googlePopoverAnchor = document.getElementById('googlePopoverAnchor');
  var googleInfoBtn = document.getElementById('googleInfoBtn');
  var googleInfoPopover = document.getElementById('googleInfoPopover');
  var googleInfoClose = document.getElementById('googleInfoClose');

  function setPopoverOpen(open) {
    if (!googleInfoPopover || !googleInfoBtn) return;
    googleInfoPopover.classList.toggle('is-open', open);
    googleInfoBtn.setAttribute('aria-expanded', String(open));
  }

  /* FAQ-Akkordeon */
  var faqItems = document.querySelectorAll('#faqList .faq-item');
  faqItems.forEach(function (item) {
    var trigger = item.querySelector('.faq-trigger');
    if (!trigger) return;
    trigger.addEventListener('click', function () {
      var alreadyOpen = item.classList.contains('is-open');
      faqItems.forEach(function (other) {
        other.classList.remove('is-open');
        var t = other.querySelector('.faq-trigger');
        if (t) t.setAttribute('aria-expanded', 'false');
      });
      if (!alreadyOpen) {
        item.classList.add('is-open');
        trigger.setAttribute('aria-expanded', 'true');
      }
    });
  });

  /* DSGVO-2-Klick-Karte (OpenStreetMap) */
  var loadMapBtn = document.getElementById('loadMapBtn');
  var mapWrapper = document.getElementById('mapWrapper');

  if (loadMapBtn && mapWrapper) {
    loadMapBtn.addEventListener('click', function () {
      mapWrapper.innerHTML = '';
      var frameWrap = document.createElement('div');
      frameWrap.className = 'map-frame-wrap';

      var iframe = document.createElement('iframe');
      iframe.title = 'Standort Premium Umzüge & Transporte – Wallstraße 1, 32805 Horn-Bad Meinberg';
      iframe.src = 'https://www.openstreetmap.org/export/embed.html?bbox=8.8550%2C51.8250%2C9.0450%2C51.9250&layer=mapnik&marker=51.8722%2C8.9436';
      iframe.style.width = '100%';
      iframe.style.height = '100%';
      iframe.style.border = '0';
      iframe.loading = 'lazy';
      iframe.referrerPolicy = 'no-referrer-when-downgrade';

      frameWrap.appendChild(iframe);
      mapWrapper.appendChild(frameWrap);
    });
  }

  /* Modals */
  var previouslyFocused = null;
  var modalOpeners = document.querySelectorAll('[data-open-modal]');
  var modalClosers = document.querySelectorAll('[data-close-modal]');
  var modalBackdrops = document.querySelectorAll('.modal-backdrop');

  function openModal(modalId) {
    var modal = document.getElementById(modalId);
    if (!modal) return;
    previouslyFocused = document.activeElement;
    modal.classList.add('is-open');
    document.body.style.overflow = 'hidden';
    var closeBtn = modal.querySelector('[data-close-modal]');
    if (closeBtn) closeBtn.focus();
  }

  function closeAllModals() {
    var anyOpen = false;
    modalBackdrops.forEach(function (m) {
      if (m.classList.contains('is-open')) anyOpen = true;
      m.classList.remove('is-open');
    });
    if (!anyOpen) return;
    document.body.style.overflow = '';
    if (previouslyFocused && typeof previouslyFocused.focus === 'function') {
      previouslyFocused.focus();
    }
  }

  modalOpeners.forEach(function (btn) {
    btn.addEventListener('click', function () {
      openModal(btn.getAttribute('data-open-modal'));
    });
  });

  modalClosers.forEach(function (btn) {
    btn.addEventListener('click', closeAllModals);
  });

  modalBackdrops.forEach(function (backdrop) {
    backdrop.addEventListener('click', function (e) {
      if (e.target === backdrop) closeAllModals();
    });
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      closeAllModals();
      setDrawerOpen(false);
      setPopoverOpen(false);
    }
  });

  /* Globale Zurücksetzen-Helfer für weitere Module */
  window.PU = window.PU || {};
  window.PU.setDrawerClosed = function () {
    setDrawerOpen(false);
  };
})();
