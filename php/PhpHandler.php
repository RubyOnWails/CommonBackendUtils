<?php

namespace CommonBackendUtils\php;

class PhpHandler
{
    public static function checkExtension(string $extension): bool
    {
        return extension_loaded($extension);
    }

    public static function checkIniSetting(string $setting, string $expectedValue): bool
    {
        return ini_get($setting) == $expectedValue;
    }

    public static function setIniSetting(string $setting, string $value): bool
    {
        return ini_set($setting, $value) !== false;
    }
    
    public static function getMemoryLimit(): string
    {
        return ini_get('memory_limit');
    }
}
