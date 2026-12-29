(() => {
  /* article.html?f=<id> : affiche la fiche demandée à la place de « Recruter son premier salarié » */
  const F = window.PMEFiches, id = new URLSearchParams(location.search).get('f'), f = Object.hasOwn(F, id) ? F[id] : null, $ = s => document.querySelector(s);
  const lien = id => id === 'recruter' ? 'article.html' : 'article.html?f=' + id;
  /* Fiche inconnue : on le dit, sans afficher une autre fiche à la place */
  if (id && !f) {
    document.title = 'Fiche introuvable · Guide PME · PME-Online';
    $('meta[name=description]').content = "Cette fiche n'existe pas ou plus. Retrouvez toutes les fiches du Guide PME.";
    $('.gar-fil a:last-of-type').replaceWith('Fiche introuvable');
    $('.gar-type').textContent = 'Fiche introuvable';
    $('.gar-titre').textContent = "Cette fiche n'existe pas, ou plus.";
    $('.gar-chapo').textContent = 'Le lien est peut-être incomplet. Vous pouvez reprendre depuis le Guide, ou ouvrir une des pages ci-dessous.';
    $('.gar-signature').innerHTML = '<a class="btn btn-action" href="guide.html">Voir toutes les fiches</a>';
    $('.gar-plan').remove();
    $('#gar-lecture').remove();
    $('.gar-lies-titre').textContent = 'À lire aussi';
    return;
  }
  if (f && f.parties) {
    document.title = f.titre + ' · Guide PME · PME-Online';
    $('meta[name=description]').content = f.chapo;
    $('.gar-fil a:last-of-type').textContent = f.rub;
    $('.gar-type').textContent = f.type + ' · ' + f.rub;
    $('.gar-titre').textContent = f.titre;
    $('.gar-chapo').textContent = f.chapo;
    $('.gar-signature').innerHTML = `<span class="avatar">${f.par[0]}</span><p><strong>${f.par[1]}</strong>, ${f.par[2]} <span class="fictif">(fictif)</span><br><span class="mono">Mis à jour le ${f.date} · ${f.min} min de lecture</span></p>`;
    $('.gar-som ol').innerHTML = f.parties.map(([t], i) => `<li><a href="#p${i + 1}">${t}</a></li>`).join('');
    const fin = $('.gar-partage'), txt = $('.gar-texte');
    while (txt.firstElementChild !== fin) txt.firstElementChild.remove();
    fin.insertAdjacentHTML('beforebegin', f.parties.map(([t, h], i) => `<h2 id="p${i + 1}">${t}</h2>${h}`).join(''));
    $('.gar-lies-grille').innerHTML = f.lies.map(id => `<a href="${lien(id)}"><span class="gar-lies-type">${F[id].type} · ${F[id].rub}</span><span class="gar-lies-nom">${F[id].titre}</span><span class="mono">${F[id].min} min</span></a>`).join('')
      + `<a href="cours.html?c=${f.cours[0]}"><span class="gar-lies-type">Cours de l'Académie</span><span class="gar-lies-nom">${f.cours[1]}</span><span class="mono">${f.cours[2]}</span></a>`;
    if (/^#p\d$/.test(location.hash) && $(location.hash)) $(location.hash).scrollIntoView();
  }
  const barre = document.getElementById('gar-lecture'), texte = document.querySelector('.gar-texte');
  const liens = [...document.querySelectorAll('.gar-som ol a')], titres = liens.map(a => document.querySelector(a.getAttribute('href')));
  const maj = () => {
    const r = texte.getBoundingClientRect(), p = Math.min(1, Math.max(0, -r.top / (r.height - innerHeight)));
    barre.style.transform = `scaleX(${p})`;
    let c = 0; titres.forEach((t, i) => { if (t.getBoundingClientRect().top < 140) c = i; });
    liens.forEach((a, i) => i === c ? a.setAttribute('aria-current', 'true') : a.removeAttribute('aria-current'));
  };
  addEventListener('scroll', maj, { passive: true }); maj();
  document.querySelectorAll('[data-avis]').forEach(b => b.onclick = () => { document.getElementById('gar-utile').innerHTML = '<p>Merci, votre avis est noté.</p>'; });
})();
