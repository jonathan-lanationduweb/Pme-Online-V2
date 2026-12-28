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

  const lignesDe = num => [...document.querySelectorAll(`.gmd-table tbody[data-dem="${num}"] tr`)];

  function montrer() {
    const d = carte.dataset, c = choix[d.num] ||= { retenue: +(d.retenue ?? -1), non: [], close: 'close' in d };
    const brouillon = d.date.startsWith('('), lignes = lignesDe(d.num);
    cartes.forEach(x => x.removeAttribute('aria-current')); carte.setAttribute('aria-current', 'true');
    id('gmd-d-num').textContent = d.num + (brouillon ? ' · brouillon' : ` · envoyée le ${d.date}`) + ` · ${d.lieu}`;
    id('gmd-d-titre').textContent = d.titre;
    id('gmd-d-statut').textContent = c.close ? ('close' in d ? d.statut : 'Demande close · les entreprises sont prévenues')
      : c.retenue > -1 ? 'Entreprise retenue : ' + lignes[c.retenue].querySelector('.gmd-ent > span:last-child').textContent.trim()
      : 'retenue' in d || 'close' in d ? 'Réponses reçues · à comparer' : d.statut;
    id('gmd-comparer').hidden = d.rep === '0';
    id('gmd-attente').hidden = d.rep !== '0' || c.close;
    id('gmd-att-titre').textContent = brouillon ? 'Demande pas encore envoyée' : 'Pas encore de réponse';
    id('gmd-att-txt').textContent = brouillon ? 'Terminez-la avec « Modifier », puis envoyez-la pour recevoir des devis.' : 'Les entreprises sollicitées sont prévenues. Vous recevrez une notification à chaque devis.';
    id('gmd-clore').hidden = brouillon;
    id('gmd-clore').textContent = c.close ? 'Rouvrir la demande' : 'Clore la demande';
    document.querySelectorAll('.gmd-table tbody').forEach(t => t.hidden = t.dataset.dem !== d.num);
    lignes.forEach((l, i) => {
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
  cartes.forEach(x => lignesDe(x.dataset.num).forEach((l, i) => {
    l.querySelector('.btn-action').onclick = () => { const c = choix[carte.dataset.num]; c.retenue = c.retenue === i ? -1 : i; montrer(); };
    l.querySelector('.gmd-decliner').onclick = () => { const c = choix[carte.dataset.num]; c.non = c.non.includes(i) ? c.non.filter(x => x !== i) : [...c.non, i]; montrer(); };
  }));
  id('gmd-clore').onclick = () => { const c = choix[carte.dataset.num]; c.close = !c.close; montrer(); };
  montrer(); id('detail').dataset.pret = '';
})();
