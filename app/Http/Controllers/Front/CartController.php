<?php

namespace App\Http\Controllers\Front;

use App\Helpers\Api;
use App\Helpers\Cart;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class CartController extends Controller
{
    public function add(Request $request)
    {
        $qty = max(1, (int) ($request->qty ?? 1));
        if (Cart::add($request->id, $qty)) {
            return response()->json([
                'msg' => 'Product Added to Cart',
                'msg_type' => 'success',
                'qty' => Cart::qty(),
                'cart' => $this->cartPayload(),
            ]);
        }

        return response()->json([
            'msg' => 'Item out of stock!',
            'msg_type' => 'danger',
            'qty' => Cart::qty(),
            'cart' => $this->cartPayload(),
        ], 422);
    }

    public function remove($id)
    {
        Cart::remove($id);

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json([
                'ok' => true,
                'qty' => Cart::qty(),
                'cart' => $this->cartPayload(),
            ]);
        }

        return redirect('/cart')->with([
            'msg' => 'Cart item removed successfully',
            'msg_type' => 'success',
        ]);
    }

    public function increment(Request $request)
    {
        if (Cart::increase($request->id)) {
            return response()->json(['ok' => true, 'qty' => Cart::qty(), 'cart' => $this->cartPayload()]);
        }

        return response()->json(['ok' => false, 'msg' => 'Item out of stock!'], 422);
    }

    public function decrement(Request $request)
    {
        Cart::decrease($request->id);
        return response()->json(['ok' => true, 'qty' => Cart::qty(), 'cart' => $this->cartPayload()]);
    }

    public function clear()
    {
        Cart::clear();

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json(['success' => true, 'qty' => 0, 'cart' => $this->cartPayload()]);
        }

        return redirect('/cart');
    }

    public function getCartData()
    {
        return response()->json(['cart' => $this->cartPayload()]);
    }

    protected function cartPayload(): array
    {
        $products = Cart::products();
        $amount = 0;
        $items = [];
        foreach ($products as $product) {
            if (!$product) {
                continue;
            }
            $unit = (float) ($product->discount_price ?: $product->selling_price);
            $line = $unit * (int) $product->qty;
            $amount += $line;
            $items[] = [
                'id' => (int) $product->id,
                'name' => (string) $product->product_name,
                'price' => $unit,
                'price_fmt' => format_amount($unit),
                'line_fmt' => format_amount($line),
                'qty' => (int) $product->qty,
                'image' => storefront_img($product->image_one ?? '', asset('theme4/assets/images/homepage-one/product-img/product-img-1.webp')),
                'url' => product_url($product),
                'remove_url' => url('cart/remove/' . $product->id),
            ];
        }

        $setting = \DB::table('setting')->where('id', 1)->first();

        return [
            'qty' => Cart::qty(),
            'amount' => $amount,
            'amount_fmt' => format_amount($amount),
            'items' => $items,
            'shipping_charges' => $setting ? (float) ($setting->shipping_charges ?? 0) : 0,
        ];
    }
}
