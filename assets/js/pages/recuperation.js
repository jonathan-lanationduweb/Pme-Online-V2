function greSuivant(n) {
  document.getElementById("gre-pas-" + n).dataset.etat = "fait";
  const s = document.getElementById("gre-pas-" + (n + 1));
  s.dataset.etat = "actif";
  s.querySelector("input, button, a")?.focus();
}
if (location.hash === "#gre-assistee") document.querySelectorAll(".gre-option")[1].open = true;
function greDemande(f) {
  f.querySelector('[type="submit"]').outerHTML = '<p class="gre-recu" role="status">Demande reçue. Nous vous répondrons sous 72 heures.</p>';
}
{
  const a = document.getElementById("gre-mdp1"), b = document.getElementById("gre-mdp2");
  const pareil = () => b.setCustomValidity(b.value && a.value !== b.value ? "Les deux mots de passe sont différents." : "");
  a.addEventListener("input", pareil); b.addEventListener("input", pareil);
}
