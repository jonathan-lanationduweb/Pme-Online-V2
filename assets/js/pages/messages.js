(function () {
  /* Les conversations (exemples fictifs). Celle d'Hélène Bonnard est dans la page ; ce qu'on écrit reste dans chaque fil jusqu'au rechargement.
     fil : ['jour', texte] · ['eux' ou 'moi', texte, heure, pièce jointe] */
  var ech = PMEOutils.ech;
  var CONVS = {
    vasseur: { ini: 'EV', c: 'amarante', nom: 'Thomas Vasseur', ent: 'Ébénisterie Vasseur', role: 'gérant', v: '08/09/2026', sujet: 'Achat groupé de chêne · cercle Artisans du bois', url: 'cercle.html',
      infos: ['Ébénisterie', 'Lyon 4e', '6', '913 456 780'],
      fil: [['jour', 'Mardi 22 décembre'], ['moi', 'Bonjour Thomas, je commande du chêne en janvier pour une banque d\'accueil. Tu en prends aussi ?', '17:50 · lu'], ['jour', 'Aujourd\'hui'], ['eux', 'Bonjour Claire, oui, il me faut environ 2 m³ pour la mi-janvier.', '09:12'], ['eux', 'Pour le chêne, on peut mutualiser la livraison avec les autres ateliers du cercle. Je demande le prix ?', '09:15']] },
    vidal: { ini: 'CV', c: 'glace', nom: 'Cabinet Vidal Conseil', ent: 'Boîte de l\'entreprise', role: '3 membres', v: '21/09/2026', sujet: 'Appel d\'offres AO-0117', url: 'appel-d-offres.html',
      infos: ['Conseil en gestion', 'Lyon', '3', '914 567 890'],
      fil: [['jour', 'Hier'], ['eux', 'Bonjour, une question sur le lot 2 de l\'appel d\'offres AO-0117 : la pose est-elle comprise, ou seulement la fourniture ?', '14:25']] },
    duclos: { ini: 'MD', c: '', nom: 'Julien Duclos', ent: 'Métallerie Duclos', role: 'gérant', v: '02/10/2026', sujet: '', url: '',
      infos: ['Serrurerie et métallerie', 'Vénissieux', '9', '915 678 902'],
      fil: [['jour', '18 décembre'], ['moi', 'Bonjour Julien, vous avez pu dessiner le garde-corps de l\'escalier ?', '10:05 · lu'], ['eux', 'Oui, voici le plan. Dites-moi si les hauteurs vous conviennent.', '15:40', 'plan-garde-corps.pdf']] },
    transports: { ini: 'TR', c: 'amarante', nom: 'Transports Rhodaniens', ent: 'Boîte de l\'entreprise', role: '', v: '', sujet: '', url: '',
      infos: ['Logistique', 'Rhône', '35', '916 789 013'],
      fil: [['jour', '15 décembre'], ['eux', 'Bonjour, il nous reste une place en entrepôt pour vos panneaux jusqu\'à fin janvier.', '09:20'], ['moi', 'Merci pour la place en entrepôt.', '09:48 · lu']] }
  };
  function el(s) { return document.querySelector(s); }
  var fil = document.getElementById('gm-fil'), texte = document.getElementById('gm-texte'), sceau = '<svg class="sceau"><use href="#i-sceau"/></svg>';
  var zones = { carre: el('.gm-conv-tete .gm-carre'), nom: el('#gm-t-conv'), qui: el('.gm-conv-qui p'), sujet: el('.gm-contexte'), fil: fil, carte: el('.gm-carte-haut'), infos: el('.gm-infos') };
  var bloquer = document.getElementById('gm-bloquer'), courante = 'bonnard', etats = {};
  function bulleHtml(m) {
    if (m[0] === 'jour') return '<p class="gm-jour"><span>' + ech(m[1]) + '</span></p>';
    return '<div class="gm-bulle gm-' + m[0] + '"><p>' + ech(m[1]) + '</p>' + (m[3] ? '<span class="gm-piece"><svg width="18" height="18"><use href="#i-document"/></svg><span><strong>' + ech(m[3]) + '</strong><span class="mono">fictif</span></span></span>' : '') + '<span class="gm-heure mono">' + ech(m[2]) + '</span></div>';
  }
  function premier(c) {
    var i = c.infos;
    return { classe: 'gm-carre' + (c.c ? ' gm-carre-' + c.c : ''), lien: c.url, brouillon: '', bloque: false, html: {
      carre: ech(c.ini), nom: ech(c.nom), qui: ech(c.ent) + (c.v ? ' ' + sceau : '') + (c.role ? ' <span class="gm-meta">' + ech(c.role) + '</span>' : ''),
      sujet: c.sujet ? '<svg width="16" height="16"><use href="#i-document"/></svg><span>' + ech(c.sujet) + '</span><svg width="16" height="16"><use href="#i-fleche"/></svg>' : '',
      fil: c.fil.map(bulleHtml).join(''),
      carte: '<span class="gm-logo" aria-hidden="true">' + ech(c.ini) + '</span><p class="gm-carte-nom">' + ech(/^Boîte/.test(c.ent) ? c.nom : c.ent) + '</p>' + (c.v ? '<p class="verifiee">' + sceau + 'Vérifiée le <span class="mono">' + c.v + '</span></p>' : '<p>Entreprise inscrite</p>'),
      infos: '<div><dt>Métier</dt><dd>' + ech(i[0]) + '</dd></div><div><dt>Lieu</dt><dd>' + ech(i[1]) + '</dd></div><div><dt>Effectif</dt><dd><span class="mono">' + i[2] + '</span> salariés</dd></div><div><dt>SIREN</dt><dd class="mono">' + i[3] + '</dd></div>' } };
  }
  function garder() {
    var h = {}; Object.keys(zones).forEach(function (k) { h[k] = zones[k].innerHTML; });
    etats[courante] = { classe: zones.carre.className, lien: zones.sujet.getAttribute('href'), brouillon: texte.value, bloque: bloquer.disabled, html: h };
  }
  function afficher(id) {
    if (id === courante) return;
    garder(); courante = id;
    var e = etats[id] || premier(CONVS[id]);
    Object.keys(zones).forEach(function (k) { zones[k].innerHTML = e.html[k]; });
    zones.carre.className = e.classe; zones.sujet.hidden = !e.html.sujet; zones.sujet.setAttribute('href', e.lien || 'messages.html');
    texte.value = e.brouillon; ecrire(e.bloque);
    fil.scrollTop = fil.scrollHeight;
  }
  function ecrire(bloque) {
    bloquer.disabled = bloque; bloquer.lastChild.textContent = bloque ? 'Contact bloqué' : 'Bloquer ce contact';
    texte.disabled = document.getElementById('gm-envoyer').disabled = bloque;
    texte.placeholder = bloque ? 'Contact bloqué' : 'Écrire à ' + zones.nom.textContent;
  }
  var cadre = document.getElementById('gm-cadre');
  var convs = document.querySelectorAll('#gm-convs li');
  var vide = document.getElementById('gm-vide');
  var filtre = 'tout';
  function appliquer() {
    var q = document.getElementById('gm-q').value;
    var n = 0;
    convs.forEach(function (li) {
      var ok = (filtre === 'tout' || li.dataset.etat === filtre) && PMEOutils.contient(li.textContent, q);
      li.hidden = !ok; if (ok) n++;
    });
    vide.hidden = n > 0;
  }
  document.querySelectorAll('.gm-onglets .puce').forEach(function (b, i, tous) {
    b.addEventListener('click', function () {
      tous.forEach(function (x) { x.setAttribute('aria-pressed', x === b); });
      filtre = b.dataset.f; appliquer();
    });
  });
  document.getElementById('gm-q').addEventListener('input', appliquer);
  document.querySelectorAll('a.gm-conv').forEach(function (a) {
    a.addEventListener('click', function (e) {
      e.preventDefault();
      document.querySelectorAll('a.gm-conv').forEach(function (x) { x.removeAttribute('aria-current'); });
      a.setAttribute('aria-current', 'true');
      a.classList.remove('gm-nonlu');
      var li = a.closest('li'), p = a.querySelector('.gm-pastille');
      if (p) { var nb = document.querySelector('[data-f="nonlu"] .mono'); nb.textContent = Math.max(0, +nb.textContent - p.textContent); p.remove(); li.dataset.etat = 'lu'; }
      afficher(li.dataset.c);
      cadre.classList.add('gm-voir');
      document.getElementById('gm-texte').focus({ preventScroll: true });
    });
  });
  document.getElementById('gm-retour').addEventListener('click', function () { cadre.classList.remove('gm-voir'); });
  document.querySelectorAll('[data-rep]').forEach(function (b) {
    b.addEventListener('click', function () { b.parentNode.outerHTML = '<span class="gm-meta">' + b.dataset.rep + '</span>'; });
  });
  document.getElementById('gm-repondre').addEventListener('submit', function () {
    var v = texte.value.trim(); if (!v) return;
    var d = document.createElement('div');
    d.className = 'gm-bulle gm-moi gm-nouvelle';
    var p = document.createElement('p'); p.textContent = v;
    var h = document.createElement('span'); h.className = 'gm-heure mono'; h.textContent = 'à l’instant · envoyé';
    d.appendChild(p); d.appendChild(h); fil.appendChild(d);
    texte.value = ''; fil.scrollTop = fil.scrollHeight;
  });
  texte.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); document.getElementById('gm-envoyer').click(); } });
  document.getElementById('gm-bloquer').addEventListener('click', function () {
    if (confirm('Bloquer ' + zones.nom.textContent + ' ? Ce contact ne pourra plus vous écrire.')) ecrire(true);
  });
  fil.scrollTop = fil.scrollHeight;
  /* Lien direct depuis la bulle de l'en-tête : messages.html#c=nom */
  function ouvrirDepuisAdresse() {
    var m = location.hash.match(/^#c=([\w-]+)/); if (!m) return;
    var li = document.querySelector('#gm-convs li[data-c="' + m[1] + '"]'); if (!li) return;
    var a = li.querySelector('a.gm-conv');
    if (a) a.click(); else { li.scrollIntoView({ block: 'center' }); li.classList.add('gm-cible'); }
  }
  ouvrirDepuisAdresse();
  window.addEventListener('hashchange', ouvrirDepuisAdresse);
})();
