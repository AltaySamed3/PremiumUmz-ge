'use strict';

/* ==========================================================================
   media.js — Logo-/Bild-Fallbacks und Video-Steuerung
   ========================================================================== */

(function () {
  /* Architektonischer SVG-Platzhalter für fehlende Bilder */
  function createArchitecturalPlaceholder(label, fileName, dimensions, w, h) {
    var pad = 22;
    var cx = Math.round(w / 2);
    var cy = Math.round(h / 2);
    var titleSize = Math.max(16, Math.round(w * 0.017));
    var metaSize = Math.max(13, Math.round(w * 0.014));
    var pillW = Math.min(w - 96, Math.max(320, Math.round(w * 0.44)));
    var pillH = Math.max(96, Math.round(h * 0.19));
    var pillX = Math.round(cx - pillW / 2);
    var pillY = Math.round(cy - pillH / 2);

    var svg =
      '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' + w + ' ' + h + '" width="' + w + '" height="' + h + '">' +
        '<rect width="' + w + '" height="' + h + '" fill="#ECEAE4"/>' +
        '<line x1="' + pad + '" y1="' + pad + '" x2="' + (w - pad) + '" y2="' + (h - pad) + '" stroke="#DCD9D0" stroke-width="1.2"/>' +
        '<line x1="' + (w - pad) + '" y1="' + pad + '" x2="' + pad + '" y2="' + (h - pad) + '" stroke="#DCD9D0" stroke-width="1.2"/>' +
        '<rect x="' + pad + '" y="' + pad + '" width="' + (w - pad * 2) + '" height="' + (h - pad * 2) + '" fill="none" stroke="#CFCBC0" stroke-width="1.5"/>' +
        '<path d="M' + pad + ' ' + (pad + 26) + 'V' + pad + 'H' + (pad + 26) + '" fill="none" stroke="#1E2227" stroke-width="2"/>' +
        '<path d="M' + (w - pad - 26) + ' ' + pad + 'H' + (w - pad) + 'V' + (pad + 26) + '" fill="none" stroke="#1E2227" stroke-width="2"/>' +
        '<path d="M' + pad + ' ' + (h - pad - 26) + 'V' + (h - pad) + 'H' + (pad + 26) + '" fill="none" stroke="#1E2227" stroke-width="2"/>' +
        '<path d="M' + (w - pad - 26) + ' ' + (h - pad) + 'H' + (w - pad) + 'V' + (h - pad - 26) + '" fill="none" stroke="#1E2227" stroke-width="2"/>' +
        '<rect x="' + pillX + '" y="' + pillY + '" width="' + pillW + '" height="' + pillH + '" rx="3" fill="#F5F4F0" stroke="#C9C6BC" stroke-width="1.5"/>' +
        '<text x="' + cx + '" y="' + (cy - Math.round(metaSize * 0.9)) + '" text-anchor="middle" font-family="system-ui, -apple-system, Segoe UI, sans-serif" font-size="' + titleSize + '" font-weight="700" letter-spacing="1.4" fill="#1E2227">' + label + '</text>' +
        '<text x="' + cx + '" y="' + (cy + Math.round(metaSize * 0.7)) + '" text-anchor="middle" font-family="system-ui, -apple-system, Segoe UI, sans-serif" font-size="' + metaSize + '" font-weight="600" fill="#4F565E">' + fileName + '</text>' +
        '<text x="' + cx + '" y="' + (cy + Math.round(metaSize * 2.15)) + '" text-anchor="middle" font-family="system-ui, -apple-system, Segoe UI, sans-serif" font-size="' + Math.max(12, metaSize - 2) + '" fill="#6C737B">Empfohlen: ' + dimensions + '</text>' +
      '</svg>';

    return 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svg);
  }

  /* Logo-Fallback */
  var brandLogoImg = document.getElementById('brandLogoImg');
  var brandFallback = document.getElementById('brandFallback');

  function showLogoFallback() {
    if (brandLogoImg) brandLogoImg.style.display = 'none';
    if (brandFallback) brandFallback.classList.add('is-visible');
  }

  if (brandLogoImg) {
    brandLogoImg.addEventListener('error', showLogoFallback);
    if (brandLogoImg.complete && brandLogoImg.naturalWidth === 0) showLogoFallback();
  }

  /* Bild-Platzhalter */
  document.querySelectorAll('img[data-ph-label]').forEach(function (img) {
    function applyFallback() {
      if (img.dataset.phApplied === '1') return;
      img.dataset.phApplied = '1';
      var label = img.getAttribute('data-ph-label') || 'PLATZHALTER';
      var file = img.getAttribute('data-ph-file') || img.getAttribute('src');
      var size = img.getAttribute('data-ph-size') || '900 × 620 px';
      var w = parseInt(img.getAttribute('data-ph-w'), 10) || 900;
      var h = parseInt(img.getAttribute('data-ph-h'), 10) || 620;
      img.src = createArchitecturalPlaceholder(label, file, size, w, h);
    }
    img.addEventListener('error', applyFallback);
    if (img.complete && img.naturalWidth === 0) applyFallback();
  });

  /* Rotierende Bild-Collagen in den Leistungskarten */
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  document.querySelectorAll('[data-rotate]').forEach(function (box) {
    var images = Array.prototype.slice.call(box.querySelectorAll(':scope > img'));
    if (images.length < 2) return;

    var dotsWrap = box.querySelector('.rotate-dots');
    var dots = [];
    if (dotsWrap) {
      images.forEach(function () {
        var dot = document.createElement('span');
        dotsWrap.appendChild(dot);
        dots.push(dot);
      });
    }

    var current = 0;
    var paused = false;
    var timer = null;
    var interval = parseInt(box.getAttribute('data-interval'), 10) || 4500;
    var dotsDelay = 900;

    function render() {
      images.forEach(function (img, idx) {
        img.classList.toggle('is-active', idx === current);
      });
      dots.forEach(function (dot, idx) {
        dot.classList.toggle('is-active', idx === current);
      });
    }

    function next() {
      if (paused) return;
      current = (current + 1) % images.length;
      render();
    }

    function start() {
      if (timer || reduceMotion) return;
      timer = window.setInterval(next, interval);
    }

    function stop() {
      if (timer) {
        window.clearInterval(timer);
        timer = null;
      }
    }

    render();

    if (reduceMotion) return;

    /* Kleiner Startversatz, damit nicht alle Karten gleichzeitig wechseln */
    window.setTimeout(start, dotsDelay);

    box.addEventListener('mouseenter', function () { paused = true; });
    box.addEventListener('mouseleave', function () { paused = false; });
    box.addEventListener('focusin', function () { paused = true; });
    box.addEventListener('focusout', function () { paused = false; });

    document.addEventListener('visibilitychange', function () {
      if (document.hidden) {
        stop();
      } else {
        start();
      }
    });
  });

  /* Video-Steuerung */
  var practiceVideo = document.getElementById('practiceVideo');
  var videoOverlay = document.getElementById('videoOverlay');
  var videoPlayBtn = document.getElementById('videoPlayBtn');
  var videoFeedback = document.getElementById('videoFeedback');

  if (practiceVideo && videoPlayBtn && videoOverlay) {
    videoPlayBtn.addEventListener('click', function () {
      try {
        var playAttempt = practiceVideo.play();
        if (playAttempt && typeof playAttempt.then === 'function') {
          playAttempt
            .then(function () {
              videoOverlay.classList.add('is-hidden');
            })
            .catch(function () {
              if (videoFeedback) videoFeedback.classList.add('is-visible');
            });
        }
      } catch (err) {
        if (videoFeedback) videoFeedback.classList.add('is-visible');
      }
    });

    practiceVideo.addEventListener('play', function () {
      videoOverlay.classList.add('is-hidden');
    });
  }
})();
