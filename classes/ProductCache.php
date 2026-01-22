<?php

declare(strict_types=1);

class ProductCache
{
    private string $cacheDir;

    public function __construct()
    {
        $this->cacheDir = __DIR__ . '/../data/products/';
        if (!is_dir($this->cacheDir)) {
            mkdir($this->cacheDir, 0777, true);
        }
    }

    public function get(string $key): mixed
    {
        $file = $this->cacheDir . md5($key) . '.json';

        if (!file_exists($file)) {
            return null;
        }

        $data = json_decode((string) file_get_contents($file), true);

        if (isset($data['expires']) && $data['expires'] < time()) {
            unlink($file);
            return null;
        }

        return $data['value'] ?? null;
    }

    public function set(string $key, mixed $value, int $ttl = 86400): void
    {
        $file = $this->cacheDir . md5($key) . '.json';

        $data = [
            'key' => $key,
            'value' => $value,
            'expires' => time() + $ttl,
            'created' => time(),
        ];

        file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT));
    }

    public function clear(): void
    {
        $files = glob($this->cacheDir . '*.json');
        if ($files === false) {
            return;
        }
        foreach ($files as $file) {
            unlink($file);
        }
    }
}
