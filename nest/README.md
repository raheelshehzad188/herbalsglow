# Nest &amp; Nook — Home Decor

A pixel-accurate, responsive HTML/CSS build of the supplied homepage design, plus a
full set of matching inner-page templates.

```
nest-nook/
├── index.html          — homepage (matches the reference screenshot)
├── home-2.html         — alternative homepage, editorial-split layout
├── shop.html           — all products: filter sidebar, sort, grid/list, pagination
├── category.html       — one product category, with an intro block
├── product.html        — single product: gallery, options, tabs, reviews, related
├── about.html          — story, stats, values, team, studio gallery
├── contact.html        — contact cards, form, map, studio hours, FAQ accordion
├── cart.html           — cart table, coupon, live order summary
├── wishlist.html       — saved items grid with empty state
├── 404.html            — not found, with search and popular categories
├── css/style.css       — all styles, driven by CSS custom properties
├── js/script.js        — every interaction on the site (one file, no dependencies)
├── fonts/              — self-hosted DM Sans + Playfair Display (woff2)
└── images/
    ├── logo/           — leaf mark (transparent PNG)
    ├── icons/          — payment badges
    ├── backgrounds/    — hero, promo banner, decorative plant
    ├── categories/     — six category tiles
    ├── products/       — six product shots
    ├── inspiration/    — five gallery photos
    └── avatars/        — three portraits (testimonials, reviews, team)
```

Open `index.html` directly, or serve the folder (`python3 -m http.server`) — both work.

## Two homepages

`index.html` is the pixel-accurate build of your screenshot and is untouched.
`home-2.html` is a second, editorial take on the same brand — same palette, same
photography, same header and footer — with different bones:

- an asymmetric hero whose photograph bleeds off the right edge of the viewport,
  with a shoppable chip pinned over it,
- a scrolling ticker of brand promises,
- a bento mosaic for the six categories instead of a uniform row,
- offset "shop the look" rows with oversized ghost numerals,
- a horizontally scrolling best-seller rail with arrow controls,
- a full-width pull quote, a split promo panel, a staggered lookbook and a
  three-up testimonial column.

It is **not linked from the navigation** — open `home-2.html` directly. To promote it,
either rename the files or point the `NAV` "home" entry at it in the header markup.
All of its styles are scoped under the `.home2` body class (section 26 of the
stylesheet), so it cannot affect any other template.

## The shared shell

Sprite, announcement bar, header and footer are **identical on all ten pages** — the
same markup, so nothing can drift between templates. Each page only sets:

- its own `<title>` and meta description,
- `aria-current="page"` on the matching nav item,
- a body class (`inner page-shop`, `inner page-product`, …) for page-specific styling.

Porting to WordPress, that shell is `header.php` / `footer.php` and everything between
`<main>` tags is the template body.

## How the sizing works

Every measurement was taken from the reference design at a **1024px viewport**, then
expressed in `rem`. The root font-size is fluid:

```css
html { font-size: clamp(16px, 1.5625vw, 22.4px); }
```

16px at 1024px wide, rising to 22.4px at 1434px and holding there. Because the whole
page is in `rem`, the desktop layout scales as a single piece rather than stretching —
at 1440px it is the reference design at 1.4×, not a wider version of it.

The container follows the same idea:

```css
--container-max: 1381px;   /* 1285px of content + 2 × 48px gutters */
--container-pad: 3rem;
```

## Changing the design

Everything worth tuning lives in `:root` at the top of `css/style.css`:

| Group | What it controls |
| --- | --- |
| `--color-*` | Palette — olive brand colour, the cream surfaces, ink, borders, stars |
| `--fs-*` | Complete type scale, each value annotated with its pixel size |
| `--space-*`, `--grid-gap` | Rhythm and grid gutters |
| `--radius-*`, `--shadow-*` | Corner rounding and card elevation |
| `--container-max`, `--container-pad` | Page width and gutters |
| `--sidebar-w`, `--gutter` | Shop layout: filter column width and its gap |
| `--font-body`, `--font-display` | The two families |

Each breakpoint re-declares the `--fs-*` scale, so adjusting type for a device means
editing one block rather than hunting through rules.

The stylesheet is ordered: tokens → reset → utilities → components → homepage sections
(1–14) → inner-page components (16–24) → responsive (15, 25).

## Filters

The filter sidebar is **complete markup, deliberately inert** — a real `<form method="get">`
with named inputs (`category[]`, `min_price`, `max_price`, `color`, `material`, `rating`,
`stock`), an Apply submit and a native Reset. Nothing filters client-side; wire the query
string up server-side and the UI already works. What *is* wired: the mobile filter drawer,
the grid/list toggle and the sort control's markup.

## Responsive behaviour

| Width | Layout |
| --- | --- |
| ≥1000px | Reference layout. Shop is a fixed sidebar + product grid; product page is two columns |
| ≤1000px | Decorative insets ease back toward the grid; sidebar narrows |
| ≤900px | Burger + drawer nav, hero stacks, filters become an off-canvas drawer, 3-up grids, 3-column footer, larger type |
| ≤700px | 2-up product grids; the cart table reflows into stacked cards |
| ≤600px | Single-column benefits and footer, stacked hero features and form rows |
| ≤400px | Full-width buttons, tighter gutters |
| ≤340px | Single-column product grid |

`home-2.html` carries its own breakpoints at 1000 / 900 / 700 / 600 / 420, where the
hero stacks, the mosaic reflows to two columns and the split promo becomes vertical.

Verified free of horizontal overflow on all ten pages at 1440 / 1280 / 1024 / 900 / 768 /
600 / 414 / 375 / 320.

## JavaScript

One file, no dependencies, used only where CSS cannot do the job:

1. Mobile nav drawer (`aria-expanded`, closes on link tap)
2. Expanding header search (Escape closes, focus moves to the field)
3. Testimonial dots — scroll-snap paging, dots follow a swipe
4. Add-to-cart counter, held in memory
5. Scroll reveal via `IntersectionObserver`
6. Filter drawer — opens on mobile, closes on Escape or scrim click
7. Grid ↔ list toggle on shop and category
8. Product gallery thumbnails
9. Product tabs, with left/right arrow-key support
10. Quantity steppers that recalculate cart line totals, the subtotal and the total live,
    and reveal the empty-cart state when the last row is removed
11. Wishlist hearts — toggle on product cards, remove on the wishlist page
12. Best-seller rail arrows on `home-2` (disable at each end, follow manual scroll)

Every page renders completely without JavaScript; the reveal styles only apply once the
script adds `.js` to `<html>`. `prefers-reduced-motion` disables all animation.

## Images

The screenshot was the only source material, so every photo is sliced from it and
upscaled, then reused across the catalogue. They are ordinary files — drop replacements
in at the same paths and nothing else needs to change. The icons, logo sprig and heading
ornaments are inline SVG, so they stay sharp at any size and take their colour from CSS.

## Notes

- **Blog** stays in the nav pointing at `#` — no blog templates were requested. Add
  `blog.html` / `post.html` and update the two `NAV` entries in the header markup.
- **Product data is demo content.** Twelve products are built from the six available
  photographs; prices, SKUs, stock counts and review text are placeholders.
- The footer's Customer Service column links **My Wishlist** where the original design
  read "My Account", so `wishlist.html` has a home in the navigation.
