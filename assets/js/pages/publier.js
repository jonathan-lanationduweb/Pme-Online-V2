(() => {
  const form = document.getElementById('gp-form');
  const secs = ['desc', 'lots', 'cond', 'crit', 'visi'];
  const v = id => document.getElementById(id).value;
  const $ = id => document.getElementById(id);
  /* Date limite : au moins 10 jours après aujourd'hui */
  const jour = new Date(Date.now() + 10 * 864e5);
  $('p-date').min = [jour.getFullYear(), String(jour.getMonth() + 1).padStart(2, '0'), String(jour.getDate()).padStart(2, '0')].join('-');
  const vues = new Set();
  const maj = () => {
    let faits = 0;
    secs.forEach(s => {
      const sec = document.getElementById(s);
      let ok = [...sec.querySelectorAll('[required]')].every(c => c.type === 'radio' ? sec.querySelector('input:checked') : c.value.trim() && c.checkValidity());
      if (s === 'crit') { const t = [...sec.querySelectorAll('input[type=number]')].reduce((a, c) => a + (+c.value || 0), 0); document.getElementById('gp-total').textContent = `Total : ${t} %`; ok = ok && t === 100; }
      const lien = document.querySelector(`.gp-som a[data-sec="${s}"]`);
      lien.dataset.etat = ok ? 'ok' : vues.has(s) ? 'non' : ''; lien.querySelector('small').textContent = ok ? 'Complet' : 'Obligatoire · à compléter';
      if (ok) faits++;
    });
    document.getElementById('gp-avance').style.width = faits / 5 * 100 + '%';
    document.getElementById('gp-avance-txt').textContent = `${faits} sur 5`;
    document.getElementById('gp-ap-titre').textContent = v('p-titre') || 'Titre à compléter';
    document.getElementById('gp-ap-secteur').textContent = v('p-secteur') || 'À compléter';
    document.getElementById('gp-ap-zone').textContent = v('p-zone') || 'À compléter';
    document.getElementById('gp-ap-budget').textContent = [v('p-bmin'), v('p-bmax')].filter(Boolean).join(' – ') || 'À compléter';
    document.getElementById('gp-ap-date').textContent = v('p-date').split('-').reverse().join('/') || 'À compléter';
    return faits;
  };
  form.addEventListener('input', () => { maj(); document.getElementById('gp-heure').textContent = `Brouillon enregistré à ${new Date().getHours()} h ${String(new Date().getMinutes()).padStart(2, '0')}`; });
  form.addEventListener('change', maj);
  document.querySelector('.gp-ajout').onclick = e => {
    const n = document.querySelectorAll('.gp-lot').length + 1, d = document.createElement('div');
    d.className = 'gp-lot'; d.innerHTML = `<span class="mono">Lot ${n}</span><input class="saisie" placeholder="Intitulé du lot (facultatif)" aria-label="Intitulé du lot ${n}">`;
    e.currentTarget.before(d); d.querySelector('input').focus();
  };
  form.onsubmit = e => {
    e.preventDefault();
    secs.forEach(s => vues.add(s)); maj();
    const manque = secs.filter(s => document.querySelector(`.gp-som a[data-sec="${s}"]`).dataset.etat !== 'ok');
    const engage = document.getElementById('gp-engage').checked;
    const msg = document.getElementById('gp-manque');
    if (manque.length || !engage) { msg.innerHTML = manque.length ? 'Il manque : ' + manque.map(s => `<button type="button" class="gp-manque-btn" data-vers="${secs.indexOf(s)}">${document.querySelector(`.gp-som a[data-sec="${s}"]`).childNodes[1].textContent}</button>`).join(' ') : 'Cochez l\'engagement pour publier.'; return; }
    document.querySelectorAll('.gp-sec:not(#gp-fini)').forEach(s => s.hidden = true);
    document.getElementById('gp-fini').hidden = false;
    document.querySelector('.gp-som a[data-sec="apercu"]').dataset.etat = 'ok';
    document.querySelector('.gp-som').hidden = true;
    scrollTo({ top: 0 });
  };

  /* Une étape à la fois. Le sommaire permet d'aller directement à n'importe laquelle. */
  const etapes = [...secs, 'apercu'], liens = etapes.map(s => document.querySelector(`.gp-som a[data-sec="${s}"]`));
  const nom = i => liens[i].childNodes[1].textContent;
  let actuelle = -1;
  const aller = (i, clic) => {
    if (actuelle > -1 && actuelle !== i) vues.add(etapes[actuelle]);
    actuelle = i;
    etapes.forEach((s, k) => { $(s).hidden = k !== i; });
    liens.forEach((a, k) => { if (k === i) a.setAttribute('aria-current', 'step'); else a.removeAttribute('aria-current'); });
    $('gp-pas').innerHTML = `<span class="mono">Étape ${i + 1} sur ${etapes.length}</span> · ${nom(i)}`;
    maj();
    if (!clic) return;
    history.replaceState(null, '', '#' + etapes[i]);
    const h = $(etapes[i]).querySelector('h2'); h.tabIndex = -1; h.focus({ preventScroll: true });
    const haut = document.querySelector('.gp-plan').getBoundingClientRect().top + scrollY - 84;
    scrollTo({ top: Math.max(0, haut) });
  };
  liens.forEach((a, i) => a.addEventListener('click', e => { e.preventDefault(); aller(i, true); }));
  etapes.forEach((s, i) => {
    const bas = i === etapes.length - 1 ? $(s).querySelector('.gp-actions') : document.createElement('div');
    if (i < etapes.length - 1) {
      bas.className = 'gp-suite';
      bas.innerHTML = `<button class="btn btn-action" type="button" data-vers="${i + 1}">Continuer<span class="gp-suite-nom"> : ${nom(i + 1)}</span></button>`;
      $(s).append(bas);
    }
    if (i) bas.insertAdjacentHTML(i === etapes.length - 1 ? 'beforeend' : 'afterbegin', `<button class="btn btn-contour" type="button" data-vers="${i - 1}">Précédent</button>`);
  });
  form.addEventListener('click', e => { const b = e.target.closest('[data-vers]'); if (b) aller(+b.dataset.vers, true); });
  /* Entrée dans un champ : étape suivante, pas publication */
  form.addEventListener('keydown', e => {
    if (e.key === 'Enter' && e.target.matches('input') && actuelle < etapes.length - 1) { e.preventDefault(); aller(actuelle + 1, true); }
  });
  document.querySelector('.gp-plan').classList.add('gp-etapes');
  addEventListener('hashchange', () => { const i = etapes.indexOf(location.hash.slice(1)); if (i > -1) aller(i); });
  aller(Math.max(0, etapes.indexOf(location.hash.slice(1))));
})();
