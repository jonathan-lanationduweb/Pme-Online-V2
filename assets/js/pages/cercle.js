(function () {
  var onglets = document.querySelectorAll('[role="tab"]');
  onglets.forEach(function (o, i) {
    function choisir(x) {
      onglets.forEach(function (y) { var on = y === x; y.setAttribute('aria-selected', on); y.tabIndex = on ? 0 : -1; document.getElementById(y.getAttribute('aria-controls')).hidden = !on; });
      x.focus();
    }
    o.addEventListener('click', function () { choisir(o); });
    o.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowRight') choisir(onglets[(i + 1) % onglets.length]);
      if (e.key === 'ArrowLeft') choisir(onglets[(i - 1 + onglets.length) % onglets.length]);
    });
  });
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
