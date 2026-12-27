<?php

namespace App\Support;

use App\Models\Motor;

/**
 * Deelafbeelding per vergelijking (6-12-2026), 1200x630 voor WhatsApp, social en Google Discover.
 * Asfalt, twee racebanen met de droge eindtijd, de winnaar met P1 en een vraag die uitnodigt om
 * te klikken ("wie wint er op nat asfalt?"). Eén keer gemaakt en bewaard in storage/app/og.
 *
 * Fonts: Inter Tight en Fragment Mono (SIL Open Font License), als TTF in resources/fonts, omdat
 * GD geen woff2 leest. Zonder GD-freetype geeft render() null en valt de pagina terug op de
 * standaard og-image.
 */
class OgImage
{
    private const W = 1200;
    private const H = 630;

    public static function path(string $key): string
    {
        return storage_path('app/og/' . preg_replace('/[^a-z0-9\-]/', '', $key) . '.png');
    }

    public static function compare(Motor $a, Motor $b, array $results, string $key, ?string $caption = null): ?string
    {
        $file = self::path($key);
        if (is_file($file)) {
            return $file;
        }
        if (! function_exists('imagettftext')) {
            return null;
        }

        $font = fn ($n) => resource_path('fonts/' . $n);
        $bold = $font('InterTight-800.ttf');
        $semi = $font('InterTight-600.ttf');
        $mono = $font('FragmentMono-400.ttf');

        $im = imagecreatetruecolor(self::W, self::H);
        imagesavealpha($im, true);
        $c = fn ($hex, $alpha = 0) => imagecolorallocatealpha($im, hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2)), $alpha);
        $asphalt = $c('141518');
        $raise = $c('1C1E21');
        $line = $c('2C2E33');
        $paper = $c('ECEBE6');
        $paper60 = $c('9C9DA2');
        $red = $c('E4431E');
        $amber = $c('D69A3C');

        imagefilledrectangle($im, 0, 0, self::W, self::H, $asphalt);

        // Asfaltkorrel: subtiele willekeurige punten, vaste seed zodat elke render gelijk is.
        mt_srand(crc32($key));
        $grain = $c('ffffff', 122);
        for ($i = 0; $i < 9000; $i++) {
            imagesetpixel($im, mt_rand(0, self::W), mt_rand(0, self::H), $grain);
        }

        // Finishvlag rechtsboven.
        $sq = 22;
        for ($y = 0; $y < 6; $y++) {
            for ($x = 0; $x < 8; $x++) {
                if (($x + $y) % 2 === 0) {
                    imagefilledrectangle($im, self::W - ($x + 1) * $sq, $y * $sq, self::W - $x * $sq - 1, ($y + 1) * $sq - 1, $c('ECEBE6', 112));
                }
            }
        }

        // Logo.
        imagettftext($im, 30, 0, 64, 92, $paper, $bold, 'Rev');
        $box = imagettfbbox(30, 0, $bold, 'Rev');
        $logoEnd = imagettftext($im, 30, 0, 64 + $box[2] + 1, 92, $red, $bold, 'Race')[2];
        // Merkzin klein naast het logo (rebranding 27-12-2026). Zelfde fonts en kleuren; staat links
        // van de finishvlag, dus er overlapt niets. Wijzig je deze regel, hoog dan de cache-suffix op.
        imagettftext($im, 17, 0, $logoEnd + 24, 89, $paper60, $semi, (string) config('revrace.brand.slogan'));

        // Titel, op twee regels als dat nodig is.
        $title = $a->shortLabel() . ' vs ' . $b->shortLabel();
        $size = 58;
        $lines = self::wrap($title, $bold, $size, self::W - 128);
        while (count($lines) > 2 && $size > 38) {
            $size -= 4;
            $lines = self::wrap($title, $bold, $size, self::W - 128);
        }
        $y = 190;
        foreach (array_slice($lines, 0, 2) as $l) {
            imagettftext($im, $size, 0, 64, $y, $paper, $bold, $l);
            $y += (int) ($size * 1.18);
        }

        // Twee racebanen met de droge tijd.
        $dry = $results['dry']['result'];
        $times = ['a' => $dry['time_a_s'], 'b' => $dry['time_b_s']];
        $winner = strtolower($dry['winner']);
        $laneY = 400;
        foreach (['a' => [$a, $red], 'b' => [$b, $amber]] as $s => [$m, $col]) {
            imagefilledellipse($im, 72, $laneY - 9, 14, 14, $col);
            imagettftext($im, 22, 0, 92, $laneY, $paper, $semi, $m->shortLabel());
            $railX = 470;
            $railW = 400;
            imagefilledrectangle($im, $railX, $laneY - 28, $railX + $railW, $laneY + 6, $raise);
            // Stand op het moment dat de winnaar finisht: de ander zit op ongeveer tijd-winnaar / eigen tijd.
            $len = (int) ($railW * min(1, min($times) / max($times[$s], 0.01)));
            imagefilledrectangle($im, $railX, $laneY - 16, $railX + $len, $laneY - 6, $col);
            $t = number_format($times[$s], 2, ',', '.') . ' s';
            $bb = imagettfbbox(22, 0, $mono, $t);
            imagettftext($im, 22, 0, self::W - 64 - $bb[2], $laneY, $s === $winner ? $paper : $paper60, $mono, $t);
            if ($s === $winner) {
                $pb = imagettfbbox(22, 0, $mono, 'P1');
                imagettftext($im, 22, 0, self::W - 64 - $bb[2] - 18 - $pb[2], $laneY, $col, $mono, 'P1');
            }
            $laneY += 64;
        }

        imageline($im, 64, 540, self::W - 64, 540, $line);
        $rain = $results['rain']['result']['winner'] === 'A' ? $a : $b;
        $q = $caption ?? ($rain->is($winner === 'a' ? $a : $b) ? 'Droog asfalt, 500 meter. En op nat asfalt?' : 'Droog asfalt, 500 meter. Op nat asfalt wint de ander.');
        imagettftext($im, 20, 0, 64, 586, $paper60, $mono, $q);
        $bb = imagettfbbox(20, 0, $semi, 'rev-race.nl');
        imagettftext($im, 20, 0, self::W - 64 - $bb[2], 586, $paper, $semi, 'rev-race.nl');

        if (! is_dir(dirname($file))) {
            @mkdir(dirname($file), 0775, true);
        }
        imagepng($im, $file, 7);
        imagedestroy($im);

        return is_file($file) ? $file : null;
    }

    /**
     * Startbewijs (9-12-2026): deelafbeelding voor een gedeelde race (/s/{code}), zelfde stijl als de
     * vergelijkingen, met de wegconditie en afstand van die race in de onderregel.
     */
    public static function race(\App\Models\SimulationResult $r): ?string
    {
        $res = ['time_a_s' => (float) $r->time_a_s, 'time_b_s' => (float) $r->time_b_s, 'winner' => $r->winner];
        $cond = ['dry' => 'Droog', 'wet' => 'Vochtig', 'rain' => 'Nat'][$r->road_condition] ?? 'Droog';
        $what = match ($r->road_type) {
            'twisty' => 'bochtig, ' . (int) $r->distance_m . ' meter',
            'topspeed' => 'topsnelheid',
            'braking' => 'remweg',
            default => (int) $r->distance_m . ' meter',
        };

        return self::compare($r->motorA, $r->motorB, ['dry' => ['result' => $res], 'rain' => ['result' => $res]], 'race-' . $r->share_code . '-v2', $cond . ' asfalt, ' . $what . '. Wie wint er bij jou?');
    }

    /** @return list<string> */
    private static function wrap(string $text, string $font, int $size, int $max): array
    {
        $lines = [];
        $cur = '';
        foreach (explode(' ', $text) as $word) {
            $try = trim($cur . ' ' . $word);
            $bb = imagettfbbox($size, 0, $font, $try);
            if ($bb[2] - $bb[0] > $max && $cur !== '') {
                $lines[] = $cur;
                $cur = $word;
            } else {
                $cur = $try;
            }
        }
        if ($cur !== '') {
            $lines[] = $cur;
        }

        return $lines;
    }
}
