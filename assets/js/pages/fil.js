(function () {
  var form = document.getElementById('publier');
  var texte = document.getElementById('gfi-texte');
  var forum = form.querySelector('.gfi-vers-forum');
  var envoyer = document.getElementById('gfi-envoyer');
  var aides = {
    travail: 'Un chantier terminé, une réalisation, une nouvelle machine, avec une ou plusieurs photos',
    besoin: 'Le métier recherché, le lieu, les dates et ce que vous proposez',
    rdv: 'Le lieu, la date et le sujet du rendez-vous',
    question: 'Votre question sera publiée sur le forum'
  };
  form.addEventListener('change', function (e) {
    if (e.target.name !== 'intention') return;
    texte.placeholder = aides[e.target.value];
    forum.hidden = e.target.value !== 'question';
  });
  /* Zone de publication repliée : elle s'ouvre au premier clic */
  function ouvrir() { form.classList.remove('gfi-replie'); texte.rows = 3; }
  texte.addEventListener('focus', ouvrir);
  form.querySelector('.gfi-intentions').addEventListener('click', ouvrir);
  /* Fil : quatre publications d'abord */
  var pubs = [].slice.call(document.querySelectorAll('.gfi-pub'));
  var plus = document.getElementById('gfi-plus');
  pubs.forEach(function (x, i) { if (i >= 4) x.classList.add('gfi-cache'); });
  plus.addEventListener('click', function () {
    pubs.forEach(function (x) { x.classList.remove('gfi-cache'); });
    plus.hidden = true; document.querySelector('.gfi-fin').hidden = false;
  });
  document.querySelector('.gfi-fermer').addEventListener('click', function () { document.getElementById('gfi-accueil').hidden = true; });
  var puces = document.querySelectorAll('.gfi-tri .puce');
  puces.forEach(function (b) {
    b.addEventListener('click', function () {
      puces.forEach(function (x) { x.setAttribute('aria-pressed', x === b); });
      document.querySelectorAll('.gfi-pub').forEach(function (p) { p.hidden = b.dataset.type !== 'tout' && p.dataset.type !== b.dataset.type; if (b.dataset.type !== 'tout') p.classList.remove('gfi-cache'); });
      if (b.dataset.type !== 'tout') { plus.hidden = true; }
    });
  });
  document.querySelectorAll('[data-compte]').forEach(function (b) {
    b.addEventListener('click', function () {
      var on = b.getAttribute('aria-pressed') !== 'true';
      b.setAttribute('aria-pressed', on);
      b.querySelector('.mono').textContent = +b.dataset.compte + (on ? 1 : 0);
    });
  });
  document.querySelectorAll('.gfi-bascule').forEach(function (b) {
    var avant = b.textContent;
    b.addEventListener('click', function () {
      var on = b.getAttribute('aria-pressed') !== 'true';
      b.setAttribute('aria-pressed', on);
      b.textContent = on ? b.dataset.on : avant;
    });
  });
  var nb = document.getElementById('gfi-nb-inv');
  document.querySelectorAll('[data-rep]').forEach(function (b) {
    b.addEventListener('click', function () {
      var li = b.closest('li');
      li.querySelector('.gfi-duo').outerHTML = '<span class="gfi-meta">Invitation ' + b.dataset.rep + '</span>';
      nb.textContent = Math.max(0, +nb.textContent - 1);
    });
  });
  document.querySelectorAll('.gfi-partager').forEach(function (b) {
    b.addEventListener('click', function () {
      var t = b.lastChild;
      t.textContent = 'Lien copié';
      setTimeout(function () { t.textContent = 'Partager'; }, 2500);
    });
  });
})();
