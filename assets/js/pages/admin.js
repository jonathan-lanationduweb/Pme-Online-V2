/* Rendez-vous à valider. Démonstration : les demandes envoyées depuis ce navigateur arrivent ici (« pme-rdv »), avec un exemple fictif. */
(function () {
  var CLE = 'pme-rdv', ech = PMEOutils.ech, zone = document.getElementById('gad-rdv-liste'), nb = document.getElementById('gad-rdv-nb'), dit = document.getElementById('gad-rdv-dit');
  var MOTIFS = ['Démarchage ou vente', 'Lieu non professionnel', 'Programme trop vague', 'Sans rapport avec la vie des PME', 'Doublon'];
  var exemple = { id: 'ex', titre: 'Présentation de notre logiciel de caisse', qui: 'Caisse Express Rhône', date: '2027-01-19', de: '19:00', a: '21:00', lieu: 'Chez le gérant, Bron', places: 5, texte: 'Venez découvrir notre offre, tarif spécial pour les présents.', statut: 'attente' };
  function lire() { try { var t = JSON.parse(localStorage.getItem(CLE)); return PMEOutils.objet(t) ? t : {}; } catch (e) { return {}; } }
  function demandes() {
    var t = lire(), l = [];
    ['entreprise', 'client'].forEach(function (c) { if (t[c] && Array.isArray(t[c].moi)) t[c].moi.forEach(function (r) { if ((r.statut || 'attente') === 'attente' && !r.annule) l.push(r); }); });
    return exemple.statut === 'attente' ? l.concat(exemple) : l;
  }
  function decider(id, fait) {
    if (id === 'ex') { fait(exemple); return; }
    var t = lire();
    Object.keys(t).forEach(function (c) { if (t[c] && Array.isArray(t[c].moi)) t[c].moi.forEach(function (r) { if (r.id === id) fait(r); }); });
    try { localStorage.setItem(CLE, JSON.stringify(t)); } catch (e) {}
  }
  function dessiner() {
    var l = demandes(); nb.textContent = l.length + ' en attente';
    zone.innerHTML = l.length ? l.map(function (r) {
      return '<li class="gad-ligne" data-id="' + ech(r.id) + '"><span class="gad-type">' + ech(r.qui) + '</span><div><strong>' + ech(r.titre) + '</strong><small>' + ech(String(r.date).split('-').reverse().join('/') + ', ' + r.de + ' à ' + r.a + ' · ' + (r.visio ? 'En visio' : r.lieu) + ' · ' + r.places + ' places') + '</small><p class="gad-rdv-texte">' + ech(r.texte) + '</p></div>' +
        '<div class="gad-btns"><button class="btn btn-action btn-petit" type="button" data-valider>Valider</button><label class="sr" for="motif-' + ech(r.id) + '">Motif du refus</label><select class="saisie" id="motif-' + ech(r.id) + '"><option value="">Motif du refus</option>' + MOTIFS.map(function (m) { return '<option>' + m + '</option>'; }).join('') + '</select><button class="btn btn-contour btn-petit" type="button" data-refuser>Refuser</button></div></li>';
    }).join('') : '<li class="gad-ligne">Aucune demande en attente.</li>';
  }
  zone.addEventListener('click', function (e) {
    var b = e.target.closest('[data-valider], [data-refuser]'); if (!b) return;
    var li = b.closest('li'), motif = li.querySelector('select');
    if ('refuser' in b.dataset) {
      if (!motif.value) { dit.textContent = 'Choisissez d\'abord le motif du refus.'; motif.focus(); return; }
      decider(li.dataset.id, function (r) { r.statut = 'refus'; r.motif = motif.value; });
      dit.textContent = 'Rendez-vous refusé. L\'entreprise voit le motif.';
    } else {
      decider(li.dataset.id, function (r) { r.statut = 'ok'; r.valide = Date.now(); });
      dit.textContent = 'Rendez-vous validé, il est maintenant visible.';
    }
    dessiner(); document.getElementById('gad-r-titre').focus();
  });
  dessiner();
})();
