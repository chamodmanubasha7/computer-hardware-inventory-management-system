<?php

namespace App\Database\Migrations;

use App\Libraries\LegalTemplates;
use CodeIgniter\Database\Migration;

/**
 * Compliance features:
 * - legal_documents / legal_document_versions: versioned policies (draft -> published ->
 *   superseded); a published version is never edited, changes create a new version.
 * - legal_acceptances: which version of which document a customer accepted, when, and for which
 *   order.
 * - complaints / complaint_messages: customer complaints with history.
 * - assets: sale condition (New / Used / Refurbished), warranty and safety information for the
 *   product page.
 * Starting drafts are created UNPUBLISHED for Admin to review and complete.
 */
class CreateCompliance extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'                 => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'slug'               => ['type' => 'VARCHAR', 'constraint' => 60],
            'title'              => ['type' => 'VARCHAR', 'constraint' => 120],
            'sort_order'         => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'requires_acceptance'=> ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_published'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'current_version_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
            'updated_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('slug');
        $this->forge->createTable('legal_documents', true);

        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'document_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'version_no'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'status'         => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'Draft'],
            'content'        => ['type' => 'MEDIUMTEXT'],
            'change_summary' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'effective_date' => ['type' => 'DATE', 'null' => true],
            'created_by'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'published_by'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'published_at'   => ['type' => 'DATETIME', 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['document_id', 'version_no']);
        $this->forge->addForeignKey('document_id', 'legal_documents', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('published_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('legal_document_versions', true);

        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'user_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'order_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'document_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'version_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'version_no'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            // checkout | registration
            'context'     => ['type' => 'VARCHAR', 'constraint' => 20],
            'accepted_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('user_id');
        $this->forge->addKey('order_id');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('document_id', 'legal_documents', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('version_id', 'legal_document_versions', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('legal_acceptances', true);

        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'reference'   => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'user_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'order_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'category'    => ['type' => 'VARCHAR', 'constraint' => 30],
            'subject'     => ['type' => 'VARCHAR', 'constraint' => 150],
            'status'      => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'Open'],
            'resolution'  => ['type' => 'TEXT', 'null' => true],
            'resolved_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('reference');
        $this->forge->addKey('status');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('complaints', true);

        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'complaint_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'user_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            // customer | store
            'author_type'     => ['type' => 'VARCHAR', 'constraint' => 10],
            'message'         => ['type' => 'TEXT', 'null' => true],
            'status_from'     => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'status_to'       => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'attachment_path' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'attachment_name' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'attachment_mime' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'attachment_size' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('complaint_id');
        $this->forge->addForeignKey('complaint_id', 'complaints', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('complaint_messages', true);

        $this->forge->addColumn('assets', [
            // New | Used | Refurbished; NULL = not stated yet
            'sale_condition' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true, 'after' => 'condition'],
            'warranty_terms' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'after' => 'warranty_expiry'],
            'safety_notes'   => ['type' => 'TEXT', 'null' => true, 'after' => 'description'],
        ]);

        // Unpublished starting drafts.
        $now = date('Y-m-d H:i:s');
        foreach (LegalTemplates::all() as $slug => [$title, $order, $accept, $content]) {
            if ($this->db->table('legal_documents')->where('slug', $slug)->countAllResults() > 0) {
                continue;
            }
            $this->db->table('legal_documents')->insert([
                'slug' => $slug, 'title' => $title, 'sort_order' => $order,
                'requires_acceptance' => $accept ? 1 : 0, 'is_published' => 0,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $this->db->table('legal_document_versions')->insert([
                'document_id' => $this->db->insertID(), 'version_no' => 1, 'status' => 'Draft',
                'content' => $content, 'change_summary' => 'Starting draft based on how the website works. Needs review before publishing.',
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down()
    {
        $this->forge->dropColumn('assets', ['sale_condition', 'warranty_terms', 'safety_notes']);
        $this->forge->dropTable('complaint_messages', true);
        $this->forge->dropTable('complaints', true);
        $this->forge->dropTable('legal_acceptances', true);
        $this->forge->dropTable('legal_document_versions', true);
        $this->forge->dropTable('legal_documents', true);
    }
}
