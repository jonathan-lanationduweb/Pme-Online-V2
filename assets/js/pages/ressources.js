(function () {
  var norm = PMEOutils.norm, ech = PMEOutils.ech;
  var THEMES = [
    { k: 'gestion', n: 'Gestion et trésorerie', img: 'devis.webp' }, { k: 'juridique', n: 'Juridique', img: 'juridique.webp' },
    { k: 'rh', n: 'Ressources humaines', img: 'forum.webp' }, { k: 'commercial', n: 'Commercial et marchés', img: 'petitdej.webp' },
    { k: 'numerique', n: 'Numérique', img: 'numerique.webp' }, { k: 'creation', n: 'Création et reprise', img: 'etabli.webp' }
  ];
  var FMT = { fiche: ['Fiche du Guide', 'i-document', 'article.html'], formation: ['Formation', 'i-horloge', 'cours.html'], modele: ['Modèle', 'i-telecharger', 'article.html'], forum: ['Réponse du forum', 'i-bulle', 'sujet.html'], outil: ['Outil', 'i-grille', '#grs-t-outil'] };
  var R = [
    { f: 'fiche', th: 'gestion', l: 'impaye', t: 'Relancer un client sans le perdre', d: 'Le calendrier de relance en quatre temps, les phrases qui marchent, quand passer au recommandé.', k: 'impayé relance retard paiement', min: 6, niv: 'Débutant', u: 412, r: 3 },
    { f: 'formation', th: 'gestion', l: 'tresorerie', t: 'Construire son prévisionnel de trésorerie', d: 'Un tableur sur douze mois, mis à jour en dix minutes par semaine.', min: 105, niv: 'Intermédiaire', u: 388, r: 9 },
    { f: 'modele', th: 'gestion', l: 'impaye', t: 'Lettre de mise en demeure', d: 'Modèle à compléter, avec les mentions obligatoires.', k: 'impayé recouvrement retard paiement', min: 5, niv: 'Débutant', u: 351, r: 12 },
    { f: 'fiche', th: 'gestion', l: 'facture', t: 'Facture électronique : ce qui change et quand', d: 'Le calendrier, les plateformes agréées, ce qu\'il faut demander à votre logiciel.', k: 'facture électronique e-facture', min: 8, niv: 'Débutant', u: 602, r: 1 },
    { f: 'fiche', th: 'gestion', l: 'comparer', t: 'Comparer plusieurs devis sans se tromper', d: 'Ramener les offres au même travail, au même prix hors taxes et aux mêmes conditions.', k: 'devis fournisseur prestataire', min: 4, niv: 'Débutant', u: 24, r: 0 },
    { f: 'forum', th: 'gestion', t: 'Affacturage ou découvert pour passer l\'été ?', d: 'Meilleure réponse de Camille V., Cabinet Vidal Conseil.', k: 'trésorerie banque impayé', min: 4, niv: 'Confirmé', u: 96, r: 5 },
    { f: 'fiche', th: 'juridique', prep: 1, t: 'Plafonnement du loyer commercial', d: 'Quand il s\'applique, comment le calculer, que répondre au propriétaire.', min: 9, niv: 'Confirmé', u: 274, r: 6 },
    { f: 'fiche', th: 'juridique', l: 'verifier', t: 'Vérifier une entreprise avant de signer', d: 'Trois contrôles gratuits avant un devis ou un acompte.', k: 'Siren SIRET fournisseur prestataire', min: 4, niv: 'Débutant', u: 31, r: 0 },
    { f: 'modele', th: 'juridique', l: 'cgv', t: 'Conditions générales de vente pour artisan', d: 'Trame commentée à adapter à votre activité.', min: 15, niv: 'Débutant', u: 330, r: 14 },
    { f: 'forum', th: 'juridique', t: 'Clause de non-concurrence d\'un commercial qui part', d: 'Discussion résolue, 5 réponses de dirigeants et d\'une juriste.', min: 5, niv: 'Confirmé', u: 71, r: 4 },
    { f: 'fiche', th: 'rh', l: 'recruter', t: 'CDI, CDD ou apprentissage pour un premier salarié', d: 'Coûts, aides et engagements comparés sur un exemple.', k: 'embaucher embauche recrutement', min: 7, niv: 'Débutant', u: 455, r: 7 },
    { f: 'formation', th: 'rh', l: 'employeur', t: 'Devenir employeur en une heure', d: 'Contrat, déclaration préalable, paie : ce qu\'il faut savoir avant le premier recrutement.', k: 'embaucher embauche salarié', min: 55, niv: 'Débutant', u: 210, r: 11 },
    { f: 'modele', th: 'rh', prep: 1, t: 'Contrat de travail à durée indéterminée', d: 'Modèle commenté, clauses facultatives expliquées.', k: 'embaucher embauche CDI', min: 10, niv: 'Débutant', u: 298, r: 15 },
    { f: 'forum', th: 'rh', t: 'Un apprenti peut-il conduire le camion de l\'entreprise ?', d: 'Réponse d\'Hélène B., Fermetures Bonnard, confirmée par un assureur.', k: 'embaucher apprentissage', min: 3, niv: 'Débutant', u: 64, r: 2 },
    { f: 'formation', th: 'commercial', l: 'appel-d-offres', t: 'Lire un dossier de consultation de marché public', d: 'Critères, pièces demandées, date limite : le premier module du cours sur les appels d\'offres.', k: 'marché public appel d\'offres DCE', min: 20, niv: 'Débutant', u: 241, r: 8 },
    { f: 'formation', th: 'commercial', l: 'prix', t: 'Fixer ses prix de prestation', d: 'Du prix de revient horaire au prix de vente, sans brader ni perdre le marché.', min: 65, niv: 'Débutant', u: 320, r: 10 },
    { f: 'formation', th: 'commercial', l: 'appel-d-offres', t: 'Rédiger le mémoire technique d\'un appel d\'offres', d: 'Répondre point par point, avec des preuves : le troisième module du cours.', k: 'marché public', min: 34, niv: 'Confirmé', u: 187, r: 13 },
    { f: 'outil', th: 'commercial', t: 'Calculer votre taux horaire', d: 'Simulateur en ligne, résultat immédiat.', min: 3, niv: 'Débutant', u: 520, r: 2 },
    { f: 'fiche', th: 'numerique', l: 'sauvegarde', t: 'Sauvegarder les données d\'une TPE', d: 'La règle 3-2-1 appliquée à un petit bureau, sans service informatique.', min: 6, niv: 'Débutant', u: 199, r: 9 },
    { f: 'forum', th: 'numerique', t: 'Un faux mail de la banque demande de changer un IBAN', d: 'Les réflexes à avoir, partagés par trois dirigeants victimes.', min: 4, niv: 'Débutant', u: 143, r: 1 },
    { f: 'formation', th: 'numerique', l: 'facture', t: 'Passer à la facture électronique', d: 'Choisir sa plateforme, préparer ses données clients, tester avant l\'échéance.', min: 55, niv: 'Intermédiaire', u: 176, r: 12 },
    { f: 'fiche', th: 'creation', l: 'statut', t: 'Choisir son statut juridique', d: 'Micro, EURL, SASU, SARL : le tableau comparatif et trois cas concrets.', min: 10, niv: 'Débutant', u: 534, r: 16 },
    { f: 'modele', th: 'creation', prep: 1, t: 'Statuts de SAS simplifiés', d: 'Trame à faire relire, notes en marge.', min: 20, niv: 'Confirmé', u: 205, r: 18 },
    { f: 'forum', th: 'creation', t: 'SAS ou SARL pour reprendre l\'atelier familial ?', d: '19 réponses, dont celle d\'un expert-comptable.', min: 6, niv: 'Confirmé', u: 118, r: 3 }
  ];
  var etat = { th: '', q: '', fmt: [], duree: 0, niv: [], tri: 'pop', n: 9 };
  document.getElementById('grs-themes').innerHTML = THEMES.map(function (t) {
    var n = R.filter(function (r) { return r.th === t.k; }).length;
    return '<li><button type="button" data-th="' + t.k + '" aria-pressed="false"><img src="../assets/images/' + t.img + '" alt="" width="320" height="200"><span><strong>' + t.n + '</strong><small class="mono">' + n * 9 + ' ressources</small></span></button></li>';
  }).join('');
  function lire() {
    etat.fmt = [].map.call(document.querySelectorAll('[name="fmt"]:checked'), function (x) { return x.value; });
    etat.niv = [].map.call(document.querySelectorAll('[name="niv"]:checked'), function (x) { return x.value; });
    etat.duree = +document.querySelector('[name="duree"]:checked').value;
  }
  function ok(r, sauf) {
    if (etat.th && r.th !== etat.th) return false;
    if (sauf !== 'fmt' && etat.fmt.length && etat.fmt.indexOf(r.f) < 0) return false;
    if (etat.duree && r.min >= etat.duree) return false;
    if (etat.niv.length && etat.niv.indexOf(r.niv) < 0) return false;
    if (etat.q) { var mots = norm(etat.q).split(/\s+/).filter(function (m) { return m.length > 2; }); var txt = norm(r.t + ' ' + r.d + ' ' + (r.k || '')); if (!mots.every(function (m) { return txt.indexOf(m.replace(/s$/, '')) > -1; })) return false; }
    return true;
  }
  function carte(r) {
    var f = FMT[r.f], th = THEMES.filter(function (t) { return t.k === r.th; })[0];
    return '<li class="grs-r grs-r-' + r.f + '">' + (r.prep ? '<div>' : '<a href="' + f[2] + (r.l ? (r.f === 'formation' ? '?c=' : '?f=') + r.l : '') + '">') +
      '<span class="grs-r-haut"><span class="grs-fmt"><svg><use href="#' + f[1] + '"/></svg>' + f[0] + '</span><span class="grs-r-th">' + th.n + '</span></span>' +
      '<strong>' + r.t + '</strong><span class="grs-r-d">' + r.d + '</span>' +
      (r.prep ? '<span class="grs-r-bas"><span>En préparation</span></span></div></li>' : '<span class="grs-r-bas"><span class="mono">' + (r.f === 'modele' ? 'DOCX · ' : '') + (r.min < 60 ? r.min + ' min' : Math.floor(r.min / 60) + ' h' + (r.min % 60 ? ' ' + String(r.min % 60).padStart(2, '0') : '')) + '</span><span>' + r.niv + '</span><span class="mono">' + r.u + ' utiles</span></span></a></li>');
  }
  function dessiner() {
    lire();
    var l = R.filter(function (r) { return ok(r); });
    var cle = { pop: function (r) { return -r.u; }, recent: function (r) { return r.r; }, court: function (r) { return r.min; } }[etat.tri];
    l.sort(function (a, b) { return cle(a) - cle(b); });
    document.getElementById('grs-grille').innerHTML = l.slice(0, etat.n).map(carte).join('');
    document.getElementById('grs-vide').hidden = l.length > 0;
    document.getElementById('grs-plus').hidden = l.length <= etat.n;
    document.getElementById('grs-compte').innerHTML = '<strong class="mono">' + l.length + '</strong> ressource' + (l.length > 1 ? 's' : '') + (etat.q ? ' pour « ' + ech(etat.q) + ' »' : '');
    Object.keys(FMT).forEach(function (k) { document.querySelector('[data-c="' + k + '"]').textContent = R.filter(function (r) { return r.f === k && ok(r, 'fmt'); }).length; });
    var ta = document.getElementById('grs-theme-actif'), t = THEMES.filter(function (x) { return x.k === etat.th; })[0];
    ta.hidden = !t; ta.innerHTML = t ? '· ' + t.n + ' <button type="button" data-th-raz aria-label="Retirer le thème">×</button>' : '';
    document.querySelectorAll('[data-th]').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.th === etat.th); });
  }
  function versBiblio() { document.getElementById('bibliotheque').scrollIntoView({ behavior: 'smooth', block: 'start' }); }
  document.querySelector('.grs-filtres').addEventListener('change', function () { etat.n = 9; dessiner(); });
  document.getElementById('grs-tri').addEventListener('change', function () { etat.tri = this.value; dessiner(); });
  document.getElementById('grs-plus').addEventListener('click', function () { etat.n += 9; dessiner(); });
  var q = document.getElementById('grs-q');
  q.addEventListener('input', function () { etat.q = q.value.trim(); etat.n = 9; dessiner(); });
  document.getElementById('grs-cherche').addEventListener('submit', function (e) { e.preventDefault(); etat.q = q.value.trim(); dessiner(); versBiblio(); });
  document.addEventListener('click', function (e) {
    var p = e.target.closest('[data-q]'); if (p) { q.value = p.dataset.q; etat.q = p.dataset.q; dessiner(); versBiblio(); return; }
    var t = e.target.closest('[data-th]'); if (t) { etat.th = etat.th === t.dataset.th ? '' : t.dataset.th; etat.n = 9; dessiner(); versBiblio(); return; }
    if (e.target.closest('[data-th-raz]')) { etat.th = ''; dessiner(); }
  });
  /* Calculateur */
  var calc = document.getElementById('grs-calc');
  function calculer() {
    var v = function (id) { return Math.max(0, +document.getElementById(id).value || 0); };
    var heures = Math.max(1, v('c-h') * v('c-s')), annuel = (v('c-sal') * 1.45 + v('c-fix')) * 12, taux = annuel / heures;
    document.getElementById('c-res').innerHTML = '<span>Taux horaire minimum</span><strong class="mono">' + Math.ceil(taux) + ' € HT</strong><span>soit <span class="mono">' + Math.ceil(taux * 7) + ' €</span> la journée de 7 h · <span class="mono">' + Math.round(heures) + '</span> heures facturables par an</span>';
  }
  calc.addEventListener('input', calculer); calc.addEventListener('submit', function (e) { e.preventDefault(); });
  calculer(); dessiner();
})();

/* Mobile : les filtres restent rangés derrière un seul bouton */
(function () {
  var b = document.getElementById('grs-ouvrir'), z = document.getElementById('grs-filtres'), v = document.getElementById('grs-voir');
  function etat(o) { z.classList.toggle('ouvert', o); b.setAttribute('aria-expanded', o); }
  function libelles() {
    var n = z.querySelectorAll('[type="checkbox"]:checked').length + (z.querySelector('[name="duree"]:checked').value !== '0' ? 1 : 0);
    b.querySelector('span').textContent = n ? 'Filtrer (' + n + ' choisi' + (n > 1 ? 's' : '') + ')' : 'Filtrer';
    var r = +document.querySelector('#grs-compte strong').textContent;
    v.textContent = r > 1 ? 'Voir les ' + r + ' ressources' : r ? 'Voir la ressource' : 'Aucun résultat';
  }
  b.addEventListener('click', function () { etat(!z.classList.contains('ouvert')); });
  v.addEventListener('click', function () { etat(false); b.scrollIntoView({ block: 'center' }); });
  z.addEventListener('change', libelles); libelles();
})();
