/* ============================================================================
   BATIPILOT - pagination côté client des tableaux
   Ajouter sur <table> : class="js-paginated-table"
                         data-per-page="5"         (lignes par page, défaut 5)
                         data-item-label="tâche"   (libellé du compteur)
   ============================================================================ */
(function () {
  'use strict';

  document.querySelectorAll('.js-paginated-table').forEach(table => {
    const tbody = table.querySelector('tbody');
    if (!tbody) return;

    // Ignore les lignes de message vide (.bp-table__empty)
    const rows = Array.from(tbody.querySelectorAll('tr')).filter(row => !row.querySelector('.bp-table__empty'));

    const perPage = parseInt(table.dataset.perPage, 10) || 5;
    const label = table.dataset.itemLabel || 'élément';
    const total = rows.length;

    // Pas de barre si le tableau tient sur une seule page
    if (total <= perPage) return;

    const maxPages = Math.ceil(total / perPage);
    let page = 1;

    const paginationEl = document.createElement('div');
    paginationEl.className = 'bp-pagination';
    (table.closest('.bp-table-wrap') || table).insertAdjacentElement('afterend', paginationEl);

    function render() {
      const start = (page - 1) * perPage;
      const end = Math.min(start + perPage, total);

      rows.forEach((row, index) => {
        row.style.display = (index >= start && index < end) ? '' : 'none';
      });

      const info = `${start + 1}–${end} sur ${total} ${label}${total > 1 ? 's' : ''}`;

      let btns = `<button type="button" class="bp-page-btn" data-to="${page - 1}"${page === 1 ? ' disabled' : ''}>‹ Précédent</button>`;
      for (let i = 1; i <= maxPages; i++) {
        btns += `<button type="button" class="bp-page-btn${i === page ? ' is-current' : ''}" data-to="${i}"${i === page ? ' aria-current="page"' : ''}>${i}</button>`;
      }
      btns += `<button type="button" class="bp-page-btn" data-to="${page + 1}"${page === maxPages ? ' disabled' : ''}>Suivant ›</button>`;

      paginationEl.innerHTML = `<span>${info}</span><div class="bp-pagination__pages">${btns}</div>`;
    }

    paginationEl.addEventListener('click', e => {
      const btn = e.target.closest('.bp-page-btn[data-to]');
      if (!btn || btn.disabled) return;
      page = Number(btn.dataset.to);
      render();
    });

    render();
  });
})();
