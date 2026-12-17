<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $db = db_connect();

        $demoUsers = [
            ['name' => 'System Administrator', 'email' => 'admin@example.com', 'password' => 'Admin@12345', 'role' => 'admin'],
            ['name' => 'Inventory Staff', 'email' => 'staff@example.com', 'password' => 'Staff@12345', 'role' => 'staff'],
            ['name' => 'Read Only User', 'email' => 'user@example.com', 'password' => 'User@12345', 'role' => 'user'],
        ];

        foreach ($demoUsers as $user) {
            $exists = $db->table('users')->where('email', $user['email'])->countAllResults();
            if ($exists === 0) {
                $db->table('users')->insert([
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'password_hash' => password_hash($user['password'], PASSWORD_DEFAULT),
                    'role' => $user['role'],
                    'status' => 'active',
                    'is_active' => 1,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }

        $categories = [
            ['name' => 'Desktop Computers', 'description' => 'Desktop computers and workstations'],
            ['name' => 'Laptop Computers', 'description' => 'Laptops and notebooks'],
            ['name' => 'Monitors', 'description' => 'Computer displays'],
            ['name' => 'Keyboards', 'description' => 'Computer keyboards'],
            ['name' => 'Mouse', 'description' => 'Computer mice'],
            ['name' => 'Printers', 'description' => 'Printers and multifunction devices'],
            ['name' => 'Scanners', 'description' => 'Document and image scanners'],
            ['name' => 'Network Devices', 'description' => 'Routers, switches and access points'],
            ['name' => 'Servers', 'description' => 'Server hardware'],
            ['name' => 'Storage Devices', 'description' => 'External drives and storage devices'],
            ['name' => 'Projectors', 'description' => 'Presentation projectors'],
            ['name' => 'Other Accessories', 'description' => 'Other computer accessories'],
        ];

        foreach ($categories as $category) {
            $exists = $db->table('categories')->where('name', $category['name'])->countAllResults();
            if ($exists === 0) {
                $category['created_at'] = date('Y-m-d H:i:s');
                $category['updated_at'] = date('Y-m-d H:i:s');
                $db->table('categories')->insert($category);
            }
        }

        if ($db->table('assets')->countAllResults() === 0) {
            $admin = $db->table('users')->select('id')->where('email', 'admin@example.com')->get()->getRowArray();
            $categoryRows = $db->table('categories')->get()->getResultArray();
            $categoryIds = [];
            foreach ($categoryRows as $row) {
                $categoryIds[$row['name']] = (int) $row['id'];
            }
            $samples = [
                ['asset_tag' => 'IT-LAP-001', 'name' => 'Office Laptop', 'category' => 'Laptop Computers', 'brand' => 'Dell', 'model' => 'Latitude 5440', 'serial_number' => 'DEMO-LAP-001', 'status' => 'Assigned', 'assigned_to' => 'Nimal Perera', 'location' => 'Admin Office'],
                ['asset_tag' => 'IT-MON-001', 'name' => 'LED Monitor', 'category' => 'Monitors', 'brand' => 'HP', 'model' => 'P24 G5', 'serial_number' => 'DEMO-MON-001', 'status' => 'Available', 'assigned_to' => '', 'location' => 'IT Store'],
                ['asset_tag' => 'IT-NET-001', 'name' => 'Network Switch', 'category' => 'Network Devices', 'brand' => 'TP-Link', 'model' => 'TL-SG1024', 'serial_number' => 'DEMO-NET-001', 'status' => 'Under Repair', 'assigned_to' => '', 'location' => 'Network Room'],
            ];

            foreach ($samples as $sample) {
                $categoryId = $categoryIds[$sample['category']] ?? null;
                if (! $categoryId) {
                    continue;
                }
                $db->table('assets')->insert([
                    'asset_tag' => $sample['asset_tag'],
                    'name' => $sample['name'],
                    'category_id' => $categoryId,
                    'brand' => $sample['brand'],
                    'model' => $sample['model'],
                    'serial_number' => $sample['serial_number'],
                    'status' => $sample['status'],
                    'assigned_to' => $sample['assigned_to'] ?: null,
                    'location' => $sample['location'],
                    'created_by' => $admin['id'] ?? null,
                    'updated_by' => $admin['id'] ?? null,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }
    }
}
