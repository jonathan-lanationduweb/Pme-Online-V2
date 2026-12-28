PMEOutils.pourCompte(); // ne garde que les notifications du compte connecté
const gnoItems = [...document.querySelectorAll(".gno-item")];
function gnoCompter() { document.getElementById("gno-nonlues").textContent = document.querySelectorAll(".gno-item[data-nonlu]").length; }
document.querySelectorAll(".gno-filtres .puce").forEach(b => b.addEventListener("click", () => {
  document.querySelectorAll(".gno-filtres .puce").forEach(x => x.setAttribute("aria-pressed", x === b));
  const f = b.dataset.filtre;
  gnoItems.forEach(i => i.hidden = f !== "tout" && i.dataset.type !== f);
  document.querySelectorAll(".gno-groupe").forEach(g => g.hidden = !g.querySelector(".gno-item:not([hidden])"));
  document.getElementById("gno-vide").hidden = gnoItems.some(i => !i.hidden);
}));
document.getElementById("gno-tout-lu").addEventListener("click", () => { gnoItems.forEach(i => i.removeAttribute("data-nonlu")); gnoCompter(); });
gnoItems.forEach(i => i.addEventListener("click", e => {
  if (e.target.closest("[data-ignorer]")) { i.remove(); gnoItems.splice(gnoItems.indexOf(i), 1); }
  else i.removeAttribute("data-nonlu");
  gnoCompter();
}));
gnoCompter();
