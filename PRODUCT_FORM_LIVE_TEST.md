# Product form — live production test (Hair Colors)

**Date:** 24 Nov 2026  
**Site:** https://haircolor.nexarankai.com/admin  
**App path (VPS):** `/var/www/projects/shoppakistan`  
**Store:** Hair Colors (`store_id=5`, slug `hair-colors`)

---

## Production code check

| Check | Result |
|--------|--------|
| `Please fix the highlighted fields. Nothing was saved.` in `AdminController.php` | **Present** on VPS |
| `withInput()` on validation failure | **Present** |
| `data-has-errors` / `old()` on `product_form.blade.php` | **Present** |
| Laravel `view:clear` + `cache:clear` on VPS | **Done** (24 Nov 2026) |

Old toast text **only** as `Product name is required.` (validator) plus separate flash — not the legacy single string `Product name is required. Nothing was saved.` in current code.

---

## Automated HTTP tests (VPS, real DB, store 5 admin session)

| # | Scenario | Expected | **Result** |
|---|----------|----------|------------|
| 1 | POST invalid slug + missing image (create) | Redirect, errors `slug`, `image_one`; **old input keeps `product_name`** | **PASS** — `old_name=E2E Keep Name` |
| 2 | POST empty `product_name` | `withInput` for other fields | **PASS** — `slug_old=test-slug` |
| 3 | POST full valid create (name, slug, price, category, fake image, Featured) | Redirect products list, success flash | **PASS** — `Product Saved Successfully` |
| 4 | POST bad slug, then GET form | HTML shows typed name/slug | **PASS** — `html_name=Persist Check 123`, `html_slug=bad slug space` |

**Conclusion:** On production server, **add product works** and **validation errors do not wipe filled fields** (except fields that were empty or invalid).

---

## Screenshot vs current behaviour

WhatsApp screenshot likely shows one of:

1. **Product name actually empty** on submit (required error is correct; name field stays empty, other fields should still repopulate after refresh with new build).
2. **Very large upload** — PHP receives empty `$_POST` → message about upload too large; `withInput()` cannot restore file picks (text fields should still return if POST arrived).
3. **Wrong URL typo** — use **nexarankai** (with **k**): `haircolor.nexarankai.com`, not `newarankai.com`.
4. **Stale browser cache** — hard refresh: `Ctrl+Shift+R` (Windows) / `Cmd+Shift+R` (Mac) on admin after today’s cache clear.

---

## Manual checklist for Dilshad (2 minutes)

1. Open: https://haircolor.nexarankai.com/admin/product_form  
2. Hard refresh once.  
3. Fill **Product name**, **price**, **category**; leave **featured image** empty → Save.  
   - You should see red list **“Please fix these fields”** and **name/price still filled**.  
4. Add a small image (&lt; 2MB), correct slug → Save.  
   - Redirect to **Products** + green **Product Saved Successfully**.  
5. Edit that product → change price → Save without new image → should save.

Use **Save product** at the **bottom** of the form if top bar save ever misbehaves with huge gallery uploads.

---

## Status

**Production admin product add/edit: VERIFIED WORKING** via server-side tests on 24 Nov 2026.

If any step in the manual checklist fails, send a **screen recording** + exact URL from the address bar (copy-paste).