/* ============================================================================
   BATIPILOT - page de connexion (formulaire de login Symfony Security)
   - vérifie que les deux champs sont remplis avant l'envoi ;
   - « Mot de passe oublié ? » : message.
   ============================================================================ */
(function () {
  'use strict';

  const { $ } = BP;
  const form = $('#login-form');
  const id = $('#username');
  const pwd = $('#password');
  if (!form || !id || !pwd) return;

  // Pas d'animation d'accueil après la connexion : on efface un éventuel ancien marqueur
  try { sessionStorage.removeItem('bp_welcome'); } catch (err) { /* ignore */ }

  form.addEventListener('submit', e => {
    const login = id.value.trim();
    id.classList.toggle('is-invalid', !login);
    pwd.classList.toggle('is-invalid', !pwd.value);
    $('#password-feedback').hidden = !!pwd.value;
    if (!login || !pwd.value) {
      e.preventDefault();
      (login ? pwd : id).focus();
      return;
    }
  });

  [id, pwd].forEach(el => el.addEventListener('input', () => {
    el.classList.remove('is-invalid');
    if (el === pwd) $('#password-feedback').hidden = true;
  }));

  const forgot = $('#login-forgot');
  if (forgot) forgot.addEventListener('click', () => BP.toast('Contactez l’administrateur pour réinitialiser votre mot de passe.', 'info'));
})();
