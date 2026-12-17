<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\Google\GoogleSearchConsoleOAuth;
use App\Services\Google\GoogleSearchConsoleService;
use App\Services\Google\GoogleSearchConsoleSettings;
use Illuminate\Http\Request;
use Session;

class GoogleSearchConsoleController extends Controller
{
    public function index(GoogleSearchConsoleSettings $settings)
    {
        return view('superadmin.google_search_console', [
            'gsc' => $settings->publicSnapshot(),
        ]);
    }

    public function save(Request $request, GoogleSearchConsoleSettings $settings)
    {
        $request->validate([
            'client_id' => 'nullable|string|max:255',
            'client_secret' => 'nullable|string|max:255',
            'api_key' => 'nullable|string|max:255',
            'property' => 'nullable|string|max:255',
            'date_range_days' => 'nullable|integer|min:1|max:90',
        ]);

        $settings->saveCredentials([
            'client_id' => $request->input('client_id'),
            'client_secret' => $request->input('client_secret'),
            'api_key' => $request->input('api_key'),
            'property' => $request->input('property'),
            'date_range_days' => $request->input('date_range_days'),
        ]);

        return redirect()
            ->route('superadmin.gsc.index')
            ->with(['msg' => 'Google Search Console settings saved.', 'msg_type' => 'success']);
    }

    public function connect(GoogleSearchConsoleOAuth $oauth)
    {
        $admin = Session::get('admin');
        try {
            $url = $oauth->authorizeUrl((int) ($admin->id ?? 0));
            return redirect()->away($url);
        } catch (\Throwable $e) {
            return redirect()
                ->route('superadmin.gsc.index')
                ->with(['msg' => $e->getMessage(), 'msg_type' => 'danger']);
        }
    }

    public function callback(Request $request, GoogleSearchConsoleOAuth $oauth)
    {
        try {
            $oauth->handleCallback($request->query());
            return redirect()
                ->route('superadmin.gsc.index')
                ->with(['msg' => 'Google Search Console connected successfully.', 'msg_type' => 'success']);
        } catch (\Throwable $e) {
            return redirect()
                ->route('superadmin.gsc.index')
                ->with(['msg' => $e->getMessage(), 'msg_type' => 'danger']);
        }
    }

    public function disconnect(GoogleSearchConsoleSettings $settings)
    {
        $settings->disconnect();
        return redirect()
            ->route('superadmin.gsc.index')
            ->with(['msg' => 'Google Search Console disconnected.', 'msg_type' => 'success']);
    }

    public function test(GoogleSearchConsoleService $service)
    {
        $result = $service->testConnection();
        return response()->json($result, $result['ok'] ? 200 : 422);
    }
}
