<?php

namespace CommonBackendUtils\php\containers;

class ContainerHelper
{
    public static function isRunningInContainer(): bool
    {
        return file_exists('/.dockerenv') || self::hasContainerCgroup();
    }

    private static function hasContainerCgroup(): bool
    {
        if (!file_exists('/proc/1/cgroup')) {
            return false;
        }
        $content = file_get_contents('/proc/1/cgroup');
        return str_contains($content, 'docker') || str_contains($content, 'container');
    }
    
    public static function getContainerId(): ?string
    {
        if (!self::isRunningInContainer()) {
            return null;
        }
        // Basic attempt to get hostname which is usually container ID
        return gethostname();
    }
}
