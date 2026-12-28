/* Publier, enregistrer, partager : les mêmes fenêtres sur le réseau, le fil, le forum, le guide et les fiches.
   Démonstration : rien n'est envoyé, les enregistrements restent dans ce navigateur. */
window.PMESocial = (function () {
  'use strict';
  var CLE = 'pme-enregistres', CLE_COL = 'pme-collections';
  var I = {
    croix: '<path d="M6 6l12 12M18 6 6 18"/>', retour: '<path d="m15 5-7 7 7 7"/>', coche: '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
    plus: '<path d="M12 5v14M5 12h14"/>', photo: '<rect x="3.5" y="5" width="17" height="14" rx="2.5"/><circle cx="9" cy="10" r="1.6"/><path d="m4 17 5-4.5 3.5 3L16 12l4.5 4"/>',
    story: '<circle cx="12" cy="12" r="8.5" stroke-dasharray="4 3"/><path d="M12 8.5v7M8.5 12h7"/>', avion: '<path d="M20.5 3.5 10 14M20.5 3.5 14 20.5 10 14l-6.5-4z"/>',
    signet: '<path d="M6.5 4h11v16.5L12 16.2l-5.5 4.3z"/>', lien: '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
    bulle: '<path d="M4 19.5 5.3 16A7.8 7.8 0 1 1 8.4 18.8z"/>', mail: '<rect x="3.5" y="5.5" width="17" height="13" rx="2"/><path d="m4 7 8 6 8-6"/>',
    mallette: '<rect x="3.5" y="7.5" width="17" height="12" rx="2"/><path d="M9 7.5V5h6v2.5M3.5 12.5h17"/>', sondage: '<path d="M5 19V11M12 19V5M19 19v-5" stroke-width="2.5"/>', lieu: '<path d="M12 20.5s6.5-5.6 6.5-10.5a6.5 6.5 0 0 0-13 0c0 4.9 6.5 10.5 6.5 10.5z"/><circle cx="12" cy="10" r="2.3"/>', oeil: '<path d="M2.5 12s3.5-6.5 9.5-6.5 9.5 6.5 9.5 6.5-3.5 6.5-9.5 6.5S2.5 12 2.5 12z"/><circle cx="12" cy="12" r="2.8"/>', points: '<path d="M5 12h.01M12 12h.01M19 12h.01" stroke-width="3"/>'
  };
  function ic(n) { return '<svg class="s-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + I[n] + '</svg>'; }
  function ech(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function lire(k, d) { try { return JSON.parse(localStorage.getItem(k)) || d; } catch (e) { return d; } }
  function ecrire(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
  function type() { return window.PME ? PME.type() : null; }
  function garde() {
    if (type()) return false;
    location.href = 'connexion.html?retour=' + encodeURIComponent(location.pathname.split('/').pop() + location.search + location.hash); return true;
  }
  function vignette(o) { return o.img ? '<img src="' + ech(o.img) + '" alt="">' : '<span class="s-ini">' + ech(o.ini || 'PO') + '</span>'; }

  /* Fenêtre : feuille en bas de l'écran sur mobile, centrée sur ordinateur */
  function fenetre(classe, titre) {
    var d = document.createElement('dialog'); d.className = 's-feuille ' + classe; d.setAttribute('aria-label', titre);
    document.body.appendChild(d);
    d.addEventListener('click', function (e) { if (e.target === d || e.target.closest('[data-fermer]')) d.close(); });
    d.addEventListener('close', function () { document.documentElement.classList.remove('s-ouverte'); });
    d.ouvrir = function () { document.documentElement.classList.add('s-ouverte'); if (!d.open) d.showModal(); };
    return d;
  }
  function tete(titre, retour) {
    return '<header class="s-tete">' + (retour ? '<button type="button" class="s-rond" data-retour aria-label="Retour">' + ic('retour') + '</button>' : '<span class="s-rond-vide"></span>') +
      '<h2>' + titre + '</h2><button type="button" class="s-rond" data-fermer aria-label="Fermer">' + ic('croix') + '</button></header>';
  }

  /* Message court en bas de l'écran */
  var bulle, minuteur;
  function toast(txt, bouton, action, img) {
    if (!bulle) { bulle = document.createElement('div'); bulle.className = 's-toast'; bulle.setAttribute('role', 'status'); document.body.appendChild(bulle); }
    bulle.innerHTML = (img || '') + '<span>' + ech(txt) + '</span>' + (bouton ? '<button type="button">' + ech(bouton) + '</button>' : '');
    if (bouton) bulle.querySelector('button').addEventListener('click', function () { bulle.classList.remove('s-la'); action(); });
    bulle.classList.add('s-la'); clearTimeout(minuteur); minuteur = setTimeout(function () { bulle.classList.remove('s-la'); }, 5000);
  }

  /* ---------- Enregistrer ---------- */
  var gardes = lire(CLE, []);
  function trouver(id) { return gardes.filter(function (x) { return x.id === id; })[0]; }
  function sauver() { ecrire(CLE, gardes.filter(function (x) { return !x.tmp; })); }
  function collections() { return lire(CLE_COL, ['À recontacter', 'Idées']); }
  function peindre(b, on) {
    b.setAttribute('aria-pressed', on);
    var s = b.querySelector('span:not(.mono)'); if (s) s.textContent = on ? 'Enregistré' : 'Enregistrer';
  }
  function enregistrer(b, o) {
    if (garde()) return;
    var deja = trouver(o.id);
    if (deja) {
      gardes.splice(gardes.indexOf(deja), 1); sauver(); peindre(b, false);
      toast('Retiré de vos enregistrements', 'Annuler', function () { gardes.unshift(deja); sauver(); peindre(b, true); }); return;
    }
    o.col = ''; gardes.unshift(o); sauver(); peindre(b, true);
    toast('Enregistré', 'Ranger', function () { ranger(o.id); }, vignette(o));
  }
  var fCol;
  function ranger(id) {
    var o = trouver(id); if (!o) return;
    fCol = fCol || fenetre('s-petite', 'Ranger dans une collection');
    fCol.innerHTML = tete('Ranger dans une collection') + '<div class="s-corps"><ul class="s-liste">' + collections().map(function (c) {
      return '<li><button type="button" class="s-ligne" data-col="' + ech(c) + '" aria-pressed="' + (o.col === c) + '"><span class="s-pastille">' + ic('signet') + '</span><span>' + ech(c) + '</span><span class="s-coche">' + ic('coche') + '</span></button></li>';
    }).join('') + '</ul><form class="s-nouv"><label for="s-col">Nouvelle collection</label><div><input class="saisie" id="s-col" maxlength="30" placeholder="Ex. : Fournisseurs bois" autocomplete="off"><button class="btn btn-action" type="submit">Créer</button></div></form></div>';
    function mettre(c) { o.col = c; sauver(); fCol.close(); toast('Rangé dans « ' + c + ' »', 'Voir', function () { voirGardes(c); }); }
    fCol.querySelectorAll('[data-col]').forEach(function (b) { b.addEventListener('click', function () { mettre(b.dataset.col); }); });
    fCol.querySelector('form').addEventListener('submit', function (e) {
      e.preventDefault(); var v = fCol.querySelector('#s-col').value.trim(); if (!v) return;
      var l = collections(); if (l.indexOf(v) < 0) { l.push(v); ecrire(CLE_COL, l); } mettre(v);
    });
    fCol.ouvrir();
  }
  var fGar;
  function voirGardes(col) {
    if (garde()) return; col = col || '';
    fGar = fGar || fenetre('s-grande', 'Mes enregistrements');
    var vus = gardes.filter(function (x) { return !col || x.col === col; });
    fGar.innerHTML = tete('Mes enregistrements') + '<div class="s-corps"><p class="s-note">Vous seul voyez cette page.</p><div class="s-puces">' +
      [''].concat(collections()).map(function (c) { return '<button type="button" class="puce" aria-pressed="' + (c === col) + '" data-c="' + ech(c) + '">' + ech(c || 'Tout') + '</button>'; }).join('') + '</div>' +
      (vus.length ? '<ul class="s-mur">' + vus.map(function (x) {
        return '<li><a href="' + ech(x.url) + '">' + (x.img ? '<img src="' + ech(x.img) + '" alt="">' : '<span class="s-mur-txt">' + ech(x.titre) + '</span>') + '<span class="s-mur-nom">' + ech(x.sous) + '</span></a><button type="button" class="s-mur-x" data-oter="' + ech(x.id) + '" aria-label="Retirer ' + ech(x.titre) + '">' + ic('signet') + '</button></li>';
      }).join('') + '</ul>' : '<div class="s-vide">' + ic('signet') + '<p><strong>Rien ici pour le moment</strong></p><p>Appuyez sur « Enregistrer » sous une publication pour la retrouver ici.</p></div>') + '</div>';
    fGar.querySelectorAll('[data-c]').forEach(function (b) { b.addEventListener('click', function () { voirGardes(b.dataset.c); }); });
    fGar.querySelectorAll('[data-oter]').forEach(function (b) { b.addEventListener('click', function () { gardes = gardes.filter(function (x) { return x.id !== b.dataset.oter; }); sauver(); voirGardes(col); document.dispatchEvent(new Event('pme-gardes')); }); });
    fGar.querySelectorAll('.s-mur a').forEach(function (a) { a.addEventListener('click', function () { fGar.close(); }); });
    fGar.ouvrir();
  }

  /* ---------- Partager ---------- */
  var CONTACTS = {
    entreprise: [['TV', 'Thomas Vasseur', 'Ébénisterie Vasseur'], ['HB', 'Hélène Bonnard', 'Fermetures Bonnard'], ['LP', 'Léa Perrin', 'Nettoyage Rhône'], ['BR', 'Artisans du bois', 'Cercle'], ['CV', 'Cabinet Vidal', 'Conseil'], ['G7', 'Dirigeants de Gerland', 'Cercle']],
    client: [['CM', 'Claire Morel', 'Atelier Morel'], ['HB', 'Hélène Bonnard', 'Fermetures Bonnard'], ['CV', 'Cabinet Vidal', 'Conseil']]
  };
  var fPar;
  function partager(o) {
    fPar = fPar || fenetre('s-partage', 'Partager');
    var url = new URL(o.url || location.href.split('#')[0], location.href).href, gens = CONTACTS[type()] || [], choisis = [];
    var t = encodeURIComponent(o.titre || document.title), u = encodeURIComponent(url);
    fPar.innerHTML = tete('Partager') + '<div class="s-corps">' + (gens.length ?
      '<label class="sr" for="s-qui">Rechercher un contact</label><input class="saisie" id="s-qui" type="search" placeholder="Rechercher un contact" autocomplete="off"><ul class="s-gens">' + gens.map(function (g, i) {
        return '<li><button type="button" data-g="' + i + '" aria-pressed="false"><span class="s-avatar s-a' + i % 3 + '">' + g[0] + '<span class="s-ok">' + ic('coche') + '</span></span><strong>' + g[1] + '</strong><small>' + g[2] + '</small></button></li>';
      }).join('') + '</ul><p class="s-note" data-rien hidden>Aucun contact à ce nom.</p>' : '<p class="s-note">Pour envoyer à un contact, <a class="lien" href="connexion.html">connectez-vous</a>.</p>') +
      '</div><div class="s-pied"><form class="s-envoi" hidden><label class="sr" for="s-mot">Message</label><input class="saisie" id="s-mot" placeholder="Écrire un message…" autocomplete="off"><button class="btn btn-action" type="submit">Envoyer</button></form>' +
      '<div class="s-voies">' + (o.story && type() ? '<button type="button" data-v="story"><span>' + ic('story') + '</span>Ma story</button>' : '') +
      '<button type="button" data-v="lien"><span>' + ic('lien') + '</span>Copier le lien</button>' +
      '<a href="https://wa.me/?text=' + t + '%20' + u + '" target="_blank" rel="noopener"><span>' + ic('bulle') + '</span>WhatsApp</a>' +
      '<a href="mailto:?subject=' + t + '&amp;body=' + u + '"><span>' + ic('mail') + '</span>E-mail</a>' +
      '<a href="https://www.linkedin.com/sharing/share-offsite/?url=' + u + '" target="_blank" rel="noopener"><span>' + ic('mallette') + '</span>LinkedIn</a>' +
      (navigator.share ? '<button type="button" data-v="plus"><span>' + ic('points') + '</span>Autre</button>' : '') + '</div></div>';
    var envoi = fPar.querySelector('.s-envoi'), voies = fPar.querySelector('.s-voies');
    function fini() { if (o.fini) o.fini(); }
    fPar.querySelectorAll('[data-g]').forEach(function (b) {
      b.addEventListener('click', function () {
        var i = choisis.indexOf(b.dataset.g); if (i < 0) choisis.push(b.dataset.g); else choisis.splice(i, 1);
        b.setAttribute('aria-pressed', i < 0); envoi.hidden = !choisis.length; voies.hidden = !!choisis.length;
        envoi.querySelector('button').textContent = choisis.length > 1 ? 'Envoyer (' + choisis.length + ')' : 'Envoyer';
      });
    });
    var q = fPar.querySelector('#s-qui');
    if (q) q.addEventListener('input', function () {
      var n = 0, v = q.value.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
      fPar.querySelectorAll('.s-gens li').forEach(function (li) { var ok = li.textContent.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').indexOf(v) > -1; li.hidden = !ok; if (ok) n++; });
      fPar.querySelector('[data-rien]').hidden = n > 0;
    });
    envoi.addEventListener('submit', function (e) {
      e.preventDefault(); fPar.close(); fini();
      toast(choisis.length > 1 ? 'Envoyé à ' + choisis.length + ' contacts' : 'Envoyé à ' + gens[choisis[0]][1], 'Voir', function () { location.href = 'messages.html'; });
    });
    voies.addEventListener('click', function (e) {
      var b = e.target.closest('button, a'); if (!b) return;
      if (b.dataset.v === 'lien') {
        var ok = function () { fPar.close(); fini(); toast('Lien copié'); }, non = function () { window.prompt('Copiez ce lien :', url); };
        if (navigator.clipboard) navigator.clipboard.writeText(url).then(ok, non); else non();
      } else if (b.dataset.v === 'story') { fPar.close(); fini(); o.story(); toast('Ajouté à votre story pour 24 h'); }
      else if (b.dataset.v === 'plus') navigator.share({ title: o.titre, url: url }).then(function () { fPar.close(); fini(); }, function () {});
      else { fPar.close(); fini(); }
    });
    fPar.ouvrir();
  }

  /* ---------- Publier : 1. les photos, 2. la retouche, 3. la légende (texte, #, sondage) ---------- */
  var conf = null, fPub, importees = [], plusieurs = false, brouillon;
  function vider() { brouillon = { mode: 'publication', imgs: [], vue: '', filtre: '', texte: '', type: '', portee: 'Toutes les PME', lieu: '', opts: null, duree: '3 jours', cite: null }; importees = []; plusieurs = false; }
  vider();
  var EXEMPLES = ['etabli', 'metallerie', 'bureaux', 'entrepot', 'boulangerie', 'petitdej', 'numerique'].map(function (n) { return '../assets/images/' + n + '.webp'; });
  var FILTRES = [['Original', ''], ['Clair', 'brightness(1.12) contrast(.96)'], ['Chaud', 'sepia(.28) saturate(1.25)'], ['Froid', 'hue-rotate(-10deg) saturate(.85) brightness(1.05)'], ['Net', 'contrast(1.2) saturate(1.1)'], ['Noir et blanc', 'grayscale(1) contrast(1.08)']];
  var DIESES = ['devis', 'chantier', 'recrutement', 'soustraitance', 'fournisseur', 'artisanat', 'partenariat', 'formation', 'gestion', 'facturationelectronique', 'emploi', 'livraison', 'renovation', 'evenement'];
  var MAX = 5;
  function teteP(titre, retour, suite) {
    return '<header class="s-tete s-tete-pub"><button type="button" class="s-rond" ' + (retour ? 'data-retour aria-label="Retour">' + ic('retour') : 'data-fermer aria-label="Fermer">' + ic('croix')) + '</button><h2>' + titre + '</h2>' +
      (suite ? '<button type="button" class="s-suite" data-suite>' + suite + '</button>' : '<span></span>') + '</header>';
  }
  function creer(mode, genre, cite) {
    if (garde() || !conf) return;
    fPub = fPub || fenetre('s-publier', 'Créer une publication');
    brouillon.mode = mode || 'publication'; brouillon.cite = cite || null;
    brouillon.opts = mode === 'sondage' ? brouillon.opts || ['', ''] : null;
    if (genre || !brouillon.type) brouillon.type = genre || conf.types[0][0];
    if (cite || mode === 'sondage') legende(); else photos();
    fPub.ouvrir();
  }
  function titreP() { return brouillon.mode === 'story' ? 'Nouvelle story' : brouillon.mode === 'sondage' ? 'Nouveau sondage' : 'Nouvelle publication'; }
  function photos() {
    var b = brouillon, vieux = fPub.querySelector('.s-corps-photos'), haut = vieux ? vieux.scrollTop : 0;
    if (b.mode === 'story') { plusieurs = false; b.imgs = b.imgs.slice(-1); }
    if (b.imgs.indexOf(b.vue) < 0) b.vue = b.imgs[b.imgs.length - 1] || '';
    var modes = [['publication', 'Publication']].concat(conf.story ? [['story', 'Story']] : [], [['sondage', 'Sondage']]);
    fPub.innerHTML = teteP(titreP(), false, b.imgs.length ? 'Suivant' : 'Sans photo') + '<div class="s-corps s-corps-photos">' +
      (b.vue ? '<div class="s-vue"><img src="' + ech(b.vue) + '" alt="Photo choisie"></div>' : '<label class="s-vue s-vue-vide">' + ic('photo') + '<strong>Choisissez une photo</strong><span>depuis votre téléphone ou votre ordinateur</span><input type="file" accept="image/*" multiple></label>') +
      '<div class="s-galerie-tete"><strong>Vos photos</strong>' + (b.mode === 'story' ? '' : '<button type="button" class="s-plusieurs" aria-pressed="' + plusieurs + '">Plusieurs photos</button>') + '</div>' +
      '<div class="s-galerie"><label class="s-tuile-ajout">' + ic('plus') + '<span>Ajouter</span><input type="file" accept="image/*" multiple aria-label="Ajouter des photos"></label>' + importees.concat(EXEMPLES).map(function (s, i) {
        var n = b.imgs.indexOf(s); return '<button type="button" data-img="' + ech(s) + '" aria-pressed="' + (n > -1) + '" aria-label="Photo ' + (i + 1) + '"><img src="' + ech(s) + '" alt="">' + (plusieurs ? '<span class="s-rang">' + (n > -1 ? n + 1 : '') + '</span>' : '') + '</button>';
      }).join('') + '</div></div><div class="s-onglets-pub" role="group" aria-label="Que voulez-vous créer ?">' + modes.map(function (m) { return '<button type="button" data-m="' + m[0] + '" aria-pressed="' + (m[0] === b.mode) + '">' + m[1] + '</button>'; }).join('') + '</div>';
    fPub.querySelector('.s-corps-photos').scrollTop = haut;
    fPub.querySelectorAll('[data-m]').forEach(function (x) { x.addEventListener('click', function () { b.mode = x.dataset.m; if (b.mode === 'sondage') { b.opts = b.opts || ['', '']; legende(); } else { b.opts = null; photos(); } }); });
    fPub.querySelectorAll('[data-img]').forEach(function (x) {
      x.addEventListener('click', function () {
        var s = x.dataset.img, n = b.imgs.indexOf(s);
        if (!plusieurs) b.imgs = n > -1 ? [] : [s];
        else if (n > -1) b.imgs.splice(n, 1);
        else if (b.imgs.length < MAX) b.imgs.push(s);
        else { toast(MAX + ' photos au maximum'); return; }
        b.vue = b.imgs.indexOf(s) > -1 ? s : ''; photos();
        var y = fPub.querySelector('[data-img="' + s + '"]'); if (y) y.focus({ preventScroll: true });
      });
    });
    var pl = fPub.querySelector('.s-plusieurs'); if (pl) pl.addEventListener('click', function () { plusieurs = !plusieurs; if (!plusieurs) b.imgs = b.vue ? [b.vue] : []; photos(); });
    fPub.querySelectorAll('input[type=file]').forEach(function (f) {
      f.addEventListener('change', function () {
        var l = [].slice.call(f.files).filter(function (x) { return /^image\//.test(x.type); }).slice(0, MAX).map(function (x) { return URL.createObjectURL(x); });
        if (!l.length) return;
        importees = l.concat(importees); if (l.length > 1 && b.mode !== 'story') plusieurs = true;
        b.imgs = plusieurs ? b.imgs.concat(l).slice(0, MAX) : [l[0]]; b.vue = b.imgs[b.imgs.length - 1]; photos();
      });
    });
    fPub.querySelector('[data-suite]').addEventListener('click', function () { if (b.imgs.length) retouche(); else legende(); });
  }
  function retouche() {
    var b = brouillon;
    fPub.innerHTML = teteP('Retoucher', true, 'Suivant') + '<div class="s-corps s-corps-photos"><div class="s-vue s-vue-suite">' + b.imgs.map(function (s) { return '<img src="' + ech(s) + '" alt="">'; }).join('') + '</div>' +
      '<div class="s-filtres" role="group" aria-label="Filtres">' + FILTRES.map(function (f) { return '<button type="button" data-f="' + f[1] + '" aria-pressed="' + (f[1] === b.filtre) + '"><img src="' + ech(b.imgs[0]) + '" alt="" style="filter:' + f[1] + '"><span>' + f[0] + '</span></button>'; }).join('') + '</div></div>';
    function peins() { fPub.querySelectorAll('.s-vue img').forEach(function (i) { i.style.filter = b.filtre; }); }
    peins();
    fPub.querySelectorAll('[data-f]').forEach(function (x) { x.addEventListener('click', function () { b.filtre = x.dataset.f; fPub.querySelectorAll('[data-f]').forEach(function (y) { y.setAttribute('aria-pressed', y === x); }); peins(); }); });
    fPub.querySelector('[data-retour]').addEventListener('click', photos);
    fPub.querySelector('[data-suite]').addEventListener('click', legende);
  }
  function legende() {
    var b = brouillon, st = b.mode === 'story', k = (type() && PME.comptes[type()]) || {};
    fPub.innerHTML = teteP(b.cite ? 'Publier ma réponse' : titreP(), true) + '<form class="s-forme"><div class="s-corps">' +
      (b.cite ? citation(b.cite) : '') +
      '<div class="s-legende">' + (b.imgs.length ? '<span class="s-mini"><img src="' + ech(b.imgs[0]) + '" alt="" style="filter:' + b.filtre + '">' + (b.imgs.length > 1 ? '<b class="mono">' + b.imgs.length + '</b>' : '') + '</span>' : '<span class="s-avatar s-avatar-mini s-a2" aria-hidden="true">' + ech(k.ini || 'V') + '</span>') +
      '<label class="sr" for="s-texte">Votre texte</label><textarea id="s-texte" rows="4" maxlength="1000"></textarea></div>' +
      (st ? '<p class="s-note">Votre story disparaît toute seule après 24 h.</p>' : '<div class="s-dieses" role="group" aria-label="Ajouter un hashtag"></div>') +
      '<p class="s-erreur" role="alert"></p><div class="s-zone-sondage"></div>' +
      (st ? '' : '<div class="s-rangs">' + (b.cite ? '' : '<button type="button" class="s-rang-ligne" data-sondage>' + ic('sondage') + '<span>Ajouter un sondage</span>' + ic('plus') + '</button>') +
        '<label class="s-rang-ligne">' + ic('lieu') + '<span>Lieu</span><input id="s-lieu" placeholder="Ajouter un lieu" maxlength="40" autocomplete="off"></label>' +
        '<label class="s-rang-ligne">' + ic('oeil') + '<span>Visible par</span><select id="s-portee">' + ['Toutes les PME', 'Mes relations', 'Entreprises à 30 km', 'Mes cercles'].map(function (p) { return '<option' + (p === b.portee ? ' selected' : '') + '>' + p + '</option>'; }).join('') + '</select></label></div>' +
        '<fieldset class="s-types"><legend>C\'est…</legend>' + conf.types.map(function (x) { return '<label><input type="radio" name="s-type" value="' + x[0] + '"' + (x[0] === b.type ? ' checked' : '') + '><span>' + x[1] + '</span></label>'; }).join('') + '</fieldset>') +
      '</div><div class="s-pied"><button type="submit" class="btn btn-action s-large">' + (st ? 'Partager ma story' : 'Publier') + '</button></div></form>';
    var $ = function (s) { return fPub.querySelector(s); }, tx = $('#s-texte'), f = $('form'), po = $('#s-portee'), li = $('#s-lieu'), zd = $('.s-dieses'), zs = $('.s-zone-sondage');
    tx.value = b.texte; if (li) li.value = b.lieu;
    function erreur(t, ou) { $('.s-erreur').textContent = t; if (t && ou) ou.focus(); }
    function noter() {
      b.texte = tx.value; if (po) b.portee = po.value; if (li) b.lieu = li.value.trim();
      var r = $('[name="s-type"]:checked'); if (r) b.type = r.value;
      if (b.opts) { b.opts = [].map.call(zs.querySelectorAll('.s-choix input'), function (i) { return i.value; }); b.duree = zs.querySelector('select').value; }
    }
    /* # : propositions pendant la frappe, sinon les plus utilisés */
    function dieses() {
      if (!zd) return;
      var av = tx.value.slice(0, tx.selectionStart), m = av.match(/#([\wÀ-ÿ]*)$/), deb = m ? m[1].toLowerCase() : '', mis = (tx.value.toLowerCase().match(/#[\wÀ-ÿ]+/g) || []);
      var l = DIESES.filter(function (d) { return d.indexOf(deb) === 0 && d !== deb && mis.indexOf('#' + d) < 0; }).slice(0, 8);
      zd.innerHTML = l.map(function (d) { return '<button type="button" data-d="' + d + '">#' + d + '</button>'; }).join(''); zd.hidden = !l.length;
    }
    if (zd) zd.addEventListener('click', function (e) {
      var d = e.target.closest('[data-d]'); if (!d) return;
      var p = tx.selectionStart, av = tx.value.slice(0, p).replace(/#[\wÀ-ÿ]*$/, ''), ap = tx.value.slice(p);
      if (av && !/\s$/.test(av)) av += ' ';
      av += '#' + d.dataset.d + ' '; tx.value = (av + ap).slice(0, 1000); tx.focus(); tx.setSelectionRange(av.length, av.length); noter(); dieses();
    });
    ['input', 'click', 'keyup'].forEach(function (ev) { tx.addEventListener(ev, dieses); });
    function sondage(viser) {
      var o = b.opts, bs = $('[data-sondage]'), ty = $('.s-types');
      if (bs) bs.hidden = !!o; if (ty) ty.hidden = !!o || !!b.cite;
      $('h2').textContent = b.cite ? 'Publier ma réponse' : o ? 'Nouveau sondage' : titreP();
      tx.placeholder = st ? 'Quelques mots pour votre story' : b.cite ? 'Expliquez votre choix, ajoutez des #' : o ? 'Posez votre question, ajoutez des #' : 'Écrire une légende, ajouter des #';
      zs.innerHTML = !o ? '' : '<fieldset class="s-bloc-sondage"><legend>Réponses possibles</legend>' + o.map(function (v, i) {
        return '<p class="s-choix"><label class="sr" for="s-o' + i + '">Réponse ' + (i + 1) + '</label><input class="saisie" id="s-o' + i + '" maxlength="40" autocomplete="off" placeholder="Réponse ' + (i + 1) + '" value="' + ech(v) + '">' + (o.length > 2 ? '<button type="button" class="s-rond" data-retirer="' + i + '" aria-label="Retirer la réponse ' + (i + 1) + '">' + ic('croix') + '</button>' : '') + '</p>';
      }).join('') + (o.length < 4 ? '<button type="button" class="s-ajout" data-ajouter>' + ic('plus') + 'Ajouter une réponse</button>' : '') +
        '<p class="s-sondage-bas"><label>Durée <select>' + ['1 jour', '3 jours', '1 semaine'].map(function (d) { return '<option' + (d === b.duree ? ' selected' : '') + '>' + d + '</option>'; }).join('') + '</select></label><button type="button" class="s-ajout" data-sans>Enlever le sondage</button></p></fieldset>';
      if (viser != null) { var c = zs.querySelector('#s-o' + viser); if (c) c.focus(); }
    }
    zs.addEventListener('click', function (e) {
      var x = e.target.closest('button'); if (!x) return; noter();
      if ('ajouter' in x.dataset) { b.opts.push(''); sondage(b.opts.length - 1); }
      else if (x.dataset.retirer) { b.opts.splice(+x.dataset.retirer, 1); sondage(0); }
      else if ('sans' in x.dataset) { b.opts = null; if (b.mode === 'sondage') b.mode = 'publication'; erreur(''); sondage(); tx.focus(); }
    });
    var bs = $('[data-sondage]'); if (bs) bs.addEventListener('click', function () { b.opts = ['', '']; sondage(0); });
    sondage(); dieses();
    f.addEventListener('input', function () { noter(); erreur(''); }); f.addEventListener('change', noter);
    $('[data-retour]').addEventListener('click', function () { noter(); if (b.mode === 'sondage') b.mode = 'publication'; if (b.imgs.length) retouche(); else photos(); });
    f.addEventListener('submit', function (e) {
      e.preventDefault(); noter();
      var t = b.texte.trim(), o = null;
      if (b.opts) {
        o = b.opts.map(function (x) { return x.trim(); }).filter(Boolean);
        if (!t.replace(/#[\wÀ-ÿ]+/g, '').trim()) return erreur('Écrivez la question de votre sondage.', tx);
        if (o.length < 2) return erreur('Il faut au moins deux réponses possibles.', [].filter.call(zs.querySelectorAll('.s-choix input'), function (i) { return !i.value.trim(); })[0]);
        if (o.some(function (x, i) { return o.map(function (y) { return y.toLowerCase(); }).indexOf(x.toLowerCase()) !== i; })) return erreur('Deux réponses sont identiques.', zs.querySelector('.s-choix input'));
      }
      if (!t && !b.imgs.length && !b.cite) return erreur('Ajoutez une photo ou écrivez quelques mots.', tx);
      var p = { type: b.type, texte: t, imgs: b.imgs.slice(), img: b.imgs[0] || '', filtre: b.filtre, portee: b.portee, lieu: b.lieu, opts: o, duree: b.duree, cite: b.cite };
      p.lib = o ? 'Sondage' : b.cite ? 'Réponse à un sondage' : (conf.types.filter(function (x) { return x[0] === p.type; })[0] || conf.types[0])[1];
      vider(); fPub.close();
      if (st) { conf.story(p); toast('Votre story est en ligne pour 24 h'); return; }
      var art = conf.publie(p);
      toast(o ? 'Votre sondage est en ligne' : p.cite ? 'Votre réponse est en ligne' : 'Votre publication est en ligne'); if (art) { suivrePhotos(art); setTimeout(function () { art.scrollIntoView({ behavior: 'smooth', block: 'center' }); }, 80); }
    });
    tx.focus();
  }

  /* Morceaux d'une publication, communs au Réseau et à l'accueil du compte */
  function texteHtml(t, cliquable) { return ech(t).replace(/#([\wÀ-ÿ]+)/g, cliquable ? '<button type="button" class="s-diese" data-tag="$1">#$1</button>' : '<span class="s-diese">#$1</span>'); }
  function imagesHtml(p, classe) {
    if (!p.imgs.length) return '';
    var l = p.imgs.map(function (s, i) { return '<img class="' + classe + '" src="' + ech(s) + '" alt="Photo ' + (i + 1) + ' de la publication" style="filter:' + p.filtre + '">'; }).join('');
    return p.imgs.length < 2 ? l : '<div class="s-carrousel"><div class="s-piste" tabindex="0" aria-label="Photos, à faire défiler">' + l + '</div><span class="s-num mono">1/' + p.imgs.length + '</span><button type="button" class="s-fl s-fl-g" aria-label="Photo précédente" hidden>' + ic('retour') + '</button><button type="button" class="s-fl s-fl-d" aria-label="Photo suivante">' + ic('retour') + '</button><p class="s-points" aria-hidden="true">' + p.imgs.map(function (_, i) { return '<i' + (i ? '' : ' class="s-ici"') + '></i>'; }).join('') + '</p></div>';
  }
  function suivrePhotos(art) {
    art.querySelectorAll('.s-carrousel').forEach(function (c) {
      var p = c.querySelector('.s-piste'), n = p.children.length;
      function aller(d) { p.scrollBy({ left: d * p.clientWidth, behavior: 'smooth' }); }
      p.addEventListener('scroll', function () {
        var i = Math.round(p.scrollLeft / p.clientWidth); c.querySelector('.s-num').textContent = i + 1 + '/' + n;
        c.querySelectorAll('.s-points i').forEach(function (x, j) { x.classList.toggle('s-ici', i === j); });
        c.querySelector('.s-fl-g').hidden = !i; c.querySelector('.s-fl-d').hidden = i === n - 1;
      }, { passive: true });
      c.querySelector('.s-fl-g').addEventListener('click', function (e) { e.stopPropagation(); aller(-1); }); c.querySelector('.s-fl-d').addEventListener('click', function (e) { e.stopPropagation(); aller(1); });
    });
  }
  function citation(c) { return '<div class="s-cite"><p>Sondage de <strong>' + ech(c.nom) + '</strong></p><p class="s-cite-q">' + ech(c.question) + '</p><p class="s-cite-r">' + ic('coche') + ech(c.reponse) + '</p></div>'; }
  function blocHtml(p) {
    return (p.cite ? citation(p.cite) : '') + (p.opts ? '<div class="s-sondage" role="group" aria-label="Réponses du sondage">' + p.opts.map(function (o) { return '<button type="button" aria-pressed="false"><span class="s-opt"><span>' + ech(o) + '</span><span class="mono s-pc"></span></span><span class="s-jauge"><i></i></span></button>'; }).join('') + '</div><p class="s-note"><span class="mono" data-votes>0</span> vote · se termine dans ' + ech(p.duree) + '</p>' : '') +
      (p.lieu ? '<p class="s-note s-lieu-pub">' + ic('lieu') + ech(p.lieu) + '</p>' : '');
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('.s-sondage button'); if (!b) return;
    var g = b.parentNode, on = b.getAttribute('aria-pressed') !== 'true'; g.classList.toggle('s-vote', on);
    g.querySelectorAll('button').forEach(function (x) { var moi = on && x === b; x.setAttribute('aria-pressed', moi); x.querySelector('.s-pc').textContent = on ? (moi ? '100 %' : '0 %') : ''; x.querySelector('i').style.width = moi ? '100%' : '0'; });
    g.parentNode.querySelector('[data-votes]').textContent = on ? 1 : 0;
  });
  function installer(c) {
    conf = c;
    var b = document.createElement('button'); b.type = 'button'; b.className = 's-flottant'; b.dataset.creer = 'publication'; b.innerHTML = ic('plus') + '<span>Publier</span>'; document.body.appendChild(b);
    /* Inutile quand la barre de création est déjà à l'écran */
    var barre = document.querySelector('.s-barre');
    if (barre && window.IntersectionObserver) new IntersectionObserver(function (l) { b.classList.toggle('s-efface', l[0].isIntersecting); }, { rootMargin: '-60px 0px -70px 0px' }).observe(barre);
    var k = type() && PME.comptes[type()]; if (k) document.querySelectorAll('.s-barre .avatar').forEach(function (a) { a.textContent = k.ini; });
  }

  /* Boutons posés dans les pages : data-creer, data-partager, data-garder, data-gardes */
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('[data-creer], [data-partager], [data-garder], [data-gardes]'); if (!b) return;
    e.preventDefault(); e.stopPropagation();
    if (b.dataset.creer) creer(b.dataset.creer, b.dataset.genre);
    else if ('gardes' in b.dataset) voirGardes();
    else {
      var h = document.querySelector('main h1'), im = document.querySelector('main img'), fi = /^\?f=/.test(location.search) ? location.search : '', o = { id: location.pathname.split('/').pop() + fi, titre: h ? h.textContent.trim() : document.title, sous: b.dataset.sous || 'PME-Online', ini: 'PO', img: im ? im.getAttribute('src') : '', url: location.pathname.split('/').pop() + fi };
      if ('garder' in b.dataset) enregistrer(b, o); else partager({ titre: o.titre, url: o.url });
    }
  }, true);
  document.querySelectorAll('[data-garder]').forEach(function (b) { peindre(b, !!trouver(location.pathname.split('/').pop() + (/^\?f=/.test(location.search) ? location.search : ''))); });
  function ancre() { if (location.hash === '#enregistres') { history.replaceState(null, '', location.pathname); voirGardes(); } }
  window.addEventListener('hashchange', ancre); setTimeout(ancre, 0);

  return { installer: installer, repondre: function (c) { creer('publication', '', c); }, texte: texteHtml, images: imagesHtml, bloc: blocHtml, partager: partager, enregistrer: enregistrer, garde: function (id) { return !!trouver(id); }, peindre: peindre, ic: ic, toast: toast };
})();
