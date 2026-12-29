PMEOutils.pourCompte(); // ne garde que les notifications du compte connecté
const gnoItems = [...document.querySelectorAll(".gno-item")];
/* Une notification lue ici l'est aussi dans la cloche, et inversement ; l'état reste au rechargement */
function gnoSync() { gnoItems.forEach(i => { if (i.dataset.id && PME.estLu(i.dataset.id)) i.removeAttribute("data-nonlu"); }); gnoCompter(); }
function gnoLire(liste) {
  const ids = liste.filter(i => i.dataset.id && i.hasAttribute("data-nonlu")).map(i => i.dataset.id);
  liste.forEach(i => i.removeAttribute("data-nonlu"));
  if (ids.length) PME.marquerLus(ids);
  gnoCompter();
}
function gnoCompter() { document.getElementById("gno-nonlues").textContent = document.querySelectorAll(".gno-item[data-nonlu]").length; }
document.querySelectorAll(".gno-filtres .puce").forEach(b => b.addEventListener("click", () => {
  document.querySelectorAll(".gno-filtres .puce").forEach(x => x.setAttribute("aria-pressed", x === b));
  const f = b.dataset.filtre;
  gnoItems.forEach(i => i.hidden = f !== "tout" && i.dataset.type !== f);
  document.querySelectorAll(".gno-groupe").forEach(g => g.hidden = !g.querySelector(".gno-item:not([hidden])"));
  document.getElementById("gno-vide").hidden = gnoItems.some(i => !i.hidden);
}));
document.getElementById("gno-tout-lu").addEventListener("click", () => gnoLire(gnoItems));
gnoItems.forEach(i => i.addEventListener("click", e => {
  if (e.target.closest("[data-ignorer]")) { i.remove(); gnoItems.splice(gnoItems.indexOf(i), 1); gnoCompter(); }
  else gnoLire([i]);
}));
document.addEventListener("pme-lu", gnoSync);
gnoSync();
