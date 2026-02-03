<?php

namespace CommonBackendUtils\user\pref;

use CommonBackendUtils\ls\LocalStorage;

class UserPreferences
{
    public function __construct(
        private readonly LocalStorage $storage
    ) {}

    public function setPreference(string $userId, string $key, mixed $value): void
    {
        $prefs = $this->getPreferences($userId);
        $prefs[$key] = $value;
        $this->savePreferences($userId, $prefs);
    }

    public function getPreference(string $userId, string $key, mixed $default = null): mixed
    {
        $prefs = $this->getPreferences($userId);
        return $prefs[$key] ?? $default;
    }

    public function getPreferences(string $userId): array
    {
        return $this->storage->get("user_prefs_$userId", []);
    }

    private function savePreferences(string $userId, array $prefs): void
    {
        $this->storage->set("user_prefs_$userId", $prefs);
    }
}
