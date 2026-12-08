<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>AI-verbruik, RevRace</title>
    <style>
        :root { color-scheme: light dark; }
        body { font: 15px/1.5 -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; margin: 0; padding: 24px; background: #f6f7f9; color: #16181d; }
        @media (prefers-color-scheme: dark) { body { background: #14161a; color: #e8eaed; } }
        h1 { font-size: 22px; margin: 0 0 4px; }
        h2 { font-size: 15px; text-transform: uppercase; letter-spacing: .06em; margin: 32px 0 8px; opacity: .6; }
        .wrap { max-width: 1100px; margin: 0 auto; }
        .sub { opacity: .6; margin: 0 0 24px; font-size: 13px; }
        .cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 12px; }
        .card { background: #fff; border-radius: 10px; padding: 14px 16px; border: 1px solid rgba(0,0,0,.08); }
        @media (prefers-color-scheme: dark) { .card { background: #1d2027; border-color: rgba(255,255,255,.08); } }
        .card b { display: block; font-size: 24px; font-weight: 650; }
        .card span { font-size: 12px; opacity: .6; }
        .bar { height: 8px; border-radius: 4px; background: rgba(0,0,0,.1); overflow: hidden; margin-top: 8px; }
        .bar i { display: block; height: 100%; background: #2f8f4e; }
        .bar i.warn { background: #d99000; }
        .bar i.stop { background: #c0392b; }
        .scroll { overflow-x: auto; }
        table { border-collapse: collapse; width: 100%; font-size: 13px; background: #fff; border-radius: 10px; overflow: hidden; }
        @media (prefers-color-scheme: dark) { table { background: #1d2027; } }
        th, td { text-align: left; padding: 8px 12px; border-bottom: 1px solid rgba(0,0,0,.07); white-space: nowrap; }
        @media (prefers-color-scheme: dark) { th, td { border-color: rgba(255,255,255,.07); } }
        th { font-size: 11px; text-transform: uppercase; letter-spacing: .05em; opacity: .55; }
        td.num, th.num { text-align: right; font-variant-numeric: tabular-nums; }
        tr:last-child td { border-bottom: 0; }
        .tag { font-size: 11px; padding: 2px 7px; border-radius: 20px; background: rgba(0,0,0,.07); }
        @media (prefers-color-scheme: dark) { .tag { background: rgba(255,255,255,.1); } }
        .tag.success { background: #d8f0df; color: #1c5c33; }
        .tag.rejected { background: #fdeccd; color: #7a5200; }
        .tag.blocked { background: #fbdcd8; color: #8e2b1e; }
        .tag.error { background: #fbdcd8; color: #8e2b1e; }
        .tag.cached { background: #dde5f5; color: #2c4478; }
        .empty { opacity: .5; font-style: italic; padding: 12px 0; }
    </style>
</head>
<body>
<div class="wrap">
    <h1>AI-verbruik</h1>
    <p class="sub">Elke aanroep van de OpenAI API, inclusief de geblokkeerde. Bedragen in dollars, want OpenAI rekent in dollars.</p>

    @include('partials.ai-usage-body')
</div>
</body>
</html>
