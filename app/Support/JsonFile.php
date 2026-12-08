<?php

namespace App\Support;

/**
 * Klein JSON-bestand als opslag, met bestandsvergrendeling (8-12-2026). Productie heeft geen
 * php-cli voor migraties, dus beheerdata (claims, geverifieerde zaken, beheerders) staat in
 * storage/app als JSON, net als ShopStats en ClickStore.
 */
class JsonFile
{
    public static function read(string $path): array
    {
        if (! is_file($path)) {
            return [];
        }
        $fh = fopen($path, 'r');
        if (! $fh) {
            return [];
        }
        flock($fh, LOCK_SH);
        $data = json_decode(stream_get_contents($fh) ?: '[]', true) ?: [];
        flock($fh, LOCK_UN);
        fclose($fh);

        return $data;
    }

    /**
     * Lees, wijzig en schrijf in één vergrendelde stap. $fn krijgt de huidige data en geeft de
     * nieuwe terug. Geeft de nieuwe data terug.
     */
    public static function update(string $path, callable $fn): array
    {
        if (! is_dir(dirname($path))) {
            @mkdir(dirname($path), 0750, true);
        }
        $fh = fopen($path, 'c+');
        flock($fh, LOCK_EX);
        $data = json_decode(stream_get_contents($fh) ?: '[]', true) ?: [];
        $data = $fn($data);
        ftruncate($fh, 0);
        rewind($fh);
        fwrite($fh, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
        fflush($fh);
        flock($fh, LOCK_UN);
        fclose($fh);
        @chmod($path, 0640);

        return $data;
    }
}
