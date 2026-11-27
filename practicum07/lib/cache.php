<?php

function cacheFile(string $key): string
{
    return sys_get_temp_dir() . '/cache_' . md5(__DIR__ . $key) . '.json';
}

function cacheRemember(string $key, int $ttl, callable $producer): array
{
    $file = cacheFile($key);
    clearstatcache(true, $file);

    if (is_file($file) && time() - filemtime($file) < $ttl) {
        $cached = json_decode((string) @file_get_contents($file), true);
        if (is_array($cached)) {
            return $cached;
        }
    }

    $result = $producer();

 
    $tmp = $file . '.' . uniqid('', true);
    if (file_put_contents($tmp, json_encode($result, JSON_UNESCAPED_UNICODE)) !== false) {
        if (!@rename($tmp, $file)) {
            @unlink($tmp);
        }
    }

    return $result;
}

function cacheForget(string $key): void
{
    $file = cacheFile($key);
    if (is_file($file)) {
        @unlink($file);
    }
}
