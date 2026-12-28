(() => {
  const corps = document.querySelector('#gaol-table tbody'), lignes = [...corps.rows];
  let vue = 'tous', secteur = '', q = PMEOutils.parametre('q'), tri = { col: 4, sens: 1 };
  const filtrer = () => {
    const bientot = document.getElementById('gaol-bientot').checked; let n = 0;
    lignes.forEach(l => {
      const k = l.dataset.k.split('|');
      const ok = l.dataset.v.split(' ').includes(vue) && (!secteur || l.dataset.s === secteur) && (!bientot || +k[4] <= 7) && (!q || PMEOutils.contient(l.textContent, q));
      l.hidden = !ok; if (ok) n++;
    });
    document.getElementById('gaol-compte').textContent = `${n} appel${n > 1 ? 's' : ''} d'offres`;
    document.getElementById('gaol-vide').hidden = n > 0;
  };
  const groupe = (sel, attr, set) => document.querySelectorAll(sel).forEach(b => b.onclick = () => {
    document.querySelectorAll(sel).forEach(x => x.setAttribute('aria-pressed', x === b)); set(b.dataset[attr]); filtrer();
  });
  groupe('[data-vue]', 'vue', v => vue = v);
  groupe('[data-secteur]', 'secteur', v => secteur = v);
  document.getElementById('gaol-bientot').onchange = filtrer;
  document.querySelectorAll('[data-tri]').forEach(b => b.onclick = () => {
    const c = +b.dataset.tri; tri = { col: c, sens: tri.col === c ? -tri.sens : 1 };
    const num = c >= 3;
    lignes.sort((a, z) => { const x = a.dataset.k.split('|')[c], y = z.dataset.k.split('|')[c]; return (num ? x - y : x.localeCompare(y, 'fr')) * tri.sens; }).forEach(l => corps.append(l));
    document.querySelectorAll('.gaol-table th').forEach((th, i) => th.setAttribute('aria-sort', i === c ? (tri.sens > 0 ? 'ascending' : 'descending') : 'none'));
  });
  /* appels-d-offres.html?q=… : recherche lancée depuis la loupe de l'en-tête */
  if (q) {
    const ligne = document.getElementById('gaol-q');
    ligne.hidden = false; ligne.querySelector('strong').textContent = q; filtrer();
    ligne.querySelector('button').onclick = () => { q = ''; ligne.hidden = true; history.replaceState(null, '', location.pathname + location.hash); filtrer(); document.querySelector('[data-secteur]').focus(); };
  }
  document.getElementById('gaol-alerte').onclick = () => document.getElementById('gaol-alerte-ok').hidden = false;
})();

(function () {
  var vues = ['appels', 'missions', 'promos'];
  function aller() {
    var v = location.hash.slice(1); if (vues.indexOf(v) < 0) v = 'appels';
    vues.forEach(function (k) { document.getElementById('v-' + k).hidden = k !== v; });
    document.querySelectorAll('[data-onglet]').forEach(function (a) { a.setAttribute('aria-current', a.dataset.onglet === v ? 'page' : 'false'); });
  }
  window.addEventListener('hashchange', aller); aller();
  var liste = document.getElementById('gof-travail');
  function filtrer(t) {
    var n = 0;
    liste.querySelectorAll('li').forEach(function (li) { var ok = !t || li.dataset.type === t; li.hidden = !ok; if (ok) n++; });
    document.getElementById('gof-compte').textContent = n + ' offre' + (n > 1 ? 's' : '');
    document.querySelectorAll('.gof-puces .puce').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.type === t); });
  }
  document.querySelectorAll('.gof-puces .puce').forEach(function (b) { b.addEventListener('click', function () { filtrer(b.dataset.type); }); });
  filtrer('');
})();
