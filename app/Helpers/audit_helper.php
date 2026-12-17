<?php

if (! function_exists('write_audit')) {
    function write_audit(
        string $action,
        string $entityType,
        ?int $entityId,
        string $description,
        ?array $oldValues = null,
        ?array $newValues = null
    ): void {
        $request = service('request');
        $db      = db_connect();

        // Passwords and password hashes never go into the audit log; only the fact of a change.
        $secret = ['password', 'password_hash', 'password_confirm', 'current_password'];
        foreach ([&$oldValues, &$newValues] as &$values) {
            if (is_array($values)) {
                foreach ($secret as $key) {
                    if (array_key_exists($key, $values)) {
                        $values[$key] = '[hidden]';
                    }
                }
            }
        }
        unset($values);

        $db->table('audit_logs')->insert([
            'user_id'     => session()->get('user_id') ?: null,
            'action'      => $action,
            'entity_type' => $entityType,
            'entity_id'   => $entityId,
            'description' => $description,
            'old_values'  => $oldValues ? json_encode($oldValues, JSON_UNESCAPED_UNICODE) : null,
            'new_values'  => $newValues ? json_encode($newValues, JSON_UNESCAPED_UNICODE) : null,
            'ip_address'  => $request->getIPAddress(),
            'user_agent'  => substr((string) $request->getUserAgent(), 0, 500),
            'created_at'  => date('Y-m-d H:i:s'),
        ]);
    }
}
