<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admins;
use App\Http\Controllers\Front;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/clear-cache', function() {
    foreach (['route:clear', 'view:clear', 'cache:clear', 'config:clear'] as $cmd) {
        try {
            \Artisan::call($cmd);
        } catch (\Throwable $e) {
            // ignore
        }
    }
    return response('Application cache cleared', 200, ['Content-Type' => 'text/plain']);
});
Route::get('/test',[Admins\AdminController::class,'test'])->name('test');

/* ===================== Super Admin (platform) ===================== */
Route::prefix('/superadmin')->name('superadmin.')->middleware('saas.suite')->group(function () {
    Route::get('/login', [\App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'login'])->name('login');
    Route::post('/login', [\App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'loginSubmit'])->name('login.submit');
    Route::get('/logout', [\App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'logout'])->name('logout');

    Route::middleware(['superadmin'])->group(function () {
        Route::get('/', [\App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/dashboard', [\App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'dashboard']);
        Route::get('/stores', [\App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'stores'])->name('stores');
        Route::get('/stores/create', [\App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'storeCreate'])->name('stores.create');
        Route::post('/stores', [\App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'storeSave'])->name('stores.store');
        Route::get('/stores/{id}/edit', [\App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'storeEdit'])->name('stores.edit');
        Route::post('/stores/{id}', [\App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'storeSave'])->name('stores.update');
        Route::post('/stores/{id}/delete', [\App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'storeDelete'])->name('stores.delete');

        Route::get('/website', [\App\Http\Controllers\SuperAdmin\CmsController::class, 'website'])->name('cms.website');
        Route::post('/website', [\App\Http\Controllers\SuperAdmin\CmsController::class, 'websiteSave'])->name('cms.website.save');

        Route::get('/google-search-console', [\App\Http\Controllers\SuperAdmin\GoogleSearchConsoleController::class, 'index'])->name('gsc.index');
        Route::post('/google-search-console', [\App\Http\Controllers\SuperAdmin\GoogleSearchConsoleController::class, 'save'])->name('gsc.save');
        Route::get('/google-search-console/connect', [\App\Http\Controllers\SuperAdmin\GoogleSearchConsoleController::class, 'connect'])->name('gsc.connect');
        Route::get('/google-search-console/callback', [\App\Http\Controllers\SuperAdmin\GoogleSearchConsoleController::class, 'callback'])->name('gsc.callback');
        Route::post('/google-search-console/disconnect', [\App\Http\Controllers\SuperAdmin\GoogleSearchConsoleController::class, 'disconnect'])->name('gsc.disconnect');
        Route::post('/google-search-console/test', [\App\Http\Controllers\SuperAdmin\GoogleSearchConsoleController::class, 'test'])->name('gsc.test');

        Route::get('/integration-apps', [\App\Http\Controllers\SuperAdmin\IntegrationAppsController::class, 'index'])->name('integration_apps.index');
        Route::post('/integration-apps', [\App\Http\Controllers\SuperAdmin\IntegrationAppsController::class, 'save'])->name('integration_apps.save');

        Route::get('/plans', [\App\Http\Controllers\SuperAdmin\CmsController::class, 'plans'])->name('cms.plans');
        Route::get('/themes-gallery', [\App\Http\Controllers\SuperAdmin\CmsController::class, 'themes'])->name('cms.themes');
        Route::get('/apps-directory', [\App\Http\Controllers\SuperAdmin\CmsController::class, 'apps'])->name('cms.apps');
        Route::get('/faqs', [\App\Http\Controllers\SuperAdmin\CmsController::class, 'faqs'])->name('cms.faqs');
        Route::get('/feature-cards', [\App\Http\Controllers\SuperAdmin\CmsController::class, 'features'])->name('cms.features');
        Route::get('/cms/{type}/create', [\App\Http\Controllers\SuperAdmin\CmsController::class, 'form'])->name('cms.create');
        Route::post('/cms/{type}', [\App\Http\Controllers\SuperAdmin\CmsController::class, 'save'])->name('cms.store');
        Route::get('/cms/{type}/{id}/edit', [\App\Http\Controllers\SuperAdmin\CmsController::class, 'form'])->name('cms.edit');
        Route::post('/cms/{type}/{id}', [\App\Http\Controllers\SuperAdmin\CmsController::class, 'save'])->name('cms.update');
        Route::post('/cms/{type}/{id}/delete', [\App\Http\Controllers\SuperAdmin\CmsController::class, 'delete'])->name('cms.delete');
    });
});

/* Public Shopify-like SaaS marketing site (super admin edits this) */
Route::prefix('/platform')->group(function () {
    Route::get('/', [\App\Http\Controllers\Platform\SiteController::class, 'home']);
    Route::get('/products', [\App\Http\Controllers\Platform\SiteController::class, 'products']);
    Route::get('/themes', [\App\Http\Controllers\Platform\SiteController::class, 'themes']);
    Route::get('/apps', [\App\Http\Controllers\Platform\SiteController::class, 'apps']);
    Route::get('/pricing', [\App\Http\Controllers\Platform\SiteController::class, 'pricing']);
    Route::get('/start', [\App\Http\Controllers\Platform\SiteController::class, 'start']);
    Route::post('/start', [\App\Http\Controllers\Platform\SiteController::class, 'startSubmit']);
});

// Static assets routes - must be at the very beginning
Route::get('/images/{path}', function ($path) {
    $fullPath = public_path('images/' . $path);
    $realBase = realpath(public_path('images'));
    $realFile = realpath($fullPath);

    if (!$realBase || !$realFile || strpos($realFile, $realBase) !== 0 || !is_file($realFile)) {
        abort(404);
    }

    $mime = mime_content_type($realFile) ?: 'application/octet-stream';
    // PNG saved as .webp still works; prefer correct mime by content
    return response()->file($realFile, [
        'Content-Type' => $mime,
        'Cache-Control' => 'public, max-age=604800',
    ]);
})->where('path', '.*');

Route::get('/theme2/css/{file}', function($file) {
    $path = public_path("theme2/css/{$file}");
    if (file_exists($path)) {
        return response()->file($path, ['Content-Type' => 'text/css']);
    }
    abort(404);
});

Route::get('/theme2/js/{file}', function($file) {
    $path = public_path("theme2/js/{$file}");
    if (file_exists($path)) {
        return response()->file($path, ['Content-Type' => 'application/javascript']);
    }
    abort(404);
});

// Theme2 assets routes
Route::get('/theme2/css/{file}', function($file) {
    $path = public_path("theme2/css/{$file}");
    if (file_exists($path)) {
        return response()->file($path, ['Content-Type' => 'text/css']);
    }
    abort(404);
});

Route::get('/theme2/js/{file}', function($file) {
    $path = public_path("theme2/js/{$file}");
    if (file_exists($path)) {
        return response()->file($path, ['Content-Type' => 'application/javascript']);
    }
    abort(404);
});



Route::get('/theme3/css/{file}', function($file) {
    $path = public_path("theme3/css/{$file}");
    if (file_exists($path)) {
        $type = str_ends_with($file, '.css') ? 'text/css' : 'text/plain';
        return response()->file($path, ['Content-Type' => $type]);
    }
    abort(404);
})->where('file', '.*');

Route::get('/theme3/js/{file}', function($file) {
    $path = public_path("theme3/js/{$file}");
    if (file_exists($path)) {
        return response()->file($path, ['Content-Type' => 'application/javascript']);
    }
    abort(404);
})->where('file', '.*');



Route::get('/wishlist/{id}',[Front\FrontController::class,'wishlist']); 
Route::get('/my_wishlist',[Front\FrontController::class,'my_wishlist']); 

// Admin routes - must be before catch-all route
Route::get('/admin', function () {
    return redirect(url('/admin/login'));
});
Route::name('admins.')->prefix('/admin')->group(function () {
    
    
    Route::get('/login',[Admins\AdminController::class,'adminloginpage'])->name('login')->middleware('adminnotlogedin');
    Route::post('/login',[Admins\AdminController::class,'admin_login_submit'])->name('admin_login_submit');
    Route::get('/logout', [Admins\AdminController::class,'logout']);

    Route::middleware(['adminlogedin'])->group(function () { 

        Route::get('/dashboard',[Admins\AdminController::class,'dashboard'])->name('dashboard')->middleware('adminlogedin');
    
        Route::any('/category/{id?}/{delete?}',[Admins\AdminController::class,'category'])->name('category');
        Route::any('/collection/{id?}/{delete?}',[Admins\AdminController::class,'collection'])->name('collection');
        Route::any('/colors/{id?}/{delete?}',[Admins\AdminController::class,'colors'])->name('colors');
        Route::any('/size/{id?}/{delete?}',[Admins\AdminController::class,'size'])->name('size');
        Route::any('/boxs/{id?}/{delete?}',[Admins\AdminController::class,'boxs'])->name('boxs');
        Route::any('/clarity/{id?}/{delete?}',[Admins\AdminController::class,'clarity'])->name('clarity');
        Route::any('/home_cats/{id?}/{delete?}',[Admins\AdminController::class,'home_cats'])->name('home_cats');
        Route::any('/shap/{id?}/{delete?}',[Admins\AdminController::class,'shap'])->name('shap');
        Route::any('/blog_category/{id?}/{delete?}',[Admins\AdminController::class,'blog_category'])->name('blog_category');
        Route::any('/media/{id?}/{delete?}',[Admins\AdminController::class,'media'])->name('media');
        Route::get('/blog_category',[Admins\AdminController::class,'blog_category'])->name('blog_category');
        Route::get('/blog',[Admins\AdminController::class,'blog'])->name('blog');
        Route::any('/blog/{id?}/{delete?}',[Admins\AdminController::class,'blog'])->name('blog');
    
        Route::any('/coupon/{id?}/{delete?}',[Admins\AdminController::class,'coupon'])->name('coupon');
        Route::any('/orders',[Admins\AdminController::class,'orders'])->name('orders');
        Route::any('/order-detail/{id?}',[Admins\AdminController::class,'detail'])->name('order.detail');
        Route::any('/contact',[Admins\AdminController::class,'contact'])->name('contact');
        Route::any('/complete_orders',[Admins\AdminController::class,'complete_orders'])->name('complete_orders');
        Route::any('/brand/{id?}/{delete?}',[Admins\AdminController::class,'brand'])->name('brand');
        Route::any('/subcategory/{id?}/{delete?}',[Admins\AdminController::class,'subcategory'])->name('subcategory');
        Route::any('/news_letters/{id?}/{delete?}',[Admins\AdminController::class,'news_letters'])->name('news_letters');
        Route::get('/products',[Admins\AdminController::class,'products'])->name('products');
        Route::any('/product_form/{id?}',[Admins\AdminController::class,'product_form'])->name('product_form');
        Route::get('/seo/ctr', [\App\Http\Controllers\Admins\SeoCtrController::class, 'show'])->name('seo.ctr');
        Route::get('/pages',[Admins\AdminController::class,'pages'])->name('pages');
        Route::get('/menus', [\App\Http\Controllers\Admins\MenuController::class, 'index'])->name('menus');
        Route::post('/menus', [\App\Http\Controllers\Admins\MenuController::class, 'store'])->name('menus.store');
        Route::get('/menus/{id}', [\App\Http\Controllers\Admins\MenuController::class, 'edit'])->name('menus.edit');
        Route::post('/menus/{id}', [\App\Http\Controllers\Admins\MenuController::class, 'update'])->name('menus.update');
        Route::get('/menus/{id}/delete', [\App\Http\Controllers\Admins\MenuController::class, 'destroy'])->name('menus.destroy');
        Route::post('/menus/{id}/items', [\App\Http\Controllers\Admins\MenuController::class, 'storeItem'])->name('menus.items.store');
        Route::post('/menus/{id}/items/sort', [\App\Http\Controllers\Admins\MenuController::class, 'sortItems'])->name('menus.items.sort');
        Route::post('/menus/{id}/items/{itemId}', [\App\Http\Controllers\Admins\MenuController::class, 'updateItem'])->name('menus.items.update');
        Route::get('/menus/{id}/items/{itemId}/delete', [\App\Http\Controllers\Admins\MenuController::class, 'destroyItem'])->name('menus.items.destroy');
        Route::get('/menus', [\App\Http\Controllers\Admins\MenuController::class, 'index'])->name('menus');
        Route::post('/menus', [\App\Http\Controllers\Admins\MenuController::class, 'store'])->name('menus.store');
        Route::get('/menus/{id}', [\App\Http\Controllers\Admins\MenuController::class, 'edit'])->name('menus.edit');
        Route::post('/menus/{id}', [\App\Http\Controllers\Admins\MenuController::class, 'update'])->name('menus.update');
        Route::get('/menus/{id}/delete', [\App\Http\Controllers\Admins\MenuController::class, 'destroy'])->name('menus.destroy');
        Route::post('/menus/{id}/items', [\App\Http\Controllers\Admins\MenuController::class, 'storeItem'])->name('menus.items.store');
        Route::post('/menus/{id}/items/sort', [\App\Http\Controllers\Admins\MenuController::class, 'sortItems'])->name('menus.items.sort');
        Route::post('/menus/{id}/items/{itemId}', [\App\Http\Controllers\Admins\MenuController::class, 'updateItem'])->name('menus.items.update');
        Route::get('/menus/{id}/items/{itemId}/delete', [\App\Http\Controllers\Admins\MenuController::class, 'destroyItem'])->name('menus.items.destroy');
        Route::get('/msections',[Admins\AdminController::class,'msections'])->name('msections'); 
        Route::get('/dsection/{id?}',[Admins\AdminController::class,'dsection'])->name('dsection');
        Route::get('/setting', [Admins\AdminController::class, 'setting'])->name('setting');
        Route::match(['get', 'post'], '/setting/{section}', [Admins\AdminController::class, 'setting'])
            ->where('section', 'general|homepage|social|seo|permalinks|theme')
            ->name('setting.section');
        Route::get('/theme-settings',[Admins\AdminController::class,'themeSettings'])->name('theme_settings');
        Route::post('/theme-settings',[Admins\AdminController::class,'themeSettings']);
        Route::get('/learn_setting',[Admins\AdminController::class,'learn_setting'])->name('learn_setting');
        Route::any('/learn_setting/{id?}',[Admins\AdminController::class,'learn_setting'])->name('learn_setting');
        Route::any('/page_form/{id?}',[Admins\AdminController::class,'page_form'])->name('page_form');
        // Route::any('/section_form/{id?}',[Admins\AdminController::class,' page_form'])->name('page_form'); 
        Route::get('/product/delete/{id}',[Admins\AdminController::class,'product_delete'])->name('product_delete');
        Route::get('/gallery/delete/{id}',[Admins\AdminController::class,'gallery_delete'])->name('gallery_delete');
        Route::get('/order/delete/{id}',[Admins\AdminController::class,'order_delete'])->name('order_delete');
        Route::get('/meg/delete/{id}',[Admins\AdminController::class,'meg_delete'])->name('meg_delete');
        Route::get('order/edit/{id}',[Admins\AdminController::class,'order_edit'])->name('edit_order');
        Route::post('/order/up_delivery_status',[Admins\AdminController::class,'up_delivery_status'])->name('up_delivery_status');
        Route::get('/pages/delete/{id}',[Admins\AdminController::class,'page_delete'])->name('page_delete');
        Route::get('/sections/delete/{id}',[Admins\AdminController::class,'section_delete'])->name('section_delete');
        Route::post('/get_subCategory_html',[Admins\AdminController::class,'get_subCategory_html'])->name('get_subCategory_html');
        Route::any('/update_product_status',[Admins\AdminController::class,'update_product_status'])->name('update_product_status');
        Route::post('/update_product_featured',[Admins\AdminController::class,'update_product_featured'])->name('update_product_featured');
        Route::post('/show_on_home',[Admins\AdminController::class,'show_on_home'])->name('show_on_home');
        Route::post('/update_review_status',[Admins\AdminController::class,'update_review_status'])->name('update_review_status');
        Route::any('/review',[Admins\AdminController::class,'review'])->name('review');
        Route::get('/review/delete/{id}',[Admins\AdminController::class,'review_delete'])->name('review_delete');
    
        Route::get('/posts',[Admins\AdminController::class,'posts'])->name('posts');
        Route::get('/admin',[Admins\AdminController::class,'admin'])->name('admin');
        Route::get('/profile',[Admins\AdminController::class,'profile'])->name('profile');
        Route::post('/profile',[Admins\AdminController::class,'updateProfile'])->name('profile.update');
        Route::post('/create_admin',[Admins\AdminController::class,'create_admin'])->name('create_admin');
        Route::post('/update_admin',[Admins\AdminController::class,'update_admin'])->name('update_admin');
        Route::get('/delete_admin/{id}',[Admins\AdminController::class,'delete_admin'])->name('delete_admin');
        Route::any('/delete_order',[Admins\AdminController::class,'delete_order'])->name('delete_order');
        Route::any('/post_form/{id?}',[Admins\AdminController::class,'post_form'])->name('post_form');
        Route::get('/post/delete/{id}',[Admins\AdminController::class,'post_delete'])->name('post_delete');
        
        Route::any('/slider/{id?}/{delete?}',[Admins\AdminController::class,'slider'])->name('slider');
        Route::any('/clients/{id?}/{delete?}',[Admins\AdminController::class,'clients'])->name('clients');
        Route::any('/payment-methods/{id?}/{delete?}',[Admins\AdminController::class,'payment_methods'])->name('payment_methods');
        Route::any('/faq/{id?}/{delete?}',[Admins\AdminController::class,'faq'])->name('faq');
        Route::any('/testimonials/{id?}/{delete?}',[\App\Http\Controllers\Admins\TestimonialController::class,'index'])->name('testimonials');
        Route::get('/integrations',[Admins\IntegrationController::class,'index'])->name('integrations');
        Route::post('/integrations',[Admins\IntegrationController::class,'save'])->name('integrations.save');
        Route::get('/integrations/meta/connect',[Admins\IntegrationController::class,'connectMeta'])->name('integrations.meta.connect');
        Route::get('/integrations/meta/callback',[Admins\IntegrationController::class,'callbackMeta'])->name('integrations.meta.callback');
        Route::get('/integrations/tiktok/connect',[Admins\IntegrationController::class,'connectTikTok'])->name('integrations.tiktok.connect');
        Route::get('/integrations/tiktok/callback',[Admins\IntegrationController::class,'callbackTikTok'])->name('integrations.tiktok.callback');
        Route::post('/integrations/{provider}/disconnect',[Admins\IntegrationController::class,'disconnect'])->name('integrations.disconnect');
        Route::post('/integrations/{provider}/sync-catalog',[Admins\IntegrationController::class,'syncCatalog'])->name('integrations.sync');
        Route::post('/integrations/{provider}/test-event',[Admins\IntegrationController::class,'testEvent'])->name('integrations.test_event');

        Route::get('/flush-data', [\App\Http\Controllers\Admins\FlushDataController::class, 'index'])->name('flush_data');
        Route::post('/flush-data', [\App\Http\Controllers\Admins\FlushDataController::class, 'flush'])->name('flush_data.run');

        Route::get('/import-data', [\App\Http\Controllers\Admins\ShopifyImportController::class, 'index'])->name('import_data');
        Route::post('/import-data/shopify/connect', [\App\Http\Controllers\Admins\ShopifyImportController::class, 'connect'])->name('import_data.connect');
        Route::post('/import-data/shopify/test', [\App\Http\Controllers\Admins\ShopifyImportController::class, 'testConnection'])->name('import_data.test');
        Route::post('/import-data/shopify/fetch-products', [\App\Http\Controllers\Admins\ShopifyImportController::class, 'fetchProducts'])->name('import_data.fetch');
        Route::post('/import-data/shopify/oauth', [\App\Http\Controllers\Admins\ShopifyImportController::class, 'connectOAuth'])->name('import_data.oauth');
        Route::get('/import-data/shopify/callback', [\App\Http\Controllers\Admins\ShopifyImportController::class, 'callback'])->name('import_data.callback');
        Route::post('/import-data/shopify/disconnect', [\App\Http\Controllers\Admins\ShopifyImportController::class, 'disconnect'])->name('import_data.disconnect');
        Route::get('/import-data/shopify/status', [\App\Http\Controllers\Admins\ShopifyImportController::class, 'progress'])->name('import_data.status');
        Route::post('/import-data/config', [\App\Http\Controllers\Admins\ShopifyImportController::class, 'saveConfig'])->name('import_data.config');
        Route::post('/import-data/start', [\App\Http\Controllers\Admins\ShopifyImportController::class, 'start'])->name('import_data.start');
        Route::post('/import-data/reviews-only', [\App\Http\Controllers\Admins\ShopifyImportController::class, 'startReviewsOnly'])->name('import_data.reviews_only');
        Route::post('/import-data/blogs-only', [\App\Http\Controllers\Admins\ShopifyImportController::class, 'startBlogsOnly'])->name('import_data.blogs_only');
        Route::post('/import-data/categories-only', [\App\Http\Controllers\Admins\ShopifyImportController::class, 'startCategoriesOnly'])->name('import_data.categories_only');
        Route::post('/import-data/brands-only', [\App\Http\Controllers\Admins\ShopifyImportController::class, 'startBrandsOnly'])->name('import_data.brands_only');
        Route::post('/import-data/pages-only', [\App\Http\Controllers\Admins\ShopifyImportController::class, 'startPagesOnly'])->name('import_data.pages_only');
        Route::post('/import-data/tick', [\App\Http\Controllers\Admins\ShopifyImportController::class, 'tickBatch'])->name('import_data.tick');
        Route::post('/import-data/shopify/import', [\App\Http\Controllers\Admins\ShopifyImportController::class, 'start'])->name('import_data.import');
        Route::get('/import-data/progress', [\App\Http\Controllers\Admins\ShopifyImportController::class, 'progress'])->name('import_data.progress');
        Route::get('/import-data/shopify/import-status', [\App\Http\Controllers\Admins\ShopifyImportController::class, 'progress'])->name('import_data.import_status');
        Route::post('/import-data/cancel', [\App\Http\Controllers\Admins\ShopifyImportController::class, 'cancel'])->name('import_data.cancel');
        Route::post('/import-data/retry', [\App\Http\Controllers\Admins\ShopifyImportController::class, 'retryFailed'])->name('import_data.retry');
        Route::get('/import-data/failed', [\App\Http\Controllers\Admins\ShopifyImportController::class, 'failedItems'])->name('import_data.failed');

        Route::post('/import-data/woocommerce/connect', [\App\Http\Controllers\Admins\WooCommerceImportController::class, 'connect'])->name('import_data.woo.connect');
        Route::post('/import-data/woocommerce/test', [\App\Http\Controllers\Admins\WooCommerceImportController::class, 'testConnection'])->name('import_data.woo.test');
        Route::post('/import-data/woocommerce/fetch-products', [\App\Http\Controllers\Admins\WooCommerceImportController::class, 'fetchProducts'])->name('import_data.woo.fetch');
        Route::post('/import-data/woocommerce/disconnect', [\App\Http\Controllers\Admins\WooCommerceImportController::class, 'disconnect'])->name('import_data.woo.disconnect');
        Route::get('/import-data/woocommerce/status', [\App\Http\Controllers\Admins\WooCommerceImportController::class, 'progress'])->name('import_data.woo.status');
        Route::post('/import-data/woocommerce/config', [\App\Http\Controllers\Admins\WooCommerceImportController::class, 'saveConfig'])->name('import_data.woo.config');
        Route::post('/import-data/woocommerce/start', [\App\Http\Controllers\Admins\WooCommerceImportController::class, 'start'])->name('import_data.woo.start');
        Route::post('/import-data/woocommerce/tick', [\App\Http\Controllers\Admins\WooCommerceImportController::class, 'tickBatch'])->name('import_data.woo.tick');
        Route::post('/import-data/woocommerce/cancel', [\App\Http\Controllers\Admins\WooCommerceImportController::class, 'cancel'])->name('import_data.woo.cancel');
        Route::post('/import-data/woocommerce/retry', [\App\Http\Controllers\Admins\WooCommerceImportController::class, 'retryFailed'])->name('import_data.woo.retry');
        Route::get('/import-data/woocommerce/failed', [\App\Http\Controllers\Admins\WooCommerceImportController::class, 'failedItems'])->name('import_data.woo.failed');

    });
    

    




});


Route::get('/',[Front\FrontController::class,'home1'])->name('home1');
Route::get('/sitemap',[Front\FrontController::class,'index'])->name('sitemap');
Route::get('/categories_sitemap',[Front\FrontController::class,'categories'])->name('categories_sitemap');
Route::get('/products_tag',[Front\FrontController::class,'products_tag'])->name('products_tag');
Route::get('/shop/{id}',[Front\FrontController::class,'shop'])->name('shop');
Route::any('/shop',[Front\FrontController::class,'shop'])->name('shop');
Route::get('/product/{id}',[Front\FrontController::class,'product_detail']);
Route::get('/products/{id}',[Front\FrontController::class,'product_detail']);

Route::get('/tags/{id}',[Front\FrontController::class,'tags_detail']);
Route::get('/blog',[Front\FrontController::class,'blogs']);
Route::get('/blogs',[Front\FrontController::class,'blogs']);
Route::get('/blogs/{blogHandle}/{articleHandle}',[Front\FrontController::class,'blog_detail_shopify']);
Route::get('/blogs/{blogHandle}',[Front\FrontController::class,'blog_category_shopify']);
Route::get('/blog/{id}',[Front\FrontController::class,'blog_detail']);
Route::get('/categories',[Front\FrontController::class,'categories_index']);
Route::get('/category/{slug}',[Front\FrontController::class,'category_detail']);
Route::get('/categories/{slug}',[Front\FrontController::class,'category_detail']);
Route::get('/collections/all',[Front\FrontController::class,'collections'])->name('collections');
Route::get('/collections', function () {
    return redirect(collections_index_url(), 301);
});
Route::get('/collections/{handle}',[Front\FrontController::class,'collection_detail'])->where('handle', '^(?!all$).+');
Route::get('/collection/{handle}',[Front\FrontController::class,'collection_detail']);
Route::get('/blog_category/{id}',[Front\FrontController::class,'blog_category']);
Route::get('/shape/{id}',[Front\FrontController::class,'shape_detail']);
Route::get('/brands',[Front\FrontController::class,'brands_index']);
Route::get('/brand/{id}',[Front\FrontController::class,'brand_detail']);
Route::get('/product-tag/{id}',[Front\FrontController::class,'tags_detail']);
Route::get('/search',[Front\FrontController::class,'search_results']);
Route::get('/search/{slug}',[Front\FrontController::class,'search_detail1']);
Route::get('/api/live-search',[Front\FrontController::class,'liveSearch'])->name('live.search');
Route::get('/order',[Front\FrontController::class,'order']);
Route::get('/cart',[Front\FrontController::class,'cart']);
Route::get('/contact',[Front\FrontController::class,'contact']);
Route::post('cart/increment',[Front\CartController::class,'increment'] );
Route::post('cart/decrement', [Front\CartController::class,'decrement'] );
Route::get('cart/remove/{id}', [Front\CartController::class,'remove']);
Route::post('cart/clear', [Front\CartController::class,'clear']);
Route::get('login', [Front\FrontController::class,'login']);
Route::get('logout', [Front\FrontController::class,'logout']);
Route::post('register', [Front\FrontController::class,'register']);
Route::get('user_register', [Front\FrontController::class,'user_register']);
Route::post('user_login', [Front\FrontController::class,'user_login']);
Route::get('my_account', [Front\FrontController::class,'my_account']);
Route::post('user_update', [Front\FrontController::class,'user_update']);
Route::get('checkout', [Front\FrontController::class,'checkout']);
Route::get('guest_checkout', [Front\FrontController::class,'guest_checkout']);
Route::get('track_order', [Front\FrontController::class,'track_order']);
Route::get('thankyou/{id}', [Front\FrontController::class,'thankyou'])->name('thankyou');

Route::get('/page/{slug}',[Front\FrontController::class,'page_detail']);
Route::get('/pages/{slug}',[Front\FrontController::class,'page_detail']);
Route::get('/about',[Front\FrontController::class,'about'])->name('about');
Route::get('/shipping',[Front\FrontController::class,'shipping'])->name('shipping');
Route::get('/learn',[Front\FrontController::class,'learn'])->name('learn');
Route::get('/faq',[Front\FrontController::class,'faq'])->name('faq');
Route::get('/reviews',[Front\FrontController::class,'reviews'])->name('reviews');
Route::post('/order',[Front\FrontController::class,'order'])->name('order');
Route::post('/cart_data',[Front\FrontController::class,'cart_data'])->name('cart_data');
Route::post('/hearder_cart',[Front\FrontController::class,'hearder_cart'])->name('hearder_cart');
Route::post('/order_submit',[Front\FrontController::class,'order_submit'])->name('order_submit');
Route::post('/instant_order',[Front\FrontController::class,'instant_order'])->name('instant_order');
Route::post('/blod_comment',[Front\FrontController::class,'blod_comment'])->name('blod_comment');
Route::post('/rating_submit',[Front\FrontController::class,'rating_submit'])->name('rating_submit');
Route::post('/faq_submit',[Front\FrontController::class,'faq_submit'])->name('faq_submit');
Route::post('/contact_us',[Front\FrontController::class,'contact_us'])->name('contact_us');
Route::post('/trackorder',[Front\FrontController::class,'trackorder'])->name('trackorder');
Route::any('/import',[Front\FrontController::class,'import'])->name('import');
Route::any('/import_tag',[Front\FrontController::class,'import_tag'])->name('import_all');
Route::any('/import_all/{id}',[Front\FrontController::class,'import_all'])->name('import_all');
Route::get('/api/product/{pid}', [Front\ProductApiController::class, 'getProductData'])->name('api.product.data');
Route::get('/api/brand/{bid}', [Front\ProductApiController::class, 'getBrandData'])->name('api.brand.data');
Route::get('/api/subcategory/{cid}', [Front\ProductApiController::class, 'getSubcategoryData'])->name('api.subcategory.data');

Route::post('/get_selected_shap',[Front\FrontController::class,'get_selected_shap'])->name('get_selected_shap');
Route::post('/get_selected_color',[Front\FrontController::class,'get_selected_color'])->name('get_selected_color');
Route::post('/get_selected_size',[Front\FrontController::class,'get_selected_size'])->name('get_selected_size');
Route::post('/get_selected_detail',[Front\FrontController::class,'get_selected_detail'])->name('get_selected_detail');
Route::any('/get_selected_price',[Front\FrontController::class,'get_selected_price'])->name('get_selected_price');
Route::post('/cart/add', [Front\CartController::class,'add'])->name('cart');
Route::get('/cart/data', [Front\CartController::class,'getCartData'])->name('cart.data');
Route::POST('/subcribe_newsletter',[Front\FrontController::class,'subcribe_newsletter'])->name('subcribe_newsletter');
Route::any('/forget_pass',[Front\FrontController::class,'forget_pass'])->name('forget_pass');
Route::get('/load-more-products',[Front\FrontController::class,'loadMoreProducts'])->name('load-more-products');

// Catch-all route - must be last, exclude admin routes
Route::get('/{slug}',[Front\FrontController::class,'find'])->where('slug', '^(?!admin|platform|superadmin).*$');




