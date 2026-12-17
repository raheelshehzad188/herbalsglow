<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\Integrations\IntegrationAppSettings;
use Illuminate\Http\Request;

class IntegrationAppsController extends Controller
{
    public function index(IntegrationAppSettings $settings)
    {
        $apps = $settings->toAdminView();
        return view('superadmin.integration_apps', compact('apps'));
    }

    public function save(Request $request, IntegrationAppSettings $settings)
    {
        $settings->saveMeta(
            $request->input('meta_app_id'),
            $request->filled('meta_app_secret') ? $request->input('meta_app_secret') : null
        );
        $settings->saveTikTok(
            $request->input('tiktok_app_id'),
            $request->filled('tiktok_app_secret') ? $request->input('tiktok_app_secret') : null
        );

        return back()->with(['msg' => 'Integration app credentials saved.', 'msg_type' => 'success']);
    }
}
