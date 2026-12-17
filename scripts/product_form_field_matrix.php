<?php
/**
 * Run on VPS: php scripts/product_form_field_matrix.php
 * Validates product add/edit rules field-by-field via HTTP kernel (no browser).
 */
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Admins\Admin;
use App\Models\Admins\Category;
use Illuminate\Http\UploadedFile;

$admin = Admin::where('store_id', 5)->first() ?: Admin::first();
$cat = Category::where('store_id', $admin->store_id ?? 0)->first() ?: Category::first();
if (!$admin || !$cat) {
    fwrite(STDERR, "Need admin + category\n");
    exit(1);
}

$session = app('session')->driver();
$session->start();
$session->put('admin', $admin);
$session->save();
$sid = $session->getId();

function hit($kernel, $method, $uri, $params, $files, $sid) {
    $request = Illuminate\Http\Request::create($uri, $method, $params, [], $files, [
        'HTTP_ACCEPT' => 'text/html',
        'HTTP_REFERER' => 'https://haircolor.nexarankai.com/admin/product_form',
        'HTTP_COOKIE' => 'laravel_session=' . $sid,
        'HTTP_HOST' => 'haircolor.nexarankai.com',
    ]);
    $request->setLaravelSession(app('session')->driver());
    return $kernel->handle($request);
}

$pass = 0;
$fail = 0;

function check($name, $ok, $detail = '') {
    global $pass, $fail;
    if ($ok) {
        $pass++;
        echo "PASS  $name" . ($detail ? " — $detail" : '') . "\n";
    } else {
        $fail++;
        echo "FAIL  $name" . ($detail ? " — $detail" : '') . "\n";
    }
}

$token = csrf_token();
$img = UploadedFile::fake()->image('feat.jpg', 200, 200);

// 1) Empty create → errors on core fields
$r = hit($kernel, 'POST', '/admin/product_form', ['_token' => $token], [], $sid);
$session->start();
$errs = session()->get('errors') ? session()->get('errors')->keys() : [];
check('empty_create_errors', count(array_intersect($errs, ['product_name', 'slug', 'selling_price', 'category_id'])) >= 4, implode(',', $errs));

// 2) Partial text + snapshot only (simulates truncated POST)
$snap = json_encode([
    'product_name' => 'Snapshot Product',
    'slug' => 'snapshot-product',
    'selling_price' => '99',
    'category_id' => (string) $cat->id,
    'tags' => 'a,b',
    'size' => 'L',
]);
$r2 = hit($kernel, 'POST', '/admin/product_form', [
    '_token' => $token,
    '_form_snapshot' => $snap,
    'Featured' => '1',
], [], $sid);
$session->start();
$errs2 = session()->get('errors') ? session()->get('errors')->keys() : [];
check('snapshot_keeps_name', !in_array('product_name', $errs2, true), implode(',', $errs2));
check('snapshot_create_no_image', $r2->getStatusCode() === 302 && str_contains((string) $r2->headers->get('Location'), 'products'), implode(',', $errs2));

// 3) Bad slug + discount high → keeps old input keys
$r3 = hit($kernel, 'POST', '/admin/product_form', [
    '_token' => $token,
    'product_name' => 'Keep Me',
    'slug' => 'bad slug',
    'selling_price' => '100',
    'discount_price' => '150',
    'category_id' => (string) $cat->id,
    'image_one' => $img,
], ['image_one' => $img], $sid);
$session->start();
$old = $session->getOldInput();
check('old_input_name', ($old['product_name'] ?? '') === 'Keep Me');
check('old_input_slug', ($old['slug'] ?? '') === 'bad slug');
$errs3 = session()->get('errors') ? session()->get('errors')->keys() : [];
check('slug_discount_errors', in_array('slug', $errs3, true) && in_array('discount_price', $errs3, true));

// 4) Valid create
$name = 'Matrix ' . date('YmdHis');
$slug = 'matrix-' . time();
$img2 = UploadedFile::fake()->image('ok.jpg', 120, 120);
$r4 = hit($kernel, 'POST', '/admin/product_form', [
    '_token' => $token,
    'product_name' => $name,
    'slug' => $slug,
    'selling_price' => '250',
    'category_id' => (string) $cat->id,
    'product_quantity' => '3',
    'tags' => 'test',
    'size' => 'M',
    'Featured' => '1',
], ['image_one' => $img2], $sid);
check('valid_create_redirect', $r4->getStatusCode() === 302 && str_contains((string) $r4->headers->get('Location'), 'products'), (string) $r4->headers->get('Location'));

// 5) SEO max length
$r5 = hit($kernel, 'POST', '/admin/product_form', [
    '_token' => $token,
    'product_name' => 'SEO Test',
    'slug' => 'seo-test-' . time(),
    'selling_price' => '10',
    'category_id' => (string) $cat->id,
    'stitle' => str_repeat('x', 71),
    'image_one' => $img2,
], ['image_one' => $img2], $sid);
$session->start();
$errs5 = session()->get('errors') ? session()->get('errors')->keys() : [];
check('seo_title_max', in_array('stitle', $errs5, true));

// 6) Filled core fields, no image — must save (text-only POST)
$name6 = 'Noimg ' . date('YmdHis');
$slug6 = 'noimg-' . time();
$r6 = hit($kernel, 'POST', '/admin/product_form', [
    '_token' => $token,
    'product_name' => $name6,
    'slug' => $slug6,
    'selling_price' => '80',
    'category_id' => (string) $cat->id,
    'Featured' => '1',
], [], $sid);
check('filled_core_no_image_saves', $r6->getStatusCode() === 302 && str_contains((string) $r6->headers->get('Location'), 'products'), (string) $r6->headers->get('Location'));

// 7) JSON save with snapshot only
$snap7 = json_encode([
    'product_name' => 'Json Snap ' . time(),
    'slug' => 'json-snap-' . time(),
    'selling_price' => '45',
    'category_id' => (string) $cat->id,
]);
$req7 = Illuminate\Http\Request::create('/admin/product_form', 'POST', [
    '_token' => $token,
    '_form_snapshot' => $snap7,
], [], [], [
    'HTTP_ACCEPT' => 'application/json',
    'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
    'HTTP_HOST' => 'haircolor.nexarankai.com',
    'HTTP_COOKIE' => 'laravel_session=' . $sid,
]);
$req7->headers->set('X-Requested-With', 'XMLHttpRequest');
$req7->headers->set('Accept', 'application/json');
$req7->setLaravelSession(app('session')->driver());
$r7 = $kernel->handle($req7);
$body7 = json_decode($r7->getContent(), true) ?: [];
check('json_snapshot_save', ($r7->getStatusCode() === 200 && !empty($body7['ok']) && !empty($body7['id'])), $r7->getStatusCode().' '.$r7->getContent());

echo "\n{$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);