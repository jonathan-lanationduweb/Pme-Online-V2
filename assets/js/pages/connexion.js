/* Identifiants des deux comptes démo (valeurs de test, voir outils/COMPTES-DEMO.md) */
const DEMO = {
  entreprise: ["claire.morel@atelier-morel.example", "Demo-Entreprise-2026"],
  client: ["julien.roux@client.example", "Demo-Client-2026"]
};
const gcoMdp = document.getElementById("gco-mdp");
document.querySelector(".gco-afficher").addEventListener("click", e => {
  const vis = gcoMdp.type === "password";
  gcoMdp.type = vis ? "text" : "password";
  e.currentTarget.textContent = vis ? "Masquer" : "Afficher";
  e.currentTarget.setAttribute("aria-pressed", vis);
});
document.getElementById("gco-form").addEventListener("submit", e => {
  e.preventDefault();
  const m = document.getElementById("gco-mail").value, c = gcoMdp.value;
  if (!m || !c) {
    document.getElementById("gco-erreur").hidden = false;
    const carte = document.querySelector(".gco-carte");
    carte.classList.remove("gco-secoue"); void carte.offsetWidth; carte.classList.add("gco-secoue");
    return;
  }
  const t = Object.keys(DEMO).find(k => DEMO[k][0] === m.trim().toLowerCase() && DEMO[k][1] === c);
  if (!t) {
    document.getElementById("gco-erreur").hidden = false;
    return;
  }
  PME.connecter(t);
});
document.querySelectorAll("[data-demo]").forEach(b => b.addEventListener("click", () => PME.connecter(b.dataset.demo)));
