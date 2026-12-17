<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Gallery images for hardware. assets.image keeps the primary image's path so existing
 * product cards and image URLs keep working; this table holds every image.
 */
class CreateAssetImages extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'asset_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'path'       => ['type' => 'VARCHAR', 'constraint' => 255],
            'is_primary' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'sort_order' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'created_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['asset_id', 'sort_order']);
        $this->forge->addForeignKey('asset_id', 'assets', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('asset_images', true);

        // Carry over each existing single image as that item's primary gallery image.
        $now = date('Y-m-d H:i:s');
        $existing = $this->db->table('assets')
            ->select('id, image')
            ->where('image IS NOT NULL', null, false)
            ->where('image !=', '')
            ->get()->getResultArray();
        foreach ($existing as $asset) {
            $this->db->table('asset_images')->insert([
                'asset_id'   => $asset['id'],
                'path'       => $asset['image'],
                'is_primary' => 1,
                'sort_order' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down()
    {
        // assets.image still holds each primary image, so dropping the gallery loses only extras.
        $this->forge->dropTable('asset_images', true);
    }
}
