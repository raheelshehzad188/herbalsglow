/* ==========================================================================
   cart.js
   Product catalogue, cart and wishlist state (saved to localStorage), the
   shared product card, and the cart/wishlist drawers. Loaded on every page.
   ========================================================================== */

/* ---------- Product catalogue ---------- */
const PRODUCTS = [
  {
    id: 'apple-cream-1000',
    name: 'Apple Hair Color Cream 1000 ML',
    brand: 'APPLE',
    brandSlug: 'apple',
    category: 'cream',
    price: 2499,
    oldPrice: 3100,
    discount: 20,
    rating: 4.5,
    reviews: 128,
    image: 'images/products/apple-hair-color-cream-1000ml.webp',
    mainImage: 'images/products/apple-hair-color-cream-1000ml-main.webp',
    tagline: 'Long Lasting Color | 100% Grey Coverage | Shiny & Smooth Hair',
    description: 'Apple Hair Color Cream gives you long lasting, natural and vibrant hair color with 100% grey coverage. Enriched with natural ingredients, it makes your hair shiny, smooth and healthy.',
    bestseller: true,
    gallery: [
      { thumb: 'images/products/gallery-thumb-1.webp', full: 'images/products/apple-hair-color-cream-1000ml-main.webp', alt: 'Apple Hair Color Cream 1000 ML box with fresh apples' },
      { thumb: 'images/products/gallery-thumb-2.webp', full: 'images/products/gallery-model.webp', alt: 'Woman with long brown hair after coloring' },
      { thumb: 'images/products/gallery-thumb-3.webp', full: 'images/products/gallery-texture.webp', alt: 'Close-up of the color cream texture' },
      { thumb: 'images/products/gallery-thumb-4.webp', full: 'images/products/gallery-apples.webp', alt: 'Fresh apples used in the formula' },
      { thumb: 'images/products/gallery-thumb-5.webp', full: 'images/products/gallery-pack.webp', alt: 'Side of the Apple Hair Color Cream box' }
    ]
  },
  {
    id: 'mokeru-cherry-500',
    name: 'Mokeru Cherry Color Cream 500ml',
    brand: 'MOKERU',
    brandSlug: 'mokeru',
    category: 'cream',
    price: 1699,
    oldPrice: 1999,
    discount: 15,
    rating: 4.5,
    reviews: 96,
    image: 'images/products/mokeru-cherry-color-cream-500ml.webp',
    tagline: 'Rich Cherry Tones | Long Lasting Color | Soft Hair',
    description: 'Mokeru Cherry Color Cream gives your hair a rich, vibrant cherry tone with long lasting color and a soft, shiny finish.'
  },
  {
    id: 'sardar-jee-gel-medium-brown',
    name: 'Sardar Jee Hair Color Gel Medium Brown',
    brand: 'SARDAR JEE',
    brandSlug: 'sardar-jee',
    category: 'gel',
    price: 1499,
    oldPrice: 1999,
    discount: 25,
    rating: 4.5,
    reviews: 210,
    image: 'images/products/sardar-jee-hair-color-gel-medium-brown.webp',
    tagline: 'Easy Application | Natural Medium Brown | Grey Coverage',
    description: 'Sardar Jee Hair Color Gel gives hair and beard a natural medium brown shade with easy, mess-free application.'
  },
  {
    id: 'ing-cream-500',
    name: 'ING Hair Color Cream 500ml',
    brand: 'ING',
    brandSlug: 'ing',
    category: 'cream',
    price: 1899,
    oldPrice: 2299,
    discount: 18,
    rating: 4.5,
    reviews: 87,
    image: 'images/products/ing-hair-color-cream-500ml.webp',
    tagline: 'Salon Quality | Vibrant Color | Smooth Finish',
    description: 'ING Hair Color Cream delivers salon quality color at home, with a creamy formula that leaves hair smooth and vibrant.'
  },
  {
    id: 'lichen-shampoo',
    name: 'Lichen Hair Color Shampoo',
    brand: 'LICHEN',
    brandSlug: 'lichen',
    category: 'shampoo',
    price: 1799,
    oldPrice: 2299,
    discount: 22,
    rating: 4.5,
    reviews: 142,
    image: 'images/products/lichen-hair-color-shampoo.webp',
    tagline: 'Color While You Wash | Quick Grey Coverage | Easy to Use',
    description: 'Lichen Hair Color Shampoo colors hair while you wash, giving quick grey coverage with a simple shampoo routine.'
  },
  {
    id: 'yardlie-gel-natural-black',
    name: 'Yardlie Hair Color Gel Natural Black',
    brand: 'YARDLIE',
    brandSlug: 'yardlie',
    category: 'gel',
    price: 1399,
    oldPrice: 1999,
    discount: 30,
    rating: 4.5,
    reviews: 76,
    image: 'images/products/yardlie-hair-color-gel-natural-black.webp',
    tagline: 'Deep Natural Black | Easy Application | Long Lasting',
    description: 'Yardlie Hair Color Gel gives a deep, natural black color with an easy-to-apply gel that lasts wash after wash.'
  }
];

const getProduct = (id) => PRODUCTS.find((product) => product.id === id);
const formatPrice = (amount) => `Rs. ${amount.toLocaleString('en-US')}`;
const iconMarkup = (name) => `<svg class="icon" aria-hidden="true"><use href="#i-${name}"></use></svg>`;

const escapeHtml = (value) => String(value).replace(/[&<>"']/g, (char) => ({
  '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
}[char]));

/* ---------- Storage ---------- */
function readStore(key, fallback) {
  try {
    const value = JSON.parse(localStorage.getItem(key));
    return Array.isArray(value) ? value : fallback;
  } catch (error) {
    return fallback;
  }
}

function writeStore(key, value) {
  try {
    localStorage.setItem(key, JSON.stringify(value));
  } catch (error) {
    /* Private windows can block storage; the session still works in memory. */
  }
}

/* ---------- Cart and wishlist state ---------- */
const Store = {
  cart: readStore('hc_cart', []).filter((line) => getProduct(line.id)),
  wishlist: readStore('hc_wishlist', []).filter((id) => getProduct(id)),

  cartCount() {
    return this.cart.reduce((total, line) => total + line.qty, 0);
  },

  cartTotal() {
    return this.cart.reduce((total, line) => total + getProduct(line.id).price * line.qty, 0);
  },

  addToCart(id, qty = 1, shade = '') {
    const line = this.cart.find((item) => item.id === id && item.shade === shade);
    if (line) {
      line.qty += qty;
    } else {
      this.cart.push({ id, qty, shade });
    }
    this.save();
  },

  setQty(id, shade, qty) {
    const line = this.cart.find((item) => item.id === id && item.shade === shade);
    if (!line) return;
    line.qty = qty;
    if (line.qty < 1) this.removeFromCart(id, shade);
    this.save();
  },

  removeFromCart(id, shade) {
    this.cart = this.cart.filter((item) => !(item.id === id && item.shade === shade));
    this.save();
  },

  isWished(id) {
    return this.wishlist.includes(id);
  },

  toggleWish(id) {
    this.wishlist = this.isWished(id)
      ? this.wishlist.filter((item) => item !== id)
      : [...this.wishlist, id];
    this.save();
    return this.isWished(id);
  },

  save() {
    writeStore('hc_cart', this.cart);
    writeStore('hc_wishlist', this.wishlist);
    syncUI();
  }
};

/* ---------- Toast ---------- */
let toastTimer;

function showToast(message) {
  let toast = document.getElementById('toast');
  if (!toast) {
    toast = document.createElement('div');
    toast.id = 'toast';
    toast.className = 'toast';
    toast.setAttribute('role', 'status');
    document.body.append(toast);
  }
  toast.textContent = message;
  toast.classList.add('is-visible');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => toast.classList.remove('is-visible'), 2600);
}

/* ---------- Shared product card ---------- */
function productCard(product, { layout = 'grid' } = {}) {
  const href = `product.html?id=${product.id}`;
  const wished = Store.isWished(product.id);
  return `
    <article class="card card--${layout}">
      ${layout === 'grid' ? `<span class="card__badge">-${product.discount}%</span>` : ''}
      <button class="card__wish${wished ? ' is-active' : ''}" type="button" data-wish="${product.id}"
        aria-label="Add ${escapeHtml(product.name)} to wishlist" aria-pressed="${wished}">${iconMarkup('heart')}</button>
      <a class="card__image" href="${href}">
        <img src="${product.image}" alt="${escapeHtml(product.name)}" width="400" height="400" loading="lazy">
      </a>
      <div class="card__body">
        <h3 class="card__name"><a href="${href}">${escapeHtml(product.name)}</a></h3>
        <div class="card__rating">
          <span class="stars" style="--rating:${product.rating}" role="img" aria-label="Rated ${product.rating} out of 5"></span>
          <span>(${product.reviews})</span>
        </div>
        <p class="card__price"><strong>${formatPrice(product.price)}</strong> <del>${formatPrice(product.oldPrice)}</del></p>
        <button class="btn btn--primary card__add" type="button" data-add="${product.id}">${iconMarkup('shopping-cart')}Add to Cart</button>
      </div>
    </article>`;
}

/* ---------- Drawers ---------- */
function buildDrawers() {
  const root = document.createElement('div');
  root.innerHTML = `
    <div class="scrim" data-drawer-close></div>
    <aside class="drawer" id="drawer-cart" role="dialog" aria-modal="true" aria-labelledby="cartTitle" inert>
      <div class="drawer__head">
        <h2 id="cartTitle">Your Cart</h2>
        <button type="button" data-drawer-close aria-label="Close cart">${iconMarkup('x')}</button>
      </div>
      <div class="drawer__body" id="cartItems"></div>
      <div class="drawer__foot" id="cartFoot">
        <p class="drawer__total"><span>Subtotal</span><strong id="cartTotal"></strong></p>
        <p class="drawer__note">Free delivery all over Pakistan. Pay cash on delivery.</p>
        <button class="btn btn--buy" type="button" id="checkout">Place Order (Cash on Delivery)</button>
      </div>
    </aside>
    <aside class="drawer" id="drawer-wishlist" role="dialog" aria-modal="true" aria-labelledby="wishTitle" inert>
      <div class="drawer__head">
        <h2 id="wishTitle">Your Wishlist</h2>
        <button type="button" data-drawer-close aria-label="Close wishlist">${iconMarkup('x')}</button>
      </div>
      <div class="drawer__body" id="wishlistItems"></div>
    </aside>`;
  document.body.append(...root.children);
}

let lastFocused = null;

function openDrawer(name) {
  closeDrawers();
  const drawer = document.getElementById(`drawer-${name}`);
  lastFocused = document.activeElement;
  drawer.inert = false;
  drawer.classList.add('is-open');
  document.body.classList.add('has-overlay');
  drawer.querySelector('[data-drawer-close]').focus();
}

function closeDrawers() {
  document.querySelectorAll('.drawer.is-open').forEach((drawer) => {
    drawer.classList.remove('is-open');
    drawer.inert = true;
    document.body.classList.remove('has-overlay');
    if (lastFocused) lastFocused.focus();
  });
}

function renderCart() {
  const items = document.getElementById('cartItems');
  const foot = document.getElementById('cartFoot');
  if (!Store.cart.length) {
    items.innerHTML = `<p class="drawer__empty">Your cart is empty.</p>`;
    foot.hidden = true;
    return;
  }
  foot.hidden = false;
  items.innerHTML = Store.cart.map((line) => {
    const product = getProduct(line.id);
    const shade = escapeHtml(line.shade);
    return `
      <div class="line">
        <a href="product.html?id=${product.id}"><img src="${product.image}" alt="" width="72" height="72"></a>
        <div class="line__body">
          <a class="line__name" href="product.html?id=${product.id}">${escapeHtml(product.name)}</a>
          ${line.shade ? `<small>Shade: ${shade}</small>` : ''}
          <strong>${formatPrice(product.price)}</strong>
          <div class="line__row">
            <div class="qty qty--small" role="group" aria-label="Quantity for ${escapeHtml(product.name)}">
              <button type="button" data-line-qty="-1" data-id="${product.id}" data-shade="${shade}" aria-label="Decrease quantity">${iconMarkup('minus')}</button>
              <span>${line.qty}</span>
              <button type="button" data-line-qty="1" data-id="${product.id}" data-shade="${shade}" aria-label="Increase quantity">${iconMarkup('plus')}</button>
            </div>
            <button class="line__remove" type="button" data-line-remove data-id="${product.id}" data-shade="${shade}" aria-label="Remove ${escapeHtml(product.name)}">${iconMarkup('trash-2')}</button>
          </div>
        </div>
      </div>`;
  }).join('');
  document.getElementById('cartTotal').textContent = formatPrice(Store.cartTotal());
}

function renderWishlist() {
  const items = document.getElementById('wishlistItems');
  if (!Store.wishlist.length) {
    items.innerHTML = `<p class="drawer__empty">Your wishlist is empty.</p>`;
    return;
  }
  items.innerHTML = Store.wishlist.map((id) => {
    const product = getProduct(id);
    return `
      <div class="line">
        <a href="product.html?id=${product.id}"><img src="${product.image}" alt="" width="72" height="72"></a>
        <div class="line__body">
          <a class="line__name" href="product.html?id=${product.id}">${escapeHtml(product.name)}</a>
          <strong>${formatPrice(product.price)}</strong>
          <div class="line__row">
            <button class="btn btn--primary btn--small" type="button" data-add="${product.id}">Add to Cart</button>
            <button class="line__remove" type="button" data-wish="${product.id}" aria-label="Remove ${escapeHtml(product.name)} from wishlist">${iconMarkup('trash-2')}</button>
          </div>
        </div>
      </div>`;
  }).join('');
}

/* Keep counters, hearts and drawers in step with the store. */
function syncUI() {
  document.querySelectorAll('[data-cart-count]').forEach((el) => { el.textContent = Store.cartCount(); });
  document.querySelectorAll('[data-wishlist-count]').forEach((el) => { el.textContent = Store.wishlist.length; });
  document.querySelectorAll('.card__wish').forEach((button) => {
    const active = Store.isWished(button.dataset.wish);
    button.classList.toggle('is-active', active);
    button.setAttribute('aria-pressed', active);
  });
  renderCart();
  renderWishlist();
  document.dispatchEvent(new CustomEvent('store:change'));
}

/* ---------- Delegated events ---------- */
document.addEventListener('click', (event) => {
  const target = event.target.closest('button, [data-drawer-close]');
  if (!target) return;

  if (target.dataset.add) {
    Store.addToCart(target.dataset.add);
    showToast(`${getProduct(target.dataset.add).name} added to cart`);
  } else if (target.dataset.wish) {
    const added = Store.toggleWish(target.dataset.wish);
    showToast(added ? 'Added to wishlist' : 'Removed from wishlist');
  } else if (target.dataset.openDrawer) {
    openDrawer(target.dataset.openDrawer);
  } else if ('drawerClose' in target.dataset) {
    closeDrawers();
  } else if (target.dataset.lineQty) {
    const { id, shade, lineQty } = target.dataset;
    const line = Store.cart.find((item) => item.id === id && item.shade === shade);
    if (line) Store.setQty(id, shade, line.qty + Number(lineQty));
  } else if ('lineRemove' in target.dataset) {
    Store.removeFromCart(target.dataset.id, target.dataset.shade);
  } else if (target.id === 'checkout') {
    showToast('Online checkout is not connected yet. Call 0300 1819306 to order.');
  } else if ('account' in target.dataset) {
    showToast('Customer accounts are coming soon.');
  }
});

document.addEventListener('keydown', (event) => {
  if (event.key === 'Escape') closeDrawers();
});

window.addEventListener('storage', (event) => {
  if (event.key === 'hc_cart') Store.cart = readStore('hc_cart', []).filter((line) => getProduct(line.id));
  if (event.key === 'hc_wishlist') Store.wishlist = readStore('hc_wishlist', []).filter((id) => getProduct(id));
  if (event.key === 'hc_cart' || event.key === 'hc_wishlist') syncUI();
});

buildDrawers();
syncUI();
