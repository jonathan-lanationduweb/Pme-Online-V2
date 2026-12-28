(() => {
  const ecrans = [...document.querySelectorAll('.gd-ecran')], n = ecrans.length - 1;
  const prec = document.getElementById('gd-prec'), suiv = document.getElementById('gd-suiv');
  const val = nom => (document.querySelector(`input[name="${nom}"]:checked`) || {}).value || '';
  const $ = id => document.getElementById(id), erreur = $('gd-erreur');
  const tetes = [...document.querySelectorAll('.gd-tete')], puces = [...document.querySelectorAll('.gd-etapes button')];
  const titre = k => (tetes[k] || ecrans[k]).querySelector('h1, h2');
  let i = 0;
  const recap = () => {
    const ents = [...document.querySelectorAll('input[name="ent"]:checked')].map(e => e.value);
    const lignes = [['Métier', val('metier'), 0], ['Besoin', document.getElementById('gd-titre').value.trim() || 'À préciser', 0], ['Lieu', document.getElementById('gd-cp').value + ', ' + val('rayon'), 1], ['Début', val('delai'), 2], ['Budget HT', val('budget'), 3], ['Pièces jointes', document.querySelectorAll('.gd-fichiers li').length + ' fichiers', 4], ['Entreprises', val('mode') === 'Choisies par moi' ? ents.join(', ') : 'Proposées par PME-Online (5)', 5]];
    document.getElementById('gd-recap').innerHTML = lignes.map(([k, v, e]) => `<div><dt>${k}</dt><dd>${v}</dd><dd><button type="button" class="gd-modif" data-aller="${e}">Modifier</button></dd></div>`).join('');
  };
  const suivreEtapes = () => {
    tetes.forEach((e, j) => e.hidden = j !== i);
    $('gd-bandeau').hidden = $('gd-progression').hidden = i === n;
    puces.forEach((b, j) => {
      b.disabled = j > i;
      b.parentNode.className = j < i ? 'fait' : j === i ? 'actif' : '';
      j === i ? b.setAttribute('aria-current', 'step') : b.removeAttribute('aria-current');
    });
  };
  const montrer = k => {
    erreur.textContent = '';
    i = k; ecrans.forEach((e, j) => e.hidden = j !== i);
    if (i === n - 1) recap();
    const etape = Math.min(i + 1, n);
    document.getElementById('gd-compteur').textContent = i === n ? 'Terminé' : `Étape ${etape} sur ${n}`;
    document.getElementById('gd-nom').textContent = ecrans[i].dataset.nom;
    const oblig = ecrans[i].dataset.oblig;
    $('gd-statut').hidden = !oblig;
    $('gd-statut').textContent = oblig === '1' ? '*' : 'Facultatif'; $('gd-statut').setAttribute('aria-label', oblig === '1' ? 'obligatoire' : 'facultatif');
    $('gd-statut').classList.toggle('statut-obl', oblig === '1');
    const rayon = val('rayon');
    $('gd-aide-ent').textContent = `${val('metier')}, ${rayon === 'Toute la France' ? 'dans toute la France' : `à moins de ${rayon} de ${$('gd-cp').value.trim()}`}. Jusqu'à cinq entreprises.`;
    suivreEtapes();
    prec.disabled = i === 0;
    suiv.innerHTML = i === n - 1 ? 'Envoyer la demande' : 'Suivant <svg><use href="#i-fleche"/></svg>';
    document.getElementById('gd-pied').hidden = i === n;
    ecrans[i].classList.remove('entree'); void ecrans[i].offsetWidth; ecrans[i].classList.add('entree');
    if (k) titre(i).focus({ preventScroll: true });
    scrollTo({ top: 0 });
  };
  ecrans.forEach((e, j) => titre(j).tabIndex = -1);
  /* On revient à une étape déjà faite en touchant son numéro */
  puces.forEach((b, j) => b.onclick = () => { if (j < i) montrer(j); });
  suivreEtapes();
  prec.onclick = () => montrer(Math.max(0, i - 1));
  /* Une étape obligatoire se vérifie avant de passer à la suivante */
  const manque = () => {
    if (i === 0 && !$('gd-titre').value.trim()) return ['Écrivez un titre pour votre demande.', $('gd-titre')];
    if (i === 1 && !$('gd-cp').value.trim()) return ['Indiquez un code postal ou une ville.', $('gd-cp')];
    if (i === 5 && val('mode') === 'Choisies par moi' && !document.querySelector('input[name="ent"]:checked')) return ['Choisissez au moins une entreprise.', document.querySelector('input[name="ent"]')];
    if (i === 6 && !$('gd-accord').checked) return ['Cochez la case pour envoyer votre demande.', $('gd-accord')];
    return null;
  };
  suiv.onclick = () => {
    const m = manque();
    if (m) { erreur.textContent = m[0]; m[1].focus({ preventScroll: true }); m[1].scrollIntoView({ block: 'center' }); return; }
    montrer(Math.min(n, i + 1));
  };
  document.getElementById('gd-form').addEventListener('input', () => { erreur.textContent = ''; });
  document.getElementById('gd-form').addEventListener('submit', e => { if (i < n) { e.preventDefault(); suiv.click(); } });
  document.getElementById('gd-recap').onclick = e => { const b = e.target.closest('[data-aller]'); if (b) montrer(+b.dataset.aller); };
  const compte = () => {
    const c = document.querySelectorAll('input[name="ent"]:checked').length;
    document.getElementById('gd-compte').textContent = `${c} entreprise${c > 1 ? 's' : ''} sur 5`;
    document.querySelectorAll('input[name="ent"]:not(:checked)').forEach(x => x.disabled = c >= 5);
  };
  document.getElementById('gd-entreprises').addEventListener('change', compte);
  /* Pièces jointes : ajout réel dans la liste (démonstration, rien n'est envoyé) */
  const liste = document.querySelector('.gd-fichiers'), champ = document.getElementById('gd-fichiers'), depot = document.querySelector('.gd-depot');
  liste.addEventListener('click', e => { const b = e.target.closest('.gd-retirer'); if (b) { const li = b.closest('li'); const img = li.querySelector('img'); if (img) URL.revokeObjectURL(img.src); li.remove(); } });
  const taille = o => o < 1048576 ? Math.max(1, Math.round(o / 1024)) + ' ko' : (o / 1048576).toFixed(1).replace('.', ',') + ' Mo';
  const echap = t => t.replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const ajouter = fichiers => {
    [...fichiers].forEach(f => {
      const li = document.createElement('li');
      const image = f.type.startsWith('image/');
      li.innerHTML = (image ? `<img class="gd-apercu" src="${URL.createObjectURL(f)}" alt="">` : '<svg aria-hidden="true"><use href="#i-document"/></svg>') +
        `<span>${echap(f.name)}</span><span class="mono">${taille(f.size)}</span><button type="button" class="gd-retirer" aria-label="Retirer ${echap(f.name)}"><svg><use href="#i-croix"/></svg></button>`;
      liste.appendChild(li);
    });
  };
  champ.addEventListener('change', () => { ajouter(champ.files); champ.value = ''; });
  ['dragenter', 'dragover'].forEach(t => depot.addEventListener(t, e => { e.preventDefault(); depot.classList.add('gd-depot-actif'); }));
  ['dragleave', 'drop'].forEach(t => depot.addEventListener(t, e => { e.preventDefault(); depot.classList.remove('gd-depot-actif'); }));
  depot.addEventListener('drop', e => ajouter(e.dataTransfer.files));
})();
