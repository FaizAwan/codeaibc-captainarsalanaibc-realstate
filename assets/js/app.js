// Shared behaviour: mobile nav, property gallery, delete confirmations, form validation.
(function () {
  "use strict";

  // Mobile navigation toggle
  var toggle = document.querySelector(".nav-toggle");
  var nav = document.querySelector(".main-nav");
  if (toggle && nav) {
    toggle.addEventListener("click", function () {
      var open = nav.classList.toggle("open");
      toggle.setAttribute("aria-expanded", open ? "true" : "false");
    });
  }

  // Property photo gallery: thumbnails swap the main image
  var main = document.querySelector(".gallery-main");
  var thumbs = document.querySelectorAll(".thumbs button");
  thumbs.forEach(function (btn) {
    btn.addEventListener("click", function () {
      var img = btn.querySelector("img");
      if (!main || !img) return;
      main.src = img.src;
      main.alt = img.alt;
      thumbs.forEach(function (b) { b.setAttribute("aria-selected", "false"); });
      btn.setAttribute("aria-selected", "true");
    });
  });

  // Confirmation before any destructive action (forms with data-confirm)
  document.querySelectorAll("form[data-confirm]").forEach(function (form) {
    form.addEventListener("submit", function (e) {
      if (!window.confirm(form.getAttribute("data-confirm") || "Are you sure?")) {
        e.preventDefault();
      }
    });
  });

  // Inline validation: required fields and number inputs with min/max
  document.querySelectorAll("form.validate").forEach(function (form) {
    form.setAttribute("novalidate", "novalidate");
    form.addEventListener("submit", function (e) {
      var ok = true;
      form.querySelectorAll("[required]").forEach(function (input) {
        var field = input.closest(".field");
        var bad = !input.value.trim();
        if (field) field.classList.toggle("invalid", bad);
        if (bad) ok = false;
      });
      form.querySelectorAll("input[type=number]").forEach(function (input) {
        var field = input.closest(".field");
        var min = parseFloat(input.min), max = parseFloat(input.max), v = parseFloat(input.value);
        var bad = input.value !== "" && ((isNaN(min) || v >= min) === false || (isNaN(max) || v <= max) === false);
        if (field) field.classList.toggle("invalid", bad);
        if (bad) ok = false;
      });
      if (!ok) {
        e.preventDefault();
        var first = form.querySelector(".field.invalid input, .field.invalid select, .field.invalid textarea");
        if (first) first.focus();
      }
    });
  });

  // Toast helper (used by pages that pass a message via data-toast)
  var toastEl = document.querySelector("[data-toast]");
  if (toastEl) {
    var toast = document.createElement("div");
    toast.className = "toast";
    toast.setAttribute("role", "status");
    toast.textContent = toastEl.getAttribute("data-toast");
    document.body.appendChild(toast);
    requestAnimationFrame(function () { toast.classList.add("show"); });
    setTimeout(function () { toast.classList.remove("show"); }, 3500);
  }
})();