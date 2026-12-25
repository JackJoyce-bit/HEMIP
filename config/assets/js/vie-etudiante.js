/* =============================================================
   Vie à HEMIP — filtres, recherche et visionneuse de photos
   ============================================================= */
(function () {
  'use strict';

  var grid = document.getElementById('activitiesGrid');
  if (!grid) { return; }

  var cards = Array.prototype.slice.call(grid.querySelectorAll('.vie-card'));
  var filters = Array.prototype.slice.call(document.querySelectorAll('.vie-filter'));
  var search = document.getElementById('activitySearch');
  var countEl = document.getElementById('activityCount');
  var countLabel = document.getElementById('activityCountLabel');
  var empty = document.getElementById('noResults');

  var current = 'all';

  /** Minuscules sans accents : « École » trouve « ecole ». */
  function normalise(texte) {
    return String(texte || '')
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .trim();
  }

  cards.forEach(function (card) {
    card.dataset.haystack = normalise(card.dataset.search);
  });

  function applyFilters() {
    var terme = normalise(search ? search.value : '');
    var visibles = 0;

    cards.forEach(function (card) {
      var okCategorie = current === 'all' || card.dataset.category === current;
      var okTexte = terme === '' || card.dataset.haystack.indexOf(terme) !== -1;
      var visible = okCategorie && okTexte;

      card.hidden = !visible;
      if (visible) {
        visibles += 1;
      } else {
        // Une vidéo en cours de lecture dans une carte masquée est mise en pause.
        var video = card.querySelector('video');
        if (video && !video.paused) { video.pause(); }
      }
    });

    countEl.textContent = String(visibles);
    countLabel.textContent = visibles > 1 ? 'activités' : 'activité';
    empty.hidden = visibles !== 0;
  }

  filters.forEach(function (bouton) {
    bouton.addEventListener('click', function () {
      current = bouton.dataset.filter;
      filters.forEach(function (b) {
        var actif = b === bouton;
        b.classList.toggle('is-active', actif);
        b.setAttribute('aria-pressed', actif ? 'true' : 'false');
      });
      applyFilters();
    });
  });

  if (search) {
    search.addEventListener('input', applyFilters);
  }

  applyFilters();

  /* -----------------------------------------------------------
     Visionneuse de photos
     ----------------------------------------------------------- */
  var box = document.getElementById('activityLightbox');
  var img = document.getElementById('lightboxImage');
  var title = document.getElementById('lightboxTitle');
  var counter = document.getElementById('lightboxCounter');
  var btnClose = document.getElementById('lightboxClose');
  var btnPrev = document.getElementById('lightboxPrev');
  var btnNext = document.getElementById('lightboxNext');

  if (!box || !img) { return; }

  var photos = [];
  var index = 0;
  var galleryTitle = '';

  function show() {
    var photo = photos[index];
    if (!photo) { return; }
    img.src = photo.src;
    img.alt = photo.alt;
    title.textContent = galleryTitle;
    counter.textContent = (index + 1) + ' / ' + photos.length;
    var plusieurs = photos.length > 1;
    btnPrev.hidden = !plusieurs;
    btnNext.hidden = !plusieurs;
  }

  function step(delta) {
    if (photos.length < 2) { return; }
    index = (index + delta + photos.length) % photos.length;
    show();
  }

  function open(gallery, start, card) {
    try {
      photos = JSON.parse(gallery.dataset.gallery || '[]');
    } catch (e) {
      photos = [];
    }
    if (!photos.length) { return; }
    index = Math.min(Math.max(start, 0), photos.length - 1);
    galleryTitle = card.dataset.title || '';
    show();
    document.documentElement.classList.add('vie-lock');
    if (typeof box.showModal === 'function') {
      box.showModal();
    } else {
      box.setAttribute('open', '');
    }
  }

  grid.addEventListener('click', function (event) {
    var photo = event.target.closest('.vie-photo');
    if (!photo) { return; }
    var gallery = photo.closest('.vie-gallery');
    var card = photo.closest('.vie-card');
    if (gallery && card) {
      open(gallery, parseInt(photo.dataset.index, 10) || 0, card);
    }
  });

  function close() {
    if (typeof box.close === 'function') {
      box.close();
    } else {
      box.removeAttribute('open');
      document.documentElement.classList.remove('vie-lock');
    }
  }

  btnClose.addEventListener('click', close);
  btnPrev.addEventListener('click', function () { step(-1); });
  btnNext.addEventListener('click', function () { step(1); });

  // Un clic sur le fond sombre ferme la visionneuse.
  box.addEventListener('click', function (event) {
    if (event.target === box) { close(); }
  });

  // « Échap » est géré par <dialog> ; la fermeture rend le défilement à la page.
  box.addEventListener('close', function () {
    document.documentElement.classList.remove('vie-lock');
    img.removeAttribute('src');
  });

  document.addEventListener('keydown', function (event) {
    if (!box.open) { return; }
    if (event.key === 'ArrowRight') { step(1); }
    if (event.key === 'ArrowLeft') { step(-1); }
  });
})();
