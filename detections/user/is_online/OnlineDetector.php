<?php

namespace CommonBackendUtils\detections\user\is_online;

class OnlineDetector
{
    /**
     * Time in seconds to consider a user online after last activity
     */
    public const ONLINE_THRESHOLD = 300; // 5 minutes

    public function __construct(
        private readonly \CommonBackendUtils\ls\LocalStorage $storage
    ) {}

    public function isOnline(string $userId): bool
    {
        $lastActivity = $this->storage->get("user_activity_$userId");
        if (!$lastActivity) {
            return false;
        }

        return (time() - $lastActivity) <= self::ONLINE_THRESHOLD;
    }

    public function recordActivity(string $userId): void
    {
        $this->storage->set("user_activity_$userId", time());
    }
}
