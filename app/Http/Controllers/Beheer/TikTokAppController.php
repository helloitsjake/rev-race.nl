<?php

namespace App\Http\Controllers\Beheer;

use App\Http\Controllers\Controller;
use App\Support\TikTokQueue;
use Illuminate\Http\JsonResponse;

/** Beheer als app (11-12-2026): manifest, status van de agent en run-knop voor de tab Reacties. */
class TikTokAppController extends Controller
{
    /** De losse app is opgegaan in beheer zelf (11-12-2026); oude icoontjes komen zo goed uit. */
    public function show(): \Illuminate\Http\RedirectResponse
    {
        return redirect()->route('beheer.index', ['tab' => 'reacties']);
    }

    public function status(): JsonResponse
    {
        return response()->json(TikTokQueue::agentStatus() + ['drafts' => TikTokQueue::all()->where('status', 'draft')->count()]);
    }

    public function run(): JsonResponse
    {
        TikTokQueue::requestRun();

        return response()->json(TikTokQueue::agentStatus());
    }

    /** Manifest zonder login: de browser haalt hem op zonder cookies. */
    public function manifest(): JsonResponse
    {
        return response()->json([
            'name' => 'RevRace beheer',
            'short_name' => 'RevRace',
            'start_url' => '/beheer',
            'scope' => '/beheer/',
            'display' => 'standalone',
            'background_color' => '#141518',
            'theme_color' => '#141518',
            'icons' => [
                ['src' => asset('images/brand/app-192.png'), 'sizes' => '192x192', 'type' => 'image/png'],
                ['src' => asset('images/brand/app-512.png'), 'sizes' => '512x512', 'type' => 'image/png'],
            ],
        ], 200, ['Content-Type' => 'application/manifest+json']);
    }
}
