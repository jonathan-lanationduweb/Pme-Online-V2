function greSuivant(n) {
  document.getElementById("gre-pas-" + n).dataset.etat = "fait";
  const s = document.getElementById("gre-pas-" + (n + 1));
  s.dataset.etat = "actif";
  s.querySelector("input, button, a")?.focus();
}
if (location.hash === "#gre-assistee") document.querySelectorAll(".gre-option")[1].open = true;
