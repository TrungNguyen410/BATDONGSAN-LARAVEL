// Client-side behaviour that the React components did in the browser. Pages work without it; this
// adds the theme toggle, carousel and gallery navigation, and the live parts of the search filters.
(function () {
  'use strict';

  var THEME_KEY = 'travinh-theme';

  // hooks/useTheme.js + the header toggle button.
  function initThemeToggle() {
    var root = document.documentElement;
    document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
      function render() {
        var dark = root.getAttribute('data-theme') === 'dark';
        button.querySelector('[data-theme-icon="light"]').hidden = dark;
        button.querySelector('[data-theme-icon="dark"]').hidden = !dark;
        button.setAttribute('aria-label', dark ? 'Chuyển sang giao diện sáng' : 'Chuyển sang giao diện tối');
      }
      button.addEventListener('click', function () {
        var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
        root.setAttribute('data-theme', next);
        try { localStorage.setItem(THEME_KEY, next); } catch (ignored) { /* storage unavailable */ }
        render();
      });
      render();
    });
  }

  // PropertyCarousel.jsx: scroll one view per click, disable an arrow at either edge.
  function initCarousels() {
    document.querySelectorAll('[data-carousel]').forEach(function (carousel) {
      var track = carousel.querySelector('[data-carousel-track]');
      var prev = carousel.querySelector('[data-carousel-prev]');
      var next = carousel.querySelector('[data-carousel-next]');
      if (!track || !prev || !next) return;
      function update() {
        // No layout yet: keep both arrows usable rather than disabling them on a 0/0/0 reading.
        if (track.scrollWidth === 0) return;
        prev.disabled = !(track.scrollLeft > 1);
        next.disabled = !(track.scrollLeft + track.clientWidth < track.scrollWidth - 1);
      }
      prev.addEventListener('click', function () { track.scrollBy({ left: -track.clientWidth, behavior: 'smooth' }); });
      next.addEventListener('click', function () { track.scrollBy({ left: track.clientWidth, behavior: 'smooth' }); });
      track.addEventListener('scroll', update);
      update();
    });
  }

  // ImageGallery.jsx: previous/next buttons, thumbnails, counter and the arrow keys.
  function initGalleries() {
    document.querySelectorAll('[data-gallery]').forEach(function (gallery) {
      var images = JSON.parse(gallery.getAttribute('data-gallery-images') || '[]');
      if (images.length < 2) return;
      var main = gallery.querySelector('[data-gallery-main]');
      var counter = gallery.querySelector('[data-gallery-counter]');
      var thumbs = gallery.querySelectorAll('[data-gallery-thumb]');
      var index = 0;
      function show(nextIndex) {
        index = (nextIndex + images.length) % images.length;
        main.src = images[index];
        counter.textContent = (index + 1) + ' / ' + images.length;
        thumbs.forEach(function (thumb, i) { thumb.classList.toggle('is-active', i === index); });
      }
      gallery.querySelector('[data-gallery-prev]').addEventListener('click', function () { show(index - 1); });
      gallery.querySelector('[data-gallery-next]').addEventListener('click', function () { show(index + 1); });
      thumbs.forEach(function (thumb) {
        thumb.addEventListener('click', function () { show(Number(thumb.getAttribute('data-gallery-thumb'))); });
      });
      window.addEventListener('keydown', function (event) {
        if (event.key === 'ArrowLeft') show(index - 1);
        if (event.key === 'ArrowRight') show(index + 1);
      });
    });
  }

  // A price <select> holds "min-max"; the form submits the two hidden fields (updatePrice in SearchPage.jsx).
  function initPriceSelects() {
    document.querySelectorAll('[data-price-select]').forEach(function (select) {
      var group = select.parentElement;
      select.addEventListener('change', function () {
        var parts = select.value.split('-');
        group.querySelector('[data-price-min]').value = parts[0] || '';
        group.querySelector('[data-price-max]').value = parts[1] || '';
      });
    });
  }

  // SearchPage.jsx updateFilter(): changing the category resets the dependent filters, and the sidebar
  // shows the transaction tabs, house type, area and price brackets that fit the current choice.
  function initSearchFilters() {
    document.querySelectorAll('[data-search-filters]').forEach(function (form) {
      var groups = JSON.parse(form.getAttribute('data-price-groups'));
      var category = form.querySelector('[data-filter-category]');
      var transaction = form.querySelector('[data-filter-transaction]');
      var tabs = form.querySelector('[data-filter-tabs]');
      var houseType = form.querySelector('[data-filter-house-type]');
      var area = form.querySelector('[data-filter-area]');
      var priceSelect = form.querySelector('[data-price-select]');
      var priceLabel = form.querySelector('[data-filter-price-label]');
      var minPrice = form.querySelector('[data-price-min]');
      var maxPrice = form.querySelector('[data-price-max]');

      function render() {
        var cat = category.value;
        var tx = transaction.value;
        tabs.hidden = !(cat === 'nha' || cat === 'dat');
        tabs.querySelectorAll('[data-transaction]').forEach(function (tab) {
          tab.classList.toggle('is-active', tab.getAttribute('data-transaction') === tx);
        });
        houseType.hidden = !(cat === 'nha' && tx === 'rent');
        area.hidden = cat === 'tro';
        priceLabel.textContent = cat === 'tro' ? 'Giá trọ' : tx === 'rent' ? 'Giá thuê' : 'Giá bán';

        var options = cat === 'tro' ? groups.tro : tx === 'rent' ? groups.rent : groups.sale;
        var current = minPrice.value + '-' + maxPrice.value;
        priceSelect.innerHTML = '';
        options.forEach(function (option) {
          var element = document.createElement('option');
          element.value = option[1] + '-' + option[2];
          element.textContent = option[0];
          element.selected = element.value === current;
          priceSelect.appendChild(element);
        });
      }

      category.addEventListener('change', function () {
        var cat = category.value;
        transaction.value = cat === 'tro' ? 'rent' : cat === 'all' ? 'all' : 'sale';
        houseType.querySelector('select').value = 'all';
        minPrice.value = '';
        maxPrice.value = '';
        area.querySelectorAll('input').forEach(function (input) { input.value = ''; });
        render();
      });
      tabs.querySelectorAll('[data-transaction]').forEach(function (tab) {
        tab.addEventListener('click', function () {
          transaction.value = tab.getAttribute('data-transaction');
          render();
        });
      });
    });
  }

  // Inputs that apply as soon as they change (the React pages filter live).
  function initAutosubmit() {
    document.querySelectorAll('[data-autosubmit]').forEach(function (field) {
      field.addEventListener('change', function () { field.form.requestSubmit(); });
    });
  }

  // Leave empty and "all" values out of the URL, as the React pages built their query strings.
  function initCleanQuery() {
    document.querySelectorAll('form[data-clean-query]').forEach(function (form) {
      form.addEventListener('submit', function () {
        Array.prototype.forEach.call(form.elements, function (field) {
          if (field.name && (field.value === '' || field.value === 'all')) field.disabled = true;
        });
        // Re-enable after the browser has read the form, so going back shows the fields as they were.
        window.setTimeout(function () {
          Array.prototype.forEach.call(form.elements, function (field) { field.disabled = false; });
        }, 0);
      });
    });
  }

  // BookingForm.jsx: the submit button turns into "Đang gửi..." / "Đang xác minh..." while sending.
  function initBusyForms() {
    document.querySelectorAll('form[data-busy-form]').forEach(function (form) {
      form.addEventListener('submit', function (event) {
        var button = event.submitter;
        if (!button || !button.hasAttribute('data-busy-label')) return;
        button.textContent = button.getAttribute('data-busy-label');
        window.setTimeout(function () { button.disabled = true; }, 0);
      });
    });
  }

  // PropertyCard.jsx: an image that fails to load shows the "Chưa có ảnh" frame instead.
  function initImageFallbacks() {
    document.querySelectorAll('img[data-fallback-empty]').forEach(function (img) {
      function fallback() {
        img.hidden = true;
        var empty = img.nextElementSibling;
        if (empty) empty.hidden = false;
      }
      if (img.complete && img.naturalWidth === 0 && img.src) fallback();
      img.addEventListener('error', fallback);
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    initThemeToggle();
    initCarousels();
    initGalleries();
    initPriceSelects();
    initSearchFilters();
    initAutosubmit();
    initCleanQuery();
    initBusyForms();
    initImageFallbacks();
  });
})();
