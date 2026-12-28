(function () {
  var html = document.documentElement;
  function membre() { return html.getAttribute('data-compte') !== 'visiteur'; }
  var O = window.PMEOutils, esc = O.ech;
  function fr(n) { return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, ' '); }

  var GROUPES = [
    { nom: 'Piloter l\'entreprise', cats: ['gestion', 'juridique', 'rh'] },
    { nom: 'Développer l\'activité', cats: ['commercial', 'numerique', 'creation'] },
    { nom: 'Entre dirigeants', cats: ['presentations', 'terrain', 'plateforme'] }
  ];
  var CATS = {
    gestion: { nom: 'Gestion et trésorerie', desc: 'Factures, relances, banque, expert-comptable', ic: 'i-euro', sous: ['Facturation électronique', 'Relances et impayés', 'Financement'], sujets: 684, msg: 5212 },
    juridique: { nom: 'Juridique', desc: 'Bail commercial, contrats, statuts, litiges', ic: 'i-balance', sous: ['Bail commercial', 'Contrats', 'Litiges'], sujets: 298, msg: 2140 },
    rh: { nom: 'Ressources humaines', desc: 'Recruter, former, payer, garder ses équipes', ic: 'i-personnes', sous: ['Recrutement', 'Apprentissage', 'Droit du travail'], sujets: 512, msg: 4087 },
    commercial: { nom: 'Commercial et marchés publics', desc: 'Prospection, prix, appels d\'offres', ic: 'i-cible', sous: ['Appels d\'offres', 'Prospection', 'Prix et devis'], sujets: 431, msg: 3266 },
    numerique: { nom: 'Numérique', desc: 'Logiciels, sauvegardes, site internet, sécurité', ic: 'i-ecran', sous: ['Sauvegardes', 'Site internet', 'Cybersécurité'], sujets: 327, msg: 2410 },
    creation: { nom: 'Création et reprise', desc: 'Statuts, reprise d\'entreprise, aides au démarrage', ic: 'i-graine', sous: ['Statuts', 'Reprise', 'Aides'], sujets: 234, msg: 1815 },
    presentations: { nom: 'Présentez votre entreprise', desc: 'Dites qui vous êtes et ce que vous cherchez', ic: 'i-main', sous: [], sujets: 812, msg: 2960 },
    terrain: { nom: 'Retours d\'expérience', desc: 'Ce qui a marché, ce qui a raté, chiffres à l\'appui', ic: 'i-ampoule', sous: [], sujets: 156, msg: 1302 },
    plateforme: { nom: 'Vie de la plateforme', desc: 'Annonces de l\'équipe, nouveautés, vos idées', ic: 'i-megaphone', sous: [], sujets: 38, msg: 412 }
  };
  /* o = ordre d'activité (plus petit = plus récent), c = ordre de création */
  var S = [
    { t: 'Charte du forum : ce qu\'on attend de chacun', cat: 'plateforme', s: '', a: 'Équipe PME-Online', e: 'PME-Online', r: 0, v: 9120, d: 'Équipe', dq: '3 janvier', o: 90, c: 1, annonce: 1, ferme: 1 },
    { t: 'Facturation électronique : quelle plateforme choisir ?', cat: 'gestion', s: 'Facturation électronique', a: 'Sophie M.', e: 'Imprimerie Marcel', r: 14, v: 1204, d: 'Karim B.', dq: 'il y a 2 h', o: 2, c: 30, epingle: 1, resolu: 1, guide: 1, neuf: 1 },
    { t: 'Un apprenti peut-il conduire le camion de l\'entreprise ?', cat: 'rh', s: 'Apprentissage', a: 'Marc B.', e: 'Charpentes Bréchard', r: 0, v: 86, d: 'Marc B.', dq: 'il y a 2 j', o: 20, c: 52 },
    { t: 'Affacturage ou découvert pour passer l\'été ?', cat: 'gestion', s: 'Financement', a: 'Sophie F.', e: 'Boulangerie Fournier', r: 8, v: 342, d: 'Camille V.', dq: 'il y a 5 h', o: 4, c: 48, neuf: 1 },
    { t: 'Renouvellement du bail commercial : le propriétaire peut-il tout augmenter ?', cat: 'juridique', s: 'Bail commercial', a: 'Karim H.', e: 'Imprimerie Gerland', r: 11, v: 879, d: 'Claire M.', dq: 'hier', o: 9, c: 40, resolu: 1, guide: 1 },
    { t: 'Répondre à un premier marché public : par où commencer ?', cat: 'commercial', s: 'Appels d\'offres', a: 'Léa P.', e: 'Nettoyage Rhône Services', r: 0, v: 121, d: 'Léa P.', dq: 'hier', o: 11, c: 50 },
    { t: 'SAS ou SARL pour reprendre l\'atelier de mon père ?', cat: 'creation', s: 'Reprise', a: 'Thomas A.', e: 'Menuiserie Arnaud', r: 19, v: 1530, d: 'Hélène B.', dq: 'hier', o: 10, c: 35, pages: 2 },
    { t: 'Sauvegarder les données d\'une TPE sans service informatique', cat: 'numerique', s: 'Sauvegardes', a: 'Julien R.', e: 'Numérique Confluence', r: 7, v: 640, d: 'Julien R.', dq: 'lundi', o: 15, c: 33, resolu: 1 },
    { t: 'Relancer un client qui ne paie pas depuis 90 jours', cat: 'gestion', s: 'Relances et impayés', a: 'Paul D.', e: 'Transports Dumas', r: 31, v: 2890, d: 'Hélène B.', dq: 'il y a 1 h', o: 1, c: 20, resolu: 1, pages: 3, neuf: 1 },
    { t: 'Premier salarié : CDI tout de suite ou CDD de six mois ?', cat: 'rh', s: 'Recrutement', a: 'Nadia K.', e: 'Fleurs de Saône', r: 22, v: 1760, d: 'Camille V.', dq: 'il y a 3 h', o: 3, c: 38, pages: 2, neuf: 1 },
    { t: 'Clause de non-concurrence d\'un commercial qui part', cat: 'juridique', s: 'Contrats', a: 'Olivier T.', e: 'Tissages du Forez', r: 5, v: 298, d: 'Camille V.', dq: 'il y a 6 h', o: 5, c: 49 },
    { t: 'Comment fixer un taux horaire quand on démarre ?', cat: 'commercial', s: 'Prix et devis', a: 'Inès L.', e: 'Studio Lumen', r: 16, v: 1102, d: 'Claire M.', dq: 'il y a 8 h', o: 6, c: 44 },
    { t: 'Un mail de « la banque » demande de changer l\'IBAN d\'un fournisseur', cat: 'numerique', s: 'Cybersécurité', a: 'Bruno G.', e: 'Garage du Lac', r: 9, v: 711, d: 'Julien R.', dq: 'il y a 9 h', o: 7, c: 47, resolu: 1, neuf: 1 },
    { t: 'Bonjour, Atelier Morel, menuiserie et agencement à Lyon 7e', cat: 'presentations', s: '', a: 'Claire M.', e: 'Atelier Morel SARL', r: 12, v: 403, d: 'Paul D.', dq: 'il y a 10 h', o: 8, c: 46 },
    { t: 'Nous avons perdu notre plus gros client : ce que nous avons changé', cat: 'terrain', s: '', a: 'Hélène B.', e: 'Fermetures Bonnard', r: 27, v: 3204, d: 'Nadia K.', dq: 'hier', o: 12, c: 28, pages: 2 },
    { t: 'Aides au démarrage en Auvergne-Rhône-Alpes : votre expérience ?', cat: 'creation', s: 'Aides', a: 'Hugo V.', e: 'Brasserie des Monts', r: 0, v: 64, d: 'Hugo V.', dq: 'hier', o: 13, c: 51 },
    { t: 'Nouveauté : les réponses résolues deviennent des fiches du Guide', cat: 'plateforme', s: '', a: 'Équipe PME-Online', e: 'PME-Online', r: 18, v: 2410, d: 'Thomas A.', dq: 'mardi', o: 16, c: 25, epingle: 1 },
    { t: 'Site internet : WordPress ou outil tout-en-un pour un artisan ?', cat: 'numerique', s: 'Site internet', a: 'Rémi C.', e: 'Plomberie Carrel', r: 13, v: 980, d: 'Inès L.', dq: 'mardi', o: 17, c: 31 },
    { t: 'Licenciement pour inaptitude : les étapes dans l\'ordre', cat: 'rh', s: 'Droit du travail', a: 'Sylvie R.', e: 'Pressing du Centre', r: 6, v: 455, d: 'Camille V.', dq: 'lundi', o: 14, c: 36, resolu: 1 },
    { t: 'Prospecter par téléphone en 2026, ça marche encore ?', cat: 'commercial', s: 'Prospection', a: 'Yann P.', e: 'Signalétique Pérez', r: 24, v: 1888, d: 'Léa P.', dq: 'dimanche', o: 18, c: 22, pages: 2 },
    { t: 'Litige avec un fournisseur qui livre en retard : pénalités possibles ?', cat: 'juridique', s: 'Litiges', a: 'Anne S.', e: 'Cuisines Savoyardes', r: 0, v: 47, d: 'Anne S.', dq: 'samedi', o: 19, c: 53 },
    { t: 'Expert-comptable en ligne ou cabinet de quartier ?', cat: 'gestion', s: 'Facturation électronique', a: 'Lucas M.', e: 'Atelier Vélo Lumière', r: 20, v: 1650, d: 'Sophie M.', dq: 'vendredi', o: 21, c: 18, pages: 2 },
    { t: 'Ancien sujet : délais de paiement entre professionnels (archivé)', cat: 'gestion', s: 'Relances et impayés', a: 'Paul D.', e: 'Transports Dumas', r: 43, v: 6120, d: 'Équipe', dq: 'mars 2026', o: 80, c: 2, resolu: 1, ferme: 1, pages: 3 },
    { t: 'Retour : notre passage à la semaine de quatre jours', cat: 'terrain', s: '', a: 'Nadia K.', e: 'Fleurs de Saône', r: 35, v: 4022, d: 'Hugo V.', dq: 'jeudi', o: 22, c: 15, pages: 3 }
  ];
  var DERNIER = {
    gestion: 'Relancer un client qui ne paie pas depuis 90 jours', juridique: 'Clause de non-concurrence d\'un commercial qui part', rh: 'Premier salarié : CDI tout de suite ou CDD de six mois ?',
    commercial: 'Comment fixer un taux horaire quand on démarre ?', numerique: 'Un mail de « la banque » demande de changer l\'IBAN d\'un fournisseur', creation: 'SAS ou SARL pour reprendre l\'atelier de mon père ?',
    presentations: 'Bonjour, Atelier Morel, menuiserie et agencement à Lyon 7e', terrain: 'Nous avons perdu notre plus gros client : ce que nous avons changé', plateforme: 'Nouveauté : les réponses résolues deviennent des fiches du Guide'
  };
  var suivis = { 1: 1, 4: 1, 9: 1 };
  S.forEach(function (x, i) { x.id = i; });
  function ini(n) { return n.split(/[\s.]+/).filter(Boolean).slice(0, 2).map(function (m) { return m[0]; }).join('').toUpperCase(); }
  function sujetDe(titre) { for (var i = 0; i < S.length; i++) if (S[i].t === titre) return S[i]; }

  /* Index : sections de catégories */
  var index = document.getElementById('gfm-index');
  function dessinerIndex() {
    index.innerHTML = GROUPES.map(function (g) {
      return '<section class="gfm-groupe"><div class="gfm-ligne gfm-ligne-tete gfm-cat-ligne"><h2>' + esc(g.nom) + '</h2><span>Sujets</span><span>Messages</span><span>Dernier message</span></div>' +
        g.cats.map(function (k) {
          var c = CATS[k], d = sujetDe(DERNIER[k]), neuf = S.some(function (x) { return x.cat === k && x.neuf; });
          return '<div class="gfm-ligne gfm-cat-ligne">' +
            '<div class="gfm-cat-nom"><span class="gfm-ic gfm-ic-cat' + (neuf ? ' gfm-ic-neuf' : '') + '"><svg><use href="#' + c.ic + '"/></svg></span><div><a href="#c=' + k + '" data-aller="c=' + k + '">' + esc(c.nom) + '</a>' + (neuf ? '<span class="gfm-pastille">Nouveau</span>' : '') +
            '<p>' + esc(c.desc) + '</p>' + (c.sous.length ? '<p class="gfm-sous-liens">' + c.sous.map(function (s) { return '<a href="#c=' + k + '&s=' + encodeURIComponent(s) + '" data-aller="c=' + k + '&s=' + encodeURIComponent(s) + '">' + esc(s) + '</a>'; }).join('') + '</p>' : '') + '</div></div>' +
            '<span class="gfm-n mono" data-l="sujets">' + fr(c.sujets) + '</span><span class="gfm-n mono" data-l="messages">' + fr(c.msg) + '</span>' +
            '<div class="gfm-der"><span class="avatar">' + ini(d.d) + '</span><span><a href="sujet.html">' + esc(d.t) + '</a><small>par ' + esc(d.d) + ' · ' + esc(d.dq) + '</small></span></div></div>';
        }).join('') + '</section>';
    }).join('');
  }

  /* Liste de sujets */
  var vue = { v: 'index', cat: '', sous: '', q: '', tri: 'activite', page: 1 }, PAR = 10;
  var corpsListe = document.getElementById('gfm-sujets');
  function etiquettes(x) {
    var e = '';
    if (x.annonce) e += '<span class="gfm-etiq gfm-etiq-annonce">Annonce</span>';
    if (x.epingle) e += '<span class="gfm-etiq">Épinglé</span>';
    if (x.resolu) e += '<span class="gfm-etiq gfm-etiq-resolu"><svg><use href="#i-coche"/></svg>Résolu</span>';
    if (!x.r && !x.ferme) e += '<span class="gfm-etiq gfm-etiq-attente">Sans réponse</span>';
    if (x.guide) e += '<span class="gfm-etiq gfm-etiq-guide">Fiche du Guide</span>';
    return e;
  }
  function ligneSujet(x) {
    var ic = x.ferme ? 'i-cadenas' : (x.epingle || x.annonce) ? 'i-epingle' : 'i-bulle';
    var neuf = x.neuf && membre();
    var pages = x.pages ? '<span class="gfm-s-pages" aria-label="Pages du sujet">' + Array.from({ length: x.pages }, function (_, i) { return '<a href="sujet.html">' + (i + 1) + '</a>'; }).join('') + '</span>' : '';
    return '<div class="gfm-ligne gfm-sujet' + (neuf ? ' gfm-non-lu' : '') + (x.epingle || x.annonce ? ' gfm-haut' : '') + '" role="row" data-id="' + x.id + '">' +
      '<div class="gfm-s-corps" role="cell"><span class="gfm-ic' + (neuf ? ' gfm-ic-neuf' : '') + '"><svg><use href="#' + ic + '"/></svg></span><div>' +
      '<p class="gfm-s-ligne1">' + etiquettes(x) + '<a class="gfm-s-titre" href="sujet.html">' + esc(x.t) + '</a>' + pages + '</p>' +
      '<p class="gfm-s-meta">par <strong>' + esc(x.a) + '</strong> · ' + esc(x.e) + (x.e !== 'PME-Online' ? ' <svg class="sceau" aria-label="vérifiée"><use href="#i-sceau"/></svg>' : '') + (vue.cat ? '' : ' · dans <a href="#c=' + x.cat + '" data-aller="c=' + x.cat + '">' + esc(CATS[x.cat].nom) + '</a>') +
      '<span class="gfm-s-mobile"> · <span class="mono">' + x.r + '</span> rép. · <span class="mono">' + fr(x.v) + '</span> vues</span></p></div></div>' +
      '<span class="gfm-n mono" role="cell">' + x.r + '</span><span class="gfm-n mono" role="cell">' + fr(x.v) + '</span>' +
      '<div class="gfm-der" role="cell"><span class="avatar">' + ini(x.d) + '</span><span><strong>' + esc(x.d) + '</strong><small>' + esc(x.dq) + '</small></span></div></div>';
  }
  function liste() {
    var q = vue.q, l = S.filter(function (x) {
      if (vue.cat && x.cat !== vue.cat) return false;
      if (vue.sous && x.s !== vue.sous) return false;
      if (vue.v === 'sans-reponse' && (x.r || x.ferme)) return false;
      if (vue.v === 'resolus' && !x.resolu) return false;
      if (vue.v === 'suivis' && !suivis[x.id]) return false;
      if (q && !O.contient(x.t + ' ' + x.a + ' ' + x.e + ' ' + x.s, q)) return false;
      return true;
    });
    var cle = { activite: function (x) { return x.o; }, reponses: function (x) { return -x.r; }, vues: function (x) { return -x.v; }, creation: function (x) { return -x.c; } }[vue.tri];
    l.sort(function (a, b) { var ha = (a.annonce || a.epingle) && !q ? 0 : 1, hb = (b.annonce || b.epingle) && !q ? 0 : 1; return ha - hb || cle(a) - cle(b); });
    return l;
  }
  function dessinerListe() {
    var l = liste(), nbp = Math.max(1, Math.ceil(l.length / PAR));
    if (vue.page > nbp) vue.page = nbp;
    var p = l.slice((vue.page - 1) * PAR, vue.page * PAR);
    corpsListe.innerHTML = p.map(ligneSujet).join('');
    var vide = document.getElementById('gfm-vide');
    vide.hidden = l.length > 0;
    vide.innerHTML = vue.q ? 'Aucun sujet ne contient « ' + esc(vue.q) + ' ». <a class="lien" href="nouveau-sujet.html">Posez la question</a>' : vue.v === 'suivis' ? 'Vous ne suivez aucun sujet pour l\'instant.' : 'Aucun sujet ici pour l\'instant. <a class="lien" href="nouveau-sujet.html">Lancez le premier</a>';
    document.getElementById('gfm-compte').innerHTML = '<span class="mono">' + l.length + '</span> sujet' + (l.length > 1 ? 's' : '') + (vue.q ? ' pour « ' + esc(vue.q) + ' »' : '') + (nbp > 1 ? ' · page ' + vue.page + ' sur ' + nbp : '');
    var pg = document.getElementById('gfm-pages');
    pg.innerHTML = nbp < 2 ? '' : (vue.page > 1 ? '<button type="button" data-page="' + (vue.page - 1) + '">Précédente</button>' : '') +
      Array.from({ length: nbp }, function (_, i) { return '<button type="button" data-page="' + (i + 1) + '"' + (i + 1 === vue.page ? ' aria-current="page"' : '') + '>' + (i + 1) + '</button>'; }).join('') +
      (vue.page < nbp ? '<button type="button" data-page="' + (vue.page + 1) + '">Suivante</button>' : '');
  }

  /* Navigation entre vues, fil d'Ariane, titre */
  var titres = { recents: 'Derniers sujets', 'sans-reponse': 'Sans réponse', resolus: 'Sujets résolus', suivis: 'Mes sujets suivis' };
  function decoder(s) { try { return decodeURIComponent(s); } catch (e) { return ''; } }
  function aller(h, garderQ) {
    var m = /^c=([a-z]+)(?:&s=(.+))?$/.exec(h || '');
    vue.cat = m && CATS[m[1]] ? m[1] : '';
    vue.sous = m && m[2] ? decoder(m[2]) : '';
    vue.v = vue.cat ? 'cat' : titres[h] ? h : 'index';
    if (vue.v === 'suivis' && !membre()) { location.href = 'connexion.html?retour=forum.html'; return; }
    if (!garderQ) { vue.q = ''; document.getElementById('gfm-q').value = ''; }
    if (vue.q && vue.v === 'index') vue.v = 'recents';
    vue.page = 1;
    var main = document.getElementById('contenu'); main.dataset.vue = vue.v;
    document.getElementById('gfm-index').hidden = vue.v !== 'index';
    document.getElementById('gfm-liste').hidden = vue.v === 'index';
    var h1 = document.getElementById('gfm-h1'), sous = document.getElementById('gfm-sous'), ar = document.getElementById('gfm-ariane');
    var base = '<li><a href="../index.html">Accueil</a></li><li><a href="#" data-aller="index">Forum</a></li>';
    if (vue.cat) {
      var c = CATS[vue.cat];
      h1.textContent = vue.sous || c.nom; sous.textContent = vue.sous ? 'Sous-forum de ' + c.nom : c.desc + ' · ' + fr(c.sujets) + ' sujets, ' + fr(c.msg) + ' messages';
      ar.innerHTML = base + '<li><a href="#c=' + vue.cat + '" data-aller="c=' + vue.cat + '">' + esc(c.nom) + '</a></li>' + (vue.sous ? '<li aria-current="page">' + esc(vue.sous) + '</li>' : '');
      var sf = document.getElementById('gfm-sousforums');
      document.getElementById('gfm-cat-tete').hidden = !c.sous.length;
      sf.innerHTML = c.sous.length ? '<button class="puce" type="button" data-aller="c=' + vue.cat + '" aria-pressed="' + !vue.sous + '">Tout</button>' + c.sous.map(function (s) { return '<button class="puce" type="button" data-aller="c=' + vue.cat + '&s=' + encodeURIComponent(s) + '" aria-pressed="' + (s === vue.sous) + '">' + esc(s) + '</button>'; }).join('') : '';
    } else {
      document.getElementById('gfm-cat-tete').hidden = true;
      h1.textContent = vue.v === 'index' ? 'Forum des dirigeants' : vue.q && vue.v === 'recents' ? 'Recherche' : titres[vue.v];
      sous.textContent = vue.v === 'index' ? 'Des questions de terrain, des réponses signées par des entreprises vérifiées.' : vue.v === 'sans-reponse' ? 'Ces dirigeants attendent une première réponse. Vous connaissez le sujet ?' : vue.v === 'resolus' ? 'Une meilleure réponse a été choisie par l\'auteur.' : 'Toutes les catégories, du plus récent au plus ancien.';
      ar.innerHTML = vue.v === 'index' ? '<li><a href="../index.html">Accueil</a></li><li aria-current="page">Forum</li>' : base + '<li aria-current="page">' + esc(h1.textContent) + '</li>';
    }
    document.querySelectorAll('.gfm-onglets a').forEach(function (a) { a.setAttribute('aria-current', a.dataset.aller === (vue.cat ? '' : vue.v) ? 'page' : 'false'); });
    if (vue.v !== 'index') dessinerListe();
    var url = vue.v === 'index' ? location.pathname : (garderQ ? '' : location.pathname) + '#' + (h || '');
    history.replaceState(null, '', url);
  }
  document.addEventListener('click', function (e) {
    var a = e.target.closest('[data-aller]');
    if (a) { e.preventDefault(); aller(a.dataset.aller === 'index' ? '' : a.dataset.aller); window.scrollTo({ top: document.querySelector('.gfm-tete').offsetTop, behavior: 'smooth' }); return; }
    var p = e.target.closest('[data-page]');
    if (p) { vue.page = +p.dataset.page; dessinerListe(); document.getElementById('gfm-liste').scrollIntoView({ behavior: 'smooth', block: 'start' }); }
  });
  document.getElementById('gfm-tri').addEventListener('change', function () { vue.tri = this.value; vue.page = 1; dessinerListe(); });
  var q = document.getElementById('gfm-q'), minQ;
  q.addEventListener('input', function () {
    clearTimeout(minQ); minQ = setTimeout(function () {
      vue.q = q.value.trim();
      if (vue.v === 'index' && vue.q) aller('recents', true);
      else if (vue.v !== 'index') { vue.page = 1; aller(vue.cat ? 'c=' + vue.cat + (vue.sous ? '&s=' + encodeURIComponent(vue.sous) : '') : vue.v, true); }
    }, 180);
  });
  document.getElementById('gfm-cherche').addEventListener('submit', function (e) { e.preventDefault(); vue.q = q.value.trim(); if (vue.q && vue.v === 'index') aller('recents', true); });
  document.getElementById('gfm-tout-lu').addEventListener('click', function () {
    S.forEach(function (x) { x.neuf = 0; });
    dessinerIndex(); if (vue.v !== 'index') dessinerListe();
    this.textContent = 'Tout est lu'; this.disabled = true;
  });
  document.getElementById('gfm-nb-sr').textContent = S.filter(function (x) { return !x.r && !x.ferme; }).length;
  dessinerIndex();
  /* forum.html?q=… : recherche lancée depuis la loupe de l'en-tête */
  var q0 = O.parametre('q');
  if (q0) { vue.q = q.value = q0; aller('recents', true); } else aller(location.hash.slice(1));
})();
