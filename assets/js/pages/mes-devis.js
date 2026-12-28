(() => {
  const onglets = document.querySelectorAll('.gmd-onglet');
  onglets.forEach(o => o.onclick = () => onglets.forEach(x => { const s = x === o; x.setAttribute('aria-selected', s); x.tabIndex = s ? 0 : -1; document.getElementById(x.getAttribute('aria-controls')).hidden = !s; }));
  const cartes = document.querySelectorAll('.gmd-carte');
  cartes.forEach(c => c.onclick = () => {
    cartes.forEach(x => x.removeAttribute('aria-current')); c.setAttribute('aria-current', 'true');
    const d = c.dataset;
    document.getElementById('gmd-d-num').textContent = `${d.num} · envoyée le ${d.date} · ${d.lieu}`;
    document.getElementById('gmd-d-titre').textContent = d.titre;
    document.getElementById('gmd-d-statut').textContent = d.statut;
    document.getElementById('gmd-comparer').hidden = d.rep === '0';
    document.getElementById('gmd-attente').hidden = d.rep !== '0';
    document.getElementById('detail').scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
  });
  document.querySelectorAll('.gmd-table .btn-action').forEach(b => b.onclick = () => {
    const l = b.closest('tr'); l.classList.add('gmd-retenue'); b.textContent = 'Retenue';
    document.getElementById('gmd-d-statut').textContent = 'Entreprise retenue · les autres sont prévenues';
  });
})();
