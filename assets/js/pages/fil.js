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
    var h = p.querySelector('.gfi-pub-titre') || p.querySelector('p:not(.gfi-meta):not(.gfi-type)'), im = p.querySelector('.gfi-photo'), a = p.querySelector('.gfi-auteur'), c = p.querySelector('.gfi-carre, .avatar');
    return { id: 'fil-' + p.id, titre: h ? h.textContent.trim().slice(0, 120) : 'Publication', sous: a ? a.textContent : 'PME-Online', ini: c ? c.textContent.trim() : 'PO', img: im ? im.getAttribute('src') : '', url: 'fil.html#' + p.id, tmp: !!p.dataset.moi };
  }
  function equiper(p) {
    var r = p.querySelector('.gfi-actions'); if (!r) return;
    if (!r.querySelector('.gfi-partager')) r.insertAdjacentHTML('beforeend', '<button class="gfi-action gfi-partager" type="button">Partager</button>');
    var pa = r.querySelector('.gfi-partager'); pa.innerHTML = S.ic('avion') + 'Partager';
    pa.insertAdjacentHTML('afterend', '<button class="gfi-action gfi-garder" type="button" aria-pressed="false">' + S.ic('signet') + '<span>Enregistrer</span></button>');
    if (p.classList.contains('sur-sombre')) r.querySelectorAll('.gfi-partager, .gfi-garder').forEach(function (b) { b.classList.add('gfi-action-clair'); });
    S.peindre(r.querySelector('.gfi-garder'), S.garde('fil-' + p.id));
  }
  pubs.forEach(equiper);
  document.addEventListener('pme-gardes', function () { document.querySelectorAll('.gfi-garder').forEach(function (g) { S.peindre(g, S.garde('fil-' + g.closest('.gfi-pub').id)); }); });
  flux.addEventListener('click', function (e) {
    var b = e.target.closest('button.gfi-action'); if (!b) return; var p = b.closest('.gfi-pub');
    if (b.classList.contains('gfi-partager')) { var o = fiche(p); S.partager({ titre: o.titre, url: o.url }); }
    else if (b.classList.contains('gfi-garder')) S.enregistrer(b, fiche(p));
    else if (/^\s*Commenter/.test(b.textContent)) {
      var f = p.querySelector('.gfi-com');
      if (f) f.hidden = !f.hidden; else {
        f = document.createElement('form'); f.className = 'gfi-com';
        f.innerHTML = '<div></div><p><input class="saisie" required aria-label="Votre commentaire" placeholder="Votre commentaire" autocomplete="off"><button class="btn btn-action" type="submit">Envoyer</button></p>';
        f.addEventListener('submit', function (ev) {
          ev.preventDefault(); var i = f.querySelector('input'), l = document.createElement('p'), n = b.querySelector('.mono');
          l.innerHTML = '<strong></strong> <span></span>'; l.firstChild.textContent = compte.nom || 'Vous'; l.lastChild.textContent = i.value; f.firstChild.appendChild(l); i.value = ''; if (n) n.textContent = +n.textContent + 1;
        });
        b.closest('.gfi-actions').after(f);
      }
      b.setAttribute('aria-expanded', !f.hidden); if (!f.hidden) f.querySelector('input').focus();
    }
  });
  S.installer({
    types: [['travail', 'Un travail'], ['besoin', 'Un besoin'], ['rdv', 'Un rendez-vous'], ['question', 'Une question']],
    publie: function (p) {
      var a = document.createElement('article'); a.className = 'gfi-pub'; a.id = 'fil-m' + Date.now(); a.dataset.type = p.type; a.dataset.moi = 1;
      a.innerHTML = '<header class="gfi-pub-tete"><span class="gfi-carre" aria-hidden="true"></span><div><a class="gfi-auteur" href="entreprise.html"></a><p class="gfi-meta"></p></div><p class="gfi-type"></p></header>' + (p.img ? '<img class="gfi-photo" alt="Photo de votre publication">' : '') + (p.texte ? '<p class="gfi-dit"></p>' : '') + '<footer class="gfi-actions"><button class="gfi-action" type="button">' + S.ic('bulle') + 'Commenter <span class="mono">0</span></button></footer>';
      a.querySelector('.gfi-carre').textContent = compte.ini || 'V'; a.querySelector('.gfi-auteur').textContent = compte.nom || 'Vous';
      a.querySelector('.gfi-meta').textContent = 'À l\'instant · visible par : ' + p.portee.toLowerCase().replace('pme', 'PME');
      a.querySelector('.gfi-type').textContent = p.lib.replace(/^Une? /, '').replace(/^./, function (c) { return c.toUpperCase(); });
      if (p.img) a.querySelector('.gfi-photo').src = p.img; if (p.texte) a.querySelector('.gfi-dit').textContent = p.texte;
      puces[0].click(); flux.prepend(a); equiper(a); return a;
    }
  });
  /* Lien vers une publication repliée */
  if (/^#fil-\d+$/.test(location.hash)) { var vise = document.querySelector(location.hash); if (vise) { if (vise.classList.contains('gfi-cache')) plus.click(); vise.scrollIntoView(); } }
})();
