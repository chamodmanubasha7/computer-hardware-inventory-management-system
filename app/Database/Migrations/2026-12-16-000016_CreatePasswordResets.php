<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Forgot / reset password.
 *
 * - password_resets: one row per reset link. Only the SHA-256 hash of the link's random token is
 *   stored (never the token itself). A link works once (used_at) and until expires_at. Asking for a
 *   new link deletes the account's earlier unused links, so only one link is ever active.
 * - users.password_changed_at: set when a password is reset; sessions that signed in before that
 *   moment are ended by the auth filter.
 *
 * Additive only: no existing rows are changed.
 */
class CreatePasswordResets extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'reset_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'user_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'token_hash' => ['type' => 'CHAR', 'constraint' => 64],
            'expires_at' => ['type' => 'DATETIME'],
            'used_at'    => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('reset_id', true);
        $this->forge->addUniqueKey('token_hash');
        $this->forge->addKey('user_id');
        $this->forge->addKey('expires_at');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('password_resets', true);

        if (! $this->db->fieldExists('password_changed_at', 'users')) {
            $this->forge->addColumn('users', [
                'password_changed_at' => ['type' => 'DATETIME', 'null' => true, 'after' => 'last_login_at'],
            ]);
        }
    }

    public function down()
    {
        $this->forge->dropTable('password_resets', true);
        if ($this->db->fieldExists('password_changed_at', 'users')) {
            $this->forge->dropColumn('users', 'password_changed_at');
        }
    }
}
