// Client-side behaviour of BrokerDashboard.jsx and AdminDashboard.jsx that has to stay in the browser:
// the listing form's dependent fields, room rows and picture previews, the notification bell, the
// confirm prompts and the chart tooltips. Every form still submits without it.
(function () {
  'use strict';

  // window.confirm() before a destructive action (React: handleDelete / admin hide).
  function initConfirms() {
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
      form.addEventListener('submit', function (event) {
        if (!window.confirm(form.getAttribute('data-confirm'))) event.preventDefault();
      });
    });
  }

  // handleQuickSearch(): an empty term does nothing.
  function initQuickSearch() {
    document.querySelectorAll('form[data-quick-search]').forEach(function (form) {
      form.addEventListener('submit', function (event) {
        var input = form.querySelector('input[name="q"]');
        if (!input.value.trim()) event.preventDefault();
        else input.value = input.value.trim();
      });
    });
  }

  // NotificationBell.jsx: toggles on click, closes on an outside click or Escape.
  function initNotificationBells() {
    document.querySelectorAll('[data-notif-bell]').forEach(function (bell) {
      var toggle = bell.querySelector('[data-notif-toggle]');
      var dropdown = bell.querySelector('[data-notif-dropdown]');
      function setOpen(open) {
        dropdown.hidden = !open;
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      }
      toggle.addEventListener('click', function () { setOpen(dropdown.hidden); });
      document.addEventListener('mousedown', function (event) {
        if (!bell.contains(event.target)) setOpen(false);
      });
      document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') setOpen(false);
      });
    });
  }

  // The fields of the listing form that depend on the category and the transaction.
  function initListingCategory(form) {
    var category = form.querySelector('[data-listing-category]');
    var transaction = form.querySelector('[data-listing-transaction]');
    if (!category || !transaction) return;
    function render() {
      var cat = category.value;
      var tx = transaction.value;
      form.querySelectorAll('[data-show-when]').forEach(function (field) {
        var rule = field.getAttribute('data-show-when');
        var visible = rule === 'tro' ? cat === 'tro'
          : rule === 'not-tro' ? cat !== 'tro'
          : rule === 'not-dat' ? cat !== 'dat'
          : rule === 'nha-rent' ? cat === 'nha' && tx === 'rent'
          : true;
        field.hidden = !visible;
      });
    }
    category.addEventListener('change', function () {
      // React: choosing "Trọ" forces the transaction to rent.
      if (category.value === 'tro') transaction.value = 'rent';
      render();
    });
    transaction.addEventListener('change', render);
  }

  // Room rows of a dãy trọ: add one, quick-add a numbered series, remove.
  function initRooms(form) {
    var box = form.querySelector('[data-rooms]');
    if (!box) return;
    var list = box.querySelector('[data-rooms-list]');
    var empty = box.querySelector('[data-rooms-empty]');
    var template = box.querySelector('[data-room-template]');

    function renumber() {
      var rows = list.querySelectorAll('[data-room-row]');
      rows.forEach(function (row, index) {
        row.querySelectorAll('[name^="rooms["]').forEach(function (input) {
          input.name = input.name.replace(/^rooms\[[^\]]*\]/, 'rooms[' + index + ']');
        });
        row.querySelector('[data-room-label]').setAttribute('aria-label', 'Tên phòng ' + (index + 1));
        row.querySelector('[data-room-price]').setAttribute('aria-label', 'Giá phòng ' + (index + 1));
        row.querySelector('[data-room-remove]').setAttribute('aria-label', 'Xóa phòng ' + (index + 1));
      });
      list.hidden = rows.length === 0;
      empty.hidden = rows.length > 0;
    }

    function addRoom(label, price) {
      var html = template.innerHTML.replace(/__INDEX__/g, '0').replace(/__NUMBER__/g, '1');
      var holder = document.createElement('div');
      holder.innerHTML = html.trim();
      var row = holder.firstElementChild;
      row.querySelector('[data-room-label]').value = label;
      row.querySelector('[data-room-price]').value = price;
      list.appendChild(row);
    }

    list.addEventListener('click', function (event) {
      var remove = event.target.closest('[data-room-remove]');
      if (!remove) return;
      remove.closest('[data-room-row]').remove();
      renumber();
    });
    box.querySelector('[data-room-add]').addEventListener('click', function () {
      addRoom('', '');
      renumber();
    });
    box.querySelector('[data-quick-add]').addEventListener('click', function () {
      var count = Math.max(1, Number(box.querySelector('[data-quick-count]').value) || 1);
      var prefix = box.querySelector('[data-quick-prefix]').value;
      var price = box.querySelector('[data-quick-price]').value;
      var start = list.querySelectorAll('[data-room-row]').length + 1;
      for (var i = 0; i < count; i += 1) {
        addRoom(prefix + String(start + i).padStart(2, '0'), price);
      }
      renumber();
    });
  }

  // extractGoogleMapsEmbedSrc() + isGoogleMapsEmbedUrl() of BrokerDashboard.jsx (ListingForm.php on the server).
  function extractEmbedSrc(input) {
    var match = String(input || '').match(/src=["']([^"']+)["']/i);
    if (!match) return null;
    try {
      var url = new URL(match[1]);
      var host = url.hostname.toLowerCase();
      if (url.protocol !== 'https:') return null;
      return host === 'google.com' || host.slice(-11) === '.google.com' ? url.href : null;
    } catch (ignored) {
      return null;
    }
  }

  function initMapEmbed(form) {
    var box = form.querySelector('[data-map-embed]');
    if (!box) return;
    var input = box.querySelector('[data-map-input]');
    var error = box.querySelector('[data-map-error-text]');
    var preview = box.querySelector('[data-map-preview]');
    input.addEventListener('input', function () {
      var src = extractEmbedSrc(input.value);
      error.hidden = !input.value.trim() || Boolean(src);
      preview.hidden = !src;
      if (src && preview.getAttribute('src') !== src) preview.setAttribute('src', src);
      if (!src) preview.removeAttribute('src');
    });
  }

  // Cover and avatar previews (URL.createObjectURL, as React did).
  function initFilePreviews() {
    document.querySelectorAll('input[type="file"][data-file-preview]').forEach(function (input) {
      var key = input.getAttribute('data-file-preview');
      var target = document.querySelector('[data-file-preview-target="' + key + '"]');
      var box = document.querySelector('[data-file-preview-box="' + key + '"]');
      var placeholder = document.querySelector('[data-file-preview-placeholder="' + key + '"]');
      input.addEventListener('change', function () {
        var file = input.files && input.files[0];
        if (!file || !target) return;
        target.src = URL.createObjectURL(file);
        target.hidden = false;
        if (box) box.hidden = false;
        if (placeholder) placeholder.hidden = true;
      });
    });
  }

  function initGalleryPreviews(form) {
    var input = form.querySelector('[data-gallery-input]');
    var grid = form.querySelector('[data-gallery-previews]');
    if (!input || !grid) return;
    input.addEventListener('change', function () {
      grid.innerHTML = '';
      Array.prototype.forEach.call(input.files || [], function (file, index) {
        var img = document.createElement('img');
        img.className = 'dashboard-gallery-thumb';
        img.src = URL.createObjectURL(file);
        img.alt = 'Ảnh bổ sung ' + (index + 1);
        img.width = 160;
        img.height = 120;
        grid.appendChild(img);
      });
      grid.hidden = grid.children.length === 0;
    });
  }

  function initListingForms() {
    document.querySelectorAll('form[data-listing-form]').forEach(function (form) {
      initListingCategory(form);
      initRooms(form);
      initMapEmbed(form);
      initGalleryPreviews(form);
    });
  }

  // TrendLineChart: the chart's ideal width (a CSS variable, as React set it) and the hover tooltip.
  function initTrendCharts() {
    document.querySelectorAll('[data-trend-chart]').forEach(function (chart) {
      chart.style.setProperty('--trend-chart-width', chart.getAttribute('data-trend-width') + 'px');
      var tooltip = chart.querySelector('[data-trend-tooltip]');
      var marker = chart.querySelector('[data-trend-marker]');
      var currentLabel = chart.getAttribute('data-current-label');
      var previousLabel = chart.getAttribute('data-previous-label');
      var active = null;

      function row(label, value, swatch) {
        var element = document.createElement('div');
        element.className = 'chart-tooltip-row';
        var key = document.createElement('span');
        key.className = 'chart-tooltip-key ' + swatch;
        var name = document.createElement('span');
        name.className = 'chart-tooltip-label';
        name.textContent = label;
        var amount = document.createElement('span');
        amount.className = 'chart-tooltip-value';
        amount.textContent = value;
        element.append(key, name, amount);
        return element;
      }

      function show(hit) {
        active = hit;
        tooltip.innerHTML = '';
        tooltip.appendChild(row(currentLabel, hit.getAttribute('data-current'), 'chart-swatch-primary'));
        if (previousLabel) tooltip.appendChild(row(previousLabel, hit.getAttribute('data-previous'), 'chart-swatch-secondary'));
        tooltip.style.setProperty('--tooltip-left', hit.getAttribute('data-left-pct') + '%');
        tooltip.style.setProperty('--tooltip-top', hit.getAttribute('data-top-pct') + '%');
        tooltip.hidden = false;
        var isLast = hit.getAttribute('data-is-last') === '1';
        marker.setAttribute('display', isLast ? 'none' : 'inline');
        if (!isLast) {
          marker.setAttribute('cx', hit.getAttribute('data-x'));
          marker.setAttribute('cy', hit.getAttribute('data-y'));
        }
      }

      function hide(hit) {
        if (active !== hit) return;
        active = null;
        tooltip.hidden = true;
        marker.setAttribute('display', 'none');
      }

      chart.querySelectorAll('.trend-line-hit').forEach(function (hit) {
        hit.addEventListener('mouseenter', function () { show(hit); });
        hit.addEventListener('focus', function () { show(hit); });
        hit.addEventListener('mouseleave', function () { hide(hit); });
        hit.addEventListener('blur', function () { hide(hit); });
      });
    });
  }

  initConfirms();
  initQuickSearch();
  initNotificationBells();
  initListingForms();
  initFilePreviews();
  initTrendCharts();
})();
