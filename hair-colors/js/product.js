/* ==========================================================================
   product.js
   Product detail page: gallery, zoom, shade selection, quantity, tabs,
   shade chart and related products.
   ========================================================================== */

const SHADES = [
  { slug: 'natural-black', name: 'Natural Black' },
  { slug: 'dark-brown', name: 'Dark Brown' },
  { slug: 'chocolate-brown', name: 'Chocolate Brown' },
  { slug: 'burgundy', name: 'Burgundy' },
  { slug: 'golden-brown', name: 'Golden Brown' },
  { slug: 'light-brown', name: 'Light Brown' },
  { slug: 'chestnut-brown', name: 'Chestnut Brown' },
  { slug: 'ash-brown', name: 'Ash Brown' }
];

const pageParams = new URLSearchParams(window.location.search);
const currentProduct = getProduct(pageParams.get('id')) || PRODUCTS[0];
const MAX_QTY = 20;

/* ---------- Fill the page from the catalogue ---------- */
function renderProductInfo() {
  const product = currentProduct;
  document.title = `${product.name} | Hair Colors`;
  document.querySelectorAll('[data-product-name]').forEach((el) => { el.textContent = product.name; });
  document.getElementById('productBrand').textContent = product.brand;
  document.getElementById('productTagline').textContent = product.tagline;
  document.getElementById('productDesc').textContent = product.description;
  document.getElementById('productPrice').textContent = formatPrice(product.price);
  document.getElementById('productOldPrice').textContent = formatPrice(product.oldPrice);
  document.getElementById('productDiscount').textContent = `${product.discount}% OFF`;
  document.getElementById('productReviewCount').textContent = `(${product.reviews} Customer Reviews)`;
  document.getElementById('tabReviewCount').textContent = product.reviews;
  document.getElementById('reviewTotal').textContent = product.reviews;
  document.getElementById('productBadge').hidden = !product.bestseller;

  /* Pack size, ingredient and benefit copy is written for the Apple cream only. */
  if (product !== PRODUCTS[0]) {
    document.querySelectorAll('[data-apple-only]').forEach((el) => { el.hidden = true; });
    document.getElementById('productLongDesc').textContent = product.description;
    document.getElementById('productFaqNote').hidden = false;
  }

  const stars = document.getElementById('productStars');
  stars.style.setProperty('--rating', product.rating);
  stars.setAttribute('aria-label', `Rated ${product.rating} out of 5`);
}

/* ---------- Gallery and zoom ---------- */
function initGallery() {
  const thumbs = document.getElementById('galleryThumbs');
  const main = document.getElementById('galleryMain');
  const image = document.getElementById('galleryImage');
  const items = currentProduct.gallery
    || [{ thumb: currentProduct.image, full: currentProduct.image, alt: currentProduct.name }];

  thumbs.innerHTML = items.map((item, index) => `
    <button class="gallery__thumb${index === 0 ? ' is-active' : ''}" type="button" data-index="${index}"
      aria-label="View image ${index + 1}" aria-pressed="${index === 0}">
      <img src="${item.thumb}" alt="" width="288" height="288">
    </button>`).join('');

  main.classList.toggle('gallery__main--contain', !currentProduct.gallery);
  image.src = items[0].full;
  image.alt = items[0].alt;

  thumbs.addEventListener('click', (event) => {
    const button = event.target.closest('.gallery__thumb');
    if (!button) return;
    const item = items[Number(button.dataset.index)];
    image.src = item.full;
    image.alt = item.alt;
    thumbs.querySelectorAll('.gallery__thumb').forEach((thumb) => {
      const active = thumb === button;
      thumb.classList.toggle('is-active', active);
      thumb.setAttribute('aria-pressed', active);
    });
  });

  /* Hover zoom follows the pointer. Touch screens keep the plain image. */
  if (window.matchMedia('(hover: hover)').matches) {
    main.addEventListener('mousemove', (event) => {
      const box = main.getBoundingClientRect();
      const x = ((event.clientX - box.left) / box.width) * 100;
      const y = ((event.clientY - box.top) / box.height) * 100;
      image.style.transformOrigin = `${x}% ${y}%`;
      main.classList.add('is-zoomed');
    });
    main.addEventListener('mouseleave', () => main.classList.remove('is-zoomed'));
  }
}

/* ---------- Shade selection ---------- */
function initShades() {
  const group = document.getElementById('shadeOptions');
  const requested = SHADES.find((shade) => shade.slug === pageParams.get('shade'));
  let selected = requested || SHADES[0];

  group.innerHTML = SHADES.map((shade) => `
    <button class="swatch" type="button" role="radio" data-shade="${shade.slug}">
      <img src="images/shades/${shade.slug}.webp" alt="" width="260" height="232">
      <span>${shade.name}</span>
    </button>`).join('');

  const buttons = [...group.querySelectorAll('.swatch')];

  const select = (shade, moveFocus = false) => {
    selected = shade;
    buttons.forEach((button) => {
      const active = button.dataset.shade === shade.slug;
      button.classList.toggle('is-active', active);
      button.setAttribute('aria-checked', active);
      button.tabIndex = active ? 0 : -1;
      if (active && moveFocus) button.focus();
    });
  };

  group.addEventListener('click', (event) => {
    const button = event.target.closest('.swatch');
    if (button) select(SHADES.find((shade) => shade.slug === button.dataset.shade));
  });

  group.addEventListener('keydown', (event) => {
    const step = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[event.key];
    if (!step) return;
    event.preventDefault();
    const index = SHADES.indexOf(selected);
    select(SHADES[(index + step + SHADES.length) % SHADES.length], true);
  });

  select(selected);
  return () => selected.name;
}

/* ---------- Quantity and purchase ---------- */
function initPurchase(getShade) {
  const input = document.getElementById('qtyInput');
  const clamp = (value) => Math.min(MAX_QTY, Math.max(1, Number.parseInt(value, 10) || 1));
  const setQty = (value) => { input.value = clamp(value); };

  document.getElementById('qtyMinus').addEventListener('click', () => setQty(Number(input.value) - 1));
  document.getElementById('qtyPlus').addEventListener('click', () => setQty(Number(input.value) + 1));
  input.addEventListener('change', () => setQty(input.value));

  const addSelection = () => Store.addToCart(currentProduct.id, clamp(input.value), getShade());

  document.getElementById('addToCart').addEventListener('click', () => {
    addSelection();
    showToast(`${currentProduct.name} (${getShade()}) added to cart`);
  });

  document.getElementById('buyNow').addEventListener('click', () => {
    addSelection();
    openDrawer('cart');
  });

  const wish = document.getElementById('productWish');
  const syncWish = () => {
    const active = Store.isWished(currentProduct.id);
    wish.classList.toggle('is-active', active);
    wish.setAttribute('aria-pressed', active);
    wish.setAttribute('aria-label', active ? 'Remove from wishlist' : 'Add to wishlist');
  };
  wish.addEventListener('click', () => {
    showToast(Store.toggleWish(currentProduct.id) ? 'Added to wishlist' : 'Removed from wishlist');
  });
  document.addEventListener('store:change', syncWish);
  syncWish();
}

/* ---------- Product tabs ---------- */
function initTabs() {
  const tabs = [...document.querySelectorAll('.details__tab:not([hidden])')];

  const activate = (tab, moveFocus = false) => {
    tabs.forEach((item) => {
      const active = item === tab;
      item.classList.toggle('is-active', active);
      item.setAttribute('aria-selected', active);
      item.tabIndex = active ? 0 : -1;
      const panel = document.getElementById(item.getAttribute('aria-controls'));
      panel.hidden = !active;
      panel.classList.toggle('is-active', active);
    });
    if (moveFocus) tab.focus();
  };

  tabs.forEach((tab, index) => {
    tab.addEventListener('click', () => activate(tab));
    tab.addEventListener('keydown', (event) => {
      const step = { ArrowRight: 1, ArrowLeft: -1 }[event.key];
      if (!step) return;
      event.preventDefault();
      activate(tabs[(index + step + tabs.length) % tabs.length], true);
    });
  });

  const openReviews = () => {
    activate(document.getElementById('tab-reviews'));
    document.getElementById('details').scrollIntoView({ behavior: 'smooth' });
  };

  document.querySelectorAll('[data-open-tab="reviews"]').forEach((link) => {
    link.addEventListener('click', (event) => {
      event.preventDefault();
      openReviews();
    });
  });

  if (window.location.hash === '#reviews') openReviews();
}

/* ---------- Shade chart dialog ---------- */
function initShadeChart() {
  const dialog = document.getElementById('shadeChart');
  document.getElementById('shadeChartGrid').innerHTML = SHADES.map((shade) => `
    <figure>
      <img src="images/shades/${shade.slug}.webp" alt="" width="260" height="232" loading="lazy">
      <figcaption>${shade.name}</figcaption>
    </figure>`).join('');

  document.querySelector('[data-shade-chart]').addEventListener('click', () => dialog.showModal());
  dialog.querySelector('[data-chart-close]').addEventListener('click', () => dialog.close());
  dialog.addEventListener('click', (event) => {
    if (event.target === dialog) dialog.close();
  });
}

/* ---------- Related products ---------- */
function renderRelated() {
  document.getElementById('relatedGrid').innerHTML = PRODUCTS
    .filter((product) => product.id !== currentProduct.id)
    .slice(0, 5)
    .map((product) => productCard(product, { layout: 'row' }))
    .join('');
}

renderProductInfo();
initGallery();
initPurchase(initShades());
initTabs();
initShadeChart();
renderRelated();
