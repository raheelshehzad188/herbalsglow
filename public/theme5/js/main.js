/* ==========================================================================
   main.js
   Shared site behaviour (navigation, accordions, newsletter) and the
   homepage features (hero slider, featured products, filters).
   ========================================================================== */

/* ---------- Sticky header ---------- */
function initHeader() {
  const header = document.getElementById('siteHeader');
  if (!header) return;
  const update = () => header.classList.toggle('is-stuck', window.scrollY > 40);
  window.addEventListener('scroll', update, { passive: true });
  update();
}

/* ---------- Mobile navigation ---------- */
function initMobileNav() {
  const nav = document.getElementById('siteNav');
  const toggle = document.querySelector('[data-nav-toggle]');
  if (!nav || !toggle) return;
  const scrim = document.createElement('div');
  scrim.className = 'nav-scrim';
  document.body.append(scrim);

  const setOpen = (open) => {
    nav.classList.toggle('is-open', open);
    scrim.classList.toggle('is-visible', open);
    toggle.setAttribute('aria-expanded', open);
    document.body.classList.toggle('has-overlay', open);
    if (open) {
      const closeBtn = nav.querySelector('[data-nav-close]');
      if (closeBtn) closeBtn.focus();
    }
  };

  toggle.addEventListener('click', () => setOpen(true));
  scrim.addEventListener('click', () => setOpen(false));
  const closeBtn = nav.querySelector('[data-nav-close]');
  if (closeBtn) {
    closeBtn.addEventListener('click', () => {
      setOpen(false);
      toggle.focus();
    });
  }
  nav.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => setOpen(false)));
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && nav.classList.contains('is-open')) {
      setOpen(false);
      toggle.focus();
    }
  });
}

/* ---------- FAQ accordions (one panel open per group) ---------- */
function initAccordions() {
  document.querySelectorAll('[data-accordion]').forEach((group) => {
    group.addEventListener('click', (event) => {
      const button = event.target.closest('.faq__question');
      if (!button) return;
      const willOpen = button.getAttribute('aria-expanded') !== 'true';
      group.querySelectorAll('.faq__question').forEach((item) => {
        item.setAttribute('aria-expanded', 'false');
        item.closest('.faq__item').classList.remove('is-open');
      });
      if (willOpen) {
        button.setAttribute('aria-expanded', 'true');
        button.closest('.faq__item').classList.add('is-open');
      }
    });
  });
}

/* ---------- Newsletter validation ---------- */
function initNewsletter() {
  document.querySelectorAll('[data-newsletter]').forEach((form) => {
    const message = form.parentElement.querySelector('[data-newsletter-msg]');
    form.addEventListener('submit', (event) => {
      event.preventDefault();
      const input = form.elements.email;
      const email = input.value.trim();
      const valid = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email);

      message.classList.toggle('is-error', !valid);
      input.setAttribute('aria-invalid', !valid);
      if (!valid) {
        message.textContent = email ? 'Please enter a valid email address.' : 'Please enter your email address.';
        input.focus();
        return;
      }
      message.textContent = 'Thank you for subscribing!';
      form.reset();
    });
  });
}

/* ---------- Hero slider ---------- */
function initHeroSlider() {
  const hero = document.getElementById('heroSlider');
  if (!hero || !hero.querySelector('[data-hero-prev]')) return;

  const slides = [...hero.querySelectorAll('.hero__slide')];
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  let current = 0;
  let timer = null;

  const show = (index) => {
    current = (index + slides.length) % slides.length;
    slides.forEach((slide, i) => {
      slide.classList.toggle('is-active', i === current);
      slide.setAttribute('aria-hidden', i !== current);
      slide.inert = i !== current;
    });
    hero.classList.toggle('is-light', slides[current].classList.contains('hero__slide--alt'));
  };

  const stop = () => clearInterval(timer);
  const start = () => {
    stop();
    if (!reducedMotion) timer = setInterval(() => show(current + 1), 6000);
  };

  hero.querySelector('[data-hero-prev]').addEventListener('click', () => { show(current - 1); start(); });
  hero.querySelector('[data-hero-next]').addEventListener('click', () => { show(current + 1); start(); });
  hero.addEventListener('mouseenter', stop);
  hero.addEventListener('mouseleave', start);
  hero.addEventListener('focusin', stop);
  hero.addEventListener('focusout', start);

  /* Swipe support for touch screens. */
  let touchStart = 0;
  hero.addEventListener('touchstart', (event) => { touchStart = event.touches[0].clientX; }, { passive: true });
  hero.addEventListener('touchend', (event) => {
    const distance = event.changedTouches[0].clientX - touchStart;
    if (Math.abs(distance) > 45) {
      show(current + (distance < 0 ? 1 : -1));
      start();
    }
  });

  show(0);
  start();
}

/* ---------- Featured products, filters and search ---------- */
function initFeaturedProducts() {
  const grid = document.getElementById('featuredGrid');
  if (!grid || typeof PRODUCTS === 'undefined') return;

  const buttons = [...document.querySelectorAll('[data-filter]')];
  const note = document.getElementById('filterNote');
  const params = new URLSearchParams(window.location.search);
  const query = (params.get('q') || '').trim().toLowerCase();
  const brand = params.get('brand');
  let category = params.get('category') || 'all';

  const render = () => {
    const results = PRODUCTS.filter((product) => {
      const matchesCategory = category === 'all' || product.category === category;
      const matchesBrand = !brand || product.brandSlug === brand;
      const matchesQuery = !query || `${product.name} ${product.brand} ${product.category}`.toLowerCase().includes(query);
      return matchesCategory && matchesBrand && matchesQuery;
    });

    grid.innerHTML = results.length
      ? results.map((product) => productCard(product)).join('')
      : '<p class="product-grid__empty">No products match your search.</p>';

    buttons.forEach((button) => {
      const active = button.dataset.filter === category;
      button.classList.toggle('is-active', active);
      button.setAttribute('aria-pressed', active);
    });
  };

  buttons.forEach((button) => {
    button.addEventListener('click', () => {
      category = button.dataset.filter;
      render();
    });
  });

  if (query || brand) {
    const label = query ? `Results for "${query}"` : `Showing ${PRODUCTS.find((p) => p.brandSlug === brand)?.brand || brand} products`;
    note.textContent = '';
    note.append(`${label} `);
    const clear = document.createElement('a');
    clear.href = 'index.html#featured';
    clear.textContent = 'Clear';
    note.append(clear);
    note.hidden = false;
    document.querySelector('.search input').value = params.get('q') || '';
    if (!window.location.hash) document.getElementById('featured').scrollIntoView();
  }

  render();
}

initHeader();
initMobileNav();
initAccordions();
initNewsletter();
initHeroSlider();
initFeaturedProducts();
