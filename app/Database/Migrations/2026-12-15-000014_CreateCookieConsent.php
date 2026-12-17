<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Cookie consent: site_settings holds Admin-editable settings (popup text, policy links, consent
 * lifetime, policy texts); cookie_consents keeps a record of each choice a visitor makes (which
 * optional categories, when, which consent version). The choice itself lives in the visitor's
 * first-party "hw_cookie_consent" cookie; these rows are the server-side record.
 */
class CreateCookieConsent extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'setting_key' => ['type' => 'VARCHAR', 'constraint' => 60],
            'value'       => ['type' => 'TEXT', 'null' => true],
            'updated_by'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('setting_key', true);
        $this->forge->addForeignKey('updated_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('site_settings', true);

        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            // Random id generated in the visitor's browser and kept in their consent cookie.
            'consent_id'     => ['type' => 'CHAR', 'constraint' => 36],
            'user_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            // accept_all | reject_optional | custom
            'action'         => ['type' => 'VARCHAR', 'constraint' => 20],
            'functional'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'analytics'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'marketing'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'policy_version' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 1],
            'expires_at'     => ['type' => 'DATETIME'],
            'created_at'     => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('consent_id');
        $this->forge->addKey('created_at');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('cookie_consents', true);
    }

    public function down()
    {
        $this->forge->dropTable('cookie_consents', true);
        $this->forge->dropTable('site_settings', true);
    }
}
