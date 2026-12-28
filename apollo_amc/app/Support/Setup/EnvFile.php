<?php

namespace App\Support\Setup;

/**
 * Minimal, safe editor for the project's .env file (used by apollo:install).
 */
class EnvFile
{
    public function __construct(private readonly string $path) {}

    public function exists(): bool
    {
        return is_file($this->path);
    }

    public function get(string $key): ?string
    {
        if (! $this->exists()) {
            return null;
        }
        if (preg_match('/^'.preg_quote($key, '/').'=(.*)$/m', file_get_contents($this->path), $m)) {
            return trim($m[1], " \t\"'\r");
        }

        return null;
    }

    public function set(string $key, string $value): void
    {
        $contents = $this->exists() ? file_get_contents($this->path) : '';
        $line = $key.'='.(preg_match('/[\s#"\']/', $value) ? '"'.addcslashes($value, '"\\').'"' : $value);
        $pattern = '/^'.preg_quote($key, '/').'=.*$/m';

        $contents = preg_match($pattern, $contents)
            ? preg_replace($pattern, str_replace(['\\', '$'], ['\\\\', '\\$'], $line), $contents)
            : rtrim($contents, "\r\n")."\n".$line."\n";

        file_put_contents($this->path, $contents);
    }
}
