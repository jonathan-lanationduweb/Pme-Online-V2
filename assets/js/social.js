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
    mallette: '<rect x="3.5" y="7.5" width="17" height="12" rx="2"/><path d="M9 7.5V5h6v2.5M3.5 12.5h17"/>', points: '<path d="M5 12h.01M12 12h.01M19 12h.01" stroke-width="3"/>'
  };
  function ic(n) { return '<svg class="s-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + I[n] + '</svg>'; }
  function ech(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function lire(k, d) { try { return JSON.parse(localStorage.getItem(k)) || d; } catch (e) { return d; } }
  function ecrire(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
  function type() { return window.PME ? PME.type() : null; }
  function garde() {
    if (type()) return false;
    location.href = 'connexion.html?retour=' + encodeURIComponent(location.pathname.split('/').pop() + location.hash); return true;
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

  /* ---------- Publier : 1. la photo, 2. le texte ---------- */
  var conf = null, fPub, brouillon = { mode: 'publication', img: '', texte: '', type: '', portee: 'Toutes les PME' };
  var EXEMPLES = ['etabli', 'metallerie', 'bureaux', 'entrepot', 'boulangerie', 'petitdej'];
  function creer(mode, genre) {
    if (garde() || !conf) return;
    fPub = fPub || fenetre('s-publier', 'Créer une publication');
    brouillon.mode = mode || 'publication';
    if (genre || !brouillon.type) brouillon.type = genre || conf.types[0][0];
    etape1(); fPub.ouvrir();
  }
  function choisir(img) { brouillon.img = img; etape1(); }
  function etape1() {
    var st = brouillon.mode === 'story';
    fPub.innerHTML = tete(st ? 'Nouvelle story' : 'Nouvelle publication') + '<div class="s-corps">' +
      (conf.story ? '<div class="s-modes" role="group" aria-label="Que voulez-vous créer ?"><button type="button" data-m="publication" aria-pressed="' + !st + '">Publication</button><button type="button" data-m="story" aria-pressed="' + st + '">Story 24 h</button></div>' : '') +
      '<p class="s-etape">Étape 1 sur 2 · la photo</p>' +
      '<label class="s-depot' + (brouillon.img ? ' s-pleine' : '') + '">' + (brouillon.img ? '<img src="' + ech(brouillon.img) + '" alt="Photo choisie"><span class="s-changer">Changer de photo</span>' : ic('photo') + '<strong>Ajouter une photo</strong><span>depuis votre téléphone ou votre ordinateur</span>') + '<input type="file" accept="image/*"></label>' +
      '<p class="s-note">Ou une photo d\'exemple :</p><div class="s-exemples">' + EXEMPLES.map(function (n) { var s = '../assets/images/' + n + '.webp'; return '<button type="button" data-img="' + s + '" aria-pressed="' + (brouillon.img === s) + '" aria-label="Photo d\'exemple ' + n + '"><img src="' + s + '" alt=""></button>'; }).join('') + '</div></div>' +
      '<div class="s-pied"><button type="button" class="btn btn-action s-large" data-suite>' + (brouillon.img ? 'Suivant' : 'Continuer sans photo') + '</button></div>';
    fPub.querySelectorAll('[data-m]').forEach(function (b) { b.addEventListener('click', function () { brouillon.mode = b.dataset.m; etape1(); }); });
    fPub.querySelectorAll('[data-img]').forEach(function (b) { b.addEventListener('click', function () { choisir(brouillon.img === b.dataset.img ? '' : b.dataset.img); }); });
    fPub.querySelector('input[type=file]').addEventListener('change', function () { if (this.files[0]) choisir(URL.createObjectURL(this.files[0])); });
    fPub.querySelector('[data-suite]').addEventListener('click', etape2);
  }
  function etape2() {
    var st = brouillon.mode === 'story';
    fPub.innerHTML = tete(st ? 'Nouvelle story' : 'Nouvelle publication', true) + '<form class="s-forme"><div class="s-corps"><p class="s-etape">Étape 2 sur 2 · le texte</p>' +
      '<div class="s-legende">' + (brouillon.img ? '<img src="' + ech(brouillon.img) + '" alt="">' : '') + '<label class="sr" for="s-texte">Votre texte</label><textarea class="saisie" id="s-texte" rows="4" maxlength="500" placeholder="' + (st ? 'Quelques mots pour votre story' : 'Racontez en quelques mots. Ex. : chantier livré, besoin d\'un partenaire…') + '"></textarea></div>' +
      '<p class="s-erreur" role="alert"></p>' +
      (st ? '<p class="s-note">Votre story disparaît toute seule après 24 h.</p>' : '<fieldset class="s-types"><legend>C\'est…</legend>' + conf.types.map(function (x) { return '<label><input type="radio" name="s-type" value="' + x[0] + '"' + (x[0] === brouillon.type ? ' checked' : '') + '><span>' + x[1] + '</span></label>'; }).join('') + '</fieldset>' +
      '<p class="s-note" data-forum hidden>Une question reçoit plus de réponses sur le forum. <a class="lien" href="nouveau-sujet.html">La poser sur le forum</a></p>' +
      '<label class="s-portee" for="s-portee">Qui peut la voir ?</label><select class="saisie" id="s-portee">' + ['Toutes les PME', 'Mes relations', 'Entreprises à 30 km', 'Mes cercles'].map(function (p) { return '<option' + (p === brouillon.portee ? ' selected' : '') + '>' + p + '</option>'; }).join('') + '</select>') +
      '</div><div class="s-pied"><button type="submit" class="btn btn-action s-large">' + (st ? 'Partager ma story' : 'Publier') + '</button></div></form>';
    var tx = fPub.querySelector('#s-texte'), f = fPub.querySelector('form'), po = fPub.querySelector('#s-portee');
    tx.value = brouillon.texte;
    function noter() {
      brouillon.texte = tx.value; var r = fPub.querySelector('[name="s-type"]:checked'); if (r) brouillon.type = r.value; if (po) brouillon.portee = po.value;
      var a = fPub.querySelector('[data-forum]'); if (a) a.hidden = !/^question$/i.test(brouillon.type);
    }
    f.addEventListener('input', noter); f.addEventListener('change', noter); noter();
    fPub.querySelector('[data-retour]').addEventListener('click', etape1);
    f.addEventListener('submit', function (e) {
      e.preventDefault(); noter();
      if (!brouillon.texte.trim() && !brouillon.img) { fPub.querySelector('.s-erreur').textContent = 'Ajoutez une photo ou écrivez quelques mots.'; tx.focus(); return; }
      var p = { type: brouillon.type, texte: brouillon.texte.trim(), img: brouillon.img, portee: brouillon.portee };
      p.lib = (conf.types.filter(function (x) { return x[0] === p.type; })[0] || conf.types[0])[1];
      brouillon.img = brouillon.texte = brouillon.type = ''; fPub.close();
      if (st) { conf.story(p); toast('Votre story est en ligne pour 24 h'); return; }
      var art = conf.publie(p);
      toast('Votre publication est en ligne'); if (art) setTimeout(function () { art.scrollIntoView({ behavior: 'smooth', block: 'center' }); }, 80);
    });
    tx.focus();
  }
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
      var h = document.querySelector('main h1'), im = document.querySelector('main img'), o = { id: location.pathname.split('/').pop(), titre: h ? h.textContent.trim() : document.title, sous: b.dataset.sous || 'PME-Online', ini: 'PO', img: im ? im.getAttribute('src') : '', url: location.pathname.split('/').pop() };
      if ('garder' in b.dataset) enregistrer(b, o); else partager({ titre: o.titre, url: o.url });
    }
  }, true);
  document.querySelectorAll('[data-garder]').forEach(function (b) { peindre(b, !!trouver(location.pathname.split('/').pop())); });
  function ancre() { if (location.hash === '#enregistres') { history.replaceState(null, '', location.pathname); voirGardes(); } }
  window.addEventListener('hashchange', ancre); setTimeout(ancre, 0);

  return { installer: installer, partager: partager, enregistrer: enregistrer, garde: function (id) { return !!trouver(id); }, peindre: peindre, ic: ic, toast: toast };
})();
