"use strict";
(function () {
  var $ = function (s) { return document.querySelector(s); };

  document.addEventListener("click", function (e) {
    var b = e.target.closest("[data-confirm]");
    if (b && !window.confirm(b.dataset.confirm)) e.preventDefault();
  });

  var form = $("#post-form");
  if (!form) return;
  var editor = $("#editor"), body = $("#body"), title = $("#title"), state = $("#save-state");
  var dirty = false, leaving = false;

  function touch() { dirty = true; state.textContent = "Modifications non enregistrées"; }
  if (form.dataset.dirty === "1") touch();

  form.addEventListener("input", touch);
  window.addEventListener("beforeunload", function (e) {
    if (dirty && !leaving) { e.preventDefault(); e.returnValue = ""; }
  });
  window.addEventListener("pageshow", function () { leaving = false; }); // retour arrière du navigateur

  /* ---------- Titre : hauteur ajustée, Entrée passe au texte ---------- */
  function fitTitle() { title.style.height = "auto"; title.style.height = title.scrollHeight + 1 + "px"; }
  title.addEventListener("input", fitTitle);
  title.addEventListener("keydown", function (e) { if (e.key === "Enter") { e.preventDefault(); editor.focus(); } });
  window.addEventListener("resize", fitTitle);
  fitTitle();
  if (document.fonts) document.fonts.ready.then(fitTitle);

  /* ---------- Session et enregistrement ---------- */
  function ping() {
    return fetch("ping.php", { cache: "no-store" }).then(function (r) {
      if (r.status === 401) throw new Error("expired");
      if (!r.ok) throw new Error("server");
      return r.json();
    }).then(function (d) {
      // Une connexion refaite dans un autre onglet change aussi le jeton
      document.querySelectorAll('input[name="csrf"]').forEach(function (i) { i.value = d.csrf; });
    });
  }
  setInterval(function () { ping().catch(function () {}); }, 5 * 60 * 1000);

  // La session est vérifiée avant l'envoi : un texte long n'est jamais perdu
  var checked = false, busy = false;
  form.addEventListener("submit", function (e) {
    body.value = editor.innerHTML;
    var btn = e.submitter;
    if (btn && btn.value === "preview") return;
    if (checked) { leaving = true; return; }
    e.preventDefault();
    if (busy) return; // double clic
    busy = true;
    state.textContent = "Enregistrement…";
    ping().then(function () {
      checked = true;
      form.requestSubmit(btn);
    }).catch(function (err) {
      state.textContent = "Non enregistré";
      window.alert(err.message === "expired"
        ? "Votre session a expiré. Gardez cette page ouverte, reconnectez-vous dans un autre onglet, puis revenez enregistrer ici."
        : "Le serveur ne répond pas. Votre texte est toujours là : vérifiez votre connexion, puis réessayez.");
    }).then(function () { checked = false; busy = false; });
  });

  /* ---------- Éditeur ---------- */
  document.execCommand("defaultParagraphSeparator", false, "p");
  document.execCommand("styleWithCSS", false, false);
  var saved = null;

  function selectionIn() {
    var s = window.getSelection();
    return s.rangeCount && editor.contains(s.getRangeAt(0).commonAncestorContainer) ? s.getRangeAt(0) : null;
  }
  function restore() {
    editor.focus();
    if (!saved) return;
    var s = window.getSelection();
    s.removeAllRanges(); s.addRange(saved);
  }
  function closest(sel) {
    var r = selectionIn(); if (!r) return null;
    var n = r.startContainer;
    if (n.nodeType === 1 && n.childNodes[r.startOffset]) n = n.childNodes[r.startOffset];
    var el = (n.nodeType === 1 ? n : n.parentElement).closest(sel);
    return el && el !== editor && editor.contains(el) ? el : null;
  }
  editor.addEventListener("focus", function () {
    if (!editor.firstChild) document.execCommand("formatBlock", false, "p");
  });

  function run(cmd) {
    if (cmd === "link") return openLink();
    if (cmd === "image") return openImage();
    editor.focus();
    if (/^(h2|h3|p|blockquote)$/.test(cmd)) {
      document.execCommand("formatBlock", false, cmd !== "p" && closest(cmd) ? "p" : cmd);
    } else {
      document.execCommand(cmd, false, null);
    }
    marks();
  }
  function marks() {
    if (!selectionIn()) return;
    document.querySelectorAll("[data-cmd]").forEach(function (b) {
      var c = b.dataset.cmd, on;
      if (/^(h2|h3|blockquote)$/.test(c)) on = !!closest(c);
      else if (c === "link") on = !!closest("a");
      else if (/^(bold|italic|insert)/.test(c)) on = document.queryCommandState(c);
      else return;
      b.setAttribute("aria-pressed", String(on));
    });
  }
  document.addEventListener("selectionchange", marks);
  var bar = $(".toolbar");
  bar.addEventListener("mousedown", function (e) { if (e.target.closest("button")) e.preventDefault(); }); // garde la sélection
  bar.addEventListener("click", function (e) { var b = e.target.closest("[data-cmd]"); if (b) run(b.dataset.cmd); });

  // Collage : le texte seul, découpé en paragraphes (sans la mise en forme de Word)
  editor.addEventListener("paste", function (e) {
    e.preventDefault();
    var text = e.clipboardData.getData("text/plain").replace(/\r\n?/g, "\n");
    if (!text) return;
    if (text.trim().indexOf("\n") < 0) { document.execCommand("insertText", false, text.replace(/\n/g, "")); return; }
    var div = document.createElement("div");
    text.split(/\n+/).forEach(function (line) {
      if (!line.trim()) return;
      var p = document.createElement("p"); p.textContent = line.trim(); div.appendChild(p);
    });
    document.execCommand("insertHTML", false, div.innerHTML);
  });
  editor.addEventListener("drop", function (e) { e.preventDefault(); });

  document.querySelectorAll("[data-close]").forEach(function (b) {
    b.addEventListener("click", function () { b.closest("dialog").close("cancel"); });
  });

  /* ---------- Lien ---------- */
  var linkDialog = $("#link-dialog"), linkUrl = $("#link-url"), currentLink = null;
  function openLink() {
    saved = selectionIn() && selectionIn().cloneRange();
    currentLink = closest("a");
    linkUrl.value = currentLink ? currentLink.getAttribute("href") : "";
    $("#link-remove").hidden = !currentLink;
    $("#link-msg").textContent = "";
    linkDialog.returnValue = "";
    linkDialog.showModal();
  }
  function normalizeUrl(v) {
    v = v.trim();
    if (/^[^\s@\/:]+@[^\s@\/]+\.[^\s@\/]+$/.test(v)) return "mailto:" + v;
    if (!/^[a-z][a-z0-9+.-]*:/i.test(v) && /^[^\s\/]+\.[^\s]+$/.test(v)) v = "https://" + v;
    return /^(https?:\/\/[^\s]+|mailto:[^\s]+|tel:[+\d\s().-]+)$/i.test(v) ? v : "";
  }
  linkDialog.querySelector("form").addEventListener("submit", function (e) {
    if (e.submitter && e.submitter.value === "remove") return;
    if (!normalizeUrl(linkUrl.value)) {
      e.preventDefault();
      $("#link-msg").textContent = "Cette adresse n'est pas valide. Exemple : https://unfccc.int";
    }
  });
  linkDialog.addEventListener("close", function () {
    var v = linkDialog.returnValue;
    restore();
    if (v !== "ok" && v !== "remove") return;
    if (currentLink) {
      var r = document.createRange(); r.selectNodeContents(currentLink);
      var s = window.getSelection(); s.removeAllRanges(); s.addRange(r);
    }
    if (v === "remove") { document.execCommand("unlink"); return; }
    var url = normalizeUrl(linkUrl.value);
    if (window.getSelection().isCollapsed) { // rien de sélectionné : l'adresse sert de texte
      var a = document.createElement("a"); a.href = url; a.textContent = url.replace(/^(https?:\/\/|mailto:|tel:)/i, "");
      document.execCommand("insertHTML", false, a.outerHTML);
    } else {
      document.execCommand("createLink", false, url);
    }
  });

  /* ---------- Images ---------- */
  /* Les photos lourdes sont réduites dans le navigateur avant l'envoi : en ligne (Vercel),
     un envoi ne peut pas dépasser 4,5 Mo. Le serveur les redessine ensuite à 1600 px. */
  var SEND_MAX = 3 * 1024 * 1024;
  function shrink(file) {
    if (file.size <= SEND_MAX || !window.createImageBitmap) return Promise.resolve(file);
    return createImageBitmap(file, { imageOrientation: "from-image" }).then(function (bmp) {
      var ratio = Math.min(1, 2000 / Math.max(bmp.width, bmp.height));
      var canvas = document.createElement("canvas");
      canvas.width = Math.round(bmp.width * ratio);
      canvas.height = Math.round(bmp.height * ratio);
      canvas.getContext("2d").drawImage(bmp, 0, 0, canvas.width, canvas.height);
      var type = file.type === "image/jpeg" ? "image/jpeg" : "image/webp"; // WebP garde la transparence des PNG
      return new Promise(function (resolve) {
        canvas.toBlob(function (blob) {
          if (!blob || (blob.type !== "image/jpeg" && blob.type !== "image/webp")) {
            canvas.toBlob(function (jpg) { resolve(jpg || file); }, "image/jpeg", 0.88); // navigateur sans WebP
          } else {
            resolve(blob);
          }
        }, type, 0.88);
      });
    }).catch(function () { return file; });
  }

  function upload(file) {
    if (file.size > 15 * 1024 * 1024) return Promise.reject(new Error("Cette image est trop lourde (15 Mo au maximum)."));
    return shrink(file).then(send);
  }

  function send(file) {
    var data = new FormData();
    data.append("csrf", form.elements.csrf.value);
    data.append("image", file, file.name || "image");
    return fetch("upload.php", { method: "POST", body: data }).catch(function () {
      throw new Error("Le serveur ne répond pas. Vérifiez votre connexion, puis réessayez.");
    }).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (d) {
        if (!r.ok || !d.path) throw new Error(d.error || "L'image n'a pas pu être envoyée.");
        return d.path;
      });
    });
  }

  var imageDialog = $("#image-dialog"), imageMsg = $("#image-msg"), imageOk = $("#image-ok"), opening = 0;
  function openImage() {
    saved = selectionIn() && selectionIn().cloneRange();
    imageDialog.querySelector("form").reset();
    imageMsg.textContent = ""; imageOk.disabled = false; imageOk.textContent = "Insérer";
    imageDialog.showModal();
  }
  imageDialog.querySelector("form").addEventListener("submit", function (e) {
    e.preventDefault();
    var file = $("#image-file").files[0], id = opening;
    if (!file) { imageMsg.textContent = "Choisissez d'abord une image."; return; }
    imageMsg.textContent = ""; imageOk.disabled = true; imageOk.textContent = "Envoi…";
    upload(file).then(function (path) {
      if (id !== opening) return; // annulé entre-temps
      insertFigure(path, $("#image-alt").value.trim(), $("#image-caption").value.trim());
      imageDialog.close("ok");
    }).catch(function (err) {
      if (id !== opening) return;
      imageMsg.textContent = err.message; imageOk.disabled = false; imageOk.textContent = "Insérer";
    });
  });
  imageDialog.addEventListener("close", function () { opening++; restore(); });

  function insertFigure(path, alt, caption) {
    var fig = document.createElement("figure"), img = document.createElement("img");
    img.src = "../" + path; img.alt = alt; fig.appendChild(img);
    if (caption) { var c = document.createElement("figcaption"); c.textContent = caption; fig.appendChild(c); }
    // L'image se place après le paragraphe où se trouve le curseur, sinon à la fin
    var block = saved && saved.startContainer;
    if (block === editor) block = editor.childNodes[Math.max(0, saved.startOffset - 1)] || null;
    while (block && block.parentNode !== editor) block = block.parentNode;
    if (block) block.after(fig); else editor.appendChild(fig);
    var next = fig.nextElementSibling;
    if (!next) { next = document.createElement("p"); next.appendChild(document.createElement("br")); fig.after(next); }
    saved = document.createRange(); saved.setStart(next, 0); saved.collapse(true);
    touch();
  }

  var cover = $("#cover"), coverImg = $("#cover-img"), coverFile = $("#cover-file"), coverMsg = $("#cover-msg");
  function setCover(path) {
    cover.value = path;
    if (path) coverImg.src = "../" + path; else coverImg.removeAttribute("src");
    coverImg.hidden = $("#cover-remove").hidden = $("#cover-alt-row").hidden = !path;
    form.elements.cover_alt.value = "";
    touch();
  }
  coverFile.addEventListener("change", function () {
    var file = coverFile.files[0]; if (!file) return;
    coverMsg.textContent = "Envoi de l'image…"; coverFile.disabled = true;
    coverFile.parentNode.classList.add("is-busy");
    upload(file).then(function (p) { setCover(p); coverMsg.textContent = ""; })
      .catch(function (err) { coverMsg.textContent = err.message; })
      .then(function () { coverFile.disabled = false; coverFile.value = ""; coverFile.parentNode.classList.remove("is-busy"); });
  });
  $("#cover-remove").addEventListener("click", function () { setCover(""); });
})();
