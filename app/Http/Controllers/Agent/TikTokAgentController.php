<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Support\SocialRounds;
use App\Support\TikTokQueue;
use App\Support\WebStats;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Koppeling voor de TikTok-agent op Jakes iMac (10-12-2026). Alleen met het geheime token uit
 * TIKTOK_AGENT_TOKEN; zonder token staat de koppeling uit. De agent haalt hier op wat hij al
 * gezien heeft en wat goedgekeurd is, levert voorstellen aan en meldt wat hij plaatste.
 */
class TikTokAgentController extends Controller
{
    private function guard(Request $request): void
    {
        $token = (string) config('revrace.tiktok_agent_token');
        abort_unless($token !== '' && hash_equals($token, (string) $request->header('X-Agent-Token')), 403);
    }

    public function state(Request $request): JsonResponse
    {
        $this->guard($request);
        $all = TikTokQueue::all();
        $week = now()->subDays(7);

        return response()->json([
            'paused_until' => TikTokQueue::pausedUntil()?->toIso8601String(),
            'run_requested' => TikTokQueue::runRequested(),
            'today' => ['drafted' => TikTokQueue::today('created_at'), 'posted' => TikTokQueue::today('posted_at')],
            'seen' => $all->filter(fn ($i) => Carbon::parse($i['created_at'])->gte(now()->subDays(30)))->pluck('video_id')->merge(SocialRounds::rejected()->pluck('video_id'))->unique()->values(),
            'recent_authors' => $all->filter(fn ($i) => in_array($i['status'], ['draft', 'approved', 'posted'], true) && Carbon::parse($i['created_at'])->gte($week))->pluck('author')->unique()->values(),
            'recent_comments' => $all->where('status', 'posted')->take(40)->pluck('comment')->values(),
            'approved' => $all->where('status', 'approved')->sortBy('decided_at')->values()->map(fn ($i) => ['id' => $i['id'], 'platform' => $i['platform'] ?? 'tiktok', 'video_id' => $i['video_id'], 'url' => $i['url'], 'comment' => $i['comment']]),
            'today_by_platform' => $all->filter(fn ($i) => ! empty($i['posted_at']) && Carbon::parse($i['posted_at'])->gte(now('Europe/Amsterdam')->startOfDay()))->countBy(fn ($i) => $i['platform'] ?? 'tiktok'),
            'drafted_by_platform' => $all->filter(fn ($i) => Carbon::parse($i['created_at'])->gte(now('Europe/Amsterdam')->startOfDay()))->countBy(fn ($i) => $i['platform'] ?? 'tiktok'),
        ]);
    }

    public function drafts(Request $request): JsonResponse
    {
        $this->guard($request);
        $data = $request->validate([
            'items' => ['required', 'array', 'max:30'],
            'items.*.video_id' => ['required', 'string', 'max:40'],
            'items.*.platform' => ['nullable', 'in:tiktok,youtube,instagram'],
            'items.*.url' => ['required', 'url', 'starts_with:https://www.tiktok.com/,https://www.youtube.com/,https://www.instagram.com/', 'max:300'],
            'items.*.author' => ['required', 'string', 'max:60'],
            'items.*.caption' => ['nullable', 'string', 'max:2200'],
            'items.*.comment' => ['required', 'string', 'max:300'],
            'items.*.reason' => ['nullable', 'string', 'max:300'],
            'items.*.views' => ['nullable', 'integer'],
            'items.*.video_at' => ['nullable', 'date'],
        ]);

        $items = array_map(fn ($i) => $i + ['platform' => 'tiktok'], $data['items']);

        return response()->json(['added' => TikTokQueue::addDrafts($items)]);
    }

    public function result(Request $request, string $id): JsonResponse
    {
        $this->guard($request);
        $data = $request->validate(['status' => ['required', 'in:posted,failed'], 'error' => ['nullable', 'string', 'max:300']]);
        $item = TikTokQueue::update($id, function ($i) use ($data) {
            $i['status'] = $data['status'];
            $i[$data['status'] === 'posted' ? 'posted_at' : 'failed_at'] = now()->toIso8601String();
            $i['error'] = $data['error'] ?? null;

            return $i;
        });
        abort_unless($item, 404);

        return response()->json(['ok' => true]);
    }

    public function heartbeat(Request $request): JsonResponse
    {
        $this->guard($request);
        $d = $request->validate([
            'status' => ['required', 'in:searching,writing,resting,sleeping,paused,error'],
            'message' => ['nullable', 'string', 'max:200'],
            'next_at' => ['nullable', 'date'],
            'clear_run' => ['nullable', 'boolean'],
        ]);
        TikTokQueue::heartbeat($d['status'], $d['message'] ?? null, $d['next_at'] ?? null, (bool) ($d['clear_run'] ?? false));

        return response()->json(['ok' => true]);
    }

    /** Uitkomst van een zoekronde (17-12-2026). Bij een storing krijgt Jake hooguit één mail per dag. */
    public function round(Request $request): JsonResponse
    {
        $this->guard($request);
        $d = $request->validate([
            'platform' => ['nullable', 'in:tiktok,youtube,instagram'],
            'found' => ['nullable', 'integer', 'min:0'],
            'judged' => ['nullable', 'integer', 'min:0'],
            'proposed' => ['nullable', 'integer', 'min:0'],
            'error' => ['nullable', 'string', 'max:300'],
            'rejected' => ['nullable', 'array', 'max:60'],
            'rejected.*.video_id' => ['required', 'string', 'max:40'],
            'rejected.*.url' => ['required', 'url', 'starts_with:https://www.tiktok.com/,https://www.youtube.com/,https://www.instagram.com/', 'max:300'],
            'rejected.*.author' => ['required', 'string', 'max:60'],
            'rejected.*.caption' => ['nullable', 'string', 'max:2200'],
            'rejected.*.reason' => ['nullable', 'string', 'max:300'],
            'rejected.*.views' => ['nullable', 'integer'],
        ]);
        if (SocialRounds::add($d)) {
            try {
                Mail::raw("De social-agent kan geen video's zoeken.\n\nMelding: {$d['error']}\n\nMeer in de app: " . route('beheer.index', ['tab' => 'reacties', 'deel' => 'status']) . "\n\nJe krijgt hierover hooguit één mail per dag.",
                    fn ($m) => $m->to(config('revrace.inbox'))->subject('Social-agent staat stil'));
            } catch (Throwable $e) {
                Log::warning('Storingsmail social-agent mislukt: ' . $e->getMessage());
            }
        }

        return response()->json(['ok' => true]);
    }

    /** Cijfers uit Analytics, Search Console en Apify, opgehaald door de agent (17-12-2026). */
    public function stats(Request $request): JsonResponse
    {
        $this->guard($request);
        abort_if(strlen($request->getContent()) > 600_000, 413);
        $d = $request->validate(['ga' => ['nullable', 'array'], 'gsc' => ['nullable', 'array'], 'apify' => ['nullable', 'array']]);
        WebStats::store($d);

        return response()->json(['ok' => true]);
    }

    /** Captcha, uitgelogd of iets anders vreemds: agent stopt voor vandaag en Jake krijgt een mail. */
    public function alert(Request $request): JsonResponse
    {
        $this->guard($request);
        $reason = (string) $request->validate(['message' => ['required', 'string', 'max:500']])['message'];
        $until = TikTokQueue::pause($reason);
        try {
            Mail::raw("De TikTok-agent is gestopt tot morgen.\n\nReden: {$reason}\n\nOpen TikTok op de iMac in het agentprofiel (npm run login in de map tiktok-agent) en kijk wat er aan de hand is. Hervatten kan in beheer, tabblad TikTok.",
                fn ($m) => $m->to(config('revrace.inbox'))->subject('TikTok-agent gestopt: ' . mb_strimwidth($reason, 0, 60, '…')));
        } catch (Throwable $e) {
            Log::warning('TikTok-alert mail mislukt: ' . $e->getMessage());
        }

        return response()->json(['paused_until' => $until->toIso8601String()]);
    }
}
