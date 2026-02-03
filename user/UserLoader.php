<?php

namespace CommonBackendUtils\user;

use CommonBackendUtils\databases\DatabaseService;

class UserLoader
{
    public function __construct(
        private readonly DatabaseService $db
    ) {}

    public function loadById(int $id): ?array
    {
        return $this->db->fetchOne("SELECT * FROM users WHERE id = ?", [$id]) ?: null;
    }

    public function loadByEmail(string $email): ?array
    {
        return $this->db->fetchOne("SELECT * FROM users WHERE email = ?", [$email]) ?: null;
    }

    public function loadPreferences(int $userId): array
    {
        $rows = $this->db->fetchAll("SELECT pref_key, pref_value FROM user_preferences WHERE user_id = ?", [$userId]);
        $prefs = [];
        foreach ($rows as $row) {
            $prefs[$row['pref_key']] = $row['pref_value'];
        }
        
        // Merge with defaults if needed, or return raw
        return $prefs;
    }
}
