(() => {
  const F = window.PMEFormations, $ = id => document.getElementById(id), C = F.COURS, ids = Object.keys(C);
  const ouvert = c => !!c.modules, nb = c => (c.modules || c.plan).length;
  const lien = id => 'cours.html?c=' + id, fini = id => F.membre() && !!F.suivi(id).fini;
  const etat = id => !ouvert(C[id]) ? 'prep' : fini(id) ? 'fini' : F.membre() && F.suivi(id).ici ? 'encours' : 'neuf';
  const mot = { prep: 'En préparation', fini: 'Terminé', encours: 'En cours', neuf: 'Ouvert' };
  const suite = id => lien(id) + '#' + F.suivi(id).ici;

  /* Mon apprentissage */
  const actifs = ids.filter(id => etat(id) === 'encours'), badges = ids.filter(fini), action = $('gac-action');
  if (actifs[0]) {
    const id = actifs[0], p = F.pct(id), e = F.etapes(id).find(x => x.id === F.suivi(id).ici);
    $('gac-moi').innerHTML = `<div class="gac-moi-carte"><p class="gac-moi-sur">Mon apprentissage</p><h2>${C[id].nom}</h2><p class="muet">Prochaine étape : ${e ? e.nom : 'reprendre le cours'}</p><div class="gac-barre" role="progressbar" aria-label="Progression" aria-valuemin="0" aria-valuemax="100" aria-valuenow="${p}"><span style="width:${p}%"></span></div><p class="mono">${p} % terminé</p><a class="btn btn-action" href="${suite(id)}">Reprendre</a></div>`;
    action.hidden = true;
  } else if (badges.length) {
    $('gac-moi').innerHTML = `<div class="gac-moi-carte gac-moi-badge"><p class="gac-moi-sur">Mes badges</p>${badges.map(id => `<a href="${lien(id)}#badge">${F.ecusson('', true)}<strong>${C[id].badge}</strong></a>`).join('')}</div>`;
    action.textContent = 'Voir mon badge'; action.href = lien(badges[0]) + '#badge';
  } else $('gac-moi').innerHTML = '<img src="../assets/images/etabli.webp" alt="" width="640" height="420">';

  /* Parcours */
  $('gac-parcours').innerHTML = F.PARCOURS.map(p => `<article class="gac-p"><img src="../assets/images/${p.img}.webp" alt="" width="640" height="360" loading="lazy"><div class="gac-p-txt"><h3>${p.nom}</h3><p>${p.but}</p><p class="mono">${p.cours.length} cours · ${p.duree}</p><ol>${p.cours.map((id, i) => `<li><a href="${lien(id)}"><span class="gac-num${fini(id) ? ' fait' : ''}">${fini(id) ? '<svg aria-hidden="true"><use href="#i-coche"/></svg>' : i + 1}</span><span><strong>${C[id].nom}</strong><small>${C[id].duree} · ${mot[etat(id)]}</small></span></a></li>`).join('')}</ol></div></article>`).join('');

  /* Catalogue : les cours ouverts d'abord */
  ids.sort((a, b) => ouvert(C[b]) - ouvert(C[a]));
  $('gac-cours').innerHTML = ids.map(id => {
    const c = C[id], s = etat(id), p = F.pct(id);
    return `<article class="gac-c" data-theme="${c.parcours}" data-niveau="${c.niveau}"><img src="../assets/images/${c.img}.webp" alt="" width="640" height="360" loading="lazy"><div class="gac-c-txt"><p class="gac-c-haut"><span>${c.theme}</span><span class="gac-etat gac-etat-${s}">${mot[s]}</span></p><h3><a href="${s === 'encours' ? suite(id) : lien(id)}">${c.nom}</a></h3><p>${c.texte}</p><p class="mono">${c.duree} · ${nb(c)} modules · ${c.niveau}</p>${p ? `<div class="gac-barre" aria-hidden="true"><span style="width:${p}%"></span></div>` : ''}<span class="gac-c-lien">${{ prep: 'Voir le plan', fini: 'Revoir le cours', encours: 'Reprendre · ' + p + ' %', neuf: 'Voir le cours' }[s]} <svg aria-hidden="true"><use href="#i-fleche"/></svg></span></div></article>`;
  }).join('');

  const cartes = [...document.querySelectorAll('.gac-c')], niveau = $('gac-niveau'), puces = [...document.querySelectorAll('.gac-themes button')];
  let theme = '';
  const filtrer = () => {
    let n = 0;
    cartes.forEach(c => { const ok = (!theme || c.dataset.theme === theme) && (!niveau.value || c.dataset.niveau === niveau.value); c.hidden = !ok; if (ok) n++; });
    $('gac-compte').textContent = n + ' cours';
    $('gac-vide').hidden = n > 0;
  };
  puces.forEach(b => b.onclick = () => { theme = b.dataset.theme; puces.forEach(x => x.setAttribute('aria-pressed', x === b)); filtrer(); });
  niveau.onchange = filtrer;
})();
