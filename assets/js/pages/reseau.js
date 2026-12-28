(function () {
  var html = document.documentElement, main = document.getElementById('contenu');
  function visiteur() { return html.getAttribute('data-compte') === 'visiteur'; }
  /* Visiteur : les actions de membre passent par la connexion, puis reviennent ici */
  function garde() { if (visiteur()) { location.href = 'connexion.html?retour=reseau.html'; return true; } return false; }
  function norm(s) { return String(s).toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]/g, ''); }
  function nb(el, d) { el.textContent = Math.max(0, +el.textContent + d); }
  function moi() { return window.PME && PME.type() ? PME.comptes[PME.type()] : null; }

  /* Onglets de section */
  var onglets = [].slice.call(document.querySelectorAll('.gr-onglets [role="tab"]'));
  function vue(v, focus) {
    if (visiteur() && (v === 'relations' || v === 'invitations')) v = 'actualites';
    main.setAttribute('data-vue', v);
    onglets.forEach(function (o) { var on = o.dataset.vue === v; o.setAttribute('aria-selected', on); o.tabIndex = on ? 0 : -1; if (on && focus) o.focus(); });
    document.querySelectorAll('.gr-panneau').forEach(function (p) { p.hidden = p.id !== 'gr-p-' + v; });
  }
  onglets.forEach(function (o) {
    o.addEventListener('click', function () { vue(o.dataset.vue); history.replaceState(null, '', '#' + o.dataset.vue); });
    o.addEventListener('keydown', function (e) {
      if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
      var vis = onglets.filter(function (x) { return x.offsetParent; }), i = vis.indexOf(o);
      vue(vis[(i + (e.key === 'ArrowRight' ? 1 : vis.length - 1)) % vis.length].dataset.vue, true);
    });
  });
  document.querySelectorAll('[data-aller]').forEach(function (b) {
    b.addEventListener('click', function () { vue(b.dataset.aller); document.querySelector('.gr-onglets').scrollIntoView({ block: 'start', behavior: 'smooth' }); });
  });
  var h = location.hash.slice(1);
  if (/^(actualites|relations|invitations|suggestions)$/.test(h)) vue(h);

  /* Fil : onglets, hashtag, secteurs */
  var etat = { fil: 'pour', tag: '', lib: '', secteurs: [] }, suivis = { tv: 1, ng: 1, sb: 1, vl: 1 };
  var fil = document.getElementById('gr-fil'), actif = document.getElementById('gr-actif'), q = document.getElementById('gr-tag-q');
  function filtrer() {
    var n = 0;
    fil.querySelectorAll('.gr-post').forEach(function (p) {
      var d = p.dataset, ok = etat.fil === 'abo' ? !!suivis[d.auteur] || d.auteur === 'moi' : etat.fil === 'pour' || d.type === etat.fil;
      if (ok && etat.tag) ok = d.tags.split(' ').map(norm).indexOf(etat.tag) > -1;
      if (ok && etat.secteurs.length) ok = etat.secteurs.indexOf(d.secteur) > -1 || d.auteur === 'moi';
      if (p.dataset.masque) ok = false; p.hidden = !ok; if (ok) n++;
    });
    document.getElementById('gr-vide').hidden = n > 0;
    document.getElementById('gr-vide-texte').textContent = etat.fil === 'abo' && !etat.tag ? 'Aucune entreprise suivie n\'a publié récemment. Appuyez sur « Suivre » sur une publication.' : 'Aucune publication ne correspond à ces filtres.';
    actif.hidden = !etat.tag;
    actif.innerHTML = etat.tag ? 'Fil filtré par <strong></strong> · <span class="mono">' + n + '</span> publication' + (n > 1 ? 's' : '') + ' <button class="gr-lien" type="button" data-retirer>Retirer</button>' : '';
    if (etat.tag) actif.querySelector('strong').textContent = '#' + etat.lib;
    document.querySelectorAll('[data-tag]').forEach(function (b) { b.setAttribute('aria-pressed', norm(b.dataset.tag) === etat.tag); });
  }
  function appliquer(t) { etat.lib = String(t).replace(/^#/, '').trim(); etat.tag = norm(etat.lib); q.value = etat.lib; filtrer(); }
  document.getElementById('gr-tag-form').addEventListener('submit', function (e) { e.preventDefault(); appliquer(q.value); });
  var filBtns = document.querySelectorAll('[data-fil]');
  filBtns.forEach(function (b) {
    b.addEventListener('click', function () { filBtns.forEach(function (x) { x.setAttribute('aria-pressed', x === b); }); etat.fil = b.dataset.fil; filtrer(); });
  });
  document.querySelectorAll('button[data-secteur]').forEach(function (b) {
    b.addEventListener('click', function () {
      var s = b.dataset.secteur, i = etat.secteurs.indexOf(s);
      if (i < 0) etat.secteurs.push(s); else etat.secteurs.splice(i, 1);
      b.setAttribute('aria-pressed', i < 0);
      document.getElementById('gr-nb-sec').textContent = etat.secteurs.length ? '(' + etat.secteurs.length + ')' : '';
      filtrer();
    });
  });
  document.getElementById('gr-raz').addEventListener('click', function () {
    etat.tag = ''; q.value = ''; etat.secteurs = [];
    document.querySelectorAll('button[data-secteur]').forEach(function (b) { b.setAttribute('aria-pressed', 'false'); });
    document.getElementById('gr-nb-sec').textContent = '';
    document.querySelector('[data-fil="pour"]').click();
  });

  /* Délégation : hashtags, suivre, réactions, partager, commentaires */
  document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-tag]'); if (t) { appliquer(t.dataset.tag); return; }
    if (e.target.closest('[data-retirer]')) { etat.tag = ''; q.value = ''; filtrer(); return; }
    var s = e.target.closest('[data-suivre]');
    if (s) {
      if (garde()) return;
      var id = s.dataset.suivre, on = !suivis[id];
      if (on) suivis[id] = 1; else delete suivis[id];
      document.querySelectorAll('[data-suivre="' + id + '"]').forEach(function (x) { x.setAttribute('aria-pressed', on); x.textContent = on ? 'Suivi' : 'Suivre'; });
      nb(document.getElementById('gr-nb-sui'), on ? 1 : -1);
      if (etat.fil === 'abo') filtrer();
      return;
    }
    if (e.target.closest('.gr-icone') && visiteur()) { e.preventDefault(); garde(); return; }
    var a = e.target.closest('[data-act]'); if (!a) return;
    var post = a.closest('.gr-post'), act = a.dataset.act;
    if (act === 'partager') {
      var o = fiche(post);
      PMESocial.partager({ titre: o.titre, url: o.url, story: function () { story(o.titre); }, fini: function () { nb(post.querySelector('[data-n="p"]'), 1); } });
      return;
    }
    if (garde()) return;
    if (act === 'utile' || act === 'inutile') {
      var on2 = a.getAttribute('aria-pressed') !== 'true', autre = post.querySelector('[data-act="' + (act === 'utile' ? 'inutile' : 'utile') + '"]');
      a.setAttribute('aria-pressed', on2); nb(post.querySelector('[data-n="' + act[0] + '"]'), on2 ? 1 : -1);
      if (on2 && autre.getAttribute('aria-pressed') === 'true') { autre.setAttribute('aria-pressed', 'false'); nb(post.querySelector('[data-n="' + autre.dataset.act[0] + '"]'), -1); }
    }
    if (act === 'commenter') {
      var f = post.querySelector('.gr-com');
      if (!f) {
        f = document.createElement('form'); f.className = 'gr-com';
        f.innerHTML = '<div class="gr-com-fil"></div><label class="sr" for="c-' + post.id + '">Votre commentaire</label><div class="gr-com-ligne"><input class="saisie" id="c-' + post.id + '" required autocomplete="off" placeholder="Votre commentaire"><button class="btn btn-action btn-petit" type="submit">Envoyer</button></div>';
        f.addEventListener('submit', function (ev) {
          ev.preventDefault(); var i = f.querySelector('input'), p = document.createElement('p'), c = moi();
          p.innerHTML = '<strong></strong> <span></span> <time class="mono">à l\'instant</time>';
          p.querySelector('strong').textContent = c ? c.nom : 'Vous'; p.querySelector('span').textContent = i.value;
          f.firstChild.appendChild(p); i.value = ''; nb(post.querySelector('[data-n="c"]'), 1);
        });
        a.closest('.gr-actions').after(f);
      } else f.hidden = !f.hidden;
      a.setAttribute('aria-expanded', !f.hidden);
      if (!f.hidden) f.querySelector('input').focus();
    }
  });
  document.querySelectorAll('.gr-sondage button').forEach(function (b) {
    b.addEventListener('click', function () {
      if (garde()) return;
      b.parentNode.classList.add('gr-vote');
      b.parentNode.querySelectorAll('button').forEach(function (x) { x.setAttribute('aria-pressed', x === b); x.querySelector('.gr-pc').textContent = x.dataset.p + ' %'; x.querySelector('i').style.width = x.dataset.p + '%'; });
      /* Comme un repartage : publier sa réponse avec un texte et des # */
      var g = b.parentNode, post = g.closest('.gr-post'), r = post.querySelector('.gr-repondre');
      if (!r) { r = document.createElement('button'); r.type = 'button'; r.className = 'btn btn-contour gr-repondre'; r.textContent = 'Publier ma réponse'; g.after(r); }
      r.onclick = function () { PMESocial.repondre({ nom: post.querySelector('.gr-nom').textContent.trim(), question: post.querySelector('.gr-texte').textContent.trim(), reponse: b.querySelector('.gr-opt span').textContent.trim() }); };
    });
  });

  /* Ce qu'on partage ou enregistre */
  function fiche(post) {
    var t = post.querySelector('.gr-ao-titre, .gr-question, a.gr-article, .gr-texte'), im = post.querySelector('img.gr-visuel');
    return { id: 'reseau-' + post.id, titre: t ? t.textContent.trim().slice(0, 120) : 'Publication', sous: post.querySelector('.gr-nom').textContent, ini: post.querySelector('.gr-logo').textContent, img: im ? im.getAttribute('src') : '', url: 'reseau.html#' + post.id, tmp: post.dataset.auteur === 'moi' };
  }
  /* Publier : publication ou story */
  function story(v) {
    var s = document.getElementById('gr-story-moi'), r = s.querySelector('.gr-rond'), c = moi();
    r.innerHTML = '<span class="gr-ini gr-ini-a"></span>'; r.firstChild.textContent = c ? c.ini : 'V'; r.classList.add('gr-neuf'); s.title = v;
  }
  function publier(p) {
    var v = p.texte;
    var c = moi() || { ini: 'V', nom: 'Vous', role: '' }, tags = (v.match(/#[\wÀ-ÿ]+/g) || []).map(function (x) { return x.slice(1); });
    var art = document.createElement('article');
    art.className = 'gr-post'; art.id = 'pub-' + Date.now();
    art.dataset.type = p.opts ? 'sondage' : 'actu'; art.dataset.auteur = 'moi'; art.dataset.secteur = ''; art.dataset.tags = tags.join(' ');
    art.innerHTML = '<div class="gr-tranche"><span class="gr-genre"></span><time class="mono">à l\'instant</time></div><div class="gr-post-corps"><header class="gr-post-tete"><span class="gr-logo gr-logo-a" aria-hidden="true"></span><div><span class="gr-nom"></span><span class="gr-meta"></span></div><details class="gr-plus"><summary aria-label="Plus d\'options"><svg><use href="#i-points"/></svg></summary><div class="gr-plus-menu"><button type="button" data-act="enregistrer"><svg><use href="#i-signet"/></svg><span>Enregistrer</span></button><button type="button" data-act="masquer"><svg><use href="#i-croix"/></svg><span>Masquer cette publication</span></button><a href="signaler.html"><svg><use href="#i-drapeau"/></svg><span>Signaler</span></a></div></details></header>' + (v ? '<p class="gr-texte">' + PMESocial.texte(v, true) + '</p>' : '') + PMESocial.images(p, 'gr-visuel') + PMESocial.bloc(p) +
      '<p class="gr-stats"><span><span class="mono" data-n="u">0</span> utile · <span class="mono" data-n="i">0</span> inutile</span><span><span class="mono" data-n="c">0</span> commentaire · <span class="mono" data-n="p">0</span> partage</span></p><div class="gr-actions" role="group" aria-label="Réagir"><button type="button" data-act="commenter" aria-expanded="false"><svg aria-hidden="true"><use href="#i-bulle"/></svg><span>Commenter</span></button><button type="button" data-act="partager"><svg aria-hidden="true"><use href="#i-envoi"/></svg><span>Partager</span></button></div></div>';
    art.querySelector('.gr-genre').textContent = p.lib;
    art.querySelector('.gr-logo').textContent = c.ini; art.querySelector('.gr-nom').textContent = c.nom;
    art.querySelector('.gr-meta').textContent = (c.role ? c.role + ' · ' : '') + 'visible par : ' + p.portee.toLowerCase().replace('pme', 'PME');
    fil.prepend(art); vue('actualites'); document.getElementById('gr-raz').click();
    return art;
  }
  PMESocial.installer({ types: [['Actualité', 'Actualité'], ['Offre', 'Offre'], ['Question', 'Question']], publie: publier, story: function (p) { story(p.texte || 'Photo'); } });
  document.getElementById('gr-story-moi').addEventListener('click', function () { document.querySelector('.s-barre [data-creer="story"]').click(); });

  /* Invitations : rail et onglet synchronisés */
  var traitees = {};
  document.querySelectorAll('[data-rep]').forEach(function (b) {
    b.addEventListener('click', function () {
      var cle = b.closest('[data-inv]').dataset.inv;
      if (traitees[cle]) return; traitees[cle] = 1;
      document.querySelectorAll('[data-inv="' + cle + '"]').forEach(function (li) {
        li.classList.add('gr-sort');
        var d = li.querySelector('.gr-duo'); if (d) d.outerHTML = '<p class="gr-meta gr-fait" role="status">Invitation ' + b.dataset.rep + '</p>';
      });
      document.querySelectorAll('[data-nb-inv]').forEach(function (n) { nb(n, -1); });
      if (b.dataset.rep === 'acceptée') nb(document.getElementById('gr-nb-rel'), 1);
    });
  });

  /* Se connecter (synchronisé par entreprise), annuler, filtres Cherche / Propose */
  var bascules = document.querySelectorAll('.gr-bascule');
  bascules.forEach(function (b) {
    b.dataset.off = b.textContent;
    b.addEventListener('click', function () {
      if (garde()) return;
      var on = b.getAttribute('aria-pressed') !== 'true';
      document.querySelectorAll('.gr-bascule[data-cle="' + b.dataset.cle + '"]').forEach(function (x) { x.setAttribute('aria-pressed', on); x.textContent = on ? x.dataset.on : x.dataset.off; });
    });
  });
  document.querySelectorAll('[data-annule]').forEach(function (b) {
    b.addEventListener('click', function () { b.outerHTML = '<span class="gr-meta">Annulée</span>'; });
  });
  document.querySelectorAll('.gr-filtre').forEach(function (g) {
    var puces = g.querySelectorAll('.puce');
    puces.forEach(function (b) {
      b.addEventListener('click', function () {
        puces.forEach(function (x) { x.setAttribute('aria-pressed', x === b); });
        document.querySelectorAll(g.dataset.cible).forEach(function (s) { s.hidden = b.dataset.i !== 'tout' && s.dataset.i !== b.dataset.i; });
      });
    });
  });


  /* Stories : défilement à la main (glisser), flèches, lecteur plein écran */
  var rang = document.querySelector('.gr-stories-liste'), fg = document.querySelector('.gr-defil-g'), fd = document.querySelector('.gr-defil-d');
  function majFleches() { fg.hidden = rang.scrollLeft < 8; fd.hidden = rang.scrollLeft + rang.clientWidth > rang.scrollWidth - 8; }
  rang.addEventListener('scroll', majFleches, { passive: true }); window.addEventListener('resize', majFleches); majFleches();
  fg.addEventListener('click', function () { rang.scrollBy({ left: -rang.clientWidth * .8, behavior: 'smooth' }); });
  fd.addEventListener('click', function () { rang.scrollBy({ left: rang.clientWidth * .8, behavior: 'smooth' }); });
  var glisse = null, aGlisse = false;
  rang.addEventListener('pointerdown', function (e) { if (e.pointerType !== 'mouse') return; glisse = { x: e.clientX, l: rang.scrollLeft }; aGlisse = false; });
  window.addEventListener('pointermove', function (e) {
    if (!glisse) return; var dx = e.clientX - glisse.x;
    if (Math.abs(dx) > 5) { aGlisse = true; rang.classList.add('gr-glisse'); }
    if (aGlisse) rang.scrollLeft = glisse.l - dx;
  });
  window.addEventListener('pointerup', function () { glisse = null; rang.classList.remove('gr-glisse'); });
  rang.addEventListener('click', function (e) { if (aGlisse) { e.preventDefault(); e.stopPropagation(); aGlisse = false; } }, true);
  rang.addEventListener('dragstart', function (e) { e.preventDefault(); });

  var STORIES = [
    { nom: 'Brasserie du Quai', ini: 'BQ', c: '', meta: 'Restauration · Nantes', img: 'petitdej.webp', t: 'Nouvelle carte d\'hiver en salle dès lundi. On cherche toujours un fournisseur de bois local.', h: 'il y a 2 h' },
    { nom: 'Transports Vasseur', ini: 'TV', c: 'a', meta: 'Logistique · Amiens', img: 'entrepot.webp', t: 'Deux camions frigorifiques de plus sur la ligne Amiens – Lille à partir de janvier.', h: 'il y a 5 h' },
    { nom: 'Numérique Garonne', ini: 'NG', c: 'g', meta: 'Services informatiques · Toulouse', img: 'numerique.webp', t: 'Atelier ouvert jeudi : sauvegardes et facture électronique pour les TPE.', h: 'il y a 7 h' },
    { nom: 'Imprimerie des Deux Rives', ini: 'DR', c: '', meta: 'Imprimerie · Bordeaux', img: 'bureaux.webp', t: 'Nouvelle presse livrée. Délais de 48 h sur les catalogues jusqu\'à 2 000 exemplaires.', h: 'il y a 9 h' },
    { nom: 'Maison Duval', ini: 'MD', c: 'a', meta: 'Boulangerie · Rennes', img: 'boulangerie.webp', t: 'Les galettes des rois pour les comités d\'entreprise se commandent dès maintenant.', h: 'hier' },
    { nom: 'Bureau d\'études Aubrac', ini: 'BA', c: '', meta: 'Ingénierie · Clermont', img: 'juridique.webp', t: 'Nous recrutons un dessinateur projeteur structure, en CDI.', h: 'hier' },
    { nom: 'Électricité Marchand', ini: 'EM', c: 'g', meta: 'Bâtiment · Dijon', img: 'etabli.webp', t: 'Chantier terminé : mise aux normes complète d\'un atelier de 800 m².', h: 'hier' },
    { nom: 'Métallerie Duclos', ini: 'DU', c: 'a', meta: 'Métallerie · Vénissieux', img: 'metallerie.webp', t: 'Garde-corps sur mesure : nos délais repassent à 3 semaines.', h: 'il y a 2 j' },
    { nom: 'Fermetures Bonnard', ini: 'FB', c: '', meta: 'Portes et fermetures · Villeurbanne', img: 'forum.webp', t: 'Portes coupe-feu : visite de contrôle offerte aux clients de 2026.', h: 'il y a 2 j' },
    { nom: 'Atelier Morel', ini: 'AM', c: 'a', meta: 'Menuiserie et agencement · Lyon 7e', img: 'etabli.webp', t: 'Banque d\'accueil en chêne massif terminée pour une pharmacie lyonnaise.', h: 'il y a 3 j' },
    { nom: 'Pharmacie des Brotteaux', ini: 'PB', c: 'g', meta: 'Santé · Lyon 6e', img: 'bureaux.webp', t: 'Travaux de rénovation de l\'officine en février : nous recevons vos devis.', h: 'il y a 3 j' },
    { nom: 'BTP Saône Construction', ini: 'SC', c: '', meta: 'Gros œuvre · Mâcon', img: 'entrepot.webp', t: 'Lot menuiserie à confier sur un chantier de 24 logements. Dossier sur l\'appel d\'offres.', h: 'il y a 4 j' },
    { nom: 'Maison Ferrand', ini: 'MF', c: 'a', meta: 'Prêt-à-porter · Lyon 2e', img: 'devis.webp', t: 'Trois boutiques à agencer d\'ici le printemps. Les réponses sont ouvertes.', h: 'il y a 4 j' },
    { nom: 'Garage du Lac', ini: 'GL', c: 'g', meta: 'Entretien automobile · Annecy', img: 'metallerie.webp', t: 'Nouvel atelier poids lourds ouvert aux flottes d\'entreprise.', h: 'il y a 5 j' }
  ];
  var lec = document.getElementById('gr-lecteur'), barres = document.getElementById('gr-lec-barres'), cour = 0, minuteur = null, debut = 0, reste = 5000, DUREE = 5000, enPause = false, retourFocus = null;
  barres.innerHTML = STORIES.map(function () { return '<span><i></i></span>'; }).join('');
  function montrer(n) {
    if (n < 0) n = 0; if (n >= STORIES.length) { fermer(); return; }
    cour = n; var st = STORIES[n];
    var logo = document.getElementById('gr-lec-logo'); logo.textContent = st.ini; logo.className = 'gr-logo' + (st.c ? ' gr-logo-' + st.c : '');
    document.getElementById('gr-lec-nom').textContent = st.nom;
    document.getElementById('gr-lec-meta').textContent = st.meta + ' · ' + st.h;
    var img = document.getElementById('gr-lec-img'); img.src = '../assets/images/' + st.img;
    document.getElementById('gr-lec-texte').textContent = st.t;
    document.getElementById('gr-lec-q').placeholder = 'Répondre à ' + st.nom;
    var u = lec.querySelector('[data-lec="utile"]'); u.setAttribute('aria-pressed', !!st.u);
    barres.querySelectorAll('span').forEach(function (b, k) { var i = b.firstChild; i.style.transition = 'none'; i.style.width = k < n ? '100%' : '0%'; });
    var lien = rang.querySelector('[data-story="' + n + '"] .gr-rond'); if (lien) lien.classList.remove('gr-neuf');
    reste = DUREE; lancer();
  }
  function lancer() {
    clearTimeout(minuteur); if (enPause) return;
    var i = barres.children[cour].firstChild; void i.offsetWidth;
    i.style.transition = 'width ' + reste + 'ms linear'; i.style.width = '100%';
    debut = Date.now(); minuteur = setTimeout(function () { montrer(cour + 1); }, reste);
  }
  function pause(on) {
    if (lec.hidden || on === enPause) return; enPause = on;
    var i = barres.children[cour].firstChild;
    if (on) { clearTimeout(minuteur); reste = Math.max(0, reste - (Date.now() - debut)); i.style.transition = 'none'; i.style.width = getComputedStyle(i).width; }
    else lancer();
  }
  function ouvrir(n) { retourFocus = document.activeElement; lec.hidden = false; document.body.style.overflow = 'hidden'; enPause = false; montrer(n); document.getElementById('gr-lec-x').focus(); }
  function fermer() { clearTimeout(minuteur); lec.hidden = true; document.body.style.overflow = ''; if (retourFocus) retourFocus.focus(); }
  rang.querySelectorAll('[data-story]').forEach(function (a) { a.addEventListener('click', function (e) { e.preventDefault(); ouvrir(+a.dataset.story); }); });
  lec.querySelector('.gr-lec-prec').addEventListener('click', function () { montrer(cour - 1); });
  lec.querySelector('.gr-lec-suiv').addEventListener('click', function () { montrer(cour + 1); });
  document.getElementById('gr-lec-x').addEventListener('click', fermer);
  lec.addEventListener('click', function (e) { if (e.target === lec) fermer(); });
  ['pointerdown'].forEach(function (ev) { lec.querySelector('.gr-lec-cadre').addEventListener(ev, function (e) { if (!e.target.closest('form, button, a')) pause(true); }); });
  window.addEventListener('pointerup', function () { if (!lec.hidden && document.activeElement.id !== 'gr-lec-q') pause(false); });
  document.getElementById('gr-lec-q').addEventListener('focus', function () { pause(true); });
  document.getElementById('gr-lec-q').addEventListener('blur', function () { pause(false); });
  document.addEventListener('keydown', function (e) {
    if (lec.hidden) return;
    if (e.key === 'Escape') fermer();
    if (document.activeElement.id === 'gr-lec-q') return;
    if (e.key === 'ArrowRight') montrer(cour + 1);
    if (e.key === 'ArrowLeft') montrer(cour - 1);
  });
  lec.querySelector('[data-lec="utile"]').addEventListener('click', function () {
    if (garde()) return; var st = STORIES[cour]; st.u = !st.u; this.setAttribute('aria-pressed', st.u);
  });
  document.getElementById('gr-lec-rep').addEventListener('submit', function (e) {
    e.preventDefault(); if (garde()) return;
    var q = document.getElementById('gr-lec-q'); if (!q.value.trim()) return;
    q.value = ''; q.placeholder = 'Message envoyé à ' + STORIES[cour].nom + ' (démonstration)'; q.blur();
  });

  /* Double-clic sur une photo = Utile, comme sur les réseaux */
  fil.addEventListener('dblclick', function (e) {
    var img = e.target.closest('.gr-visuel'); if (!img) return;
    var post = img.closest('.gr-post'), b = post.querySelector('[data-act="utile"]'); if (!b) return;
    if (b.getAttribute('aria-pressed') !== 'true') b.click();
    if (visiteur()) return;
    var bulle = document.createElement('span'); bulle.className = 'gr-eclat'; bulle.innerHTML = '<svg><use href="#i-pouce"/></svg>';
    var r = img.getBoundingClientRect(), pr = img.parentNode.getBoundingClientRect();
    bulle.style.left = (e.clientX - pr.left) + 'px'; bulle.style.top = (e.clientY - pr.top) + 'px';
    img.parentNode.appendChild(bulle); setTimeout(function () { bulle.remove(); }, 900);
  });

  /* Enregistrer : dans la rangée Utile · Inutile · Commenter · Partager */
  function ajouterGarder(racine) {
    (racine || document).querySelectorAll('.gr-actions').forEach(function (r) {
      if (r.querySelector('[data-act="garder"]')) return;
      var g = document.createElement('button'); g.type = 'button'; g.dataset.act = 'garder'; g.setAttribute('aria-pressed', 'false');
      g.innerHTML = '<svg aria-hidden="true"><use href="#i-signet"/></svg><span>Enregistrer</span>';
      r.appendChild(g);
      var post = r.closest('.gr-post');
      if (post) PMESocial.peindre(g, PMESocial.garde('reseau-' + post.id));
      if (post) post.querySelectorAll('.gr-plus [data-act="enregistrer"]').forEach(function (x) { x.remove(); });
    });
  }
  ajouterGarder();
  new MutationObserver(function () { ajouterGarder(); }).observe(document.querySelector('main') || document.body, { childList: true, subtree: true });
  document.addEventListener('click', function (e) {
    var g = e.target.closest('.gr-actions [data-act="garder"]'), p = g && g.closest('.gr-post');
    if (p && !visiteur()) PMESocial.enregistrer(g, fiche(p));
  });
  document.addEventListener('pme-gardes', function () {
    document.querySelectorAll('.gr-actions [data-act="garder"]').forEach(function (g) { PMESocial.peindre(g, PMESocial.garde('reseau-' + g.closest('.gr-post').id)); });
  });

  /* Menu ⋯ : enregistrer, masquer (avec annulation) */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('.gr-plus [data-act]');
    document.querySelectorAll('.gr-plus[open]').forEach(function (d) { if (!d.contains(e.target)) d.open = false; });
    if (!b) return;
    var post = b.closest('.gr-post'), menu = b.closest('.gr-plus');
    if (b.dataset.act === 'enregistrer') {
      if (garde()) return;
      var on = b.getAttribute('aria-pressed') !== 'true'; b.setAttribute('aria-pressed', on);
      b.querySelector('span').textContent = on ? 'Enregistré · retirer' : 'Enregistrer'; menu.open = false;
    }
    if (b.dataset.act === 'masquer') {
      menu.open = false;
      var note = document.createElement('div'); note.className = 'gr-masque';
      note.innerHTML = '<p>Publication masquée. Vous en verrez moins de ce type.</p><button type="button" class="gr-lien">Annuler</button>';
      post.hidden = true; post.dataset.masque = 1; post.before(note);
      note.querySelector('button').addEventListener('click', function () { delete post.dataset.masque; post.hidden = false; note.remove(); });
    }
  });

  /* Pastille « nouvelles publications » */
  var nv = document.getElementById('gr-nouveau');
  setTimeout(function () { nv.hidden = false; }, 6000);
  nv.addEventListener('click', function () {
    nv.hidden = true;
    var d = [
      { a: 'ng', ini: 'NG', c: 'g', n: 'Numérique Garonne', m: 'Services informatiques · Toulouse', t: 'Merci aux 40 entreprises venues à notre atelier sur la facture électronique. Le support est disponible dans le Guide PME.', tags: 'facturationelectronique' },
      { a: 'du', ini: 'DU', c: 'a', n: 'Métallerie Duclos', m: 'Métallerie · Vénissieux', t: 'Nous cherchons un partenaire en thermolaquage autour de Lyon pour des séries de 50 à 200 pièces.', tags: 'soustraitance' }
    ];
    d.reverse().forEach(function (x) {
      var art = document.createElement('article'); art.className = 'gr-post gr-arrive'; art.id = 'pub-n' + x.a;
      art.dataset.type = 'actu'; art.dataset.auteur = x.a; art.dataset.secteur = ''; art.dataset.tags = x.tags;
      art.innerHTML = '<div class="gr-tranche"><span class="gr-genre">Actualité</span><time class="mono">à l\'instant</time></div><div class="gr-post-corps"><header class="gr-post-tete"><span class="gr-logo' + (x.c ? ' gr-logo-' + x.c : '') + '" aria-hidden="true">' + x.ini + '</span><div><a class="gr-nom" href="entreprise.html">' + x.n + '</a> <svg class="sceau" aria-label="vérifiée"><use href="#i-sceau"/></svg><span class="gr-meta">' + x.m + '</span></div></header><p class="gr-texte">' + x.t + '</p><p class="gr-tags"><button type="button" data-tag="' + x.tags + '">#' + x.tags + '</button></p>' +
        '<p class="gr-stats"><span><span class="mono" data-n="u">0</span> utile · <span class="mono" data-n="i">0</span> inutile</span><span><span class="mono" data-n="c">0</span> commentaire · <span class="mono" data-n="p">0</span> partage</span></p><div class="gr-actions" role="group" aria-label="Réagir"><button type="button" data-act="utile" aria-pressed="false"><svg aria-hidden="true"><use href="#i-pouce"/></svg><span>Utile</span></button><button type="button" data-act="inutile" aria-pressed="false"><svg aria-hidden="true"><use href="#i-pouce-bas"/></svg><span>Inutile</span></button><button type="button" data-act="commenter" aria-expanded="false"><svg aria-hidden="true"><use href="#i-bulle"/></svg><span>Commenter</span></button><button type="button" data-act="partager"><svg aria-hidden="true"><use href="#i-envoi"/></svg><span>Partager</span></button></div></div>';
      fil.prepend(art);
    });
    filtrer();
    document.querySelector('.gr-fil-outils').scrollIntoView({ behavior: 'smooth', block: 'start' });
  });

  /* Textes longs : « … voir plus » */
  fil.querySelectorAll('.gr-texte').forEach(function (t) {
    if (t.textContent.length < 220) return;
    t.classList.add('gr-court');
    var b = document.createElement('button'); b.type = 'button'; b.className = 'gr-lien gr-voir'; b.textContent = '… voir plus';
    b.addEventListener('click', function () { t.classList.remove('gr-court'); b.remove(); });
    t.after(b);
  });

  /* Recherche dans mes relations */
  var rq = document.getElementById('gr-q');
  rq.addEventListener('input', function () {
    var v = norm(rq.value), n = 0;
    document.querySelectorAll('#gr-rel li').forEach(function (li) { var ok = norm(li.textContent).indexOf(v) > -1; li.hidden = !ok; if (ok) n++; });
    document.getElementById('gr-rel-vide').hidden = n > 0;
  });
})();
