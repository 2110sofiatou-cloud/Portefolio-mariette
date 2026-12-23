/* Blog : barre de progression de lecture et bouton « Copier le lien ». Aucune dépendance. */
(function () {
  var bar = document.querySelector(".read-progress span");
  var body = document.querySelector(".post-body");
  if (bar && body) {
    var ticking = false;
    var update = function () {
      ticking = false;
      var r = body.getBoundingClientRect();
      var total = r.height - window.innerHeight * 0.6;
      var done = total > 0 ? Math.min(1, Math.max(0, -r.top / total)) : 1;
      bar.style.transform = "scaleX(" + done + ")";
    };
    var onScroll = function () { if (!ticking) { ticking = true; requestAnimationFrame(update); } };
    window.addEventListener("scroll", onScroll, { passive: true });
    window.addEventListener("resize", onScroll);
    update();
  }

  var copy = document.querySelector(".copy-link");
  if (copy && navigator.clipboard) {
    copy.hidden = false; // affiché seulement si le navigateur sait copier
    var status = document.querySelector(".copy-status");
    copy.addEventListener("click", function () {
      navigator.clipboard.writeText(copy.getAttribute("data-url")).then(function () {
        status.textContent = "Lien copié.";
        setTimeout(function () { status.textContent = ""; }, 2500);
      }, function () { status.textContent = "Copie impossible : copiez l'adresse dans la barre du navigateur."; });
    });
  }
})();
