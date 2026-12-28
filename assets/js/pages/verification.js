const gveTabs = [...document.querySelectorAll('.gve-onglets [role="tab"]')];
function gveChoisir(t) {
  gveTabs.forEach(x => {
    const on = x === t;
    x.setAttribute("aria-selected", on); x.tabIndex = on ? 0 : -1;
    document.getElementById(x.getAttribute("aria-controls")).hidden = !on;
  });
}
gveTabs.forEach((t, i) => {
  t.addEventListener("click", () => gveChoisir(t));
  t.addEventListener("keydown", e => {
    const d = e.key === "ArrowRight" ? 1 : e.key === "ArrowLeft" ? -1 : 0;
    if (d) { const n = gveTabs[(i + d + gveTabs.length) % gveTabs.length]; n.focus(); gveChoisir(n); }
  });
});
