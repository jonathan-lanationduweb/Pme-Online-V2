(function () {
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
  /* Publier, enregistrer, partager, commenter */
  var flux = document.querySelector('.gfi-flux'), S = window.PMESocial, compte = PME.comptes[PME.type()] || {};
  function fiche(p) {
    var h = p.querySelector('.gfi-pub-titre, .s-rdv-titre') || p.querySelector('p:not(.gfi-meta):not(.gfi-type)'), im = p.querySelector('.gfi-photo'), a = p.querySelector('.gfi-auteur'), c = p.querySelector('.gfi-carre, .avatar');
    return { id: 'fil-' + p.id, titre: h ? h.textContent.trim().slice(0, 120) : 'Publication', sous: a ? a.textContent : 'PME-Online', ini: c ? c.textContent.trim() : 'PO', img: im ? im.getAttribute('src') : '', url: 'fil.html#' + p.id, tmp: !!p.dataset.moi };
  }
  function equiper(p) {
    var r = p.querySelector('.gfi-actions'); if (!r) return;
    if (!r.querySelector('.gfi-partager')) r.insertAdjacentHTML('beforeend', '<button class="gfi-action gfi-partager" type="button">Partager</button>');
    var pa = r.querySelector('.gfi-partager'); pa.innerHTML = S.ic('avion') + 'Partager';
    pa.insertAdjacentHTML('afterend', '<button class="gfi-action gfi-garder" type="button" aria-pressed="false">' + S.ic('signet') + '<span>Enregistrer</span></button>');
    if (p.classList.contains('sur-sombre')) r.querySelectorAll('.gfi-partager, .gfi-garder').forEach(function (b) { b.classList.add('gfi-action-clair'); });
    S.peindre(r.querySelector('.gfi-garder'), S.garde('fil-' + p.id));
    var bc = [].filter.call(r.querySelectorAll('button'), function (x) { return /^\s*Commenter/.test(x.textContent); })[0];
    if (bc) { p.coms = { id: p.id, maj: function (n) { bc.querySelector('.mono').textContent = n; } }; p.coms.maj(S.nbCom(p.id)); S.apercu(r, p.coms); }
  }
  pubs.forEach(equiper);
  document.addEventListener('pme-gardes', function () { document.querySelectorAll('.gfi-garder').forEach(function (g) { S.peindre(g, S.garde('fil-' + g.closest('.gfi-pub').id)); }); });
  flux.addEventListener('click', function (e) {
    var b = e.target.closest('button.gfi-action'); if (!b) return; var p = b.closest('.gfi-pub');
    if (b.classList.contains('gfi-partager')) { var o = fiche(p); S.partager({ titre: o.titre, url: o.url }); }
    else if (b.classList.contains('gfi-garder')) S.enregistrer(b, fiche(p));
    else if (p.coms && /^\s*Commenter/.test(b.textContent)) S.commentaires(p.coms, true);
  });
  S.installer({
    types: [['travail', 'Un travail'], ['besoin', 'Un besoin'], ['question', 'Une question']],
    publie: function (p) {
      var a = document.createElement('article'); a.className = 'gfi-pub'; a.id = 'fil-' + (p.rdv || 'm' + Date.now()); a.dataset.type = p.type; a.dataset.moi = 1;
      a.innerHTML = '<header class="gfi-pub-tete"><span class="gfi-carre" aria-hidden="true"></span><div><a class="gfi-auteur" href="entreprise.html"></a><p class="gfi-meta"></p></div><p class="gfi-type"></p></header>' + S.images(p, 'gfi-photo') + (p.texte ? '<p class="gfi-dit">' + S.texte(p.texte) + '</p>' : '') + S.bloc(p) + '<footer class="gfi-actions"><button class="gfi-action" type="button">' + S.ic('bulle') + 'Commenter <span class="mono">0</span></button></footer>';
      a.querySelector('.gfi-carre').textContent = compte.ini || 'V'; a.querySelector('.gfi-auteur').textContent = compte.nom || 'Vous';
      a.querySelector('.gfi-meta').textContent = (p.quand || 'à l\'instant').replace(/^./, function (c) { return c.toUpperCase(); }) + ' · visible par : ' + p.portee.toLowerCase().replace('pme', 'PME');
      a.querySelector('.gfi-type').textContent = p.lib.replace(/^Une? /, '').replace(/^./, function (c) { return c.toUpperCase(); });
      if (!p.quand) puces[0].click(); flux.prepend(a); equiper(a); return a;
    }
  });
  /* Lien vers une publication repliée */
  if (/^#fil-\d+$/.test(location.hash)) { var vise = document.querySelector(location.hash); if (vise) { if (vise.classList.contains('gfi-cache')) plus.click(); vise.scrollIntoView(); } }
})();
