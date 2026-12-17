# Product add form — validation & field tests

**Site:** https://haircolor.nexarankai.com/admin/product_form  
**Updated:** 27 Nov 2026

## Required fields (new product)

| Field | Rule | Message |
|--------|------|---------|
| Product name | required, max 255 | Product name is required. |
| URL handle (slug) | required, lowercase/hyphens only | URL handle / regex messages |
| Selling price | required, number ≥ 0 | Selling price is required. |
| Category | required | Please select a category. |
| Featured image | required on create, image ≤ 5MB | Featured image is required… |

## Optional with rules

| Field | Rule |
|--------|------|
| Discount price | number; cannot exceed selling price |
| Quantity | integer ≥ 0 |
| SEO title | max 70 |
| Meta description | max 160 |
| Gallery images | each ≤ 5MB |
| Tags, size, made in, type, descriptions | optional |

## Behaviour on error (redirect back)

- Text fields use **`old()`** + **browser draft** (sessionStorage).
- **`_form_snapshot`** hidden JSON is sent on every save so if multipart POST is truncated, server still gets name/slug/price/category.
- Empty file inputs are **disabled** before submit; if no files chosen, form posts as normal POST (not huge multipart).
- Field-level “required” messages **only show if the field is still empty** (no more “filled box + required error” confusion).

## Manual test checklist (Dilshad)

1. Hard refresh add product page.
2. Save empty → errors: name, slug, price, category, image.
3. Fill name + slug only, Save → other errors; **filled values stay**.
4. Add price + category, no image → **only image error**.
5. Add small featured image (<2MB) → **Product Saved Successfully**.
6. Edit product → change price only → save without new image → OK.

## Automated matrix (VPS)

```bash
ssh root@109.123.252.43 'cd /var/www/projects/shoppakistan && php scripts/product_form_field_matrix.php'
```

Script path: `scripts/product_form_field_matrix.php` (run after deploy).

Expected: all **PASS** (empty create, snapshot merge, old input, valid create, SEO max length).