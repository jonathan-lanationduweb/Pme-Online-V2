const gprForm = document.getElementById("gpr-form");
function gprMaj() {
  gprForm.querySelectorAll("[data-cible]").forEach(c => {
    const k = c.dataset.cible, v = c.value.trim();
    document.querySelectorAll(`[data-apercu="${k}"]`).forEach(e => e.textContent = v);
    const si = document.querySelector(`[data-si="${k}"]`); if (si) si.hidden = !v;
  });
  const ul = document.querySelector('[data-apercu="services"]');
  ul.replaceChildren(...[...document.querySelectorAll("#gpr-liste-services input")].filter(i => i.value.trim()).map(i => {
    const li = document.createElement("li"); li.textContent = i.value.trim(); return li;
  }));
  document.getElementById("gpr-desc-n").textContent = document.getElementById("gpr-desc").value.length;
}
gprForm.addEventListener("input", gprMaj);
gprForm.addEventListener("click", e => {
  const b = e.target.closest(".gpr-retirer"); if (b) { b.parentElement.remove(); gprMaj(); }
});
document.getElementById("gpr-ajout").addEventListener("click", () => {
  const ul = document.getElementById("gpr-liste-services"), n = ul.children.length + 1;
  const li = document.createElement("li");
  li.innerHTML = `<input class="saisie" placeholder="Nouveau service" aria-label="Service ${n}"><button type="button" class="gpr-retirer" aria-label="Retirer"><svg><use href="#i-croix"/></svg></button>`;
  ul.append(li); li.querySelector("input").focus();
});
document.getElementById("gpr-enreg").addEventListener("click", () => {
  if (!gprForm.reportValidity()) return;
  const t = document.getElementById("gpr-toast"); t.hidden = false; setTimeout(() => t.hidden = true, 3500);
});
gprMaj();
