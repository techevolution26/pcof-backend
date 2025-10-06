<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use App\Models\Church;

class ChurchSeeder extends Seeder
{
    public function run(): void
    {
        $churches = include base_path('database/data/churches.php');

        // Sort alphabetically by 'name'
        usort($churches, fn($a, $b) => strcmp($a['name'], $b['name']));

        foreach ($churches as $data) {
            // Generate slug if not present
            if (empty($data['slug']) && !empty($data['name'])) {
                $data['slug'] = Str::slug($data['name']);
            }

            Church::create([
                'external_id'    => $data['external_id'] ?? null,
                'name'           => $data['name'],
                'branch'         => $data['branch'] ?? null,
                'slug'           => $data['slug'],
                'address'        => $data['address'] ?? null,
                'pastor'         => $data['pastor'] ?? null,
                'description'    => $data['description'] ?? null,
                'admin_user_id'  => $data['admin_user_id'] ?? null,
            ]);
        }
    }
}
