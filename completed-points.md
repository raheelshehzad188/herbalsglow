# Hair Colors — completed points

Site: https://haircolor.nexarankai.com/

## 1. Footer social icons come from admin

Icons show only when a full `https://` link is saved. WhatsApp uses the phone number.

- Admin: https://haircolor.nexarankai.com/admin/setting/social
- WhatsApp / phone: https://haircolor.nexarankai.com/admin/setting/general
- Front: https://haircolor.nexarankai.com/

## 2. Product page header matches the homepage

Top bar and main header on the product page use the same height as the homepage.

- Front: https://haircolor.nexarankai.com/product/apple-hair-color
- Compare: https://haircolor.nexarankai.com/

## 3. Top bar text is editable

The three lines above the logo (delivery, original products, cash on delivery) and the Need Help number are saved in General settings.

- Admin: https://haircolor.nexarankai.com/admin/setting/general
- Front: https://haircolor.nexarankai.com/

## 4. Product meta description under the price

The short line under stock on the product page is the SEO meta description. The long formatted description stays in the Description tab.

- Admin (product → SEO → meta description): https://haircolor.nexarankai.com/admin/product_form/92
- Front: https://haircolor.nexarankai.com/product/apple-hair-color

## 5. Images are WebP

Existing product, brand, category, logo, review, and testimonial images were converted to WebP. New product uploads (main image, gallery, shades) are saved as WebP. JPG, PNG, GIF, and AVIF uploads are converted. SVG logos stay SVG.

- Example image: https://haircolor.nexarankai.com/images/products/1793962850.webp
- Upload from: https://haircolor.nexarankai.com/admin/products

## 6. Category images show in admin

Category thumbnails load from `/images/category/...`.

- Admin: https://haircolor.nexarankai.com/admin/category

## 7. Category page is not the shop page

Opening a category shows that category name, its products, a breadcrumb (Home > category), and the category description when one is saved.

- Cream: https://haircolor.nexarankai.com/category/hair-color-cream
- Gel (has a description): https://haircolor.nexarankai.com/category/hair-color-gel
- Shampoo: https://haircolor.nexarankai.com/category/hair-color-shampoo
- Top Rated: https://haircolor.nexarankai.com/category/top-rated-hair-colors
- Edit description: https://haircolor.nexarankai.com/admin/category

## 8. View all categories is one page

Homepage “View all” for categories opens every category on a single page.

- Page: https://haircolor.nexarankai.com/categories
- Homepage block: https://haircolor.nexarankai.com/#categories

## 9. View all brands is one page

Homepage “View all” for brands opens every brand on a single page.

- Page: https://haircolor.nexarankai.com/brands
- Homepage block: https://haircolor.nexarankai.com/#brands

## 10. Brands and Shades can be turned off

On Home page settings, Shop by brand and Shades each have an Active checkbox. Off hides that block on the homepage. On shows it. Both are on now.

- Admin: https://haircolor.nexarankai.com/admin/setting/homepage
- Brands: https://haircolor.nexarankai.com/#brands
- Shades: https://haircolor.nexarankai.com/#shades
