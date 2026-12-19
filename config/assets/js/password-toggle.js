/* Bouton « œil » : afficher ou masquer le mot de passe saisi, pour repérer une faute de frappe.
   S'applique à tous les champs type="password" de la page, sans modifier leur balisage. */
(function () {
  "use strict";

  var SIZE = 36;
  var EYE = '<svg class="pw-on" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>';
  var EYE_OFF = '<svg class="pw-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.9 17.9A10.4 10.4 0 0 1 12 19C5.6 19 2 12 2 12a18 18 0 0 1 4.1-5.1M9.9 5.2A9.7 9.7 0 0 1 12 5c6.4 0 10 7 10 7a18 18 0 0 1-2.2 3.2"/><path d="M14.1 14.1a3 3 0 1 1-4.2-4.2"/><path d="M2 2l20 20"/></svg>';

  var css = ".pw-toggle{position:absolute;z-index:3;width:" + SIZE + "px;height:" + SIZE + "px;display:grid;place-items:center;padding:0;border:0;border-radius:50%;background:transparent;color:inherit;opacity:.65;cursor:pointer;transition:opacity .2s ease,background-color .2s ease}" +
    ".pw-toggle:hover{opacity:1;background:rgba(127,127,127,.18)}" +
    ".pw-toggle:focus-visible{opacity:1;outline:2px solid #23a8eb;outline-offset:2px}" +
    ".pw-toggle svg{width:20px;height:20px;pointer-events:none}" +
    ".pw-toggle .pw-off{display:none}" +
    ".pw-toggle[aria-pressed=true] .pw-on{display:none}" +
    ".pw-toggle[aria-pressed=true] .pw-off{display:block}" +
    "@media (pointer:coarse){.pw-toggle{width:44px;height:44px}}";

  function init() {
    var style = document.createElement("style");
    style.textContent = css;
    document.head.appendChild(style);
    document.querySelectorAll('input[type="password"]').forEach(enhance);
  }

  function enhance(input) {
    var parent = input.parentElement;
    if (!parent || input.dataset.pwToggle) return;
    input.dataset.pwToggle = "1";
    if (getComputedStyle(parent).position === "static") parent.style.position = "relative";

    var button = document.createElement("button");
    button.type = "button";
    button.className = "pw-toggle";
    button.setAttribute("aria-pressed", "false");
    button.setAttribute("aria-label", "Afficher le mot de passe");
    button.innerHTML = EYE + EYE_OFF;
    parent.appendChild(button); /* en fin de bloc : les sélecteurs « input + label » restent valides */

    function place() {
      var w = input.offsetWidth;
      var h = button.offsetHeight || SIZE;
      button.style.display = w ? "" : "none";
      if (!w) return;
      button.style.top = input.offsetTop + (input.offsetHeight - h) / 2 + "px";
      button.style.left = input.offsetLeft + w - button.offsetWidth - 6 + "px";
      var pad = parseFloat(getComputedStyle(input).paddingRight) || 0;
      var need = button.offsetWidth + 12;
      if (pad < need) input.style.paddingRight = need + "px";
    }

    function set(visible) {
      input.type = visible ? "text" : "password";
      button.setAttribute("aria-pressed", visible ? "true" : "false");
      button.setAttribute("aria-label", visible ? "Masquer le mot de passe" : "Afficher le mot de passe");
    }

    button.addEventListener("click", function () {
      var pos = input.selectionStart;
      set(input.type === "password");
      input.focus();
      try { input.setSelectionRange(pos, pos); } catch (e) { /* ignoré */ }
    });
    if (input.form) input.form.addEventListener("submit", function () { set(false); });
    window.addEventListener("pagehide", function () { set(false); });

    place();
    if ("ResizeObserver" in window) {
      var ro = new ResizeObserver(place);
      ro.observe(input);
      ro.observe(parent);
    }
    window.addEventListener("resize", place);
    window.addEventListener("load", place);
  }

  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", init);
  else init();
})();
