(function () {
  /* Les conversations (exemples fictifs). Compte entreprise : la liste et le fil d'Hélène Bonnard sont dans la page. Compte client : tout vient de CLIENT.
     Ce qu'on écrit reste dans chaque fil jusqu'au rechargement.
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
      fil: [['jour', '15 décembre'], ['eux', 'Bonjour, il nous reste une place en entrepôt pour vos panneaux jusqu\'à fin janvier.', '09:20'], ['moi', 'Merci pour la place en entrepôt.', '09:48 · lu']] },
    /* demande: 1 = demande de contact, à lire puis à accepter ou refuser */
    lefort: { ini: 'ML', c: 'glace', nom: 'Marc Lefort', ent: 'Sécurité Pro Rhône', role: 'non vérifiée', v: '', demande: 1, sujet: '', url: '',
      infos: ['Alarmes et vidéosurveillance', 'Lyon, 8 km', '4', '917 890 124'],
      fil: [['jour', 'Hier'], ['eux', 'Bonjour, nous installons des alarmes et des caméras pour les ateliers et les commerces de la région lyonnaise. Je peux passer chez vous pour un diagnostic gratuit de vos locaux. Quel jour vous arrange ?', '16:48']] }
  };
  /* Boîte du compte client. quand, nonlu et extrait servent à la liste ; la première conversation déjà lue s'affiche à l'ouverture. */
  var CLIENT = {
    morel: { ini: 'AM', c: '', nom: 'Claire Morel', ent: 'Atelier Morel SARL', role: 'gérante', v: '12/11/2026', sujet: 'Devis D-0057 · Rénovation de la vitrine', url: 'mes-devis.html', quand: '11:05', nonlu: 1, extrait: 'Je peux passer mesurer jeudi matin, ça vous va ?',
      infos: ['Menuiserie et agencement', 'Lyon 7e', '14', '123 456 789'],
      fil: [['jour', 'Mardi 22 décembre'], ['moi', 'Bonjour, votre devis pour la vitrine m\'intéresse. Faut-il une visite avant de valider ?', '17:30 · lu'], ['eux', 'Bonjour, oui, une demi-heure suffit. J\'en profite pour vérifier l\'état du cadre.', '18:10'], ['moi', 'Très bien. Je suis sur place tous les matins.', '18:22 · lu'], ['jour', 'Aujourd\'hui'], ['eux', 'Je peux passer mesurer jeudi matin, ça vous va ?', '11:05']] },
    bonnard: { ini: 'FB', c: '', nom: 'Fermetures Bonnard', ent: 'Boîte de l\'entreprise', role: '', v: '14/10/2026', sujet: 'Devis D-0061 · Deux portes coupe-feu', url: 'mes-devis.html', quand: 'hier', extrait: 'Bien reçu, notre devis pour les deux portes arrive début janvier.',
      infos: ['Menuiseries extérieures', 'Bron', '22', '912 345 678'],
      fil: [['jour', 'Hier'], ['moi', 'Bonjour, je viens de vous envoyer une demande pour deux portes coupe-feu. Il vous manque une information ?', '09:40 · lu'], ['eux', 'Bonjour, non, tout y est, merci pour les photos.', '14:12'], ['eux', 'Bien reçu, notre devis pour les deux portes arrive début janvier.', '14:15']] },
    duclos: { ini: 'MD', c: 'amarante', nom: 'Métallerie Duclos', ent: 'Boîte de l\'entreprise', role: '', v: '02/10/2026', sujet: 'Devis D-0057 · Rénovation de la vitrine', url: 'mes-devis.html', quand: '21/12', extrait: 'Vous : Merci, je compare et je reviens vers vous.',
      infos: ['Serrurerie et métallerie', 'Vénissieux', '9', '915 678 902'],
      fil: [['jour', '21 décembre'], ['eux', 'Bonjour, voici notre devis pour la vitrine, avec le rideau métallique en option.', '10:20', 'devis-D-0057.pdf'], ['moi', 'Merci, je compare et je reviens vers vous.', '11:02 · lu']] }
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
      carte: '<span class="gm-logo" aria-hidden="true">' + ech(c.ini) + '</span><p class="gm-carte-nom">' + ech(/^Boîte/.test(c.ent) ? c.nom : c.ent) + '</p>' + (c.v ? '<p class="verifiee">' + sceau + 'Vérifiée le <span class="mono">' + c.v + '</span></p>' : '<p>' + (c.demande ? 'Entreprise non vérifiée' : 'Entreprise inscrite') + '</p>'),
      infos: '<div><dt>Métier</dt><dd>' + ech(i[0]) + '</dd></div><div><dt>Lieu</dt><dd>' + ech(i[1]) + '</dd></div><div><dt>Effectif</dt><dd><span class="mono">' + i[2] + '</span> salariés</dd></div><div><dt>SIREN</dt><dd class="mono">' + i[3] + '</dd></div>' } };
  }
  function garder() {
    var h = {}; Object.keys(zones).forEach(function (k) { h[k] = zones[k].innerHTML; });
    etats[courante] = { classe: zones.carre.className, lien: zones.sujet.getAttribute('href'), brouillon: texte.value, bloque: bloquer.disabled, html: h };
  }
  function afficher(id) {
    if (id === courante) return;
    garder(); courante = id;
    poser(etats[id] || premier(CONVS[id]));
  }
  function poser(e) {
    Object.keys(zones).forEach(function (k) { zones[k].innerHTML = e.html[k]; });
    zones.carre.className = e.classe; zones.sujet.hidden = !e.html.sujet; zones.sujet.setAttribute('href', e.lien || 'messages.html');
    texte.value = e.brouillon; ecrire(e.bloque); decision();
    fil.scrollTop = fil.scrollHeight;
  }
  /* Sous une demande : accepter ou refuser à la place du champ de réponse */
  var choix = {}, zoneChoix = document.getElementById('gm-decision');
  function decision() {
    var c = CONVS[courante], attente = !!c && !!c.demande && choix[courante] !== 'oui', refus = choix[courante] === 'non';
    zoneChoix.hidden = !attente; document.getElementById('gm-repondre').hidden = attente;
    if (!attente) return;
    document.getElementById('gm-decision-txt').textContent = refus ? 'Demande refusée. ' + c.nom + ' ne peut pas vous écrire.' : c.nom + ' souhaite vous écrire. Il faut accepter pour répondre.';
    document.getElementById('gm-decision-btns').innerHTML = refus ? '<button class="btn btn-contour" type="button" data-choix="">Annuler le refus</button>' :
      '<button class="btn btn-action" type="button" data-choix="oui">Accepter</button><button class="btn btn-contour" type="button" data-choix="non">Refuser</button>';
  }
  zoneChoix.addEventListener('click', function (e) {
    var b = e.target.closest('[data-choix]'); if (!b) return;
    var li = el('#gm-convs li[data-c="' + courante + '"]'), v = b.dataset.choix;
    choix[courante] = v; decision();
    li.dataset.etat = v === 'oui' ? 'lu' : v === 'non' ? 'refus' : 'demande';
    li.querySelector('a').classList.toggle('gm-demande', v !== 'oui');
    li.querySelector('.gm-demande-lire').textContent = v === 'oui' ? '' : v === 'non' ? 'Demande refusée' : 'Lire la demande';
    el('[data-f="demande"] .mono').textContent = document.querySelectorAll('#gm-convs li[data-etat="demande"]').length;
    appliquer(); viser();
  });
  function viser() { (zoneChoix.hidden ? texte : zoneChoix).focus({ preventScroll: true }); }
  function ligne(id) {
    var c = CLIENT[id];
    return '<li data-etat="' + (c.nonlu ? 'nonlu' : 'lu') + '" data-c="' + id + '"><a class="gm-conv' + (c.nonlu ? ' gm-nonlu' : '') + '" href="#gm-conv"' + (id === courante ? ' aria-current="true"' : '') + '><span class="gm-carre' + (c.c ? ' gm-carre-' + c.c : '') + '" aria-hidden="true">' + ech(c.ini) + '</span>' +
      '<span class="gm-conv-corps"><span class="gm-conv-ligne"><strong>' + ech(c.nom) + '</strong><time class="mono">' + ech(c.quand) + '</time></span><span class="gm-conv-ent">' + ech(c.ent) + (c.v ? ' <svg class="sceau" aria-label="vérifiée"><use href="#i-sceau"/></svg>' : '') + '</span><span class="gm-extrait">' + ech(c.extrait) + '</span></span>' +
      (c.nonlu ? '<span class="gm-pastille mono" aria-label="' + c.nonlu + ' non lu' + (c.nonlu > 1 ? 's' : '') + '">' + c.nonlu + '</span>' : '') + '</a></li>';
  }
  function boiteClient() {
    var ids = Object.keys(CLIENT);
    CONVS = CLIENT; courante = ids.filter(function (id) { return !CLIENT[id].nonlu; })[0];
    el('#gm-convs').innerHTML = ids.map(ligne).join('');
    el('[data-f="nonlu"] .mono').textContent = ids.reduce(function (n, id) { return n + (CLIENT[id].nonlu || 0); }, 0);
    el('[data-f="demande"] .mono').textContent = 0;
    poser(premier(CLIENT[courante]));
    el('#gm-cadre').dataset.pret = '';
  }
  function ecrire(bloque) {
    bloquer.disabled = bloque; bloquer.lastChild.textContent = bloque ? 'Contact bloqué' : 'Bloquer ce contact';
    texte.disabled = document.getElementById('gm-envoyer').disabled = bloque;
    texte.placeholder = bloque ? 'Contact bloqué' : 'Écrire à ' + zones.nom.textContent;
  }
  if (PMEOutils.compte() === 'client') boiteClient();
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
      viser();
    });
  });
  document.getElementById('gm-retour').addEventListener('click', function () { cadre.classList.remove('gm-voir'); });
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
    li.querySelector('a.gm-conv').click();
  }
  ouvrirDepuisAdresse();
  window.addEventListener('hashchange', ouvrirDepuisAdresse);
})();
