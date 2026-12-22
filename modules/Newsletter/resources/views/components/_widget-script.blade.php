{{-- Wysyłka formularza zapisu w tle (data-nlw-*): wspólna dla widżetu i własnych układów szablonów. --}}
@once
<script>
(function(){
  document.querySelectorAll('[data-nlw-form]').forEach(function(form){
    if (form.dataset.nlwReady) return; form.dataset.nlwReady = '1';
    var email = form.querySelector('[data-nlw-email]'), emailEr = form.querySelector('[data-nlw-email-err]');
    var consent = form.querySelector('[data-nlw-consent]'), consEr = form.querySelector('[data-nlw-consent-err]');
    var btn = form.querySelector('[data-nlw-submit]'), label = form.querySelector('[data-nlw-label]'), status = form.querySelector('[data-nlw-status]');
    var original = label.textContent;
    function showError(el, msgEl, msg){ msgEl.textContent = msg; msgEl.hidden = !msg; el.setAttribute('aria-invalid', msg ? 'true' : 'false'); }
    function validate(){
      var ok = true, v = email.value.trim();
      if (!v) { showError(email, emailEr, 'Podaj adres e-mail.'); ok = false; }
      else if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v)) { showError(email, emailEr, 'Ten adres wygląda na niepoprawny. Sprawdź, czy zawiera znak @ i domenę.'); ok = false; }
      else showError(email, emailEr, '');
      if (!consent.checked) { showError(consent, consEr, 'Zaznacz zgodę, aby się zapisać.'); ok = false; } else showError(consent, consEr, '');
      if (!ok) (v ? consent : email).focus();
      return ok;
    }
    email.addEventListener('blur', validate);
    form.addEventListener('submit', function(e){
      e.preventDefault();
      status.textContent = ''; status.className = 'nlw__status';
      if (!validate()) return;
      btn.disabled = true; btn.setAttribute('aria-busy', 'true'); label.textContent = 'Zapisuję…';
      fetch(form.action, { method: 'POST', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: new FormData(form), credentials: 'same-origin' })
        .then(function(res){ return res.json().catch(function(){ return {}; }).then(function(data){ return { res: res, data: data }; }); })
        .then(function(r){
          if (r.res.ok) {
            form.querySelectorAll('.nlw__row, .nlw__topics, .nlw__consent, .nlw__actions, .nlw__field, .nlw__error').forEach(function(n){ n.hidden = true; });
            status.className = 'nlw__status nlw__status--ok'; status.textContent = status.dataset.success; status.focus();
          } else if (r.res.status === 422 && r.data.errors) {
            var first = ''; Object.keys(r.data.errors).forEach(function(k){ if (!first) first = r.data.errors[k][0]; });
            if (r.data.errors.email) showError(email, emailEr, r.data.errors.email[0]);
            if (r.data.errors.consent) showError(consent, consEr, r.data.errors.consent[0]);
            status.className = 'nlw__status nlw__status--err'; status.textContent = first || 'Popraw dane w formularzu.';
            if (r.data.errors.form_answer) { form.submit(); }
          } else if (r.res.status === 429) {
            status.className = 'nlw__status nlw__status--err'; status.textContent = 'Zbyt wiele prób. Spróbuj ponownie za minutę.';
          } else { throw new Error('server'); }
        })
        .catch(function(){ status.className = 'nlw__status nlw__status--err'; status.textContent = 'Nie udało się wysłać formularza. Spróbuj ponownie za chwilę.'; })
        .finally(function(){ btn.disabled = false; btn.removeAttribute('aria-busy'); label.textContent = original; });
    });
  });
})();
</script>
@endonce
