/* ============================================================================
   BATIPILOT - page de connexion (formulaire de login Symfony Security)
   - vérifie que les deux champs sont remplis avant l'envoi ;
   - pose le marqueur « bp_welcome » : la page suivante joue l'animation
     d'accueil (voir bp-ui.js et base.html.twig) ;
   - « Mot de passe oublié ? » et connexions Google / Facebook / Apple : message.
   ============================================================================ */
(function () {
  'use strict';

  const { $ } = BP;
  const form = $('#login-form');
  const id = $('#username');
  const pwd = $('#password');
  if (!form || !id || !pwd) return;

  // Arriver (ou revenir après une erreur) sur la connexion : pas d'animation en attente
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
    // Joué seulement si la connexion réussit : en cas d'erreur on revient ici et le marqueur est effacé
    try { sessionStorage.setItem('bp_welcome', '1'); } catch (err) { /* ignore */ }
  });

  [id, pwd].forEach(el => el.addEventListener('input', () => {
    el.classList.remove('is-invalid');
    if (el === pwd) $('#password-feedback').hidden = true;
  }));

  const forgot = $('#login-forgot');
  if (forgot) forgot.addEventListener('click', () => BP.toast('Contactez l’administrateur pour réinitialiser votre mot de passe.', 'info'));
  BP.$$('[data-login-social]').forEach(btn => btn.addEventListener('click', () => {
    BP.toast('Connexion avec ' + btn.dataset.loginSocial + ' non disponible.', 'info');
  }));
})();
