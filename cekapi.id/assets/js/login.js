(() => {
  'use strict';
  const pass = document.getElementById('password');
  const eye  = document.getElementById('toggleEye');
  const on   = eye.querySelector('.ico-eye'), off = eye.querySelector('.ico-eye-off');
  eye.addEventListener('click', () => {
    const show = pass.type === 'password';
    pass.type = show ? 'text' : 'password';
    on.style.display  = show ? 'none' : '';
    off.style.display = show ? '' : 'none';
    eye.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
  });

  // ---- Modal Forget Password ----
  const ALLOWED_NAMES = new Set(['ayaa', 'rifda', 'indra', 'azmi', 'nawawi', 'galih']);
  const ADMIN_EMAIL   = 'timhebat@gmail.com';
  const ADMIN_PASS    = 'password';

  const forgot      = document.getElementById('forgot');
  const modal       = document.getElementById('forgotModal');
  const closeBtn    = document.getElementById('forgotClose');
  const checkForm   = document.getElementById('forgotCheckForm');
  const nameInput   = document.getElementById('forgotNameInput');
  const errEl       = document.getElementById('forgotErr');
  const resultEl    = document.getElementById('forgotResult');
  const greetEl     = document.getElementById('forgotGreet');
  const emailValEl  = document.getElementById('forgotEmailVal');
  const passValEl   = document.getElementById('forgotPassVal');
  const autofillBtn = document.getElementById('forgotAutofill');
  const usernameEl  = document.getElementById('username');

  function openForgotModal() {
    if (!modal) return;
    if (nameInput) nameInput.value = '';
    if (errEl) {
      errEl.textContent = '';
      errEl.hidden = true;
    }
    if (resultEl) resultEl.hidden = true;
    modal.hidden = false;
    modal.classList.add('show');
    setTimeout(() => nameInput && nameInput.focus(), 20);
  }

  function closeForgotModal() {
    if (!modal) return;
    modal.classList.remove('show');
    modal.hidden = true;
  }

  forgot && forgot.addEventListener('click', (e) => {
    e.preventDefault();
    openForgotModal();
  });

  closeBtn && closeBtn.addEventListener('click', closeForgotModal);

  modal && modal.addEventListener('click', (e) => {
    if (e.target === modal) closeForgotModal();
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && modal && modal.classList.contains('show')) {
      closeForgotModal();
    }
  });

  checkForm && checkForm.addEventListener('submit', (e) => {
    e.preventDefault();
    const rawName = (nameInput ? nameInput.value : '').trim();
    const key     = rawName.toLowerCase();

    if (!rawName) {
      if (resultEl) resultEl.hidden = true;
      if (errEl) {
        errEl.textContent = 'Tulis nama kamu dulu ya!';
        errEl.hidden = false;
      }
      nameInput && nameInput.focus();
      return;
    }

    if (ALLOWED_NAMES.has(key)) {
      if (errEl) {
        errEl.textContent = '';
        errEl.hidden = true;
      }
      if (greetEl) greetEl.textContent = 'Oke ' + rawName + ', ini akun adminnya:';
      if (emailValEl) emailValEl.textContent = ADMIN_EMAIL;
      if (passValEl) passValEl.textContent = ADMIN_PASS;
      if (resultEl) resultEl.hidden = false;
    } else {
      if (resultEl) resultEl.hidden = true;
      if (errEl) {
        errEl.textContent = 'Waduh, "' + rawName + '" bukan tim kami. Akses ditolak!';
        errEl.hidden = false;
      }
      nameInput && nameInput.focus();
    }
  });

  autofillBtn && autofillBtn.addEventListener('click', () => {
    if (usernameEl) usernameEl.value = ADMIN_EMAIL;
    if (pass) pass.value = ADMIN_PASS;
    closeForgotModal();
  });
})();
