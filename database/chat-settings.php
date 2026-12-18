<?php
declare(strict_types=1);

function chatRuntimeSettings(): array
{
    static $settings = null;
    if ($settings === null) {
        $config = require dirname(__DIR__) . '/config.php';
        $settings = is_array($config['chat'] ?? null) ? $config['chat'] : [];
    }
    return $settings;
}

function chatPresenceTtlSeconds(): int
{
    $configured = (int)(chatRuntimeSettings()['presence_ttl_seconds'] ?? 60);
    return max(30, min(3600, $configured));
}
