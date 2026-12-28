/* Un cours : présentation, leçons, quiz de module, examen, badge. L'étape affichée est dans l'adresse (#m1-1). */
(() => {
  const F = window.PMEFormations, zone = document.getElementById('contenu');
  const id = new URLSearchParams(location.search).get('c') || 'appel-d-offres', c = Object.hasOwn(F.COURS, id) ? F.COURS[id] : null;
  const ic = n => `<svg aria-hidden="true"><use href="#i-${n}"/></svg>`;
  const melange = t => { const l = t.map((x, i) => [x, i]); for (let i = l.length - 1; i > 0; i--) { const j = Math.floor(Math.random() * (i + 1)); [l[i], l[j]] = [l[j], l[i]]; } return l; };
  if (!c) { zone.innerHTML = '<div class="conteneur gco-vide"><h1 class="titre">Ce cours n\'existe pas</h1><p>Il a peut-être changé de nom.</p><a class="btn btn-action" href="academie.html#catalogue">Voir le catalogue</a></div>'; return; }

  const etapes = F.etapes(id), examen = etapes.length - 1, trouver = x => etapes.findIndex(e => e.id === x);
  let s = F.suivi(id);
  const fait = e => s.faits.includes(e.id);
  const quizFaits = () => etapes.filter(e => e.genre === 'quiz').every(fait);
  const ferme = e => e.genre === 'examen' && !quizFaits();
  const garder = () => F.garder(id, s);
  const valider = e => { if (!fait(e)) s.faits.push(e.id); garder(); };
  document.title = c.nom + ' · Académie · PME-Online';

  /* ---------- Présentation du cours ---------- */
  const presentation = () => {
    const commence = F.membre() && s.ici, p = F.pct(id);
    const but = !c.modules ? '' : !F.membre() ? `<a class="btn btn-action" href="connexion.html?retour=${encodeURIComponent('cours.html?c=' + id)}">Se connecter pour commencer</a>`
      : s.fini ? '<a class="btn btn-action" href="#badge">Voir mon badge</a><a class="btn btn-contour" href="#m1-1">Revoir le cours</a>'
      : `<a class="btn btn-action" href="#${commence || etapes[0].id}">${commence ? 'Reprendre le cours' : 'Commencer le cours'}</a>`;
    const modules = c.modules ? c.modules.map((m, i) => {
      const l = etapes.filter(e => e.module === i), n = F.membre() ? l.filter(fait).length : 0;
      return `<li><details${i ? '' : ' open'}><summary><span class="gco-num${n === l.length ? ' fait' : ''}">${n === l.length ? ic('coche') : i + 1}</span><span class="gco-m-nom"><strong>${m.nom}</strong><small>${m.duree} · ${m.lecons.length} leçons et 1 quiz</small></span>${ic('bas')}</summary><ul>${l.map(e => `<li>${ic(F.membre() && fait(e) ? 'coche' : e.genre === 'quiz' ? 'drapeau' : 'document')}${F.membre() ? `<a href="#${e.id}">${e.nom}</a>` : `<span>${e.nom}</span>`}</li>`).join('')}</ul></details></li>`;
    }).join('') + `<li class="gco-m-fin"><span class="gco-num">${ic('drapeau')}</span><span class="gco-m-nom"><strong>Examen final</strong><small>${c.examen.length} questions · ouvert après les ${c.modules.length} quiz</small></span></li>`
      : c.plan.map((m, i) => `<li class="gco-m-fin"><span class="gco-num">${i + 1}</span><span class="gco-m-nom"><strong>${m}</strong></span></li>`).join('');
    zone.innerHTML = `<div class="gco-bandeau"><div class="conteneur"><nav class="gco-ariane" aria-label="Fil d'Ariane"><a href="academie.html">Académie</a> › <span>${c.theme}</span></nav>
      <div class="gco-cadre"><div class="gco-cadre-txt"><h1 class="titre" tabindex="-1">${c.nom}</h1><p>${c.texte}</p>
      <p class="gco-infos"><span>${ic('horloge')}${c.duree}</span><span>${ic('document')}${(c.modules || c.plan).length} modules</span><span>${ic('drapeau')}${c.niveau}</span></p>
      ${p ? `<div class="gco-avance"><div class="gco-barre"><span style="width:${p}%"></span></div><span class="mono">${p} %</span></div>` : ''}
      ${but ? `<p class="gco-boutons">${but}</p>` : '<p class="gco-prep"><strong>En préparation.</strong> Voici le plan prévu. Pour voir un cours complet, ouvrez <a href="cours.html?c=appel-d-offres">Répondre à un appel d\'offres</a>.</p>'}
      </div><img src="../assets/images/${c.img}.webp" alt="" width="640" height="420"></div></div></div>
      <div class="conteneur gco-presente"><section aria-labelledby="gco-plan-t"><h2 id="gco-plan-t">Au programme</h2><ol class="gco-modules">${modules}</ol></section>
      <aside><section class="gco-carte-badge">${F.ecusson('', !!s.fini && F.membre())}<div><h2>Badge « ${c.badge} »</h2><p>${c.modules ? `À gagner avec ${F.SEUIL} % de bonnes réponses à l'examen final.` : 'Il sera disponible avec le cours.'}</p></div></section>
      ${c.acquis ? `<section><h2>Ce que vous saurez faire</h2><ul class="gco-acquis">${c.acquis.map(x => `<li>${ic('coche')}<span>${x}</span></li>`).join('')}</ul></section>` : ''}</aside></div>
      <p class="conteneur fictif gco-fictif">Contenu d'exemple pour la maquette, à faire relire par un professionnel.</p>`;
  };

  /* ---------- Plan du cours, toujours visible à côté ---------- */
  const plan = k => c.modules.map((m, i) => {
    const l = etapes.map((e, j) => [e, j]).filter(x => x[0].module === i), n = l.filter(x => fait(x[0])).length;
    return `<details${k >= 0 && etapes[k].module === i ? ' open' : ''}><summary><span class="gco-num${n === l.length ? ' fait' : ''}">${n === l.length ? ic('coche') : i + 1}</span><span class="gco-m-nom"><strong>${m.nom}</strong><small>${n} sur ${l.length}</small></span>${ic('bas')}</summary><ul>${l.map(([e, j]) => ligne(e, j === k)).join('')}</ul></details>`;
  }).join('') + `<ul class="gco-plan-fin">${ligne(etapes[examen], k === examen)}<li>${s.fini ? `<a href="#badge"${k < 0 ? ' aria-current="step"' : ''}>${ic('sceau')}Mon badge</a>` : `<span class="gco-ferme">${ic('cadenas')}Badge<small>après l'examen</small></span>`}</li></ul>`;
  const ligne = (e, ici) => `<li>${ferme(e) ? `<span class="gco-ferme">${ic('cadenas')}${e.nom}<small>après les ${c.modules.length} quiz</small></span>`
    : `<a href="#${e.id}"${ici ? ' aria-current="step"' : ''} class="${fait(e) ? 'fait' : ''}">${ic(fait(e) ? 'coche' : e.genre === 'lecon' ? 'document' : 'drapeau')}${e.nom}${fait(e) ? '<span class="sr"> (fait)</span>' : ''}</a>`}</li>`;

  const cadre = (k, corps, pied) => {
    const p = F.pct(id), large = matchMedia('(min-width: 961px)').matches;
    zone.innerHTML = `<div class="gco-haut"><div class="conteneur"><a href="cours.html?c=${id}" class="gco-retour">${ic('fleche')}<span>${c.nom}</span></a><div class="gco-avance"><div class="gco-barre" role="progressbar" aria-label="Progression du cours" aria-valuemin="0" aria-valuemax="100" aria-valuenow="${p}"><span style="width:${p}%"></span></div><span class="mono">${p} %</span></div></div></div>
      <div class="conteneur gco-lecteur"><details class="gco-plan"${large ? ' open' : ''}><summary>${ic('menu')}Plan du cours</summary><nav aria-label="Plan du cours">${plan(k)}</nav></details><article class="gco-page">${corps}<div class="gco-pied">${pied}</div></article></div>`;
  };
  const precedent = k => k > 0 ? `<a class="btn btn-contour" href="#${etapes[k - 1].id}">Précédent</a>` : `<a class="btn btn-contour" href="cours.html?c=${id}">Présentation</a>`;
  const suivant = k => k === examen ? '<a class="btn btn-action" href="#badge">Voir mon badge</a>' : ferme(etapes[k + 1]) ? `<a class="btn btn-action" href="#${etapes.find(e => e.genre === 'quiz' && !fait(e)).id}">Finir les quiz</a>` : `<a class="btn btn-action" href="#${etapes[k + 1].id}">Continuer ${ic('fleche')}</a>`;
  const question = (q, i, n) => `<fieldset class="gco-q" data-q="${i}"><legend>${n ? `<span class="mono">Question ${i + 1} sur ${n}</span>` : ''}${q[0]}</legend>${melange(q[1]).map(([r, v]) => `<label><input type="radio" name="q${i}" value="${v}"><span>${r}</span></label>`).join('')}<p class="gco-avis" hidden></p></fieldset>`;
  /* Couleur et texte : la correction ne repose pas que sur la couleur */
  const corriger = (bloc, q) => {
    const r = bloc.querySelector('input:checked'), ok = r.value === '0', avis = bloc.querySelector('.gco-avis');
    bloc.querySelectorAll('label').forEach(l => { const x = l.querySelector('input'); l.className = x.value === '0' ? 'juste' : x.checked ? 'faux' : ''; x.disabled = true; });
    avis.className = 'gco-avis ' + (ok ? 'ok' : 'non'); avis.hidden = false; avis.innerHTML = `<strong>${ok ? 'Bonne réponse.' : 'Ce n\'est pas ça.'}</strong> ${q[2]}`;
    return ok;
  };

  /* ---------- Leçon ---------- */
  const lecon = (e, k) => {
    const x = e.lecon, rang = c.modules[e.module].lecons.indexOf(x) + 1;
    cadre(k, `<p class="surtitre">Module ${e.module + 1} · Leçon ${rang} sur ${c.modules[e.module].lecons.length} · ${x.min} min</p><h1 class="titre" tabindex="-1">${x.nom}</h1><div class="gco-texte">${x.html}</div><p class="gco-retenir"><strong>À retenir</strong>${x.retenir}</p><form class="gco-verif" novalidate><h2>Vérifiez que c'est compris</h2>${question(x.q, 0)}<p class="gco-erreur" role="alert"></p><button class="btn btn-contour" type="submit">Vérifier ma réponse</button></form>`,
      precedent(k) + '<button type="button" class="btn btn-action" id="gco-fini">Leçon suivante ' + ic('fleche') + '</button>');
    const suite = document.getElementById('gco-fini'), form = zone.querySelector('form');
    if (etapes[k + 1].genre === 'quiz') suite.innerHTML = 'Passer au quiz ' + ic('fleche');
    suite.onclick = () => { valider(e); location.hash = etapes[k + 1].id; };
    form.onsubmit = v => {
      v.preventDefault(); const b = form.querySelector('button');
      if (b.dataset.encore) { form.querySelector('fieldset').outerHTML = question(x.q, 0); delete b.dataset.encore; b.textContent = 'Vérifier ma réponse'; form.querySelector('input').focus(); return; }
      if (!form.querySelector('input:checked')) { form.querySelector('.gco-erreur').textContent = 'Choisissez une réponse.'; return; }
      form.querySelector('.gco-erreur').textContent = '';
      if (corriger(form.querySelector('.gco-q'), x.q)) b.hidden = true; else { b.dataset.encore = 1; b.textContent = 'Réessayer'; }
    };
  };

  /* ---------- Quiz de module et examen final ---------- */
  const quiz = (e, k) => {
    const n = e.questions.length, ex = e.genre === 'examen', avant = s.scores[e.id];
    cadre(k, `<p class="surtitre">${ex ? 'Dernière étape' : 'Module ' + (e.module + 1)}</p><h1 class="titre" tabindex="-1">${e.nom}</h1><p class="gco-consigne">${n} questions. Il faut ${F.SEUIL} % de bonnes réponses pour ${ex ? 'gagner le badge' : 'valider le module'}. Vous pouvez recommencer autant de fois que vous voulez.${avant != null ? ` <strong>Votre meilleur résultat : ${avant} %.</strong>` : ''}</p><div class="gco-note" tabindex="-1" hidden></div><form novalidate>${e.questions.map((q, i) => question(q, i, n)).join('')}<p class="gco-erreur" role="alert"></p><button class="btn btn-action" type="submit">Valider mes réponses</button></form>`,
      precedent(k) + (fait(e) ? suivant(k) : ''));
    const form = zone.querySelector('form');
    form.onsubmit = v => {
      v.preventDefault();
      const blocs = [...form.querySelectorAll('.gco-q')], vide = blocs.filter(b => !b.querySelector('input:checked'));
      if (vide.length) { form.querySelector('.gco-erreur').textContent = vide.length === 1 ? 'Il reste 1 question sans réponse.' : `Il reste ${vide.length} questions sans réponse.`; vide[0].scrollIntoView({ block: 'center' }); vide[0].querySelector('input').focus({ preventScroll: true }); return; }
      const bons = blocs.filter((b, i) => corriger(b, e.questions[i])).length, p = Math.round(bons / n * 100), ok = p >= F.SEUIL;
      s.scores[e.id] = Math.max(p, s.scores[e.id] || 0);
      if (ok) valider(e); else garder();
      if (ok && ex && !s.fini) { s.fini = new Date().toLocaleDateString('fr-FR'); garder(); }
      const note = zone.querySelector('.gco-note'); note.hidden = false; note.className = 'gco-note ' + (ok ? 'ok' : 'non');
      note.innerHTML = `<span class="gco-score mono">${p} %</span><div><strong>${ok ? (ex ? 'Bravo, vous avez réussi l\'examen' : 'Module validé') : 'Pas encore'}</strong><p>${bons} bonne${bons > 1 ? 's' : ''} réponse${bons > 1 ? 's' : ''} sur ${n}. ${ok ? 'Les explications sont sous chaque question.' : 'Lisez les explications, puis recommencez.'}</p></div>${ok ? suivant(k) : '<button type="button" class="btn btn-action">Recommencer</button>'}`;
      const enc = note.querySelector('button'); if (enc) enc.onclick = afficher;
      const mieux = zone.querySelector('.gco-consigne strong'); if (mieux) mieux.remove();
      form.querySelector('[type=submit]').remove(); form.querySelector('.gco-erreur').remove();
      zone.querySelector('.gco-plan nav').innerHTML = plan(k);
      const a = F.pct(id); zone.querySelector('.gco-haut .gco-barre span').style.width = a + '%'; zone.querySelector('.gco-haut .mono').textContent = a + ' %'; zone.querySelector('.gco-haut .gco-barre').setAttribute('aria-valuenow', a);
      zone.querySelector('.gco-pied').innerHTML = precedent(k) + (fait(e) ? suivant(k) : '');
      scrollTo({ top: 0 }); note.focus({ preventScroll: true });
    };
  };

  /* ---------- Badge et attestation ---------- */
  const badge = () => {
    const qui = document.createElement('span'); qui.textContent = (document.querySelector('.compte-qui strong') || {}).textContent || 'Membre PME-Online';
    cadre(-1, `<div class="gco-attest"><p class="gco-attest-sur">Académie PME-Online · attestation de suivi</p>${F.ecusson('', true)}<h1 class="titre" tabindex="-1">Badge « ${c.badge} »</h1><p class="gco-attest-qui">${qui.innerHTML}</p><p>a terminé le cours « ${c.nom} » le ${s.fini}, avec ${s.scores.examen} % à l'examen final.</p><p class="fictif">Maquette : attestation fictive, sans valeur de diplôme.</p></div><p class="gco-boutons gco-centre"><button type="button" class="btn btn-action" id="gco-partager">Partager mon badge</button><button type="button" class="btn btn-contour" id="gco-imprimer">Imprimer l'attestation</button></p>`,
      `<a class="btn btn-contour" href="#m1-1">Revoir le cours</a><a class="btn btn-contour" href="academie.html#parcours">Choisir un autre cours</a>`);
    document.getElementById('gco-partager').onclick = () => PMESocial.partager({ titre: `J'ai obtenu le badge « ${c.badge} » de l'Académie PME-Online`, url: 'cours.html?c=' + id });
    document.getElementById('gco-imprimer').onclick = () => print();
  };

  let premier = true;
  function afficher() {
    s = F.suivi(id);
    const h = location.hash.slice(1), k = trouver(h);
    if ((k >= 0 || h === 'badge') && c.modules && !F.membre()) { location.replace('connexion.html?retour=' + encodeURIComponent('cours.html?c=' + id + '#' + h)); return; }
    if (h === 'badge' && s.fini) badge();
    else if (k >= 0 && !ferme(etapes[k])) {
      s.ici = etapes[k].id; garder();
      etapes[k].genre === 'lecon' ? lecon(etapes[k], k) : quiz(etapes[k], k);
    } else if (h === 'contenu') return;
    else presentation();
    if (!premier) { scrollTo({ top: 0 }); const t = zone.querySelector('h1'); if (t) t.focus({ preventScroll: true }); }
    premier = false;
  }
  addEventListener('hashchange', afficher);
  afficher();
})();
