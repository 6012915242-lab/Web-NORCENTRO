(() => {
  const form = document.getElementById('nc-login-form');
  if (!form) return;
  const password = document.getElementById('nc-password'),
    toggle = document.getElementById('nc-toggle'),
    caps = document.getElementById('nc-caps'),
    submit = form.querySelector('[type=submit]');
  toggle.addEventListener('click', () => {
    const show = password.type === 'password';
    password.type = show ? 'text' : 'password';
    toggle.textContent = show ? 'Ocultar' : 'Mostrar';
    toggle.setAttribute('aria-pressed', String(show));
  });
  for (const event of ['keydown', 'keyup']) password.addEventListener(event, e => {
    caps.hidden = !e.getModifierState('CapsLock');
  });
  password.addEventListener('blur', () => {
    caps.hidden = true;
  });
  form.addEventListener('submit', () => {
    submit.disabled = true;
    submit.textContent = 'Verificando…';
  });
  window.addEventListener('pageshow', () => {
    submit.disabled = false;
    submit.textContent = '⏻  INICIAR SESIÓN';
  });
})();
