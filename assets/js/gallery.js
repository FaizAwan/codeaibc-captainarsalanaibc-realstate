/* assets/js/gallery.js — full-screen lightbox for property galleries and
   live preview for multi-photo uploads (property_form.php). */
(function () {
  'use strict';

  /* ---------------- Lightbox ---------------- */
  function openLightbox(images, start) {
    var lb = document.createElement('div');
    lb.className = 'lightbox';
    lb.setAttribute('role', 'dialog');
    lb.setAttribute('aria-label', 'Image viewer');
    lb.innerHTML =
      '<button class="lb-close" type="button" aria-label="Close viewer">&#10005;</button>' +
      '<button class="lb-prev" type="button" aria-label="Previous photo">&#8249;</button>' +
      '<figure><img class="lb-img" src="" alt="Property photograph">' +
      '<figcaption class="lb-counter"></figcaption></figure>' +
      '<button class="lb-next" type="button" aria-label="Next photo">&#8250;</button>';
    document.body.appendChild(lb);
    document.body.style.overflow = 'hidden';

    var img = lb.querySelector('.lb-img');
    var counter = lb.querySelector('.lb-counter');
    var i = start || 0;

    function show() { img.src = images[i]; counter.textContent = (i + 1) + ' / ' + images.length; }
    function move(d) { i = (i + d + images.length) % images.length; show(); }

    show();
    lb.querySelector('.lb-prev').addEventListener('click', function () { move(-1); });
    lb.querySelector('.lb-next').addEventListener('click', function () { move(1); });

    function close() {
      document.removeEventListener('keydown', onKey);
      lb.remove();
      document.body.style.overflow = '';
    }
    function onKey(e) {
      if (e.key === 'Escape') close();
      else if (e.key === 'ArrowLeft') move(-1);
      else if (e.key === 'ArrowRight') move(1);
    }
    document.addEventListener('keydown', onKey);
    lb.querySelector('.lb-close').addEventListener('click', close);
    lb.addEventListener('click', function (e) { if (e.target === lb) close(); });
  }

  document.querySelectorAll('[data-gallery]').forEach(function (gal) {
    var mainImg = gal.querySelector('.gallery-main img');
    var thumbImgs = Array.prototype.slice.call(gal.querySelectorAll('.thumbs img'));
    var sources = [];

    function srcOf(img) { return (img.currentSrc || img.src || '').split('?')[0]; }

    thumbImgs.forEach(function (t) {
      var s = srcOf(t);
      if (s && sources.indexOf(s) === -1) sources.push(s);
    });
    if (mainImg) {
      var m = srcOf(mainImg);
      if (m && sources.indexOf(m) === -1) sources.unshift(m);
    }
    if (!sources.length) return;

    function openFor(src) {
      var clean = (src || '').split('?')[0];
      var idx = sources.indexOf(clean);
      openLightbox(sources, idx === -1 ? 0 : idx);
    }

    var mainWrap = gal.querySelector('.gallery-main');
    if (mainWrap) {
      mainWrap.classList.add('is-zoomable');
      mainWrap.addEventListener('click', function () {
        openFor(mainImg ? srcOf(mainImg) : sources[0]);
      });
    }
    gal.querySelectorAll('.thumbs button').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var img = btn.querySelector('img');
        if (img) openFor(srcOf(img));
      });
    });
  });

  /* -------- Upload preview (property_form.php) -------- */
  var input = document.getElementById('photoInput');
  var preview = document.getElementById('photoPreview');
  if (input && preview) {
    var files = [];

    function syncInput() {
      var dt = new DataTransfer();
      files.forEach(function (f) { dt.items.add(f); });
      input.files = dt.files;
    }
    function render() {
      preview.innerHTML = '';
      if (!files.length) {
        var p = document.createElement('p');
        p.className = 'meta';
        p.textContent = 'No photos selected yet — choose a few high-resolution shots.';
        preview.appendChild(p);
        return;
      }
      files.forEach(function (f, idx) {
        var card = document.createElement('div');
        card.className = 'preview-card';
        var img = document.createElement('img');
        img.src = URL.createObjectURL(f);
        img.alt = 'Preview of ' + f.name;
        var cap = document.createElement('div');
        cap.className = 'preview-cap';
        var name = document.createElement('span');
        name.textContent = f.name.length > 22 ? f.name.slice(0, 20) + '…' : f.name;
        var del = document.createElement('button');
        del.type = 'button';
        del.className = 'preview-remove';
        del.textContent = 'Remove';
        del.addEventListener('click', function () {
          files.splice(idx, 1);
          syncInput();
          render();
        });
        cap.appendChild(name);
        cap.appendChild(del);
        card.appendChild(img);
        card.appendChild(cap);
        preview.appendChild(card);
      });
    }
    input.addEventListener('change', function () {
      Array.prototype.forEach.call(input.files, function (f) {
        var dup = files.some(function (x) { return x.name === f.name && x.size === f.size; });
        if (!dup) files.push(f);
      });
      syncInput();
      render();
    });
    render();
  }
})();