/* Register lab: sends each step to the API and follows the "next" page it answers with. */
(function () {
  'use strict';
  var $ = function (sel, root) { return (root || document).querySelector(sel); };
  var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

  function api(path, body) {
    var opts = { method: body === undefined ? 'GET' : 'POST', headers: { Accept: 'application/json' }, credentials: 'same-origin' };
    if (body instanceof FormData) {
      opts.body = body;
    } else if (body !== undefined) {
      opts.headers['Content-Type'] = 'application/json';
      opts.body = JSON.stringify(body);
    }
    return fetch('api/' + path, opts).then(function (res) {
      return res.json().catch(function () {
        // not JSON: the server failed before the API could answer (missing config.php, database down)
        return { ok: false, message: 'ระบบขัดข้อง (HTTP ' + res.status + ') กรุณาแจ้งผู้สอน' };
      }).then(function (data) {
        data.status = res.status;
        return data;
      });
    }, function () {
      return { ok: false, status: 0, message: 'เชื่อมต่อเซิร์ฟเวอร์ไม่ได้ กรุณาลองใหม่' };
    });
  }

  function showAlert(form, message) {
    var box = $('[role="alert"]', form) || $('[role="alert"]');
    if (!box) return;
    $('[data-message]', box).textContent = message || '';
    box.hidden = !message;
  }

  function showErrors(form, errors) {
    $$('.field-error', form).forEach(function (p) { p.hidden = true; p.textContent = ''; });
    $$('[aria-invalid]', form).forEach(function (el) { el.removeAttribute('aria-invalid'); });
    Object.keys(errors || {}).forEach(function (name) {
      var p = $('#err-' + name, form);
      var input = form.elements[name];
      if (p) { p.textContent = errors[name]; p.hidden = false; }
      if (input && input.setAttribute) input.setAttribute('aria-invalid', 'true');
    });
    var first = Object.keys(errors || {})[0];
    if (first && form.elements[first] && form.elements[first].focus) form.elements[first].focus();
  }

  function busy(form, on) {
    var btn = $('button:not([type="button"])', form);
    if (btn) btn.disabled = on;
    form.setAttribute('aria-busy', on ? 'true' : 'false');
  }

  function go(next) {
    if (next) window.location.href = next;
  }

  /* step 1: open a registration and receive its auth_id */
  var start = $('[data-start]');
  if (start) {
    start.addEventListener('click', function () {
      start.disabled = true;
      api('start.php', {}).then(function (r) {
        if (r.ok) return go(r.next);
        start.disabled = false;
        showAlert(document, r.message);
      });
    });
  }

  /* step 2: terms */
  var terms = $('#terms-form');
  if (terms) {
    terms.addEventListener('submit', function (e) {
      e.preventDefault();
      var accepted = terms.elements.accepted.checked;
      var err = window.checkTerms ? window.checkTerms(accepted) : null;
      showAlert(terms, '');
      if (err) return showErrors(terms, { accepted: err });
      showErrors(terms, {});
      busy(terms, true);
      api('accept-terms.php', { auth_id: terms.elements.auth_id.value, accepted: accepted ? 1 : 0 }).then(function (r) {
        busy(terms, false);
        if (r.ok || r.status === 409) return go(r.next);
        showErrors(terms, r.errors);
        if (!r.errors || !Object.keys(r.errors).length) showAlert(terms, r.message);
      });
    });
  }

  /* step 3: profile */
  var profile = $('#profile-form');
  if (profile) {
    var photo = profile.elements.photo;
    var preview = $('[data-testid="photo-preview"]', profile);
    photo.addEventListener('change', function () {
      var file = photo.files[0];
      var isImage = file && /^image\//.test(file.type);
      preview.classList.toggle('hidden', !isImage);
      $('[data-photo-empty]', profile).classList.toggle('hidden', !!isImage);
      if (isImage) preview.src = URL.createObjectURL(file);
    });

    profile.addEventListener('submit', function (e) {
      e.preventDefault();
      var v = {};
      ['student_id', 'first_name', 'last_name', 'email', 'phone'].forEach(function (n) { v[n] = profile.elements[n].value.trim(); });
      v.password = profile.elements.password.value;
      v.password_confirm = profile.elements.password_confirm.value;
      showAlert(profile, '');
      var errors = window.checkProfile ? window.checkProfile(v, photo.files[0]) : {};
      showErrors(profile, errors);
      if (Object.keys(errors).length) return;

      busy(profile, true);
      api('profile.php', new FormData(profile)).then(function (r) {
        busy(profile, false);
        if (r.ok || r.status === 409) return go(r.next);
        // roster and mule answers are about the whole application, not one field
        if (r.code) {
          showErrors(profile, {});
          return showAlert(profile, r.message);
        }
        showErrors(profile, r.errors);
        if (!r.errors || !Object.keys(r.errors).length) showAlert(profile, r.message);
      });
    });
  }

  /* login */
  var login = $('#login-form');
  if (login) {
    login.addEventListener('submit', function (e) {
      e.preventDefault();
      showAlert(login, '');
      busy(login, true);
      api('login.php', { student_id: login.elements.student_id.value.trim(), password: login.elements.password.value }).then(function (r) {
        busy(login, false);
        if (r.ok) return go(r.next);
        showAlert(login, r.message);
      });
    });
  }

  var logout = $('[data-logout]');
  if (logout) {
    logout.addEventListener('click', function () {
      api('logout.php', {}).then(function (r) { go(r.next || 'login.php'); });
    });
  }

  $$('[data-toggle-password]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = document.getElementById(btn.getAttribute('data-toggle-password'));
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      $('[data-eye="on"]', btn).classList.toggle('hidden', show);
      $('[data-eye="off"]', btn).classList.toggle('hidden', !show);
    });
  });
})();
