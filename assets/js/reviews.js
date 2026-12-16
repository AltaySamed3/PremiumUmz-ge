'use strict';

/* ==========================================================================
   reviews.js — lädt Google-Bewertungen live von backend/api/reviews.php.
   Ohne Endpunkt (reine Statik ohne PHP) bleibt der HTML-Fallback sichtbar.
   ========================================================================== */

(function () {
  var API_URL = 'backend/api/reviews.php';

  var valueEl = document.querySelector('[data-rating-value]');
  var countEl = document.querySelector('[data-rating-count]');
  var summary = document.querySelector('.rating-summary');
  var cards = Array.prototype.slice.call(document.querySelectorAll('[data-review-card]'));

  function formatRating(r) {
    return String(r).replace('.', ',');
  }

  function setStarClip(rating) {
    var stars = document.querySelector('.google-stars');
    if (!stars) return;
    var last = stars.lastElementChild;
    if (!last) return;
    var clip = last.querySelector('clipPath rect');
    if (!clip) return;
    var frac = Math.max(0, Math.min(1, rating - 4));
    clip.setAttribute('width', String(Math.round(24 * frac)));
    stars.setAttribute('aria-label', formatRating(rating) + ' von 5 Sternen');
  }

  function updateBars(rating) {
    /* Sternverteilung ist nicht exakt aus dem Schnitt ableitbar;
       bei Live-Daten nur grob plausibel füllen, sonst Summe unverändert. */
    var bar = document.querySelector('.rating-bars');
    if (!bar) return;
    var pct = Math.max(0, Math.min(100, ((rating - 3) / 2) * 100));
    var first = bar.querySelector('.rating-bar-fill');
    if (first) first.style.width = Math.round(pct) + '%';
  }

  function renderCard(card, data) {
    var authorEl = card.querySelector('.review-card-header strong');
    var quoteEl = card.querySelector('.review-quote');
    var starsEl = card.querySelector('.review-stars');

    if (authorEl && data.author) {
      var name = String(data.author).trim();
      /* Nur echte Namen anzeigen; generische Autoren bleiben als "Google-Rezension". */
      authorEl.textContent = name || 'Google-Rezension';
    }
    if (quoteEl && data.text) {
      quoteEl.textContent = '\u201E' + data.text + '\u201C';
    }
    if (starsEl) {
      var r = Math.max(1, Math.min(5, parseInt(data.rating, 10) || 5));
      starsEl.setAttribute('aria-label', r + ' von 5 Sternen');
    }
  }

  function apply(payload) {
    if (!payload || payload.ok !== true) return false;
    var rating = parseFloat(payload.rating);
    var count = parseInt(payload.count, 10);
    if (!isFinite(rating) || rating <= 0) return false;

    if (valueEl) valueEl.textContent = formatRating(rating.toFixed(1));
    if (countEl && isFinite(count) && count > 0) {
      countEl.textContent = count + ' Rezensionen auf Google';
    }
    setStarClip(rating);
    updateBars(rating);

    if (summary) summary.setAttribute('data-reviews-source', payload.source || 'live');

    if (Array.isArray(payload.reviews) && payload.reviews.length) {
      cards.forEach(function (card, idx) {
        var item = payload.reviews[idx % payload.reviews.length];
        if (item) renderCard(card, item);
      });
    }
    return true;
  }

  if (!valueEl && !countEl && !cards.length) return;

  try {
    fetch(API_URL, { headers: { 'Accept': 'application/json' } })
      .then(function (res) {
        if (!res.ok) throw new Error('HTTP ' + res.status);
        return res.json();
      })
      .then(function (payload) {
        apply(payload);
      })
      .catch(function () {
        /* Netzwerk-/Endpunktfehler: statische Werte bleiben stehen. */
      });
  } catch (e) {
    /* fetch nicht verfügbar: Fallback bleibt. */
  }
})();
