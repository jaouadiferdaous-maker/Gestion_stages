// Gestion des Stages — script commun
// 1) Confirmation avant les actions destructrices (liens de suppression, etc.)
// 2) Fermeture automatique des alertes de succès après quelques secondes
// 3) Recherche instantanée dans les tableaux marqués data-search-table

document.addEventListener('DOMContentLoaded', function () {
  // Confirmation : tout lien/bouton avec data-confirm, ou pointant vers
  // une page de suppression (*_delete.php, delete_*.php)
  document.querySelectorAll('a[href], button[data-confirm]').forEach(function (el) {
    var href = el.getAttribute('href') || '';
    var isDelete = /(delete|supprimer)/i.test(href);
    if (!el.hasAttribute('data-confirm') && !isDelete) return;
    el.addEventListener('click', function (e) {
      var msg = el.getAttribute('data-confirm') ||
        'Confirmer cette suppression ? Cette action est définitive.';
      if (!window.confirm(msg)) e.preventDefault();
    });
  });

  // Alertes de succès : disparition douce après 5 secondes
  document.querySelectorAll('.alert-success').forEach(function (alert) {
    setTimeout(function () {
      alert.style.transition = 'opacity .5s ease';
      alert.style.opacity = '0';
      setTimeout(function () { alert.remove(); }, 500);
    }, 5000);
  });

  // Filtre de tableau : <input data-search-target="#idDuTableau">
  document.querySelectorAll('input[data-search-target]').forEach(function (input) {
    var table = document.querySelector(input.getAttribute('data-search-target'));
    if (!table) return;
    input.addEventListener('input', function () {
      var q = input.value.toLowerCase().trim();
      table.querySelectorAll('tbody tr').forEach(function (row) {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
      });
    });
  });
});

document.addEventListener('DOMContentLoaded', function () {
  // Menu mobile de la topbar (remplace le JS Bootstrap) :
  // bouton [data-gs-toggle="#id"] -> bascule .show sur la cible.
  document.querySelectorAll('[data-gs-toggle]').forEach(function (btn) {
    var target = document.querySelector(btn.getAttribute('data-gs-toggle'));
    if (!target) return;
    btn.addEventListener('click', function () {
      var open = target.classList.toggle('show');
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      btn.setAttribute('aria-label', open ? 'Fermer le menu' : 'Ouvrir le menu');
    });
  });

  // Fermeture manuelle des alertes (ancien data-bs-dismiss="alert").
  document.querySelectorAll('[data-bs-dismiss="alert"], .alert .btn-close').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var alert = btn.closest('.alert');
      if (alert) alert.remove();
    });
  });
});

// ---------- Animations v8 : révélation au défilement + transition pages
(function () {
  var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  document.addEventListener('DOMContentLoaded', function () {
    document.body.classList.add('gs-entering');

    // Révélation douce des sections/cartes de la page d'accueil au scroll
    var targets = document.querySelectorAll(
      '.lp-section-title,.lp-section-sub,.lp-card,.lp-step,.lp-final-cta');
    if (!reduced && 'IntersectionObserver' in window && targets.length) {
      var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (e) {
          if (e.isIntersecting) {
            e.target.classList.add('gs-visible');
            io.unobserve(e.target);
          }
        });
      }, { threshold: 0.12 });
      targets.forEach(function (el) {
        el.classList.add('gs-reveal');
        io.observe(el);
      });
    }

    // Transition douce vers la page suivante (liens internes uniquement).
    // On laisse passer : nouvel onglet, ancre, téléchargement, suppression
    // (confirmation gérée plus haut), modificateurs clavier.
    if (reduced) return;
    document.querySelectorAll('a[href]').forEach(function (a) {
      a.addEventListener('click', function (e) {
        var href = a.getAttribute('href') || '';
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey ||
            e.shiftKey || e.altKey || a.target === '_blank' ||
            a.hasAttribute('download') || a.hasAttribute('data-confirm') ||
            href.charAt(0) === '#' || /^(mailto:|tel:|javascript:)/i.test(href) ||
            /(delete|supprimer|logout)/i.test(href)) return;
        var url;
        try { url = new URL(a.href, window.location.href); } catch (err) { return; }
        if (url.origin !== window.location.origin) return;
        if (url.pathname === window.location.pathname && url.hash) return;
        e.preventDefault();
        document.body.classList.add('gs-leaving');
        setTimeout(function () { window.location.href = a.href; }, 340);
      });
    });
  });

  // Retour arrière navigateur : ne pas rester en fondu sortant
  window.addEventListener('pageshow', function () {
    document.body.classList.remove('gs-leaving');
  });
})();
