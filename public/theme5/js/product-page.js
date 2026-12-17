(function () {
  if (window.__theme5Pdp) return;
  window.__theme5Pdp = true;
  var root = document.querySelector('[data-pdp]');
  if (!root) return;

  var thumbs = document.getElementById('galleryThumbs');
  var main = document.getElementById('galleryMain');
  var image = document.getElementById('galleryImage');
  if (thumbs && image) {
    thumbs.addEventListener('click', function (event) {
      var button = event.target.closest('.gallery__thumb');
      if (!button) return;
      image.src = button.getAttribute('data-full');
      image.alt = button.getAttribute('data-alt') || '';
      thumbs.querySelectorAll('.gallery__thumb').forEach(function (thumb) {
        var active = thumb === button;
        thumb.classList.toggle('is-active', active);
        thumb.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
    });
    if (window.matchMedia('(hover: hover)').matches && main) {
      main.addEventListener('mousemove', function (event) {
        var box = main.getBoundingClientRect();
        var x = ((event.clientX - box.left) / box.width) * 100;
        var y = ((event.clientY - box.top) / box.height) * 100;
        image.style.transformOrigin = x + '% ' + y + '%';
        main.classList.add('is-zoomed');
      });
      main.addEventListener('mouseleave', function () {
        main.classList.remove('is-zoomed');
      });
    }
  }

  var group = document.getElementById('shadeOptions');
  if (group) {
    var buttons = group.querySelectorAll('.swatch');
    var select = function (button) {
      buttons.forEach(function (item) {
        var active = item === button;
        item.classList.toggle('is-active', active);
        item.setAttribute('aria-checked', active ? 'true' : 'false');
        item.tabIndex = active ? 0 : -1;
      });
    };
    if (buttons[0]) select(buttons[0]);
    group.addEventListener('click', function (event) {
      var button = event.target.closest('.swatch');
      if (button) select(button);
    });
  }

  var input = document.getElementById('qtyInput');
  var clamp = function (value) {
    var number = parseInt(value, 10);
    if (!number || number < 1) number = 1;
    if (number > 20) number = 20;
    return number;
  };
  if (input) {
    var minus = document.getElementById('qtyMinus');
    var plus = document.getElementById('qtyPlus');
    if (minus) minus.addEventListener('click', function () { input.value = clamp(Number(input.value) - 1); });
    if (plus) plus.addEventListener('click', function () { input.value = clamp(Number(input.value) + 1); });
    input.addEventListener('change', function () { input.value = clamp(input.value); });
  }

  var productId = root.getAttribute('data-product-id');
  var qty = function () { return input ? clamp(input.value) : 1; };
  var add = document.getElementById('addToCart');
  var buy = document.getElementById('buyNow');
  if (add) add.addEventListener('click', function () { window.addToCart(productId, qty(), false); });
  if (buy) buy.addEventListener('click', function () { window.addToCart(productId, qty(), true); });

  var tabs = Array.prototype.slice.call(document.querySelectorAll('.details__tab'));
  var activate = function (tab) {
    tabs.forEach(function (item) {
      var active = item === tab;
      item.classList.toggle('is-active', active);
      item.setAttribute('aria-selected', active ? 'true' : 'false');
      item.tabIndex = active ? 0 : -1;
      var panel = document.getElementById(item.getAttribute('aria-controls'));
      if (!panel) return;
      panel.hidden = !active;
      panel.classList.toggle('is-active', active);
    });
  };
  tabs.forEach(function (tab) {
    tab.addEventListener('click', function () { activate(tab); });
  });
  var start = document.querySelector('.details__tab.is-active') || tabs[0];
  if (start) activate(start);
  document.querySelectorAll('[data-open-tab="reviews"]').forEach(function (link) {
    link.addEventListener('click', function (event) {
      event.preventDefault();
      var tab = document.getElementById('tab-reviews');
      if (tab) {
        activate(tab);
        document.getElementById('details').scrollIntoView({ behavior: 'smooth' });
      }
    });
  });
  if (window.location.hash === '#reviews') {
    var reviewsTab = document.getElementById('tab-reviews');
    if (reviewsTab) activate(reviewsTab);
  }

  var dialog = document.getElementById('shadeChart');
  var openChart = document.querySelector('[data-shade-chart]');
  if (dialog && openChart && dialog.showModal) {
    openChart.addEventListener('click', function () { dialog.showModal(); });
    var close = dialog.querySelector('[data-chart-close]');
    if (close) close.addEventListener('click', function () { dialog.close(); });
    dialog.addEventListener('click', function (event) {
      if (event.target === dialog) dialog.close();
    });
  }
})();
