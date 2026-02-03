<?php

namespace CommonBackendUtils\detections\user\is_offline;

use CommonBackendUtils\detections\user\is_online\OnlineDetector;

class OfflineDetector
{
    public function __construct(
        private readonly OnlineDetector $onlineDetector
    ) {}

    public function isOffline(string $userId): bool
    {
        return !$this->onlineDetector->isOnline($userId);
    }
}
