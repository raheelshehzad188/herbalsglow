/* ==========================================================================
   Nest & Nook — behaviour
   Only the things CSS genuinely cannot do:
     1. mobile nav drawer
     2. expanding header search
     3. testimonial dots
     4. cart counter (in-memory)
     5. scroll reveal
     6. filter drawer (shop / category)
     7. grid <-> list toggle
     8. product gallery thumbnails
     9. product tabs
    10. quantity steppers + live cart totals
    11. wishlist hearts
    12. product rail arrows (home-2)
   ========================================================================== */
(function () {
  'use strict';

  document.documentElement.classList.add('js');

  var $  = function (sel, ctx) { return (ctx || document).querySelector(sel); };
  var $$ = function (sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); };

  /* ---------------------------------------------------------------- 1. nav */
  var toggle = $('.nav-toggle');
  var nav    = $('#primary-nav');

  if (toggle && nav) {
    toggle.addEventListener('click', function () {
      var open = toggle.getAttribute('aria-expanded') === 'true';
      toggle.setAttribute('aria-expanded', String(!open));
      toggle.setAttribute('aria-label', open ? 'Open menu' : 'Close menu');
      nav.classList.toggle('is-open', !open);
    });

    // Close the drawer after tapping a link.
    nav.addEventListener('click', function (e) {
      if (e.target.closest('.nav__link') && toggle.getAttribute('aria-expanded') === 'true') {
        toggle.click();
      }
    });
  }

  /* ------------------------------------------------------------- 2. search */
  var searchToggle = $('.js-search-toggle');
  var searchbar    = $('#searchbar');

  if (searchToggle && searchbar) {
    searchToggle.addEventListener('click', function () {
      var open = searchToggle.getAttribute('aria-expanded') === 'true';
      searchToggle.setAttribute('aria-expanded', String(!open));
      searchbar.hidden = open;
      if (!open) {
        var input = $('.searchbar__input', searchbar);
        if (input) { input.focus(); }
      }
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && !searchbar.hidden) { searchToggle.click(); }
    });
  }

  /* --------------------------------------------------------------- 3. dots */
  var track = $('.js-testimonial-track');
  var dots  = $$('.js-dots .dot');

  if (track && dots.length) {
    var slides = $$('.testimonial', track);

    var setActive = function (i) {
      dots.forEach(function (d, n) {
        d.classList.toggle('is-active', n === i);
        d.setAttribute('aria-selected', String(n === i));
      });
    };

    dots.forEach(function (dot, i) {
      dot.addEventListener('click', function () {
        var slide = slides[i];
        if (slide && track.scrollWidth > track.clientWidth + 1) {
          track.scrollTo({ left: slide.offsetLeft - track.offsetLeft, behavior: 'smooth' });
        }
        setActive(i);
      });
    });

    // Keep the dots in step when the track is swiped.
    var raf;
    track.addEventListener('scroll', function () {
      cancelAnimationFrame(raf);
      raf = requestAnimationFrame(function () {
        if (track.scrollWidth <= track.clientWidth + 1) { return; }
        var mid = track.scrollLeft + track.clientWidth / 2;
        var best = 0;
        var bestDist = Infinity;
        slides.forEach(function (s, i) {
          var c = s.offsetLeft - track.offsetLeft + s.offsetWidth / 2;
          var d = Math.abs(c - mid);
          if (d < bestDist) { bestDist = d; best = i; }
        });
        setActive(best);
      });
    }, { passive: true });
  }

  /* ---------------------------------------------------------------- 4. cart */
  var counter = $('.js-cart-count');
  var count   = counter ? parseInt(counter.textContent, 10) || 0 : 0;

  $$('.js-add-to-cart').forEach(function (btn) {
    // The label is the button's trailing text node, next to the cart glyph.
    var label = btn.lastChild;
    var original = label.textContent;
    var timer;

    btn.addEventListener('click', function () {
      count += 1;
      if (counter) { counter.textContent = String(count); }

      btn.classList.add('is-added');
      label.textContent = 'Added';

      window.clearTimeout(timer);
      timer = window.setTimeout(function () {
        btn.classList.remove('is-added');
        label.textContent = original;
      }, 1200);
    });
  });

  /* ------------------------------------------------------- 6. filter drawer */
  var filters = $('#filters');

  if (filters) {
    var openBtn  = $('.js-filters-open');
    var closeBtn = $('.js-filters-close');

    var setFilters = function (open) {
      filters.classList.toggle('is-open', open);
      document.body.classList.toggle('filters-open', open);
      if (openBtn) { openBtn.setAttribute('aria-expanded', String(open)); }
      if (open) { filters.setAttribute('tabindex', '-1'); filters.focus(); }
      else if (openBtn) { openBtn.focus(); }
    };

    if (openBtn)  { openBtn.addEventListener('click',  function () { setFilters(true); }); }
    if (closeBtn) { closeBtn.addEventListener('click', function () { setFilters(false); }); }

    // click the scrim (the ::after overlay sits on <body>) or press Escape
    document.addEventListener('click', function (e) {
      if (!document.body.classList.contains('filters-open')) { return; }
      if (!filters.contains(e.target) && !e.target.closest('.js-filters-open')) { setFilters(false); }
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && document.body.classList.contains('filters-open')) { setFilters(false); }
    });
  }

  /* --------------------------------------------------- 7. grid / list view */
  var grid = $('#product-grid');

  $$('.js-view').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var view = btn.getAttribute('data-view');
      $$('.js-view').forEach(function (b) {
        var on = b === btn;
        b.classList.toggle('is-active', on);
        b.setAttribute('aria-pressed', String(on));
      });
      if (grid) { grid.classList.toggle('is-list', view === 'list'); }
    });
  });

  /* ------------------------------------------------------- 8. product gallery */
  var galleryMain = $('.js-gallery-main');

  if (galleryMain) {
    $$('.js-thumb').forEach(function (thumb) {
      thumb.addEventListener('click', function () {
        galleryMain.src = thumb.getAttribute('data-full');
        $$('.js-thumb').forEach(function (t) {
          var on = t === thumb;
          t.classList.toggle('is-active', on);
          if (on) { t.setAttribute('aria-current', 'true'); }
          else    { t.removeAttribute('aria-current'); }
        });
      });
    });
  }

  /* ------------------------------------------------------------- 9. tabs */
  var tabs = $$('.js-tab');

  if (tabs.length) {
    var showTab = function (tab) {
      tabs.forEach(function (t) {
        var on = t === tab;
        t.classList.toggle('is-active', on);
        t.setAttribute('aria-selected', String(on));
        var panel = document.getElementById(t.getAttribute('aria-controls'));
        if (panel) {
          panel.hidden = !on;
          panel.classList.toggle('is-active', on);
        }
      });
    };

    tabs.forEach(function (tab, i) {
      tab.addEventListener('click', function () { showTab(tab); });
      tab.addEventListener('keydown', function (e) {
        var next = e.key === 'ArrowRight' ? i + 1 : e.key === 'ArrowLeft' ? i - 1 : null;
        if (next === null) { return; }
        e.preventDefault();
        var target = tabs[(next + tabs.length) % tabs.length];
        target.focus();
        showTab(target);
      });
    });
  }

  /* --------------------------------------- 10. quantity steppers + totals */
  var money = function (n) { return 'PKR ' + n.toLocaleString('en-US'); };

  var recalcCart = function () {
    var rows = $$('.cart-row');
    var subtotal = 0;

    rows.forEach(function (row) {
      var price = parseFloat(row.getAttribute('data-price')) || 0;
      var input = $('.js-qty-input', row);
      var qty = input ? Math.max(1, parseInt(input.value, 10) || 1) : 1;
      subtotal += price * qty;
      var cell = $('.js-row-total', row);
      if (cell) { cell.textContent = money(price * qty); }
    });

    var sub = $('.js-subtotal');
    var tot = $('.js-total');
    if (sub) { sub.textContent = money(subtotal); }
    if (tot) { tot.textContent = money(subtotal); }

    var body  = $('.js-cart-body');
    var empty = $('.js-cart-empty');
    if (body && empty) {
      var none = rows.length === 0;
      empty.hidden = !none;
      var table = body.closest('.cart-table');
      if (table) { table.hidden = none; }
      var actions = $('.cart-actions');
      if (actions) { actions.hidden = none; }
    }
  };

  $$('.js-qty').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var wrap  = btn.closest('.qty');
      var input = wrap && $('.js-qty-input', wrap);
      if (!input) { return; }
      var step = parseInt(btn.getAttribute('data-step'), 10) || 0;
      var max  = parseInt(input.getAttribute('max'), 10) || 99;
      var next = (parseInt(input.value, 10) || 1) + step;
      input.value = Math.min(max, Math.max(1, next));
      recalcCart();
    });
  });

  $$('.js-qty-input').forEach(function (input) {
    input.addEventListener('change', function () {
      input.value = Math.min(99, Math.max(1, parseInt(input.value, 10) || 1));
      recalcCart();
    });
  });

  $$('.js-remove-row').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var row = btn.closest('.cart-row');
      if (row) { row.remove(); recalcCart(); }
    });
  });

  recalcCart();

  /* ------------------------------------------------------- 11. wishlist */
  var wishCount = $('.js-wish-count');
  var wishGrid  = $('.js-wish-grid');
  var wishEmpty = $('.js-wish-empty');

  var refreshWishlist = function () {
    if (!wishGrid) { return; }
    var n = $$('.product-card', wishGrid).length;
    if (wishCount) { wishCount.textContent = String(n); }
    if (wishEmpty) { wishEmpty.hidden = n !== 0; }
    wishGrid.hidden = n === 0;
    var bar = $('.toolbar--simple');
    if (bar) { bar.hidden = n === 0; }
  };

  $$('.js-wish').forEach(function (btn) {
    btn.addEventListener('click', function () {
      // On the wishlist page the heart removes the card; elsewhere it toggles.
      if (wishGrid && wishGrid.contains(btn)) {
        var card = btn.closest('.product-card');
        if (card) { card.remove(); refreshWishlist(); }
        return;
      }
      var saved = btn.getAttribute('aria-pressed') === 'true';
      btn.setAttribute('aria-pressed', String(!saved));
      btn.classList.toggle('is-saved', !saved);
      btn.setAttribute('aria-label', (saved ? 'Save to wishlist' : 'Remove from wishlist'));
    });
  });

  var wishClear = $('.js-wish-clear');
  if (wishClear && wishGrid) {
    wishClear.addEventListener('click', function () {
      $$('.product-card', wishGrid).forEach(function (c) { c.remove(); });
      refreshWishlist();
    });
  }

  refreshWishlist();

  /* --------------------------------------------------- 12. product rail */
  var rail = $('.js-rail');

  if (rail) {
    var railStep = function () {
      var item = $('.h2-rail__item', rail);
      return item ? item.getBoundingClientRect().width + 16 : 240;
    };
    var railPrev = $('.js-rail-prev');
    var railNext = $('.js-rail-next');

    var syncRail = function () {
      var max = rail.scrollWidth - rail.clientWidth - 1;
      if (railPrev) { railPrev.disabled = rail.scrollLeft <= 0; }
      if (railNext) { railNext.disabled = rail.scrollLeft >= max; }
    };

    if (railPrev) {
      railPrev.addEventListener('click', function () {
        rail.scrollBy({ left: -railStep() * 2, behavior: 'smooth' });
      });
    }
    if (railNext) {
      railNext.addEventListener('click', function () {
        rail.scrollBy({ left: railStep() * 2, behavior: 'smooth' });
      });
    }
    rail.addEventListener('scroll', syncRail, { passive: true });
    window.addEventListener('resize', syncRail);
    syncRail();
  }

  /* -------------------------------------------------------------- 5. reveal */
  var revealTargets = $$([
    '.category-card', '.product-card', '.promo',
    '.benefit', '.inspiration-grid li', '.testimonial', '.section-title'
  ].join(','));

  if (!('IntersectionObserver' in window)) { return; }

  revealTargets.forEach(function (el, i) {
    el.classList.add('reveal');
    el.style.transitionDelay = (Math.min(i % 6, 5) * 45) + 'ms';
  });

  var io = new IntersectionObserver(function (entries) {
    entries.forEach(function (entry) {
      if (entry.isIntersecting) {
        entry.target.classList.add('is-visible');
        io.unobserve(entry.target);
      }
    });
  }, { rootMargin: '0px 0px -8% 0px', threshold: 0.05 });

  revealTargets.forEach(function (el) { io.observe(el); });
}());
