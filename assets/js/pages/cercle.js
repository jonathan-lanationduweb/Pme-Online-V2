(function () {
  PMEOutils.onglets(document.querySelectorAll('[role="tab"]'));
  document.querySelectorAll('.gce-filtres .puce').forEach(function (b, i, tous) {
    b.addEventListener('click', function () { tous.forEach(function (x) { x.setAttribute('aria-pressed', x === b); }); });
  });
  /* Rendez-vous du cercle, avec ceux que l'on propose */
  var zone = document.getElementById('gce-rdv'), nbRdv = document.getElementById('gce-nb-rdv');
  function rdv() { var l = PMERdv.duCercle(); zone.innerHTML = l.map(function (id) { return '<div data-rdv="' + id + '"></div>'; }).join(''); nbRdv.textContent = l.length; PMERdv.peindre(); }
  rdv();
  document.addEventListener('pme-rdv', function () { if (PMERdv.duCercle().length !== zone.children.length) rdv(); });
  var bouton = document.getElementById('gce-participer'), nb = document.getElementById('gce-engages'), piste = document.getElementById('gce-piste');
  bouton.addEventListener('click', function () {
    var on = bouton.getAttribute('aria-pressed') !== 'true';
    var v = on ? 8 : 7;
    bouton.setAttribute('aria-pressed', on);
    bouton.textContent = on ? 'Engagée, annuler' : 'Je participe';
    nb.textContent = v;
    piste.setAttribute('aria-valuenow', v);
    piste.querySelector('span').style.setProperty('--v', v / 10);
  });
})();
