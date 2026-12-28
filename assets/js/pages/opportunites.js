document.getElementById("gop-alerte-ajout").addEventListener("click", function () {
  var li = document.createElement("li");
  li.innerHTML = '<label><span><strong>Nouvelle alerte</strong><small>Métier et zone à préciser</small></span><input type="checkbox" role="switch" checked></label>';
  document.querySelector(".gop-alertes ul").appendChild(li);
  li.querySelector("input").focus();
});
