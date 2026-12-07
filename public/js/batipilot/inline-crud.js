/* ============================================================================
   Ajout et renommage directement dans le tableau (sans page « Nouveau » / « Modifier »).

   Tableau :
     <table class="js-inline-crud" id="…"
            data-new-url="…"            URL de la route new (formulaire Symfony)
            data-form-name="…"          nom du formulaire (ex. statut_chantier)
            data-csrf="…"               csrf_token('submit') (CSRF sans état du projet)
            data-max-length="50"
            data-placeholder="…"
            data-duplicate-message="…">
   Bouton d'ajout :  <button data-inline-add="id du tableau">
   Ligne :           <tr data-row-id data-edit-url data-nom data-archive>
                       <td class="js-nom-cell">…</td> … <div class="js-row-actions">…
                       <button data-inline-rename>Renommer</button>
   Ligne vide :      <tr class="js-inline-empty">
   ============================================================================ */
(function () {
  'use strict';

  function config(table) {
    const d = table.dataset;
    return {
      newUrl: d.newUrl,
      formName: d.formName,
      csrf: d.csrf,
      maxLength: parseInt(d.maxLength || '100', 10),
      placeholder: d.placeholder || 'Nom…',
      duplicateMessage: d.duplicateMessage || 'Ce nom existe déjà.',
    };
  }

  function existingNames(table, exceptRow) {
    return Array.from(table.querySelectorAll('tbody tr[data-row-id]'))
      .filter(row => row !== exceptRow)
      .map(row => (row.dataset.nom || '').trim().toLowerCase())
      .filter(Boolean);
  }

  function validate(table, value, exceptRow) {
    const cfg = config(table);
    const nom = value.trim();
    if (!nom) return 'Veuillez saisir un nom.';
    if (nom.length > cfg.maxLength) return `Le nom est trop long (${nom.length}/${cfg.maxLength} caractères maximum).`;
    if (existingNames(table, exceptRow).includes(nom.toLowerCase())) return cfg.duplicateMessage;
    return null;
  }

  function serverError(html, fallback) {
    const doc = new DOMParser().parseFromString(html, 'text/html');
    const el = doc.querySelector('.invalid-feedback, .form-error-message, .alert-danger');
    return el && el.textContent.trim() ? el.textContent.trim() : fallback;
  }

  /* Construit le petit formulaire (champ + message d'erreur) et branche Entrée / Échap / envoi. */
  function buildEditor(table, { url, value, archive, exceptRow, onCancel }) {
    const cfg = config(table);
    const form = document.createElement('form');
    form.className = 'bp-inline-edit';
    form.method = 'post';
    form.action = url;
    form.id = 'js-inline-form-' + Date.now();

    const input = document.createElement('input');
    input.type = 'text';
    input.className = 'bp-inline-edit__input';
    input.name = `${cfg.formName}[nom]`;
    input.placeholder = cfg.placeholder;
    input.value = value;
    input.required = true;

    const error = document.createElement('small');
    error.className = 'bp-inline-edit__error';
    error.hidden = true;

    const hidden = (name, val) => {
      const h = document.createElement('input');
      h.type = 'hidden';
      h.name = `${cfg.formName}[${name}]`;
      h.value = val;
      return h;
    };

    form.append(input, hidden('archive', archive), hidden('_token', cfg.csrf), error);

    const showError = msg => {
      error.textContent = msg;
      error.hidden = false;
      input.classList.add('is-invalid');
      input.focus();
    };
    const clearError = () => {
      error.hidden = true;
      input.classList.remove('is-invalid');
    };

    const actions = document.createElement('div');
    actions.className = 'bp-actions';
    const submitBtn = document.createElement('button');
    submitBtn.type = 'submit';
    submitBtn.className = 'bp-link bp-link-btn';
    submitBtn.setAttribute('form', form.id);
    submitBtn.textContent = 'Valider';
    const cancelBtn = document.createElement('button');
    cancelBtn.type = 'button';
    cancelBtn.className = 'bp-link bp-link-btn';
    cancelBtn.textContent = 'Annuler';
    actions.append(submitBtn, cancelBtn);

    input.addEventListener('input', clearError);
    input.addEventListener('keydown', e => {
      if (e.key === 'Escape') { e.preventDefault(); onCancel(); }
    });
    cancelBtn.addEventListener('click', onCancel);

    form.addEventListener('submit', async e => {
      e.preventDefault();
      const msg = validate(table, input.value, exceptRow);
      if (msg) { showError(msg); return; }

      submitBtn.disabled = true;
      try {
        const res = await fetch(url, {
          method: 'POST',
          body: new FormData(form),
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (res.redirected) { window.location.reload(); return; }
        showError(serverError(await res.text(), "Erreur lors de l'enregistrement."));
      } catch (err) {
        showError('Erreur réseau, réessayez.');
      }
      submitBtn.disabled = false;
    });

    return { form, input, actions };
  }

  /* --- Ajout --- */
  document.addEventListener('click', e => {
    const btn = e.target.closest('[data-inline-add]');
    if (!btn) return;
    const table = document.getElementById(btn.dataset.inlineAdd);
    if (!table) return;
    const tbody = table.tBodies[0];

    const existing = tbody.querySelector('.js-inline-new');
    if (existing) { existing.querySelector('input[type="text"]').focus(); return; }

    const empty = tbody.querySelector('.js-inline-empty');
    if (empty) empty.hidden = true;

    const tr = document.createElement('tr');
    tr.className = 'js-inline-new';
    const nomCell = document.createElement('td');
    nomCell.colSpan = 2;
    nomCell.dataset.label = 'Nom';
    const actionsCell = document.createElement('td');
    actionsCell.className = 'is-end';
    actionsCell.dataset.label = 'Actions';

    const editor = buildEditor(table, {
      url: config(table).newUrl,
      value: '',
      archive: '0',
      exceptRow: null,
      onCancel: () => { tr.remove(); if (empty) empty.hidden = false; },
    });

    nomCell.append(editor.form);
    actionsCell.append(editor.actions);
    tr.append(nomCell, actionsCell);
    tbody.prepend(tr);
    editor.input.focus();
  });

  /* --- Renommage --- */
  document.addEventListener('click', e => {
    const btn = e.target.closest('[data-inline-rename]');
    if (!btn) return;
    const tr = btn.closest('tr[data-row-id]');
    const table = btn.closest('table.js-inline-crud');
    if (!tr || !table || tr.dataset.editing) return;

    // Une seule ligne en édition à la fois
    table.querySelectorAll('tr[data-editing]').forEach(row => row._inlineCancel && row._inlineCancel());

    const nomCell = tr.querySelector('.js-nom-cell');
    const actionsBox = tr.querySelector('.js-row-actions');
    const originalNom = nomCell.innerHTML;
    const originalActions = Array.from(actionsBox.childNodes);

    const cancel = () => {
      nomCell.innerHTML = originalNom;
      actionsBox.replaceChildren(...originalActions);
      delete tr.dataset.editing;
      tr._inlineCancel = null;
    };

    const editor = buildEditor(table, {
      url: tr.dataset.editUrl,
      value: tr.dataset.nom || '',
      archive: tr.dataset.archive || '0',
      exceptRow: tr,
      onCancel: cancel,
    });

    tr.dataset.editing = '1';
    tr._inlineCancel = cancel;
    nomCell.replaceChildren(editor.form);
    actionsBox.replaceChildren(...editor.actions.childNodes);
    editor.input.focus();
    editor.input.select();
  });
})();
