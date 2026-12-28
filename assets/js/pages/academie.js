(() => {
  const cours = [...document.querySelectorAll('.gac-c')], niveau = document.getElementById('gac-niveau');
  let theme = '';
  const filtrer = () => {
    let n = 0;
    cours.forEach(c => { const ok = (!theme || c.dataset.theme === theme) && (!niveau.value || c.dataset.niveau === niveau.value); c.hidden = !ok; if (ok) n++; });
    document.getElementById('gac-compte').textContent = `${n} cours`;
    document.getElementById('gac-vide').hidden = n > 0;
  };
  const choisir = t => { theme = t; document.querySelectorAll('[data-theme]').forEach(b => b.tagName === 'BUTTON' && b.setAttribute('aria-pressed', b.dataset.theme === t)); filtrer(); };
  document.querySelectorAll('button[data-theme]').forEach(b => b.onclick = () => choisir(b.dataset.theme));
  document.querySelectorAll('[data-aller]').forEach(a => a.addEventListener('click', () => choisir(a.dataset.aller)));
  niveau.onchange = filtrer;
})();
