(function () {
  function initFilters() {
    document.querySelectorAll('[data-filter]').forEach(function (button) {
      button.addEventListener('click', function () {
        var filter = button.getAttribute('data-filter') || 'all';
        document.querySelectorAll('[data-filter]').forEach(function (item) {
          var active = item.getAttribute('data-filter') === filter;
          item.classList.toggle('is-active', active);
          item.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
        document.querySelectorAll('#featuredGrid [data-kind]').forEach(function (card) {
          var kind = card.getAttribute('data-kind') || '';
          card.hidden = filter !== 'all' && kind !== filter;
        });
      });
    });
  }

  function initSliders() {
    document.querySelectorAll('[data-slider]').forEach(function (track) {
      var id = track.getAttribute('data-slider');
      if (!id) return;

      var prev = document.querySelector('[data-slider-prev="' + id + '"]');
      var next = document.querySelector('[data-slider-next="' + id + '"]');
      var scroller = track.querySelector('.product-grid--slider, .brands--slider') || track;

      var step = function () {
        var first = scroller.querySelector('li, article, .card');
        if (!first) return Math.max(240, Math.floor(scroller.clientWidth * 0.8));
        var style = window.getComputedStyle(scroller);
        var gap = parseFloat(style.columnGap || style.gap || '0') || 0;
        return first.getBoundingClientRect().width + gap;
      };

      var scrollByDir = function (dir) {
        scroller.scrollBy({ left: dir * step(), behavior: 'smooth' });
      };

      if (prev) prev.addEventListener('click', function () { scrollByDir(-1); });
      if (next) next.addEventListener('click', function () { scrollByDir(1); });
    });
  }

  window.addToCart = function (productId, qty, buyNow) {
    qty = qty || 1;
    var token = document.querySelector('meta[name="csrf-token"]');
    fetch('/cart/add', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': token ? token.getAttribute('content') : ''
      },
      body: JSON.stringify({ id: productId, qty: qty })
    }).then(function (response) {
      return response.json().then(function (data) {
        return { ok: response.ok, data: data };
      });
    }).then(function (result) {
      var qtyNow = result.data && result.data.qty;
      if (qtyNow != null) {
        document.querySelectorAll('[data-cart-count]').forEach(function (node) {
          node.textContent = qtyNow;
        });
      }
      if (buyNow && result.ok) {
        window.location.href = '/checkout';
      }
    }).catch(function () {});
  };

  initFilters();
  initSliders();
})();
