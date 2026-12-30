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
    mallette: '<rect x="3.5" y="7.5" width="17" height="12" rx="2"/><path d="M9 7.5V5h6v2.5M3.5 12.5h17"/>', sondage: '<path d="M5 19V11M12 19V5M19 19v-5" stroke-width="2.5"/>', lieu: '<path d="M12 20.5s6.5-5.6 6.5-10.5a6.5 6.5 0 0 0-13 0c0 4.9 6.5 10.5 6.5 10.5z"/><circle cx="12" cy="10" r="2.3"/>', oeil: '<path d="M2.5 12s3.5-6.5 9.5-6.5 9.5 6.5 9.5 6.5-3.5 6.5-9.5 6.5S2.5 12 2.5 12z"/><circle cx="12" cy="12" r="2.8"/>', ecran: '<rect x="3.5" y="5" width="17" height="11.5" rx="2"/><path d="M9 20h6M12 16.5V20"/>', gens: '<circle cx="9" cy="8.5" r="3"/><path d="M3.5 18.5c.5-3 2.7-4.7 5.5-4.7s5 1.7 5.5 4.7M15.5 6a3 3 0 0 1 0 5.4M17 14.3c1.9.6 3.1 2 3.5 4.2"/>', agenda: '<rect x="4" y="5.5" width="16" height="14.5" rx="2"/><path d="M4 10h16M8.5 3.5v4M15.5 3.5v4"/>', points: '<path d="M5 12h.01M12 12h.01M19 12h.01" stroke-width="3"/>'
  };
  function ic(n) { return '<svg class="s-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + I[n] + '</svg>'; }
  var O = window.PMEOutils, ech = O.ech;
  function type() { return window.PME ? PME.type() : null; }
  function garde() {
    if (type()) return false;
    location.href = 'connexion.html?retour=' + encodeURIComponent(location.pathname.split('/').pop() + location.search + location.hash); return true;
  }
  /* Connecté mais sans badge bleu : message, et rien n'est publié */
  function badge() {
    var s = window.PME && PME.sansBadge(); if (!s) return false;
    toast('Réservé aux entreprises vérifiées.', s.lib, function () { location.href = s.lien; }); return true;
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
  var gardes = O.lireCompte(CLE, []);
  function trouver(id) { return gardes.filter(function (x) { return x.id === id; })[0]; }
  function sauver() { O.ecrireCompte(CLE, gardes.filter(function (x) { return !x.tmp; })); }
  function collections() { return O.lireCompte(CLE_COL, ['À recontacter', 'Idées']); }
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
      var l = collections(); if (l.indexOf(v) < 0) { l.push(v); O.ecrireCompte(CLE_COL, l); } mettre(v);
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
      var n = 0;
      fPar.querySelectorAll('.s-gens li').forEach(function (li) { var ok = O.contient(li.textContent, q.value); li.hidden = !ok; if (ok) n++; });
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

  /* ---------- Publier : tout sur un seul écran ---------- */
  var conf = null, fPub, brouillon;
  function vider() { brouillon = { mode: 'publication', imgs: [], filtre: '', texte: '', type: '', portee: 'Toutes les PME', lieu: null, opts: null, duree: '3 jours', cite: null }; }
  vider();
  var FILTRES = [['Original', ''], ['Clair', 'brightness(1.12) contrast(.96)'], ['Chaud', 'sepia(.28) saturate(1.25)'], ['Froid', 'hue-rotate(-10deg) saturate(.85) brightness(1.05)'], ['Net', 'contrast(1.2) saturate(1.1)'], ['Noir et blanc', 'grayscale(1) contrast(1.08)']];
  var DIESES = ['devis', 'chantier', 'recrutement', 'soustraitance', 'fournisseur', 'artisanat', 'partenariat', 'formation', 'gestion', 'facturationelectronique', 'emploi', 'livraison', 'renovation', 'evenement'];
  var MAX = 5, PORTEES = ['Toutes les PME', 'Mes relations', 'Entreprises à 30 km', 'Mes cercles'];
  function creer(mode, genre, cite) {
    if (badge()) return;
    if (genre === 'rdv' || mode === 'rdv') { PMERdv.proposer(); return; }
    if (garde() || !conf) return;
    fPub = fPub || fenetre('s-publier', 'Créer une publication');
    var b = brouillon; b.mode = mode === 'story' ? 'story' : 'publication'; b.cite = cite || null;
    if (b.mode === 'story' || cite) b.opts = null;
    else if (mode === 'sondage') b.opts = b.opts || ['', ''];
    else if (b.opts && !b.opts.join('').trim()) b.opts = null;
    if (genre || !b.type) b.type = genre || conf.types[0][0];
    ecran(); fPub.ouvrir();
    var c = fPub.querySelector('#s-texte'); if (b.mode !== 'story') c.focus();
  }
  function ecran() {
    var b = brouillon, st = b.mode === 'story', k = PME.comptes[type()] || {};
    if (st) b.imgs = b.imgs.slice(0, 1);
    fPub.innerHTML = '<header class="s-tete s-tete-pub"><button type="button" class="s-rond" data-fermer aria-label="Fermer">' + ic('croix') + '</button><h2></h2><button type="submit" form="s-form" class="btn btn-action s-envoyer">Publier</button></header>' +
      '<form class="s-forme" id="s-form"><div class="s-corps">' + (b.cite ? citation(b.cite) : '') +
      '<div class="s-auteur"><span class="s-avatar s-avatar-mini s-a2" aria-hidden="true">' + ech(k.ini || 'V') + '</span><p><strong>' + ech(k.nom || 'Vous') + '</strong>' +
      (st ? '<span class="s-note">Visible pendant 24 h</span>' : '<label class="s-portee"><span class="sr">Visible par</span>' + ic('oeil') + '<select id="s-portee">' + PORTEES.map(function (p) { return '<option' + (p === b.portee ? ' selected' : '') + '>' + p + '</option>'; }).join('') + '</select></label>') + '</p></div>' +
      '<label class="sr" for="s-texte">Votre texte</label><textarea id="s-texte" class="s-texte" rows="' + (st ? 2 : 4) + '" maxlength="1000"></textarea><p class="s-erreur" role="alert"></p>' +
      '<div class="s-photos"></div><div class="s-zone-sondage"></div><div class="s-zone-lieu"></div>' +
      '<div class="s-outils"><label>' + ic('photo') + '<span>Photo</span><input type="file" accept="image/*"' + (st ? '' : ' multiple') + '></label>' +
      (st ? '' : (b.cite ? '' : '<button type="button" data-outil="sondage">' + ic('sondage') + '<span>Sondage</span></button>') + '<button type="button" data-outil="lieu">' + ic('lieu') + '<span>Lieu</span></button>' + (b.cite ? '' : '<button type="button" data-outil="rdv">' + ic('agenda') + '<span>Rendez-vous</span></button>')) + '</div>' +
      (st ? '' : '<div class="s-dieses" role="group" aria-label="Ajouter un hashtag"></div>') +
      (st || b.cite ? '' : '<fieldset class="s-types"><legend>C\'est…</legend>' + conf.types.map(function (x) { return '<label><input type="radio" name="s-type" value="' + x[0] + '"' + (x[0] === b.type ? ' checked' : '') + '><span>' + x[1] + '</span></label>'; }).join('') + '</fieldset>') +
      '</div></form>';
    var $ = function (s) { return fPub.querySelector(s); }, tx = $('#s-texte'), f = $('form'), zd = $('.s-dieses'), zs = $('.s-zone-sondage'), zp = $('.s-photos'), zl = $('.s-zone-lieu');
    tx.value = b.texte;
    function erreur(t, ou) { $('.s-erreur').textContent = t; if (t && ou) ou.focus(); }
    function noter() {
      b.texte = tx.value; var po = $('#s-portee'), li = $('#s-lieu'), r = $('[name="s-type"]:checked');
      if (po) b.portee = po.value; if (li) b.lieu = li.value; if (r) b.type = r.value;
      if (b.opts) { b.opts = [].map.call(zs.querySelectorAll('.s-choix input'), function (i) { return i.value; }); b.duree = zs.querySelector('select').value; }
    }
    /* # : propositions pendant la frappe, sinon les plus utilisés */
    function dieses() {
      if (!zd) return;
      var m = tx.value.slice(0, tx.selectionStart).match(/#([\wÀ-ÿ]*)$/), deb = m ? m[1].toLowerCase() : '', mis = (tx.value.toLowerCase().match(/#[\wÀ-ÿ]+/g) || []);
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
    /* Photos : le bouton ouvre directement l'appareil photo ou la galerie du téléphone */
    function photos() {
      zp.innerHTML = !b.imgs.length ? '' : '<ul>' + b.imgs.map(function (s, i) { return '<li><img src="' + ech(s) + '" alt="Photo ' + (i + 1) + '" style="filter:' + b.filtre + '"><button type="button" class="s-rond" data-oter="' + i + '" aria-label="Retirer la photo ' + (i + 1) + '">' + ic('croix') + '</button></li>'; }).join('') + '</ul>' +
        '<label class="s-filtre">Filtre <select>' + FILTRES.map(function (x) { return '<option value="' + x[1] + '"' + (x[1] === b.filtre ? ' selected' : '') + '>' + x[0] + '</option>'; }).join('') + '</select></label>';
    }
    zp.addEventListener('click', function (e) { var x = e.target.closest('[data-oter]'); if (x) { b.imgs.splice(+x.dataset.oter, 1); photos(); } });
    zp.addEventListener('change', function (e) { b.filtre = e.target.value; zp.querySelectorAll('img').forEach(function (i) { i.style.filter = b.filtre; }); });
    $('.s-outils input').addEventListener('change', function () {
      var l = [].filter.call(this.files, function (x) { return /^image\//.test(x.type); }).map(function (x) { return URL.createObjectURL(x); }); this.value = '';
      if (!l.length) return;
      if (!st && b.imgs.length + l.length > MAX) toast(MAX + ' photos au maximum');
      b.imgs = st ? [l[0]] : b.imgs.concat(l).slice(0, MAX); erreur(''); photos();
    });
    function sondage(viser) {
      var o = b.opts, bo = $('[data-outil="sondage"]'), ty = $('.s-types');
      if (bo) bo.setAttribute('aria-pressed', !!o); if (ty) ty.hidden = !!o;
      $('h2').textContent = b.cite ? 'Ma réponse' : st ? 'Story' : o ? 'Sondage' : 'Publication';
      tx.placeholder = st ? 'Ajouter un texte' : b.cite ? 'Expliquez votre choix' : o ? 'Posez votre question' : 'Quoi de neuf dans votre entreprise ?';
      zs.innerHTML = !o ? '' : '<fieldset class="s-bloc-sondage"><legend>Réponses possibles</legend>' + o.map(function (v, i) {
        return '<p class="s-choix"><label class="sr" for="s-o' + i + '">Réponse ' + (i + 1) + '</label><input class="saisie" id="s-o' + i + '" maxlength="40" autocomplete="off" placeholder="Réponse ' + (i + 1) + '" value="' + ech(v) + '">' + (o.length > 2 ? '<button type="button" class="s-rond" data-retirer="' + i + '" aria-label="Retirer la réponse ' + (i + 1) + '">' + ic('croix') + '</button>' : '') + '</p>';
      }).join('') + '<p class="s-sondage-bas">' + (o.length < 4 ? '<button type="button" class="s-ajout" data-ajouter>' + ic('plus') + 'Ajouter une réponse</button>' : '') +
        '<label>Durée <select>' + ['1 jour', '3 jours', '1 semaine'].map(function (d) { return '<option' + (d === b.duree ? ' selected' : '') + '>' + d + '</option>'; }).join('') + '</select></label></p></fieldset>';
      if (viser != null) { var c = zs.querySelector('#s-o' + viser); if (c) c.focus(); }
    }
    zs.addEventListener('click', function (e) {
      var x = e.target.closest('button'); if (!x) return; noter();
      if ('ajouter' in x.dataset) { b.opts.push(''); sondage(b.opts.length - 1); } else { b.opts.splice(+x.dataset.retirer, 1); sondage(0); }
    });
    function lieu(viser) {
      var bo = $('[data-outil="lieu"]'); if (bo) bo.setAttribute('aria-pressed', b.lieu != null);
      zl.innerHTML = b.lieu == null || st ? '' : '<label class="s-lieu">' + ic('lieu') + '<span class="sr">Lieu</span><input class="saisie" id="s-lieu" maxlength="40" autocomplete="off" placeholder="Ville ou adresse" value="' + ech(b.lieu) + '"></label>';
      if (viser && b.lieu != null) $('#s-lieu').focus();
    }
    fPub.querySelectorAll('[data-outil]').forEach(function (x) {
      x.addEventListener('click', function () {
        noter(); erreur('');
        if (x.dataset.outil === 'rdv') { fPub.close(); PMERdv.proposer(b.texte.trim()); return; }
        if (x.dataset.outil === 'lieu') { b.lieu = b.lieu == null ? '' : null; lieu(true); }
        else { b.opts = b.opts ? null : ['', '']; sondage(tx.value.trim() ? 0 : null); if (!tx.value.trim()) tx.focus(); }
      });
    });
    photos(); sondage(); lieu(); dieses();
    f.addEventListener('input', function () { noter(); erreur(''); }); f.addEventListener('change', noter);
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
      var p = { type: b.type, texte: t, imgs: b.imgs.slice(), img: b.imgs[0] || '', filtre: b.filtre, portee: b.portee, lieu: (b.lieu || '').trim(), opts: o, duree: b.duree, cite: b.cite };
      p.lib = o ? 'Sondage' : b.cite ? 'Réponse à un sondage' : (conf.types.filter(function (x) { return x[0] === p.type; })[0] || conf.types[0])[1];
      vider(); fPub.close();
      if (st) { (conf.story || function () {})(p); toast('Votre story est en ligne pour 24 h'); return; }
      var art = conf.publie(p);
      toast(o ? 'Votre sondage est en ligne' : p.cite ? 'Votre réponse est en ligne' : 'Votre publication est en ligne'); if (art) { suivrePhotos(art); setTimeout(function () { art.scrollIntoView({ behavior: 'smooth', block: 'center' }); }, 80); }
    });
  }

  /* ---------- Commentaires : un aperçu sous la publication, tout le fil dans une fenêtre ---------- */
  var fCom, fils = {};
  function fil(id) {
    return fils[id] = fils[id] || ((window.PMECommentaires || {})[id] || []).map(function (c) { return { ini: c[0], nom: c[1], ent: c[2], txt: c[3], q: c[4], u: c[5], r: !!c[6] }; });
  }
  function nbCom(id) { return fil(id).length; }
  /* o = { id, titre, maj(n) } */
  function apercu(ancre, o) {
    var z = ancre.parentNode.querySelector('.s-com-apercu'), l = fil(o.id);
    if (!z) { z = document.createElement('button'); z.type = 'button'; z.className = 's-com-apercu'; ancre.after(z); z.addEventListener('click', function () { commentaires(o); }); o.peindre = function () { apercu(ancre, o); }; }
    z.hidden = !l.length;
    if (l.length) z.innerHTML = '<span class="s-com-un"><strong>' + ech(l[0].nom) + '</strong> ' + ech(l[0].txt) + '</span><span class="s-com-tous">' + (l.length > 1 ? 'Voir les ' + l.length + ' commentaires' : 'Voir le commentaire') + '</span>';
  }
  function commentaires(o, ecrireTout) {
    var l = fil(o.id), k = type() && PME.comptes[type()], rep = null, sb = k && PME.sansBadge();
    if (sb) k = null;
    fCom = fCom || fenetre('s-coms', 'Commentaires');
    fCom.innerHTML = tete('Commentaires') + '<div class="s-corps"><ul class="s-com-liste"></ul></div><div class="s-pied">' + (k ?
      '<p class="s-com-a" hidden><span></span><button type="button" data-annuler>Annuler</button></p><form class="s-com-ecrire"><span class="s-avatar s-avatar-mini s-a2" aria-hidden="true">' + ech(k.ini) + '</span><label class="sr" for="s-com-t">Votre commentaire</label><input class="saisie" id="s-com-t" required maxlength="500" autocomplete="off" placeholder="Écrire un commentaire"><button class="btn btn-action" type="submit">Envoyer</button></form>' :
      sb ? '<div class="badge-requis"><p><strong>Réservé aux entreprises vérifiées.</strong> ' + sb.texte + '</p><a class="btn btn-contour" href="' + sb.lien + '">' + sb.lib + '</a></div>' :
      '<button type="button" class="btn btn-action s-large" data-connexion>Se connecter pour commenter</button>') + '</div>';
    var ul = fCom.querySelector('ul'), champ = fCom.querySelector('#s-com-t'), a = fCom.querySelector('.s-com-a');
    function maj() { if (o.maj) o.maj(l.length); if (o.peindre) o.peindre(); }
    function dessiner() {
      fCom.querySelector('h2').textContent = l.length ? l.length + (l.length > 1 ? ' commentaires' : ' commentaire') : 'Commentaires';
      ul.innerHTML = l.length ? l.map(function (c, i) {
        return '<li' + (c.r ? ' class="s-com-r"' : '') + '><span class="s-avatar s-avatar-mini s-a' + (c.moi ? 2 : c.nom.length % 2) + '" aria-hidden="true">' + ech(c.ini) + '</span><div><p class="s-com-qui"><strong>' + ech(c.nom) + '</strong><span>' + ech(c.ent) + '</span></p><p class="s-com-txt">' + ech(c.txt) + '</p>' +
          '<p class="s-com-act"><span>' + ech(c.q) + '</span><button type="button" data-utile="' + i + '" aria-pressed="' + !!c.ok + '">Utile' + (c.u ? ' · ' + c.u : '') + '</button>' + (sb ? '' : '<button type="button" data-rep="' + i + '">Répondre</button>') + (c.moi ? '<button type="button" data-suppr="' + i + '">Supprimer</button>' : '') + '</p></div></li>';
      }).join('') : '<li class="s-com-rien">Aucun commentaire pour le moment.' + (sb ? '' : ' Écrivez le premier.') + '</li>';
    }
    function viser(i) {
      rep = i; a.hidden = i == null; if (i != null) { a.firstChild.textContent = 'Réponse à ' + l[i].nom; champ.placeholder = 'Votre réponse'; champ.focus(); } else champ.placeholder = 'Écrire un commentaire';
    }
    ul.addEventListener('click', function (e) {
      var b = e.target.closest('button'); if (!b || garde()) return;
      if (b.dataset.utile) { var c = l[+b.dataset.utile]; c.ok = !c.ok; c.u += c.ok ? 1 : -1; dessiner(); ul.querySelector('[data-utile="' + b.dataset.utile + '"]').focus(); }
      else if (b.dataset.rep) viser(+b.dataset.rep);
      else { l.splice(+b.dataset.suppr, 1); viser(null); dessiner(); maj(); }
    });
    if (k) {
      a.querySelector('button').addEventListener('click', function () { viser(null); champ.focus(); });
      fCom.querySelector('form').addEventListener('submit', function (e) {
        e.preventDefault(); var v = champ.value.trim(); if (!v) return;
        var c = { ini: k.ini, nom: k.nom, ent: 'Vous', txt: v, q: 'à l\'instant', u: 0, moi: true, r: rep != null }, ou = l.length;
        if (rep != null) { ou = rep + 1; while (l[ou] && l[ou].r) ou++; }
        l.splice(ou, 0, c); champ.value = ''; viser(null); dessiner(); maj();
        ul.children[ou].scrollIntoView({ block: 'nearest', behavior: 'smooth' });
      });
    } else if (!sb) fCom.querySelector('[data-connexion]').addEventListener('click', garde);
    dessiner(); fCom.ouvrir(); fCom.querySelector('.s-corps').scrollTop = 0;
    if (champ && ecrireTout && !l.length) champ.focus();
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
    return (p.rdv ? '<div data-rdv="' + p.rdv + '"></div>' : '') + (p.cite ? citation(p.cite) : '') + (p.opts ? '<div class="s-sondage" role="group" aria-label="Réponses du sondage">' + p.opts.map(function (o) { return '<button type="button" aria-pressed="false"><span class="s-opt"><span>' + ech(o) + '</span><span class="mono s-pc"></span></span><span class="s-jauge"><i></i></span></button>'; }).join('') + '</div><p class="s-note"><span class="mono" data-votes>0</span> vote · se termine dans ' + ech(p.duree) + '</p>' : '') +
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
    api.remettre = c.publie; /* p.quand : publication déjà en ligne, on ne touche ni à l'onglet ni aux filtres */
    api.publier = function (p) { var art = c.publie(p); setTimeout(function () { art.scrollIntoView({ behavior: 'smooth', block: 'center' }); }, 80); };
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

  var api = { installer: installer, fenetre: fenetre, tete: tete, ech: ech, connecter: garde, badge: badge, portees: PORTEES, repondre: function (c) { creer('publication', '', c); }, texte: texteHtml, images: imagesHtml, bloc: blocHtml, commentaires: commentaires, apercu: apercu, nbCom: nbCom, partager: partager, enregistrer: enregistrer, garde: function (id) { return !!trouver(id); }, peindre: peindre, ic: ic, toast: toast };
  return api;
})();
