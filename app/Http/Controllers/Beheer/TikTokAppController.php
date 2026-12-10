<?php

namespace App\Http\Controllers\Beheer;

use App\Http\Controllers\Controller;
use App\Support\TikTokQueue;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;

/** Mobiele app voor TikTok-voorstellen (10-12-2026): icoon op het beginscherm, één knop per reactie. */
class TikTokAppController extends Controller
{
    public function show(): View
    {
        $all = TikTokQueue::all();

        return view('beheer.app', [
            'drafts' => $all->where('status', 'draft')->sortBy('created_at')->values(),
            'postedToday' => TikTokQueue::today('posted_at'),
            'paused' => TikTokQueue::pausedUntil(),
            'autopost' => (bool) config('revrace.tiktok_autopost'),
        ]);
    }

    /** Manifest zonder login: de browser haalt hem op zonder cookies. */
    public function manifest(): JsonResponse
    {
        return response()->json([
            'name' => 'RevRace TikTok',
            'short_name' => 'RevRace',
            'start_url' => '/beheer/app',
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
