const giData = [
  { nom: "Atelier Morel SARL", siren: "123 456 789", siege: "14 rue de Gerland, 69007 Lyon", act: "Menuiserie et agencement" },
  { nom: "Morel Bâtiment SAS", siren: "987 654 321", siege: "3 cours Émile-Zola, 69100 Villeurbanne", act: "Maçonnerie générale" }
];
function giAller(n) {
  document.querySelectorAll(".gi-etape").forEach(e => e.hidden = e.dataset.etape != n);
  document.querySelectorAll(".gi-etapes li").forEach(li => {
    const p = +li.dataset.pas;
    li.toggleAttribute("data-fait", p < n);
    if (p === n) li.setAttribute("aria-current", "step"); else li.removeAttribute("aria-current");
  });
  document.getElementById("gi-jauge").style.width = (n / 3 * 100) + "%";
  document.getElementById("gi-titre").scrollIntoView({ block: "nearest" });
}
function giChercher() { document.getElementById("gi-resultats").hidden = false; }
document.querySelectorAll(".gi-res:not([disabled])").forEach(b => b.addEventListener("click", () => {
  const d = giData[b.dataset.choix];
  document.querySelectorAll(".gi-res").forEach(x => x.removeAttribute("aria-pressed"));
  b.setAttribute("aria-pressed", "true");
  document.getElementById("gi-recap-nom").textContent = d.nom;
  document.getElementById("gi-recap-siren").textContent = d.siren;
  document.getElementById("gi-recap-siege").textContent = d.siege;
  document.getElementById("gi-recap-act").textContent = d.act;
  document.getElementById("gi-recap").hidden = false;
  document.getElementById("gi-continuer").disabled = false;
}));
const giMdp = document.getElementById("gi-mdp"), giMdp2 = document.getElementById("gi-mdp2");
document.querySelectorAll(".gi-afficher").forEach(b => b.addEventListener("click", e => {
  const champ = document.getElementById(b.getAttribute("aria-controls"));
  const vis = champ.type === "password";
  champ.type = vis ? "text" : "password";
  b.textContent = vis ? "Masquer" : "Afficher";
  b.setAttribute("aria-pressed", vis);
}));
function giVerifierMdp() {
  const aide = document.getElementById("gi-mdp2-aide");
  if (!giMdp2.value) { giMdp2.setCustomValidity(""); aide.textContent = "Saisissez le même mot de passe une deuxième fois."; aide.removeAttribute("data-etat"); return; }
  const ok = giMdp2.value === giMdp.value;
  giMdp2.setCustomValidity(ok ? "" : "Les deux mots de passe ne sont pas identiques.");
  aide.textContent = ok ? "Les deux mots de passe sont identiques." : "Les deux mots de passe ne sont pas identiques.";
  aide.dataset.etat = ok ? "ok" : "erreur";
}
giMdp.addEventListener("input", giVerifierMdp);
giMdp2.addEventListener("input", giVerifierMdp);
function giType() { return document.querySelector('input[name="gi-type"]:checked').value; }
document.querySelectorAll('input[name="gi-type"]').forEach(r => r.addEventListener("change", () => {
  document.querySelector(".gi-pour-entreprise").hidden = giType() === "client";
  document.querySelector('.gi-etapes li[data-pas="2"]').hidden = giType() === "client";
}));
function giEtape1() {
  giVerifierMdp();
  const f = document.querySelector('.gi-etape[data-etape="1"]');
  if (!f.reportValidity()) return;
  giAller(giType() === "client" ? 3 : 2);
}
document.getElementById("gi-fin").addEventListener("click", e => {
  e.preventDefault();
  const prenom = document.getElementById("gi-prenom").value.trim() || "Nouveau", nom = document.getElementById("gi-nom").value.trim() || "membre";
  const ent = document.getElementById("gi-recap-nom").textContent.trim();
  try {
    localStorage.setItem("pme-profil", JSON.stringify({ type: giType(), nom: prenom + " " + nom, ini: (prenom[0] + nom[0]).toUpperCase(), role: giType() === "client" ? "Compte client" : (ent || "Mon entreprise") }));
  } catch (err) {}
  PME.connecter(giType(), true);
});
giMdp.addEventListener("input", () => {
  const v = giMdp.value, s = (v.length >= 12) + /[A-Z]/.test(v) + /\d/.test(v) + /[^\w]/.test(v);
  document.querySelector(".gi-solidite").dataset.niveau = v ? s : 0;
  document.getElementById("gi-solidite-txt").textContent = !v ? "Au moins 12 caractères." : ["Trop faible.", "Faible.", "Moyen.", "Solide.", "Très solide."][s];
});
giAller(1);
