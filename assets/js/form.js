'use strict';

/* ==========================================================================
   form.js — Schnellstart-Prefill, Validierung, fetch() an das PHP-Backend
   Endpunkt: backend/api/anfrage.php  (Pfad relativ zur index.html)
   ========================================================================== */

(function () {
  var API_URL = 'backend/api/anfrage.php';

  var mainQuoteForm = document.getElementById('mainQuoteForm');
  var formConfirmation = document.getElementById('formConfirmation');
  var formPrefillBanner = document.getElementById('formPrefillBanner');
  var formErrorBanner = document.getElementById('formErrorBanner');
  var fFrom = document.getElementById('fFrom');
  var fTo = document.getElementById('fTo');
  var fService = document.getElementById('fService');
  var fName = document.getElementById('fName');
  var submitBtn = mainQuoteForm ? mainQuoteForm.querySelector('button[type="submit"]') : null;

  /* Zeitstempel für einfache Spam-Heuristik */
  var formOpenedAt = Date.now();

  function jumpToQuoteForm(noticeText, focusEl) {
    if (formConfirmation && formConfirmation.classList.contains('is-visible')) {
      formConfirmation.classList.remove('is-visible');
      mainQuoteForm.style.display = 'block';
    }
    if (formErrorBanner) formErrorBanner.className = 'form-banner';
    if (formPrefillBanner && noticeText) {
      formPrefillBanner.textContent = noticeText;
      formPrefillBanner.className = 'form-banner is-info';
    }
    var target = document.getElementById('kontakt');
    if (target) target.scrollIntoView({ behavior: 'smooth' });
    if (focusEl) {
      setTimeout(function () {
        focusEl.focus();
      }, 420);
    }
  }

  function setFieldError(field, hasError) {
    if (!field) return;
    field.classList.toggle('has-error', !!hasError);
  }

  function showFormError(message, field) {
    if (formErrorBanner) {
      formErrorBanner.textContent = message;
      formErrorBanner.className = 'form-banner is-error';
    }
    if (field) {
      if (field.classList && field.classList.contains('control')) {
        setFieldError(field, true);
      } else if (field.closest) {
        setFieldError(field.closest('.control'), true);
      }
      field.focus();
    }
  }

  /* Schnellstart-Balken im Hero */
  var quickstartForm = document.getElementById('quickstartForm');
  if (quickstartForm) {
    quickstartForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var qsFromVal = document.getElementById('qsFrom').value.trim();
      var qsToVal = document.getElementById('qsTo').value.trim();
      var qsServiceVal = document.getElementById('qsService').value;

      if (qsFromVal && fFrom) fFrom.value = qsFromVal;
      if (qsToVal && fTo) fTo.value = qsToVal;
      if (qsServiceVal && fService) fService.value = qsServiceVal;

      var parts = ['Leistung: ' + qsServiceVal];
      if (qsFromVal) parts.push('Auszug: ' + qsFromVal);
      if (qsToVal) parts.push('Einzug: ' + qsToVal);

      var nextFocus = !qsFromVal ? fFrom : (!qsToVal ? fTo : fName);
      jumpToQuoteForm('Aus der Schnellanfrage übernommen — ' + parts.join(' · '), nextFocus);
    });
  }

  /* Leistungskarten-Buttons */
  document.querySelectorAll('[data-select-service]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var service = btn.getAttribute('data-select-service');
      if (fService && service) fService.value = service;
      jumpToQuoteForm('Gewählte Leistung übernommen: ' + service, fFrom);
    });
  });

  /* OWL-Städteleiste */
  document.querySelectorAll('[data-select-city]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var city = btn.getAttribute('data-select-city');
      if (fFrom && city) fFrom.value = city;
      jumpToQuoteForm('Auszugsort übernommen: ' + city, fTo);
    });
  });

  /* Hauptformular */
  if (mainQuoteForm) {
    mainQuoteForm.addEventListener('input', function (e) {
      if (e.target && e.target.classList && e.target.classList.contains('has-error')) {
        e.target.classList.remove('has-error');
      }
    });

    mainQuoteForm.addEventListener('submit', function (e) {
      e.preventDefault();
      if (formErrorBanner) formErrorBanner.className = 'form-banner';

      var hp = document.getElementById('fCompanyHp');
      if (hp && hp.value.trim() !== '') return;

      var fArea = document.getElementById('fArea');
      var fDate = document.getElementById('fDate');
      var fPhone = document.getElementById('fPhone');
      var fEmail = document.getElementById('fEmail');
      var fNotes = document.getElementById('fNotes');
      var fConsent = document.getElementById('fConsent');

      if (fFrom.value.trim().length < 2) return showFormError('Bitte geben Sie Ihren Auszugsort (PLZ / Ort) an.', fFrom);
      if (fTo.value.trim().length < 2) return showFormError('Bitte geben Sie Ihren Einzugsort (PLZ / Ort) an.', fTo);
      if (fName.value.trim().length < 2) return showFormError('Bitte geben Sie Ihren Namen an.', fName);
      if (fPhone.value.trim().length < 5) return showFormError('Bitte geben Sie eine gültige Telefonnummer an.', fPhone);
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(fEmail.value.trim())) return showFormError('Bitte geben Sie eine gültige E-Mail-Adresse an.', fEmail);
      if (!fConsent.checked) return showFormError('Bitte stimmen Sie der Verarbeitung gemäß Datenschutzerklärung zu.', fConsent);

      var payload = new FormData();
      payload.append('auszug_ort', fFrom.value.trim());
      payload.append('einzug_ort', fTo.value.trim());
      payload.append('wohnflaeche', fArea ? fArea.value.trim() : '');
      payload.append('leistung', fService.value);
      payload.append('wunschtermin', fDate ? fDate.value : '');
      payload.append('name', fName.value.trim());
      payload.append('telefon', fPhone.value.trim());
      payload.append('email', fEmail.value.trim());
      payload.append('nachricht', fNotes ? fNotes.value.trim() : '');
      payload.append('einwilligung', fConsent.checked ? '1' : '0');
      payload.append('company_hp', hp ? hp.value.trim() : '');
      payload.append('elapsed_ms', String(Date.now() - formOpenedAt));

      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.dataset.originalText = submitBtn.textContent;
        submitBtn.textContent = 'Wird gesendet …';
      }

      function resetSubmitButton() {
        if (submitBtn) {
          submitBtn.disabled = false;
          if (submitBtn.dataset.originalText) submitBtn.textContent = submitBtn.dataset.originalText;
        }
      }

      fetch(API_URL, { method: 'POST', body: payload, headers: { Accept: 'application/json' } })
        .then(function (res) {
          return res.json().catch(function () {
            return { ok: false, error: 'Der Server hat eine unerwartete Antwort geliefert (HTTP ' + res.status + ').' };
          });
        })
        .then(function (data) {
          if (!data || !data.ok) {
            showFormError(data && data.error ? data.error : 'Die Anfrage konnte nicht gesendet werden. Bitte versuchen Sie es später erneut.');
            return;
          }
          renderConfirmation(data);
        })
        .catch(function () {
          showFormError('Keine Verbindung zum Server. Bitte nutzen Sie alternativ Telefon oder WhatsApp – die Daten bleiben in diesem Formular erhalten.');
        })
        .finally(resetSubmitButton);
    });
  }

  function renderConfirmation(data) {
    var refCodeEl = document.getElementById('refCode');
    var confirmSummaryEl = document.getElementById('confirmSummary');

    if (refCodeEl) refCodeEl.textContent = data.ref || '—';

    if (confirmSummaryEl) {
      confirmSummaryEl.innerHTML = '';
      (data.summary || []).forEach(function (pair) {
        var line = document.createElement('div');
        var strong = document.createElement('strong');
        strong.textContent = pair[0] + ' ';
        var text = document.createElement('span');
        text.textContent = pair[1];
        line.appendChild(strong);
        line.appendChild(text);
        confirmSummaryEl.appendChild(line);
      });
    }

    var quoteFormWrap = mainQuoteForm;
    if (quoteFormWrap) quoteFormWrap.style.display = 'none';
    if (formPrefillBanner) formPrefillBanner.className = 'form-banner';
    if (formConfirmation) formConfirmation.classList.add('is-visible');
    var section = document.getElementById('kontakt');
    if (section) section.scrollIntoView({ behavior: 'smooth' });
  }

  var newQuoteBtn = document.getElementById('newQuoteBtn');
  if (newQuoteBtn) {
    newQuoteBtn.addEventListener('click', function () {
      mainQuoteForm.reset();
      document.querySelectorAll('.control.has-error').forEach(function (el) {
        el.classList.remove('has-error');
      });
      formOpenedAt = Date.now();
      formConfirmation.classList.remove('is-visible');
      mainQuoteForm.style.display = 'block';
      if (formErrorBanner) formErrorBanner.className = 'form-banner';
    });
  }
})();
