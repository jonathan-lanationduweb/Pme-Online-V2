const gpaTabs = [...document.querySelectorAll('.gpa-onglets [role="tab"]')];
function gpaChoisir(t, focus) {
  gpaTabs.forEach(x => {
    const on = x === t;
    x.setAttribute("aria-selected", on); x.tabIndex = on ? 0 : -1;
    document.getElementById(x.getAttribute("aria-controls")).hidden = !on;
  });
  if (focus) t.focus();
  history.replaceState(null, "", "#" + t.getAttribute("aria-controls").slice(4));
}
gpaTabs.forEach((t, i) => {
  t.addEventListener("click", () => gpaChoisir(t));
  t.addEventListener("keydown", e => {
    const d = ["ArrowDown", "ArrowRight"].includes(e.key) ? 1 : ["ArrowUp", "ArrowLeft"].includes(e.key) ? -1 : 0;
    if (d) { e.preventDefault(); gpaChoisir(gpaTabs[(i + d + gpaTabs.length) % gpaTabs.length], true); }
  });
});
const gpaDepart = gpaTabs.find(t => "#gpa-" + location.hash.slice(1) === "#" + t.getAttribute("aria-controls"));
if (gpaDepart) gpaChoisir(gpaDepart);
document.querySelectorAll(".gpa-enreg").forEach(b => b.addEventListener("click", () => {
  const t = document.getElementById("gpa-toast"); t.hidden = false; setTimeout(() => t.hidden = true, 3500);
}));
document.getElementById("gpa-sup1").addEventListener("click", () => document.getElementById("gpa-confirmer").hidden = false);
