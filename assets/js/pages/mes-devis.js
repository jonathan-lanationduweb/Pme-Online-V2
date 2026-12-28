(() => {
  // La page contient les demandes des deux comptes : on ne garde que celles du compte connecté.
  PMEOutils.pourCompte();
  const id = x => document.getElementById(x);
  const onglets = document.querySelectorAll('.gmd-onglet');
  if (onglets.length) PMEOutils.onglets(onglets);
  else { id('p-env').removeAttribute('role'); id('p-env').removeAttribute('aria-labelledby'); }

  const cartes = document.querySelectorAll('.gmd-carte');
  let carte = document.querySelector('.gmd-carte[aria-current]');
  const choix = {}; // par demande : entreprise retenue, entreprises déclinées, demande close

  function montrer() {
    const d = carte.dataset, c = choix[d.num] ||= { retenue: -1, non: [], close: false };
    cartes.forEach(x => x.removeAttribute('aria-current')); carte.setAttribute('aria-current', 'true');
    id('gmd-d-num').textContent = d.num + (d.date.startsWith('(') ? ' · brouillon' : ` · envoyée le ${d.date}`) + ` · ${d.lieu}`;
    id('gmd-d-titre').textContent = d.titre;
    id('gmd-d-statut').textContent = c.close ? 'Demande close · les entreprises sont prévenues' : c.retenue > -1 ? 'Entreprise retenue · les autres sont prévenues' : d.statut;
    id('gmd-comparer').hidden = d.rep === '0';
    id('gmd-attente').hidden = d.rep !== '0' || c.close;
    id('gmd-clore').textContent = c.close ? 'Rouvrir la demande' : 'Clore la demande';
    document.querySelectorAll('.gmd-table tbody tr').forEach((l, i) => {
      const oui = c.retenue === i, non = c.non.includes(i), b = l.querySelector('.btn-action'), n = l.querySelector('.gmd-decliner');
      l.classList.toggle('gmd-retenue', oui); l.classList.toggle('gmd-declinee', non);
      b.textContent = oui ? 'Retenue' : 'Retenir'; b.setAttribute('aria-pressed', oui); b.disabled = c.close || non;
      n.textContent = non ? 'Décliné · annuler' : 'Décliner'; n.hidden = oui || c.close;
    });
  }
  cartes.forEach(x => x.onclick = () => {
    carte = x; montrer();
    id('detail').scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
  });
  document.querySelectorAll('.gmd-table tbody tr').forEach((l, i) => {
    l.querySelector('.btn-action').onclick = () => { const c = choix[carte.dataset.num]; c.retenue = c.retenue === i ? -1 : i; montrer(); };
    l.querySelector('.gmd-decliner').onclick = () => { const c = choix[carte.dataset.num]; c.non = c.non.includes(i) ? c.non.filter(x => x !== i) : [...c.non, i]; montrer(); };
  });
  id('gmd-clore').onclick = () => { const c = choix[carte.dataset.num]; c.close = !c.close; montrer(); };
  montrer(); id('detail').dataset.pret = '';
})();
