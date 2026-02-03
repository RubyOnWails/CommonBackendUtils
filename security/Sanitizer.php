<?php

namespace CommonBackendUtils\security;

class Sanitizer
{
    public static function clean(mixed $input): mixed
    {
        if (is_array($input)) {
            return array_map([self::class, 'clean'], $input);
        }

        if (is_string($input)) {
            return htmlspecialchars(trim($input), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        return $input;
    }

    public static function cleanForOutput(string $string): string
    {
        // Remove potential XSS vectors more aggressively if needed
        // For now, basic entity encoding is standard
        return htmlspecialchars($string, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    
    public static function removeScripts(string $html): string
    {
        return preg_replace('#<script(.*?)>(.*?)</script>#is', '', $html);
    }
}
