(() => {
  const tabs = document.querySelectorAll('.gaod-onglets [role="tab"]');
  tabs.forEach(t => t.onclick = () => tabs.forEach(x => { const s = x === t; x.setAttribute('aria-selected', s); x.tabIndex = s ? 0 : -1; document.getElementById(x.getAttribute('aria-controls')).hidden = !s; }));
  const depli = document.getElementById('gaod-depli');
  document.getElementById('gaod-repondre').addEventListener('click', () => { tabs[0].click(); depli.open = true; });
  if (location.hash === '#reponse') depli.open = true;
  document.getElementById('gaod-form').onsubmit = e => { e.preventDefault(); depli.hidden = true; document.getElementById('gaod-envoye').hidden = false; };
  const copier = document.getElementById('gaod-copier');
  copier.onclick = () => { navigator.clipboard?.writeText(location.href); copier.lastChild.textContent = 'Lien copié'; };
})();
