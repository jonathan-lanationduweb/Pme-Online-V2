/* Rendez-vous : proposer, s'inscrire, retrouver. Les mêmes cartes sur l'accueil du compte, le réseau et les cercles.
   Démonstration : tout reste dans ce navigateur (localStorage « pme-rdv », séparé par compte). */
window.PMERdv = (function () {
  'use strict';
  var S = window.PMESocial, CLE = 'pme-rdv', ic = S.ic, ech = S.ech;
  /* Exemples fictifs. places : 0 = sans limite */
  var EXEMPLES = [
    { id: 'gerland', titre: 'Petit-déjeuner : recruter un apprenti en 2027', qui: 'Cercle Dirigeants de Gerland', date: '2027-01-13', de: '08:30', a: '10:00', lieu: 'Café du Port Édouard-Herriot, Lyon 7e', n: 14, places: 20 },
    { id: 'vasseur', cercle: 1, titre: 'Visite d\'atelier chez Ébénisterie Vasseur', qui: 'Cercle Artisans du bois du Rhône', date: '2027-01-23', de: '09:30', a: '13:00', lieu: 'Ébénisterie Vasseur, Lyon 4e', n: 18, places: 30, texte: 'Démonstration de la nouvelle plaqueuse de chants, puis déjeuner sur place.' },
    { id: 'facture', cercle: 1, titre: 'Facturation électronique : où en êtes-vous ?', qui: 'Cercle Artisans du bois du Rhône', date: '2027-02-11', de: '08:00', a: '09:30', lieu: 'Café du Port, Lyon 7e', n: 9, places: 0, texte: 'Retours d\'expérience entre membres, avec la fiche du Guide PME en support.' }
  ];
  var JOURS = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'], MOIS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'], COURTS = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
  function qui() { return window.PME ? PME.type() : null; }
  function tout() { try { return JSON.parse(localStorage.getItem(CLE)) || {}; } catch (e) { return {}; } }
  function etat() { var e = tout()[qui()] || {}; return { oui: e.oui || {}, moi: e.moi || [] }; }
  function sauver(e) { var t = tout(); t[qui()] = e; try { localStorage.setItem(CLE, JSON.stringify(t)); } catch (x) {} peindre(); document.dispatchEvent(new Event('pme-rdv')); }
  function trouver(id) { return EXEMPLES.concat(etat().moi).filter(function (r) { return r.id === id; })[0]; }
  function jour(r) { var d = r.date.split('-'); return new Date(+d[0], d[1] - 1, +d[2]); }
  function dateLongue(r) { var d = jour(r); return JOURS[d.getDay()] + ' ' + d.getDate() + (d.getDate() === 1 ? 'er ' : ' ') + MOIS[d.getMonth()]; }
  function heure(h) { var p = h.split(':'); return +p[0] + ' h' + (p[1] === '00' ? '' : ' ' + p[1]); }
  function iso(d) { return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); }
  function passe(r) { return r.date < iso(new Date()); }
  function s(n, m) { return n + ' ' + m + (n > 1 ? 's' : ''); }

  /* ---------- La carte ---------- */
  function carte(r) {
    if (!r) return '';
    var oui = !!etat().oui[r.id], n = r.n + (oui ? 1 : 0), reste = r.places - n, d = jour(r), dl = dateLongue(r);
    var pied = r.annule ? '<p class="s-rdv-etat">Rendez-vous annulé</p>' : passe(r) ? '<p class="s-rdv-etat">Terminé</p>' :
      r.moi ? '<p class="s-rdv-etat">' + ic('coche') + 'Vous organisez</p><button type="button" class="s-rdv-lien" data-rdv-annuler="' + r.id + '">Annuler le rendez-vous</button>' :
      oui ? '<p class="s-rdv-etat s-rdv-oui">' + ic('coche') + 'Vous y allez</p><button type="button" class="s-rdv-lien" data-rdv-non="' + r.id + '">Me désinscrire</button>' :
      r.places && reste < 1 ? '<p class="s-rdv-etat">Complet</p>' : '<button type="button" class="btn btn-action" data-rdv-oui="' + r.id + '">J\'y vais</button>';
    return '<div class="s-rdv' + (r.annule || passe(r) ? ' s-rdv-fini' : '') + '"><div class="s-rdv-date" aria-hidden="true"><span>' + JOURS[d.getDay()].slice(0, 3) + '.</span><strong>' + d.getDate() + '</strong><span>' + COURTS[d.getMonth()] + '</span></div>' +
      '<div class="s-rdv-corps"><h3 class="s-rdv-titre">' + ech(r.titre) + '</h3><p class="s-rdv-quand">' + dl.charAt(0).toUpperCase() + dl.slice(1) + ', ' + (r.a ? heure(r.de) + ' à ' + heure(r.a) : heure(r.de)) + '</p>' +
      '<p class="s-rdv-ligne">' + ic(r.visio ? 'ecran' : 'lieu') + '<span>' + ech(r.visio ? 'En visio, lien envoyé aux inscrits' : r.lieu) + '</span></p>' + (r.texte && !r.moi ? '<p>' + ech(r.texte) + '</p>' : '') +
      '<p class="s-rdv-ligne">' + ic('gens') + '<span>' + s(n, 'inscrit') + (r.places ? ' · ' + (reste > 0 ? s(reste, 'place') + ' restante' + (reste > 1 ? 's' : '') : 'complet') : '') + '</span></p></div><div class="s-rdv-pied">' + pied + '</div></div>';
  }
  function peindre() { document.querySelectorAll('[data-rdv]').forEach(function (z) { z.innerHTML = carte(trouver(z.dataset.rdv)); }); }

  function noter(id, on) { var e = etat(); if (on) e.oui[id] = 1; else delete e.oui[id]; sauver(e); }
  function annuler(id, on) { var e = etat(); e.moi.forEach(function (r) { if (r.id === id) r.annule = on; }); sauver(e); }
  document.addEventListener('click', function (ev) {
    var b = ev.target.closest && ev.target.closest('[data-rdv-oui], [data-rdv-non], [data-rdv-annuler], [data-rdv-proposer], [data-rdv-liste]'); if (!b) return;
    if (S.connecter()) return;
    var d = b.dataset, id = d.rdvOui || d.rdvNon || d.rdvAnnuler, zone = b.closest('[data-rdv]'), dansListe = b.closest('.s-mes-rdv');
    if (d.rdvOui) { noter(id, true); S.toast('C\'est noté pour ' + dateLongue(trouver(id)), dansListe ? '' : 'Voir', liste); }
    else if (d.rdvNon) { noter(id, false); S.toast('Vous n\'êtes plus inscrit', 'Annuler', function () { noter(id, true); }); }
    else if (d.rdvAnnuler) { annuler(id, true); S.toast('Rendez-vous annulé', 'Rétablir', function () { annuler(id, false); }); }
    else if ('rdvProposer' in d) proposer();
    else liste();
    if (id) { var suite = (dansListe || zone || document).querySelector('[data-rdv-oui="' + id + '"], [data-rdv-non="' + id + '"], [data-fermer]'); if (suite) suite.focus({ preventScroll: true }); }
  });

  /* ---------- Mes rendez-vous ---------- */
  var fListe;
  function remplir() {
    var e = etat(), l = EXEMPLES.filter(function (r) { return e.oui[r.id]; }).concat(e.moi.filter(function (r) { return !r.annule; }));
    l.sort(function (a, b) { return passe(a) - passe(b) || (a.date + a.de).localeCompare(b.date + b.de); });
    fListe.innerHTML = S.tete('Mes rendez-vous') + '<div class="s-corps">' + (l.length ? '<ul class="s-rdv-liste">' + l.map(function (r) { return '<li>' + carte(r) + '</li>'; }).join('') + '</ul>' :
      '<div class="s-vide">' + ic('agenda') + '<p><strong>Aucun rendez-vous prévu</strong></p><p>Appuyez sur « J\'y vais » sous un rendez-vous, ou proposez le vôtre.</p></div>') + '</div><div class="s-pied"><button type="button" class="btn btn-action s-large" data-rdv-proposer>Proposer un rendez-vous</button></div>';
  }
  function liste() {
    if (S.connecter()) return;
    if (!fListe) { fListe = S.fenetre('s-mes-rdv', 'Mes rendez-vous'); document.addEventListener('pme-rdv', function () { if (fListe.open) { var c = fListe.querySelector('.s-corps').scrollTop; remplir(); fListe.querySelector('.s-corps').scrollTop = c; } }); }
    remplir(); fListe.ouvrir();
  }

  /* ---------- Proposer : un seul écran ---------- */
  var fPro, b;
  function vide() { return { titre: '', date: '', de: '09:00', a: '10:00', visio: false, lieu: '', places: '', texte: '', portee: 'Toutes les PME' }; }
  function proposer(texte) {
    if (S.connecter()) return;
    if (fListe && fListe.open) fListe.close();
    b = b || vide(); if (texte && !b.texte) b.texte = texte;
    fPro = fPro || S.fenetre('s-publier s-pro', 'Proposer un rendez-vous');
    var et = '<span class="statut statut-obl" role="img" aria-label="obligatoire">*</span>';
    fPro.innerHTML = '<header class="s-tete s-tete-pub"><button type="button" class="s-rond" data-fermer aria-label="Fermer">' + ic('croix') + '</button><h2>Rendez-vous</h2><button type="submit" form="s-rdv-form" class="btn btn-action s-envoyer">Publier</button></header>' +
      '<form class="s-forme" id="s-rdv-form" novalidate><div class="s-corps"><p class="s-erreur" role="alert"></p>' +
      '<p class="s-champ"><label for="r-titre">Quoi ? ' + et + '</label><input class="saisie" id="r-titre" name="titre" maxlength="80" autocomplete="off" placeholder="Visite de notre atelier"></p>' +
      '<p class="s-champ"><label for="r-date">Quel jour ? ' + et + '</label><input class="saisie" id="r-date" name="date" type="date" min="' + iso(new Date()) + '"></p>' +
      '<div class="s-deux"><p class="s-champ"><label for="r-de">De ' + et + '</label><input class="saisie" id="r-de" name="de" type="time"></p><p class="s-champ"><label for="r-a">À</label><input class="saisie" id="r-a" name="a" type="time"></p></div>' +
      '<fieldset class="s-ou"><legend>Où ?</legend><label><input type="radio" name="visio" value=""><span>' + ic('lieu') + 'Sur place</span></label><label><input type="radio" name="visio" value="1"><span>' + ic('ecran') + 'En visio</span></label></fieldset>' +
      '<p class="s-champ" data-sur-place><label for="r-lieu">Adresse ' + et + '</label><input class="saisie" id="r-lieu" name="lieu" maxlength="80" autocomplete="off" placeholder="Rue, ville"></p><p class="s-note" data-en-visio>Vous enverrez le lien aux inscrits par la messagerie.</p>' +
      '<p class="s-champ"><label for="r-places">Nombre de places</label><input class="saisie" id="r-places" name="places" inputmode="numeric" maxlength="3" autocomplete="off" placeholder="Sans limite"></p>' +
      '<p class="s-champ"><label for="r-texte">Quelques mots</label><textarea class="saisie" id="r-texte" name="texte" rows="3" maxlength="600" placeholder="Le programme, à qui ça s\'adresse, des #"></textarea></p>' +
      (S.publier ? '<p class="s-champ"><label for="r-portee">Visible par</label><select class="saisie" id="r-portee" name="portee">' + S.portees.map(function (p) { return '<option>' + p + '</option>'; }).join('') + '</select></p>' : '') + '</div></form>';
    var f = fPro.querySelector('form'), er = fPro.querySelector('.s-erreur');
    ['titre', 'date', 'de', 'a', 'lieu', 'places', 'texte', 'portee'].forEach(function (k) { if (f.elements[k]) f.elements[k].value = b[k]; });
    f.querySelectorAll('[name="visio"]').forEach(function (r) { r.checked = (r.value === '1') === b.visio; });
    function ou() { fPro.querySelector('[data-sur-place]').hidden = b.visio; fPro.querySelector('[data-en-visio]').hidden = !b.visio; }
    function lire() {
      er.textContent = ''; f.querySelectorAll('[aria-invalid]').forEach(function (x) { x.removeAttribute('aria-invalid'); });
      ['titre', 'date', 'de', 'a', 'lieu', 'places', 'texte', 'portee'].forEach(function (k) { if (f.elements[k]) b[k] = f.elements[k].value.trim(); });
      b.visio = f.elements.visio.value === '1'; ou();
    }
    ou(); f.addEventListener('input', lire); f.addEventListener('change', lire);
    function faux(k, t) { er.textContent = t; f.elements[k].setAttribute('aria-invalid', 'true'); f.elements[k].focus(); er.scrollIntoView({ block: 'nearest' }); }
    f.addEventListener('submit', function (e) {
      e.preventDefault(); lire();
      if (!b.titre) return faux('titre', 'Donnez un titre à votre rendez-vous.');
      if (!b.date) return faux('date', 'Choisissez un jour.');
      if (passe(b)) return faux('date', 'Ce jour est déjà passé.');
      if (!b.de) return faux('de', 'Choisissez l\'heure de début.');
      if (b.a && b.a <= b.de) return faux('a', 'L\'heure de fin doit être après le début.');
      if (!b.visio && !b.lieu) return faux('lieu', 'Indiquez l\'adresse, ou choisissez « En visio ».');
      if (b.places && !(/^\d+$/.test(b.places) && +b.places > 0)) return faux('places', 'Écrivez un nombre de places, ou laissez vide.');
      var k = PME.comptes[qui()], r = { id: 'm' + Date.now(), moi: true, titre: b.titre, qui: k.nom, date: b.date, de: b.de, a: b.a, visio: b.visio, lieu: b.visio ? '' : b.lieu, n: 0, places: +b.places || 0, texte: b.texte, portee: b.portee };
      if (!S.publier) r.cercle = 1;
      var st = etat(); st.moi.push(r); sauver(st);
      var p = publication(r);
      b = null; fPro.close();
      if (S.publier) { S.publier(p); peindre(); }
      S.toast('Votre rendez-vous est en ligne', 'Voir', liste);
    });
    fPro.ouvrir(); f.elements.titre.focus();
  }

  /* La publication d'un rendez-vous, et son retour dans le fil quand on recharge la page */
  function publication(r) { return { type: 'rdv', texte: r.texte || '', imgs: [], img: '', filtre: '', portee: r.portee || 'Toutes les PME', lieu: '', opts: null, cite: null, rdv: r.id, lib: 'Rendez-vous' }; }
  function depuis(r) {
    var m = Math.floor((Date.now() - r.id.slice(1)) / 60000), h = Math.floor(m / 60);
    return m < 1 ? 'à l\'instant' : m < 60 ? 'il y a ' + m + ' min' : h < 24 ? 'il y a ' + h + ' h' : 'il y a ' + Math.floor(h / 24) + ' j';
  }
  function remettre() {
    if (!S.remettre) return;
    etat().moi.forEach(function (r) { if (r.annule || r.cercle || passe(r)) return; var p = publication(r); p.quand = depuis(r); S.remettre(p); });
    peindre();
  }
  document.addEventListener('DOMContentLoaded', remettre);

  function ancre() { if (location.hash === '#rendez-vous') { if (S.connecter()) return; history.replaceState(null, '', location.pathname); liste(); } }
  window.addEventListener('hashchange', ancre); setTimeout(ancre, 0);
  peindre();
  return { proposer: proposer, liste: liste, peindre: peindre, duCercle: function () { return EXEMPLES.concat(etat().moi).filter(function (r) { return r.cercle && !r.annule; }).sort(function (x, y) { return (x.date + x.de).localeCompare(y.date + y.de); }).map(function (r) { return r.id; }); } };
})();
