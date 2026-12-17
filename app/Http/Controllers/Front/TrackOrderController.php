<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

class TrackOrderController extends Controller
{
    public function show(Request $request)
    {
        Session::put('title', 'Track Order');

        $num = trim((string) $request->query('num', ''));
        $contact = trim((string) $request->query('contact', ''));
        $searched = $num !== '';

        $orders = collect();
        if ($searched) {
            $orders = $this->findTrackableOrders($num, $contact);
        }

        if ($request->query('debug') === '1') {
            $probe = resource_path('views/theme4/track_order.blade.php');
            return response(
                "probe={$probe}\n" .
                'exists=' . (is_file($probe) ? '1' : '0') . "\n" .
                'size=' . (is_file($probe) ? (string) filesize($probe) : '0') . "\n" .
                'viewExists=' . (View::exists('theme4.track_order') ? '1' : '0') . "\n",
                200,
                ['Content-Type' => 'text/plain']
            );
        }

        $front = app(FrontController::class);
        return $front->view('track_order', [
            'orders' => $orders,
            'searched' => $searched,
            'searchNum' => $num,
            'searchContact' => $contact,
            'product' => $orders,
            'count' => $orders->count(),
        ]);
    }

    public function search(Request $request)
    {
        $request->validate([
            'num' => 'required|string|max:100',
            'contact' => 'nullable|string|max:191',
        ]);

        Session::put('title', 'Track Order');

        $num = trim((string) $request->input('num'));
        $contact = trim((string) $request->input('contact', ''));
        $orders = $this->findTrackableOrders($num, $contact);

        $front = app(FrontController::class);
        return $front->view('track_order', [
            'orders' => $orders,
            'searched' => true,
            'searchNum' => $num,
            'searchContact' => $contact,
            'product' => $orders,
            'count' => $orders->count(),
        ]);
    }

    protected function findTrackableOrders(string $orderNo, string $contact = '')
    {
        $query = Order::query()->where('order_no', $orderNo);

        if ($contact !== '') {
            $query->where(function ($q) use ($contact) {
                $q->where('email', $contact)
                    ->orWhere('phone', $contact)
                    ->orWhere('phone', 'like', '%' . preg_replace('/\D+/', '', $contact) . '%');
            });
        }

        return $query->orderByDesc('id')->get();
    }
}
