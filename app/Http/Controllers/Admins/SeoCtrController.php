<?php

namespace App\Http\Controllers\Admins;

use App\Http\Controllers\Controller;
use App\Models\Admins\Product;
use App\Services\Google\GoogleSearchConsoleService;
use App\Support\CurrentStore;
use Illuminate\Http\Request;
use Session;

class SeoCtrController extends Controller
{
    /**
     * GET /admin/seo/ctr?product_id=123&refresh=1
     * Store admins can view CTR for products in their store only.
     * Credentials stay server-side (Super Admin).
     */
    public function show(Request $request, GoogleSearchConsoleService $service)
    {
        $admin = Session::get('admin');
        if (!$admin) {
            return response()->json(['ok' => false, 'code' => 'unauthorized', 'message' => 'Unauthorized.'], 401);
        }

        $productId = (int) $request->query('product_id', 0);
        if ($productId < 1) {
            return response()->json(['ok' => false, 'code' => 'invalid', 'message' => 'product_id is required.'], 422);
        }

        $product = Product::query()->where('id', $productId)->first();
        if (!$product) {
            return response()->json(['ok' => false, 'code' => 'not_found', 'message' => 'Product not found.'], 404);
        }

        // Store isolation: store admins only see their store products
        $role = (string) ($admin->role ?? '');
        if ($role !== 'super_admin') {
            $storeId = CurrentStore::id() ?: ($admin->store_id ?? null);
            if ($storeId && isset($product->store_id) && (int) $product->store_id !== (int) $storeId) {
                return response()->json(['ok' => false, 'code' => 'forbidden', 'message' => 'You cannot view this product.'], 403);
            }
        }

        $force = $request->boolean('refresh');
        $result = $service->productCtr($product, $force);
        $code = $result['code'] ?? '';
        $soft = in_array($code, ['credentials_missing', 'not_connected', 'property_missing', 'url_missing'], true);
        $status = ($result['ok'] || $soft) ? 200 : 422;

        if (!$request->expectsJson() && !$request->ajax()) {
            $redir = redirect()->route('admins.product_form', (int) $product->id);
            if (empty($result['ok'])) {
                $redir->with([
                    'msg' => $result['message'] ?? 'Search Console is not connected.',
                    'msg_type' => 'info',
                ]);
            }
            return $redir;
        }

        return response()->json($result, $status);
    }
}
