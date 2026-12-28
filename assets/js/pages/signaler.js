(() => {
  const form = document.getElementById('gs-form'), err = document.getElementById('gs-erreur');
  document.getElementById('gs-changer').onclick = () => { document.getElementById('gs-autre').hidden = false; document.getElementById('gs-url').focus(); };
  form.addEventListener('change', () => {
    const m = form.querySelector('input[name="motif"]:checked'), oblig = !!m && m.value === 'illegal', s = document.getElementById('gs-statut');
    s.textContent = oblig ? '*' : 'Facultatif'; s.setAttribute('role', 'img'); s.setAttribute('aria-label', oblig ? 'obligatoire' : 'facultatif'); s.classList.toggle('statut-obl', oblig);
  });
  form.onsubmit = e => {
    e.preventDefault();
    const motif = form.querySelector('input[name="motif"]:checked'), mail = document.getElementById('gs-email');
    const manque = [];
    if (!motif) manque.push('un motif');
    if (motif && motif.value === 'illegal' && !document.getElementById('gs-texte').value.trim()) manque.push('une explication (obligatoire pour un contenu illégal)');
    if (!mail.value.trim()) manque.push('votre adresse e-mail'); else if (!mail.checkValidity()) manque.push('une adresse e-mail valide');
    if (!document.getElementById('gs-foi').checked) manque.push('la case de bonne foi');
    if (manque.length) { err.textContent = 'Il manque ' + manque.join(', ') + '.'; return; }
    form.hidden = true; document.getElementById('gs-recu').hidden = false; scrollTo({ top: 0 });
  };
})();
